<?php

// Hilfsfunktionen des Installers
//
// Der Installer ist eigenständig: Er bindet weder admin/include/ini.php noch config.php ein (die es vor der
// Installation noch nicht gibt). Funktionen haben das Präfix "ci" (Cube Installer), damit sie nicht mit
// den cb-Funktionen des CMS kollidieren.

// Mindestanforderungen
const CI_PHP_MIN     = '8.1.0';
const CI_MARIADB_MIN = '10.3.0';
const CI_MYSQL_MIN   = '8.0.0';

// Text für HTML maskieren
function ciHtml(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Sprachen des Assistenten (Code => Name). Die Texte stehen auf Deutsch im Code, Übersetzungen in lang/<Code>.php.
function ciWizardLanguages(): array
{
    return [
        'de' => 'Deutsch',
        'en' => 'English',
    ];
}

// Sprache des Assistenten lesen oder setzen
function ciLanguage(?string $set = null): string
{
    static $language = 'de';
    if( $set !== null ) {
        $language = $set;
    }
    return $language;
}

// Sprache bestimmen: gewählt, zuletzt benutzt, sonst die des Browsers. Kennt der Browser keine davon: Englisch. Ohne Angabe: Deutsch.
function ciChooseLanguage(mixed $requested, mixed $saved, string $accepted): string
{
    foreach( [$requested, $saved] as $code ) {
        if( is_string($code) && isset(ciWizardLanguages()[$code]) ) {
            return $code;
        }
    }

    // Z. B. "fr-FR,fr;q=0.9,en;q=0.8": höchste Gewichtung zuerst, bei gleicher die Reihenfolge
    $weights = [];
    foreach( explode(',', strtolower($accepted)) as $part ) {
        if( preg_match('/^\s*([a-z]+)[a-z0-9\-]*\s*(?:;\s*q=([0-9.]+))?\s*$/', $part, $m) && (float)( $m[2] ?? 1 ) > 0 ) {
            $weights[$m[1]] = max($weights[$m[1]] ?? 0, (float)( $m[2] ?? 1 ));
        }
    }
    arsort($weights);

    return array_key_first(array_intersect_key($weights, ciWizardLanguages())) ?? ( trim($accepted) === '' ? 'de' : 'en' );
}

// Text in der Sprache des Assistenten, %s usw. werden durch die weiteren Angaben ersetzt. Ohne Übersetzung bleibt er deutsch.
function ciText(string $text, string|int ...$values): string
{
    static $texts = [];
    $language = ciLanguage();
    if( $language !== 'de' ) {
        $texts[$language] ??= require __DIR__ . '/lang/' . $language . '.php';
        $text = $texts[$language][$text] ?? $text;
    }
    return $values ? vsprintf($text, $values) : $text;
}

// Hauptordner des CMS (mit / am Ende, Schrägstriche auch unter Windows)
function ciRoot(): string
{
    return rtrim(str_replace('\\', '/', dirname(__DIR__, 2)), '/') . '/';
}

// Pfad der zu erzeugenden Konfiguration
function ciConfigFile(): string
{
    return ciRoot() . 'admin/include/config.php';
}

// Sperrdatei: Nach erfolgreicher Installation angelegt (zusätzlich zur config.php)
function ciLockFile(): string
{
    return ciRoot() . 'install/install.lock';
}

// Installer gesperrt, sobald eine Konfiguration oder die Sperrdatei existiert
function ciIsLocked(): bool
{
    return is_file(ciConfigFile()) || is_file(ciLockFile());
}

// Wird die Seite per HTTPS aufgerufen?
function ciIsHttps(): bool
{
    if( !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off' ) {
        return true;
    }
    if( ( $_SERVER['SERVER_PORT'] ?? null ) == 443 ) {
        return true;
    }
    // Hinter einem Proxy/Load-Balancer (nur als Vorschlag für die URL verwendet)
    return strtolower((string)( $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '' )) === 'https';
}

// Läuft die Website unter dieser Adresse unverschlüsselt? Der eigene Rechner zählt nicht, dort verlässt nichts das Gerät.
function ciIsInsecureUrl(string $url): bool
{
    $host = strtolower((string)parse_url($url, PHP_URL_HOST));

    return strtolower((string)parse_url($url, PHP_URL_SCHEME)) === 'http'
        && !in_array($host, ['localhost', '127.0.0.1', '[::1]'], true)
        && !str_ends_with($host, '.localhost');
}

// Text-Eingabe aus POST (Arrays und andere Typen werden zu '')
function ciPost(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// Passwort-Eingabe aus POST (ohne trim: Leerzeichen können Teil des Passworts sein)
function ciPostRaw(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

// CSRF-Token der Installer-Session
function ciToken(): string
{
    if( empty($_SESSION['installToken']) ) {
        $_SESSION['installToken'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['installToken'];
}

function ciTokenValid(): bool
{
    $token = $_POST['token'] ?? null;
    return is_string($token) && !empty($_SESSION['installToken']) && hash_equals($_SESSION['installToken'], $token);
}

// Vorschläge für URL und Pfade aus dem aktuellen Aufruf ableiten
function ciDetectFrontendUrl(): string
{
    $host = (string)( $_SERVER['HTTP_HOST'] ?? 'localhost' );

    // Nur gültige Hostnamen übernehmen (Host-Header kommt vom Client)
    if( !preg_match('/^([a-z0-9.\-]+|\[[0-9a-f:.]+\])(:\d{1,5})?$/i', $host) ) {
        $host = 'localhost';
    }

    // /unterordner/install/index.php -> /unterordner
    $dir = str_replace('\\', '/', dirname((string)( $_SERVER['SCRIPT_NAME'] ?? '/install/index.php' ), 2));
    $dir = rtrim($dir, '/');

    return ( ciIsHttps() ? 'https' : 'http' ) . '://' . $host . $dir . '/';
}

// Domain (ohne Port) für den ersten Mandanten vorschlagen
function ciDetectDomain(): string
{
    $host = parse_url(ciDetectFrontendUrl(), PHP_URL_HOST);
    return is_string($host) ? $host : '';
}

// Kann OpenSSL mit der angegebenen openssl.cnf (oder ohne) einen RSA-Schlüssel erzeugen?
function ciOpensslWorks(string $configPath): bool
{
    if( !function_exists('openssl_pkey_new') ) {
        return false;
    }

    $options = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
    if( $configPath !== '' ) {
        $options['config'] = $configPath;
    }

    $key = @openssl_pkey_new($options);

    // Fehlermeldungen aus der OpenSSL-Warteschlange entfernen, damit sie später nicht auftauchen
    while( openssl_error_string() !== false );

    return $key !== false;
}

// Pfad zur openssl.cnf ermitteln: leer, wenn OpenSSL ohne Angabe funktioniert (Linux),
// sonst die erste funktionierende Datei (Windows/XAMPP). null = nichts funktioniert.
function ciDetectSslPath(): ?string
{
    if( ciOpensslWorks('') ) {
        return '';
    }

    $candidates = [];
    if( getenv('OPENSSL_CONF') ) {
        $candidates[] = (string)getenv('OPENSSL_CONF');
    }
    if( !empty($_SERVER['DOCUMENT_ROOT']) ) {
        $candidates[] = dirname((string)$_SERVER['DOCUMENT_ROOT']) . '/apache/conf/openssl.cnf';
    }
    if( PHP_BINARY !== '' ) {
        $candidates[] = dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf';
        $candidates[] = dirname(PHP_BINARY, 2) . '/apache/conf/openssl.cnf';
        $candidates[] = dirname(PHP_BINARY, 2) . '/php/extras/ssl/openssl.cnf';
    }

    foreach( $candidates as $candidate )
    {
        $candidate = str_replace('\\', '/', $candidate);
        if( is_file($candidate) && ciOpensslWorks($candidate) ) {
            return $candidate;
        }
    }

    return null;
}

// URL über HTTP aufrufen (Selbsttest des Webservers). Rückgabe: Statuscode und Inhalt,
// null wenn der Server sich selbst nicht erreichen kann (z. B. Firewall, DNS).
function ciHttpGet(string $url): ?array
{
    if( function_exists('curl_init') )
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 8,
            // Eigener Server, evtl. mit selbst signiertem Zertifikat
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_USERAGENT      => 'CUBE-CMS-Installer',
        ]);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        return ( $body === false || $status === 0 ) ? null : ['status' => $status, 'body' => (string)$body];
    }

    if( !filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN) ) {
        return null;
    }

    $context = stream_context_create([
        'http' => ['method' => 'GET', 'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 8, 'user_agent' => 'CUBE-CMS-Installer'],
        'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false],
    ]);
    // Kopfzeilen aus dem Stream lesen: Die Variable, die PHP dafür anlegt, ist ab PHP 8.5 veraltet
    $stream = @fopen($url, 'r', false, $context);
    if( !$stream ) {
        return null;
    }
    $body = stream_get_contents($stream);
    $headers = stream_get_meta_data($stream)['wrapper_data'] ?? [];
    fclose($stream);

    if( !preg_match('#^HTTP/\S+\s+(\d{3})#', $headers[0] ?? '', $m) ) {
        return null;
    }

    return ['status' => (int)$m[1], 'body' => (string)$body];
}

// Ist ein Ordner beschreibbar? (is_writable ist unter Windows unzuverlässig, daher echter Schreibtest)
function ciDirWritable(string $dir): bool
{
    if( !is_dir($dir) ) {
        return false;
    }

    $file = rtrim($dir, '/') . '/.cube_write_test_' . bin2hex(random_bytes(4));
    if( @file_put_contents($file, 'test') === false ) {
        return false;
    }
    @unlink($file);

    return true;
}

// Prüfen, ob eine Datei in einem geschützten Ordner über den Webserver abrufbar ist.
// Legt dazu eine Testdatei an und entfernt sie wieder.
// Rückgabe: 'blocked' (403/404), 'open' (abrufbar), 'executed' (PHP wurde ausgeführt), null (nicht prüfbar)
function ciProbeProtected(string $dir, string $baseUrl, string $relDir, string $extension = 'txt'): ?string
{
    $name = '_cube_probe_' . bin2hex(random_bytes(6)) . '.' . $extension;
    $file = rtrim($dir, '/') . '/' . $name;
    $marker = 'CUBEPROBE' . bin2hex(random_bytes(4));

    // Bei PHP: Der Marker erscheint nur zusammengesetzt in der Ausgabe, wenn PHP ausgeführt wird
    $content = ( $extension === 'php' )
        ? '<?php echo "' . substr($marker, 0, 5) . '" . "' . substr($marker, 5) . '";'
        : $marker;

    if( @file_put_contents($file, $content) === false ) {
        return null;
    }

    $response = ciHttpGet($baseUrl . $relDir . $name);
    @unlink($file);

    if( $response === null ) {
        return null;
    }
    if( $extension === 'php' && str_contains($response['body'], $marker) && !str_contains($response['body'], '<?php') ) {
        return 'executed';
    }
    if( in_array($response['status'], [401, 403, 404], true) ) {
        return 'blocked';
    }
    return 'open';
}

// Alle Systemprüfungen. Jeder Eintrag: label, status (ok|warn|error), info
function ciSystemChecks(string $baseUrl): array
{
    $root = ciRoot();
    $checks = [];

    // PHP-Version
    $checks[] = [
        'group'  => 'PHP',
        'label'  => ciText('PHP-Version %s', PHP_VERSION),
        'status' => version_compare(PHP_VERSION, CI_PHP_MIN, '>=') ? 'ok' : 'error',
        'info'   => ciText('Mindestens %s erforderlich.', CI_PHP_MIN),
    ];

    // Erweiterungen
    $extensions = [
        'pdo_mysql' => ['error', ciText('Datenbankverbindung (MariaDB/MySQL)')],
        'mbstring'  => ['error', ciText('UTF-8-Zeichenketten')],
        'openssl'   => ['error', ciText('Schlüssel für die API')],
        'fileinfo'  => ['error', ciText('Dateityp hochgeladener Dateien')],
        'json'      => ['error', ciText('JSON-Daten')],
        'session'   => ['error', ciText('Anmeldung')],
        'curl'      => ['warn',  ciText('Feld-Aktionen mit externen Diensten')],
        'zlib'      => ['warn',  ciText('Komprimierte Auslieferung der Seiten')],
    ];
    foreach( $extensions as $ext => [$level, $purpose] ) {
        $checks[] = [
            'group'  => 'PHP',
            'label'  => ciText('Erweiterung %s', $ext),
            'status' => extension_loaded($ext) ? 'ok' : $level,
            'info'   => $purpose,
        ];
    }

    $checks[] = [
        'group'  => 'PHP',
        'label'  => ciText('Bildbearbeitung (GD oder Imagick)'),
        'status' => ( extension_loaded('gd') || extension_loaded('imagick') ) ? 'ok' : 'warn',
        'info'   => ciText('Vorschaubilder für hochgeladene Bilder'),
    ];

    $checks[] = [
        'group'  => 'PHP',
        'label'  => ciText('Datei-Uploads (max. %s pro Datei)', (string)ini_get('upload_max_filesize')),
        'status' => filter_var(ini_get('file_uploads'), FILTER_VALIDATE_BOOLEAN) ? 'ok' : 'warn',
        'info'   => ciText('file_uploads in der php.ini'),
    ];

    // OpenSSL: RSA-Schlüssel erzeugen (für die API)
    if( extension_loaded('openssl') ) {
        $ssl = ciDetectSslPath();
        $checks[] = [
            'group'  => 'PHP',
            'label'  => ciText('RSA-Schlüssel erzeugen'),
            'status' => ( $ssl !== null ) ? 'ok' : 'warn',
            'info'   => ( $ssl === null ) ? ciText('Keine funktionierende openssl.cnf gefunden – API-Zugänge können erst nach Angabe des Pfads angelegt werden.') : ( $ssl === '' ? ciText('Ohne zusätzliche Angaben möglich.') : ciText('Mit %s', $ssl) ),
        ];
    }

    // Schreibrechte
    $dirs = [
        'media/'         => ['error', ciText('Hochgeladene Dateien')],
        'cache/'         => ['error', ciText('Zwischengespeicherte Seiten')],
        'templates/'     => ['error', ciText('Templates der Mandanten')],
        'admin/include/' => ['warn',  ciText('config.php wird hier gespeichert. Ohne Schreibrecht wird sie zum Herunterladen angeboten.')],
        'install/'       => ['warn',  ciText('Sperrdatei nach der Installation')],
    ];
    foreach( $dirs as $rel => [$level, $purpose] ) {
        $checks[] = [
            'group'  => ciText('Ordner'),
            'label'  => ciText('%s beschreibbar', $rel),
            'status' => ciDirWritable($root . $rel) ? 'ok' : $level,
            'info'   => $purpose,
        ];
    }

    // Schutzdateien vorhanden (werden beim Hochladen leicht vergessen, weil sie mit Punkt beginnen)
    $missing = [];
    foreach( ['.htaccess', 'admin/.htaccess', 'media/.htaccess', 'cache/.htaccess', 'rules/.htaccess', 'templates/.htaccess', 'install/sql/.htaccess'] as $rel ) {
        if( !is_file($root . $rel) ) {
            $missing[] = $rel;
        }
    }
    $checks[] = [
        'group'  => ciText('Webserver'),
        'label'  => ciText('Schutzdateien (.htaccess) vorhanden'),
        'status' => empty($missing) ? 'ok' : 'error',
        'info'   => empty($missing) ? ciText('Bei IIS gelten die web.config-Dateien in denselben Ordnern.') : ciText('Fehlt: %s – beim Hochladen werden Dateien mit Punkt am Anfang leicht übersehen.', implode(', ', $missing)),
    ];

    // Selbsttests über HTTP. Erreichbarkeit an einer statischen Datei prüfen – nie an install/ selbst,
    // sonst würde jeder Aufruf erneut alle Prüfungen (und damit weitere Aufrufe) auslösen.
    $selfTest = ciHttpGet($baseUrl . 'install/css/install.css');
    if( $selfTest === null || $selfTest['status'] !== 200 )
    {
        $checks[] = [
            'group'  => ciText('Webserver'),
            'label'  => ciText('Selbsttest über HTTP'),
            'status' => 'warn',
            'info'   => ciText('Der Server kann sich selbst nicht unter %s erreichen. URL-Umschreibung und gesperrte Ordner bitte nach der Installation von Hand prüfen.', $baseUrl),
        ];
    }
    else
    {
        // URL-Umschreibung: admin/dashboard/ -> dashboard.php leitet (noch ohne config.php) zum Installer weiter
        $rewrite = ciHttpGet($baseUrl . 'admin/dashboard/');
        $rewriteOk = ( $rewrite !== null && in_array($rewrite['status'], [200, 302, 303, 503], true) );
        $checks[] = [
            'group'  => ciText('Webserver'),
            'label'  => ciText('URL-Umschreibung (mod_rewrite)'),
            'status' => $rewriteOk ? 'ok' : 'error',
            'info'   => $rewriteOk ? ciText('admin/dashboard/ wird auf dashboard.php umgeleitet.') : ciText('admin/dashboard/ liefert %s. mod_rewrite und AllowOverride All für das Verzeichnis aktivieren.', $rewrite['status'] ?? ciText('keine Antwort')),
        ];

        // SQL-Dateien des Installers
        $sql = ciHttpGet($baseUrl . 'install/sql/schema.sql');
        $sqlBlocked = ( $sql !== null && in_array($sql['status'], [401, 403, 404], true) );
        $checks[] = [
            'group'  => ciText('Webserver'),
            'label'  => ciText('%s gesperrt', 'install/sql/'),
            'status' => $sqlBlocked ? 'ok' : 'warn',
            'info'   => $sqlBlocked ? ciText('Nicht über den Browser abrufbar.') : ciText('Die SQL-Dateien sind öffentlich abrufbar (kein Geheimnis, aber nicht vorgesehen).'),
        ];

        // Ordner, die nie direkt ausgeliefert werden dürfen
        foreach( ['templates/' => ciText('Template-Dateien'), 'cache/' => ciText('Cache-Dateien'), 'rules/' => ciText('Regel-Dateien')] as $rel => $name )
        {
            $result = ciProbeProtected($root . $rel, $baseUrl, $rel);
            $checks[] = [
                'group'  => ciText('Webserver'),
                'label'  => ciText('%s gesperrt', $rel),
                'status' => match($result) { 'blocked' => 'ok', null => 'warn', default => 'error' },
                'info'   => match($result) {
                    'blocked' => ciText('%s sind nicht über den Browser abrufbar.', $name),
                    null      => ciText('Nicht prüfbar (Ordner nicht beschreibbar). Bitte von Hand prüfen.'),
                    default   => ciText('%s sind öffentlich abrufbar! AllowOverride für .htaccess aktivieren (Apache) bzw. web.config prüfen (IIS); bei nginx den Ordner im server-Block sperren.', $name),
                },
            ];
        }

        // Medien: PHP darf dort nie ausgeführt werden
        $result = ciProbeProtected($root . 'media/', $baseUrl, 'media/', 'php');
        $checks[] = [
            'group'  => ciText('Webserver'),
            'label'  => ciText('Keine PHP-Ausführung in media/'),
            'status' => match($result) { 'blocked', 'open' => 'ok', null => 'warn', default => 'error' },
            'info'   => match($result) {
                'executed' => ciText('PHP-Dateien in media/ werden ausgeführt! Hochgeladene Dateien könnten so Code auf dem Server starten. media/.htaccess bzw. web.config prüfen.'),
                null       => ciText('Nicht prüfbar. Bitte von Hand prüfen.'),
                default    => ciText('Hochgeladene Dateien werden nur ausgeliefert, nie ausgeführt.'),
            },
        ];
    }

    return $checks;
}

// Gibt es Prüfungen mit Status "error"?
function ciChecksHaveErrors(array $checks): bool
{
    foreach( $checks as $check ) {
        if( $check['status'] === 'error' ) {
            return true;
        }
    }
    return false;
}

// Datenbankverbindung aufbauen. $host darf einen Port enthalten (host:3307).
// $dbName = null: ohne Datenbank verbinden (z. B. um sie anzulegen)
function ciDbConnect(string $host, string $user, string $password, ?string $dbName): PDO
{
    $port = null;
    if( preg_match('/^(.+):(\d{1,5})$/', $host, $m) && !str_contains($m[1], ':') ) {
        $host = $m[1];
        $port = $m[2];
    }

    $dsn = 'mysql:host=' . $host . ( $port ? ';port=' . $port : '' ) . ( $dbName !== null ? ';dbname=' . $dbName : '' ) . ';charset=utf8mb4';

    return new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT            => 5,
    ]);
}

// Verständliche Meldung zu einem Verbindungsfehler (ohne interne Details)
function ciDbErrorMessage(PDOException $e): string
{
    $code = (int)( $e->errorInfo[1] ?? 0 );

    return match($code) {
        1044, 1045 => ciText('Zugriff verweigert: Benutzername oder Passwort stimmen nicht, oder der Benutzer hat keine Rechte für diese Datenbank.'),
        1049       => ciText('Die Datenbank existiert nicht. Legen Sie sie bei Ihrem Hoster an oder aktivieren Sie „Datenbank anlegen“.'),
        2002, 2005 => ciText('Der Datenbankserver ist nicht erreichbar. Host (und ggf. Port) prüfen.'),
        1007       => ciText('Die Datenbank existiert bereits.'),
        default    => ciText('Datenbankfehler (%s). Details stehen im PHP-Fehlerprotokoll.', $code ?: $e->getCode()),
    };
}

// Prüft Version und Zeichensatz des Datenbankservers. Rückgabe: Fehlermeldung oder null
function ciDbVersionError(PDO $pdo): ?string
{
    $version = (string)$pdo->query('SELECT VERSION()')->fetchColumn();

    if( stripos($version, 'mariadb') !== false ) {
        $number = preg_replace('/^(\d+\.\d+\.\d+).*$/', '$1', $version);
        return version_compare($number, CI_MARIADB_MIN, '>=') ? null : ciText('%1$s %2$s ist zu alt (mindestens %3$s).', 'MariaDB', $number, CI_MARIADB_MIN);
    }

    $number = preg_replace('/^(\d+\.\d+\.\d+).*$/', '$1', $version);
    return version_compare($number, CI_MYSQL_MIN, '>=') ? null : ciText('%1$s %2$s ist zu alt (mindestens %3$s).', 'MySQL', $number, CI_MYSQL_MIN);
}

// SQL-Datei in einzelne Anweisungen zerlegen und Präfix einsetzen.
// Konvention der Dateien: Kommentare nur als ganze Zeilen mit --, jede Anweisung endet mit ; am Zeilenende.
function ciSqlStatements(string $file, string $prefix): array
{
    $sql = file_get_contents($file);
    if( $sql === false ) {
        throw new RuntimeException('SQL-Datei nicht lesbar: ' . basename($file));
    }

    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $sql = str_replace('{PREFIX}', $prefix, $sql);

    $statements = [];
    foreach( preg_split('/;\s*(?:\r?\n|$)/', $sql) as $statement ) {
        if( trim($statement) !== '' ) {
            $statements[] = trim($statement);
        }
    }

    return $statements;
}

// Namen aller Tabellen, die schema.sql anlegt (mit Präfix)
function ciSchemaTables(string $prefix): array
{
    $tables = [];
    foreach( ciSqlStatements(ciRoot() . 'install/sql/schema.sql', $prefix) as $statement ) {
        if( preg_match('/^CREATE TABLE `([^`]+)`/', $statement, $m) ) {
            $tables[] = $m[1];
        }
    }
    return $tables;
}

// Welche Tabellen des CMS gibt es in der Datenbank schon?
function ciExistingTables(PDO $pdo, string $prefix): array
{
    $existing = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    return array_values(array_intersect(ciSchemaTables($prefix), $existing));
}

// Höchste Migrationsnummer (= Schema-Version einer Neuinstallation)
function ciSchemaVersion(): int
{
    $version = 0;
    foreach( glob(ciRoot() . 'admin/migrations/*.sql') ?: [] as $file ) {
        if( preg_match('/^(\d+)_/', basename($file), $m) ) {
            $version = max($version, (int)$m[1]);
        }
    }
    return $version;
}

// Passwort-Regeln (wie admin/function/function.cbPasswordRules.php, aber ohne Sprachdatei)
function ciPasswordError(string $password, string $repeat): ?string
{
    if( $password !== $repeat ) {
        return ciText('Die Passwörter stimmen nicht überein.');
    }
    if( mb_strlen($password, 'UTF-8') < 8 ) {
        return ciText('Das Passwort muss mindestens 8 Zeichen lang sein.');
    }
    if( !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[^a-zA-Z0-9]/', $password) ) {
        return ciText('Das Passwort braucht Groß- und Kleinbuchstaben, eine Zahl und ein Sonderzeichen.');
    }

    include_once ciRoot() . 'admin/function/function.cbPasswordStrength.php';
    if( cbPasswordStrength($password) < 75 ) {
        return ciText('Das Passwort ist zu leicht zu erraten. Bitte länger oder abwechslungsreicher wählen.');
    }

    return null;
}

// config.php aus der Vorlage erzeugen: '{{NAME}}' wird durch den Wert als PHP-Literal ersetzt
function ciRenderConfig(array $values): string
{
    $template = file_get_contents(ciRoot() . 'admin/include/config.sample.php');
    if( $template === false ) {
        throw new RuntimeException('Vorlage admin/include/config.sample.php nicht lesbar.');
    }

    $template = preg_replace_callback("/'\\{\\{([A-Z0-9_]+)\\}\\}'/", function($m) use ($values) {
        if( !array_key_exists($m[1], $values) ) {
            throw new RuntimeException('Kein Wert für Platzhalter ' . $m[1]);
        }
        return var_export($values[$m[1]], true);
    }, $template);

    if( str_contains($template, '{{') ) {
        throw new RuntimeException('Nicht alle Platzhalter der Vorlage wurden ersetzt.');
    }

    // Hinweis auf die Erzeugung statt des Vorlagen-Kommentars
    return preg_replace(
        '#^<\?php\R\R// Vorlage für die Konfiguration des CMS\R(//.*\R)*#',
        "<?php\r\n\r\n// Konfiguration des CMS – erzeugt vom Installer am " . date('Y-m-d H:i') . "\r\n// Alle Pfade und URLs enden mit /.\r\n",
        $template,
        1
    );
}

// Werte für config.php aus den Eingaben der Installer-Schritte zusammenstellen
function ciConfigValues(array $state): array
{
    $db  = $state['db'];
    $set = $state['settings'];
    $url = $set['frontendUrl'];
    $dir = $set['frontendPath'];

    // Zufällige Werte (pro Installation verschieden)
    $random = fn(int $bytes) => bin2hex(random_bytes($bytes));

    return [
        'DB_NAME'            => $db['name'],
        'DB_USER'            => $db['user'],
        'DB_PASSWORD'        => $db['password'],
        'DB_HOST'            => $db['host'],
        'TABLE_PREFIX'       => $db['prefix'],
        'DEFAULT_LANG'       => $set['language'],
        'BACKEND_PATH'       => $dir . 'admin/',
        'BACKEND_URL'        => $url . 'admin/',
        'FRONTEND_PATH'      => $dir,
        'FRONTEND_URL'       => $url,
        'CACHE_PATH'         => $dir . 'cache/',
        'MEDIA_PATH'         => $dir . 'media/',
        'MEDIA_URL'          => $url . 'media/',
        'PLUGIN_PATH'        => $dir . 'plugin/',
        'RULE_PATH'          => $dir . 'rules/',
        'TEMPLATE_PATH'      => $dir . 'templates/',
        'SSL_PATH'           => $set['sslPath'],
        'API_AUD'            => $random(12),
        'API_ISS'            => $random(12),
        'MAIL_HOST'          => $set['mailHost'],
        'MAIL_PORT'          => (int)$set['mailPort'],
        'MAIL_SECURE'        => $set['mailSecure'],
        'MAIL_USER'          => $set['mailUser'],
        'MAIL_PASSWORD'      => $set['mailPassword'],
        'MAIL_FROM'          => $set['mailFrom'],
        'MAIL_FROM_NAME'     => $set['mailFromName'],
        'TIMEZONE'           => $set['timezone'],
        'SALT'               => $random(32),
        'SALT2'              => $random(32),
        'MEDIA_SALT'         => $random(32),
        'GOOGLEMAPS_API_KEY' => $set['mapsKey'],
    ];
}

// Installation ausführen: Tabellen, Startdaten, Superadmin, Mandant, config.php.
// Rückgabe: ['error' => ?string, 'configWritten' => bool, 'config' => string]
function ciInstall(array $state): array
{
    $db      = $state['db'];
    $account = $state['account'];
    $prefix  = $db['prefix'];
    $root    = ciRoot();
    $created = false;

    try {
        // Konfiguration vorab erzeugen: Fehler in der Vorlage sollen auffallen, bevor die DB verändert wird
        $config = ciRenderConfig(ciConfigValues($state));

        // Datenbank ggf. anlegen
        if( !empty($db['create']) ) {
            $server = ciDbConnect($db['host'], $db['user'], $db['password'], null);
            $server->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '``', $db['name']) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
            $server = null;
        }

        $pdo = ciDbConnect($db['host'], $db['user'], $db['password'], $db['name']);

        // Erneut prüfen: Seit dem Datenbank-Schritt könnten Tabellen angelegt worden sein
        if( !empty(ciExistingTables($pdo, $prefix)) ) {
            return ['error' => ciText('In der Datenbank gibt es bereits Tabellen mit dem Präfix „%s“. Es wurde nichts verändert.', $prefix), 'configWritten' => false, 'config' => ''];
        }

        // Tabellen anlegen (Reihenfolge egal, Fremdschlüssel werden erst danach geprüft)
        $created = true;
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach( ciSqlStatements($root . 'install/sql/schema.sql', $prefix) as $statement ) {
            $pdo->exec($statement);
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

        // Startdaten, Mandant und Superadmin in einer Transaktion
        $pdo->beginTransaction();

        foreach( ciSqlStatements($root . 'install/sql/seed.sql', $prefix) as $statement ) {
            $pdo->exec($statement);
        }

        // Erster Mandant
        $stmt = $pdo->prepare("INSERT INTO `{$prefix}client` SET `name` = :name, `domain` = :domain, `status` = 'active', `valid` = 'permanent', `version` = 1, `created` = NOW()");
        $stmt->execute([':name' => $account['clientName'], ':domain' => ( $account['clientDomain'] !== '' ? $account['clientDomain'] : null )]);
        $clientId = (int)$pdo->lastInsertId();

        // Sprache des Superadmins = Standard-Sprache
        $stmt = $pdo->prepare("SELECT `id` FROM `{$prefix}languages` WHERE `htmlLang` = :lang LIMIT 1");
        $stmt->execute([':lang' => $state['settings']['language']]);
        $languageId = $stmt->fetchColumn() ?: null;

        // Superadmin
        $stmt = $pdo->prepare("INSERT INTO `{$prefix}user` SET `email` = :email, `verified` = 1, `password` = :password, `passwordLastUpdate` = NOW(),
            `firstname` = :firstname, `lastname` = :lastname, `language` = :language, `dateFormat` = 'd.m.Y', `timeFormat` = '24h',
            `lastClient` = :lastClient, `version` = 1");
        $stmt->execute([
            ':email'      => $account['email'],
            ':password'   => $account['passwordHash'],
            ':firstname'  => $account['firstname'],
            ':lastname'   => $account['lastname'],
            ':language'   => $languageId,
            ':lastClient' => $clientId,
        ]);
        $userId = (int)$pdo->lastInsertId();

        // Superadmin ohne Gruppe und Mandant (Zugriff auf alle Mandanten)
        $stmt = $pdo->prepare("INSERT INTO `{$prefix}user_group_client` SET `userId` = :userId, `groupId` = NULL, `clientId` = NULL,
            `type` = 'superadmin', `status` = 'active', `valid` = 'permanent', `created` = NOW()");
        $stmt->execute([':userId' => $userId]);
        $ugcId = (int)$pdo->lastInsertId();

        // Mandant wurde vom Superadmin angelegt
        $stmt = $pdo->prepare("UPDATE `{$prefix}client` SET `createdBy` = :ugcId WHERE `id` = :clientId");
        $stmt->execute([':ugcId' => $ugcId, ':clientId' => $clientId]);

        // Gruppe für Administratoren im Mandanten (Typ "admin" hat alle Rechte, daher keine Rolle nötig)
        $stmt = $pdo->prepare("INSERT INTO `{$prefix}group` SET `parentId` = NULL, `clientId` = :clientId, `depth` = 1, `roleId` = NULL,
            `name` = :name, `itemsPerPage` = 25, `sort` = 'name', `order` = 'asc', `visibility` = 'visible',
            `status` = 'active', `valid` = 'permanent', `trash` = 'disabled', `version` = 1, `created` = NOW(), `createdBy` = :ugcId");
        $stmt->execute([':clientId' => $clientId, ':name' => ciText('Administratoren'), ':ugcId' => $ugcId]);
        $groupId = (int)$pdo->lastInsertId();

        // Administrator des Mandanten (eigenes Konto: Struktur, Rollen, Workflows und APIs sind nur Admins vorbehalten)
        $stmt = $pdo->prepare("INSERT INTO `{$prefix}user` SET `email` = :email, `verified` = 1, `password` = :password, `passwordLastUpdate` = NOW(),
            `firstname` = :firstname, `lastname` = :lastname, `language` = :language, `dateFormat` = 'd.m.Y', `timeFormat` = '24h',
            `lastClient` = :lastClient, `version` = 1");
        $stmt->execute([
            ':email'      => $account['adminEmail'],
            ':password'   => $account['adminPasswordHash'],
            ':firstname'  => $account['adminFirstname'],
            ':lastname'   => $account['adminLastname'],
            ':language'   => $languageId,
            ':lastClient' => $clientId,
        ]);
        $adminUserId = (int)$pdo->lastInsertId();

        $stmt = $pdo->prepare("INSERT INTO `{$prefix}user_group_client` SET `userId` = :userId, `groupId` = :groupId, `clientId` = :clientId,
            `type` = 'admin', `status` = 'active', `valid` = 'permanent', `created` = NOW(), `createdBy` = :ugcId");
        $stmt->execute([':userId' => $adminUserId, ':groupId' => $groupId, ':clientId' => $clientId, ':ugcId' => $ugcId]);

        // Schema-Version: alle vorhandenen Migrationen sind im Schema bereits enthalten
        $stmt = $pdo->prepare("INSERT INTO `{$prefix}system` (`name`, `value`, `changed`) VALUES ('schemaVersion', :version, NOW())
            ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), `changed` = NOW()");
        $stmt->execute([':version' => (string)ciSchemaVersion()]);

        $pdo->commit();
    } catch (Throwable $e) {
        error_log('CUBE Installer: ' . $e->getMessage());

        if( isset($pdo) && $pdo->inTransaction() ) {
            $pdo->rollBack();
        }

        // Selbst angelegte Tabellen wieder entfernen, damit ein neuer Versuch möglich ist
        if( $created && isset($pdo) ) {
            try {
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
                foreach( ciSchemaTables($prefix) as $table ) {
                    $pdo->exec('DROP TABLE IF EXISTS `' . $table . '`');
                }
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            } catch (Throwable $cleanup) {
                error_log('CUBE Installer (Aufräumen): ' . $cleanup->getMessage());
            }
        }

        $message = ( $e instanceof PDOException ) ? ciDbErrorMessage($e) : ciText('Die Installation ist fehlgeschlagen. Details stehen im PHP-Fehlerprotokoll.');
        return ['error' => $message, 'configWritten' => false, 'config' => ''];
    }

    // config.php schreiben – Modus "x": niemals eine vorhandene Datei überschreiben
    $configWritten = false;
    $handle = @fopen(ciConfigFile(), 'x');
    if( $handle !== false ) {
        $configWritten = ( fwrite($handle, $config) === strlen($config) );
        fclose($handle);
        if( !$configWritten ) {
            @unlink(ciConfigFile());
        }
    }

    // Sperrdatei (zusätzlicher Schutz, falls config.php zum Herunterladen angeboten wird)
    @file_put_contents(ciLockFile(), 'Installiert am ' . date('Y-m-d H:i:s') . "\r\n");

    return ['error' => null, 'configWritten' => $configWritten, 'config' => $config];
}

/* Wählbare Standard-Sprachen (Code => Name); muss zu den Sprachen in sql/seed.sql passen */
function ciLanguages(): array
{
    return [
        'de-DE' => 'Deutsch',
        'en-GB' => 'English',
        'fr-FR' => 'Français',
    ];
}
