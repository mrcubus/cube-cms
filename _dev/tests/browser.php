<?php

/* Echter Browser für die Tests: Chrome oder Edge ohne Fenster, direkt aus PHP gesteuert */

// Wird nach lib.php eingebunden. Gesprochen wird das "Chrome DevTools Protocol" (JSON über einen WebSocket), deshalb
// braucht es kein weiteres Programm und keine Bibliothek. Der Browser bekommt ein leeres Profil im Testordner, das
// eigene Profil des Benutzers bleibt unberührt.
//
//   $tab = new TBrowser;
//   $tab->open($url .'admin/');
//   $tab->type('input[name=email]', 'a@example.test');
//   $tab->follow(fn() => $tab->click('button[type=submit]'));   Klick, der eine neue Seite lädt
//   $tab->errors()                                              JavaScript-Fehler und fehlende Dateien dieser Seite
//
// Fremde Server sind gesperrt: Ein Test darf nicht vom Internet abhängen und nichts dorthin schicken.

final class TBrowser
{
    private const TIMEOUT = 20;         # Sekunden, bis eine Antwort oder eine Seite da sein muss

    public int $status = 0;             # HTTP-Status der Seite
    public array $dialogs = [];         # Texte von alert() und confirm(), bestätigt, solange $accept gilt
    public bool $accept = true;
    public array $downloads = [];      # Adressen begonnener Downloads
    public array $console = [];         # Ausgaben von console.debug()
    public array $foreign = [];         # gesperrte Adressen fremder Server

    private mixed $process = null;
    private mixed $socket = null;
    private string $session = '';
    private int $lastId = 0;
    private bool $loaded = false;
    private array $loading = [];        # laufende Anfragen
    private array $errors = [];

    // Pfad des Browsers. NULL = keiner installiert
    public static function find(): ?string
    {
        $paths = [getenv('CUBE_TEST_BROWSER') ?: ''];
        foreach( ['ProgramFiles', 'ProgramFiles(x86)', 'LOCALAPPDATA'] as $folder ) {
            $paths[] = getenv($folder) .'/Google/Chrome/Application/chrome.exe';
            $paths[] = getenv($folder) .'/Microsoft/Edge/Application/msedge.exe';
        }
        array_push($paths, '/usr/bin/google-chrome', '/usr/bin/chromium', '/usr/bin/chromium-browser', '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome');

        foreach( $paths as $path ) {
            if( $path !== '' && is_file($path) ) {
                return $path;
            }
        }
        return null;
    }

    public function __construct()
    {
        $profile = T_WORK .'browser';
        $none = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
        $this->process = proc_open([
            self::find() ?? throw new RuntimeException('Kein Browser gefunden'),
            '--headless=new', '--remote-debugging-port=0', "--user-data-dir=$profile", '--window-size=1400,1000', '--no-first-run', '--no-default-browser-check',
            '--disable-gpu', '--disable-extensions', '--disable-sync', '--disable-background-networking', '--disable-component-update',
            '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1', 'about:blank',
        ], [['file', $none, 'r'], ['file', $none, 'w'], ['file', $none, 'w']], $pipes);
        $GLOBALS['tCleanup'][] = $this->close(...);

        // Den freien Port und die Adresse schreibt der Browser in diese Datei
        $lines = [];
        for( $end = microtime(true) + self::TIMEOUT; count($lines) < 2 && microtime(true) < $end; usleep(50000) ) {
            $lines = @file("$profile/DevToolsActivePort", FILE_IGNORE_NEW_LINES) ?: [];
        }
        if( count($lines) < 2 ) {
            throw new RuntimeException('Browser startet nicht');
        }
        $this->connect((int)$lines[0], $lines[1]);

        // Nichts in den Download-Ordner des Benutzers schreiben
        $this->send('Browser.setDownloadBehavior', ['behavior' => 'deny']);
        $target = $this->send('Target.createTarget', ['url' => 'about:blank'])['targetId'];
        $this->session = $this->send('Target.attachToTarget', ['targetId' => $target, 'flatten' => true])['sessionId'];
        foreach( ['Page', 'Runtime', 'Log', 'Network'] as $domain ) {
            $this->send("$domain.enable");
        }
    }

    /* Bedienen */

    // Seite öffnen und warten, bis alles geladen ist
    public function open(string $url): void
    {
        $this->follow(function() use ( $url ): void {
            $result = $this->send('Page.navigate', ['url' => $url]);
            if( isset($result['errorText']) ) {
                throw new RuntimeException("$url: {$result['errorText']}");
            }
        });
    }

    // Etwas tun, das eine neue Seite lädt, und auf diese warten. Fehler der alten Seite sind danach vergessen.
    public function follow(callable $action): void
    {
        $this->loaded = false;
        $this->status = 0;
        $this->errors = $this->dialogs = $this->loading = $this->downloads = [];
        $action();

        for( $end = microtime(true) + self::TIMEOUT; !$this->loaded; ) {
            if( microtime(true) > $end ) {
                throw new RuntimeException('Seite lädt nicht zu Ende');
            }
            $this->js('0');
            usleep(5000);
        }
        $this->settle();
    }

    // Warten, bis keine Anfrage mehr läuft und auch danach keine neue beginnt (AJAX). Text-Editoren starten erst nach dem Laden.
    public function settle(): void
    {
        $end = microtime(true) + self::TIMEOUT;
        do {
            $this->js('new Promise(done => setTimeout(done, 30))');
            $editors = $this->js('[...document.querySelectorAll("textarea[data-cb=richText]")].every(element => element.nextElementSibling?.matches(".ck-editor"))');
        } while( ( $this->loading || !$editors ) && microtime(true) < $end );
        $this->js('new Promise(done => setTimeout(done, 30))');
    }

    // Mit der Maus klicken. Was fehlt, unsichtbar oder verdeckt ist, kann auch ein Mensch nicht anklicken.
    public function click(string $selector): void
    {
        $point = $this->js('(selector => {
            const element = document.querySelector(selector);
            if( !element ) return "fehlt";
            element.scrollIntoView({block: "center", behavior: "instant"});
            const box = element.getBoundingClientRect();
            if( !box.width || !box.height ) return "ist unsichtbar";
            const x = box.x + box.width / 2, y = box.y + box.height / 2, top = document.elementFromPoint(x, y);
            return top && ( element.contains(top) || top.contains(element) ) ? [x, y] : "ist verdeckt";
        })('. json_encode($selector) .')');

        if( !is_array($point) ) {
            throw new RuntimeException("$selector $point");
        }
        foreach( ['mouseMoved', 'mousePressed', 'mouseReleased'] as $type ) {
            $this->send('Input.dispatchMouseEvent', ['type' => $type, 'x' => $point[0], 'y' => $point[1], 'button' => $type === 'mouseMoved' ? 'none' : 'left', 'clickCount' => $type === 'mouseMoved' ? 0 : 1]);
        }
    }

    // In ein Feld klicken und Text eingeben. $replace: vorhandenen Text ersetzen
    public function type(string $selector, string $text, bool $replace = false): void
    {
        $this->click($selector);
        if( $replace ) {
            $this->js('document.activeElement.select()');
        }
        $this->send('Input.insertText', ['text' => $text]);
    }

    // Taste drücken, z.B. 'Escape', 'Tab', 'e' oder mit Strg: key('s', true)
    public function key(string $key, bool $control = false, bool $shift = false): void
    {
        $printable = strlen($key) === 1 && !$control;
        $code = ['Escape' => 27, 'Enter' => 13, 'Shift' => 16, 'Tab' => 9, 'End' => 35, 'Home' => 36, 'ArrowLeft' => 37, 'ArrowUp' => 38, 'ArrowRight' => 39, 'ArrowDown' => 40][$key] ?? ord(strtoupper($key));
        $data = ['key' => $key, 'windowsVirtualKeyCode' => $code, 'modifiers' => ( $control ? 2 : 0 ) + ( $shift ? 8 : 0 )] + ( $printable ? ['text' => $key] : ( $key === 'Enter' ? ['text' => "\r"] : [] ) );
        $this->send('Input.dispatchKeyEvent', ['type' => 'keyDown'] + $data);
        unset($data['text']);
        $this->send('Input.dispatchKeyEvent', ['type' => 'keyUp'] + $data);
    }

    // Eintrag einer Auswahlliste wählen
    public function choose(string $selector, string $value): void
    {
        $chosen = $this->js('((selector, value) => {
            const list = document.querySelector(selector);
            if( !list ) return null;
            list.value = value;
            list.dispatchEvent(new Event("input", { bubbles: true }));
            list.dispatchEvent(new Event("change", { bubbles: true }));
            return list.value;
        })('. json_encode($selector) .', '. json_encode($value) .')');
        if( $chosen !== $value ) {
            throw new RuntimeException("$selector: kein Eintrag $value");
        }
    }

    // Mit gedrückter Maustaste ziehen, von der Mitte eines Elements zu der eines anderen ($x, $y: Abstand davon in Pixeln)
    public function drag(string $from, string $to, int $x = 0, int $y = 0): void
    {
        // Beide müssen im Fenster liegen, das Ziel zuerst: Danach rückt die Seite nur noch so weit wie nötig
        $find = fn() => $this->js('(([from, to]) => {
            to.scrollIntoView({block: "center", behavior: "instant"});
            from.scrollIntoView({block: "nearest", behavior: "instant"});
            return [from, to].map(element => {
                const box = element.getBoundingClientRect();
                return [box.x + box.width / 2, box.y + box.height / 2];
            });
        })('. json_encode([$from, $to]) .'.map(selector => document.querySelector(selector)))');
        // Rückt die Seite noch nach, würde die Maus danebengreifen
        $end = microtime(true) + self::TIMEOUT;
        do {
            $points = $find();
            $this->js('new Promise(done => setTimeout(done, 50))');
        } while( $points !== $find() && microtime(true) < $end );
        [[$x1, $y1], [$x2, $y2]] = $points;
        $mouse = fn(string $type, float $x, float $y) => $this->send('Input.dispatchMouseEvent', ['type' => $type, 'x' => $x, 'y' => $y, 'button' => 'left', 'buttons' => $type === 'mouseReleased' ? 0 : 1, 'clickCount' => 1]);
        $mouse('mousePressed', $x1, $y1);
        for( $i = 1; $i <= 10; $i++ ) {
            $mouse('mouseMoved', $x1 + ( $x2 + $x - $x1 ) * $i / 10, $y1 + ( $y2 + $y - $y1 ) * $i / 10);
            // Das Ziehen beginnt im Browser verzögert. Ohne Pause ist die Maus auf einem langsamen Rechner schon wieder losgelassen.
            $this->js('new Promise(done => setTimeout(done, 20))');
        }
        $mouse('mouseReleased', $x2 + $x, $y2 + $y);
        // Das Element gleitet an seinen Platz, erst danach gilt die neue Reihenfolge
        do {
            $this->js('new Promise(done => setTimeout(done, 350))');
        } while( $this->js('!!document.querySelector(".ui-sortable-helper")') && microtime(true) < $end );
    }

    // Größe des Fensters ändern, $mobile: wie ein Handy (beachtet die Viewport-Angabe der Seite). Ohne Angaben wieder wie zu Beginn.
    public function size(int $width = 0, int $height = 0, bool $mobile = false): void
    {
        $width
            ? $this->send('Emulation.setDeviceMetricsOverride', ['width' => $width, 'height' => $height, 'deviceScaleFactor' => 1, 'mobile' => $mobile])
            : $this->send('Emulation.clearDeviceMetricsOverride');
    }

    // Abmelden und alles vergessen, was die Seiten gespeichert haben
    public function forget(): void
    {
        $this->send('Network.clearBrowserCookies');
    }

    /* Nachsehen */

    // JavaScript in der Seite ausführen. Rückgabe: Wert, bei einem Promise dessen Ergebnis
    public function js(string $code): mixed
    {
        $result = $this->send('Runtime.evaluate', ['expression' => $code, 'returnByValue' => true, 'awaitPromise' => true]);
        if( isset($result['exceptionDetails']) ) {
            throw new RuntimeException('JavaScript: '. ( $result['exceptionDetails']['exception']['description'] ?? $result['exceptionDetails']['text'] ));
        }
        return $result['result']['value'] ?? null;
    }

    public function count(string $selector): int
    {
        return $this->js('document.querySelectorAll('. json_encode($selector) .').length');
    }

    public function visible(string $selector): bool
    {
        return $this->js('!!document.querySelector('. json_encode($selector) .')?.checkVisibility()');
    }

    public function url(): string
    {
        return $this->js('location.href');
    }

    // Fehler seit dem Laden der Seite: JavaScript, console.error() und Dateien, die es nicht gibt
    public function errors(): array
    {
        $this->js('0');
        return array_values(array_unique($this->errors));
    }

    /* Verbindung */

    public function close(): void
    {
        if( !$this->process ) {
            return;
        }
        try {
            $this->session = '';
            $this->post('Browser.close');
        } catch (Throwable) {
        }
        for( $i = 0; $i < 100 && proc_get_status($this->process)['running']; $i++ ) {
            usleep(50000);
        }
        proc_terminate($this->process);
        proc_close($this->process);
        $this->process = null;
    }

    private function connect(int $port, string $path): void
    {
        $this->socket = stream_socket_client("tcp://127.0.0.1:$port", $errno, $error, self::TIMEOUT)
            ?: throw new RuntimeException("Browser antwortet nicht: $error");
        stream_set_timeout($this->socket, self::TIMEOUT);

        fwrite($this->socket, "GET $path HTTP/1.1\r\nHost: 127.0.0.1:$port\r\nUpgrade: websocket\r\nConnection: Upgrade\r\nSec-WebSocket-Key: ". base64_encode(random_bytes(16)) ."\r\nSec-WebSocket-Version: 13\r\n\r\n");
        if( !str_contains((string)fgets($this->socket), ' 101 ') ) {
            throw new RuntimeException('Browser nimmt die Verbindung nicht an');
        }
        while( trim((string)fgets($this->socket)) !== '' );
    }

    // Befehl schicken und auf die Antwort warten. Ereignisse, die vorher eintreffen, werden verarbeitet.
    private function send(string $method, array $parameters = []): array
    {
        $id = $this->post($method, $parameters);
        while( true )
        {
            $message = $this->receive();
            if( ( $message['id'] ?? null ) !== $id ) {
                $this->event($message['method'] ?? '', $message['params'] ?? []);
                continue;
            }
            if( isset($message['error']) ) {
                throw new RuntimeException("$method: {$message['error']['message']}");
            }
            return $message['result'];
        }
    }

    // Befehl als WebSocket-Nachricht schreiben. Vom Client kommend muss sie maskiert sein.
    private function post(string $method, array $parameters = []): int
    {
        $message = json_encode(['id' => ++$this->lastId, 'method' => $method, 'params' => (object)$parameters] + ( $this->session === '' ? [] : ['sessionId' => $this->session] ), JSON_THROW_ON_ERROR);
        $length = strlen($message);
        $size = match( true ) {
            $length < 126   => chr(128 | $length),
            $length < 65536 => chr(128 | 126) . pack('n', $length),
            default         => chr(128 | 127) . pack('J', $length),
        };
        $mask = random_bytes(4);
        fwrite($this->socket, chr(129) . $size . $mask . ( $message ^ str_repeat($mask, intdiv($length, 4) + 1) ));
        return $this->lastId;
    }

    private function receive(): array
    {
        $message = '';
        do {
            [$first, $length] = array_values(unpack('C2', $this->read(2)));
            $length = match( $length ) {
                126     => unpack('n', $this->read(2))[1],
                127     => unpack('J', $this->read(8))[1],
                default => $length,
            };
            $message .= $this->read($length);
        } while( !( $first & 128 ) );

        return json_decode($message, true) ?? [];
    }

    private function read(int $length): string
    {
        $data = '';
        while( strlen($data) < $length ) {
            $part = fread($this->socket, $length - strlen($data));
            if( $part === false || $part === '' ) {
                throw new RuntimeException('Browser antwortet nicht mehr');
            }
            $data .= $part;
        }
        return $data;
    }

    private function event(string $name, array $data): void
    {
        switch( $name )
        {
            case 'Page.loadEventFired':
                $this->loaded = true;
                break;

            // Ohne Antwort bliebe die Seite stehen
            case 'Page.javascriptDialogOpening':
                $this->dialogs[] = $data['message'];
                $this->post('Page.handleJavaScriptDialog', ['accept' => $this->accept]);
                break;

            case 'Page.downloadWillBegin':
                $this->downloads[] = $data['url'];
                break;

            case 'Runtime.exceptionThrown':
                $details = $data['exceptionDetails'];
                $this->errors[] = $details['exception']['description'] ?? $details['text'];
                break;

            case 'Runtime.consoleAPICalled':
                $text = implode(' ', array_map(fn($argument) => (string)( $argument['value'] ?? $argument['description'] ?? '' ), $data['args']));
                if( $data['type'] === 'debug' ) {
                    $this->console[] = $text;
                }
                elseif( in_array($data['type'], ['error', 'assert']) ) {
                    $this->errors[] = $text;
                }
                break;

            // Meldungen des Browsers, z.B. 404. Gesperrte fremde Server stehen schon in $foreign
            case 'Log.entryAdded':
                if( $data['entry']['level'] === 'error' && !isset($this->foreign[$data['entry']['url'] ?? '']) ) {
                    $this->errors[] = trim($data['entry']['text'] .' '. ( $data['entry']['url'] ?? '' ));
                }
                break;

            case 'Network.requestWillBeSent':
                $url = $data['request']['url'];
                if( preg_match('~^(https?|wss?)://(?!127\.0\.0\.1[:/])~', $url) ) {
                    $this->foreign[$url] = true;
                }
                // Nur echte Abrufe: Das Ende von "blob:" (Hintergrund-Prozess des Code-Editors) meldet der Browser nicht
                if( str_starts_with($url, 'http') ) {
                    $this->loading[$data['requestId']] = true;
                }
                break;

            case 'Network.responseReceived':
                if( $data['type'] === 'Document' && $data['requestId'] === $data['loaderId'] ) {
                    $this->status = $data['response']['status'];
                }
                break;

            case 'Network.loadingFinished':
            case 'Network.loadingFailed':
                unset($this->loading[$data['requestId']]);
                break;
        }
    }
}