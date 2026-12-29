<?php

namespace Cube\Cache;

use Closure;
use PDOException;

/* Cache der Website: Ausgabe suchen, aufzeichnen, speichern und ausgeben */

// Ablauf: find(), bei einem Treffer send(). Sonst start(), Template ausgeben, end(), save() und output().
// Aufzeichnungen lassen sich verschachteln: Eine Seite kann Teile mit eigenem Cache enthalten.
final class OutputCache
{
    // Spalte "type" in der Tabelle "cache"
    public const PAGE = 1;
    public const TEMPLATE = 2;  # cbTemplate()
    public const DATA = 3;      # cbData()

    private array $open = [];   # Laufende Aufzeichnungen: Kopfzeilen und Status bei ihrem Start
    private array $calls = [];  # Zufallswert => Aufruf, siehe dynamic()

    public function __construct(
        private readonly CacheFiles $files,
        private readonly CacheRepository $entries,
        private readonly bool $enabled,   # false = Vorschau, dann wird weder gelesen noch gespeichert
        private readonly int $maxVariants,
        private readonly Closure $call    # Führt einen Aufruf aus dynamic() aus
    ) {}

    public function find(
        array $param,
        ?int $postId
    ): ?CacheEntry
    {
        $key = $this->key($param, $postId);

        return $key === null ? null : $this->files->read($key);
    }

    public function isRecording(): bool
    {
        return (bool)$this->open;
    }

    public function start(): void
    {
        $this->open[] = ['headers' => headers_list(), 'status' => http_response_code()];
        ob_start();
    }

    public function end(
        mixed $tempvar = null  # Inhalt von $tempvar, nur bei Teilen einer Seite
    ): CacheEntry
    {
        $start = array_pop($this->open);
        $code = (string)ob_get_clean();
        $headers = $this->newHeaders($start['headers'], headers_list());

        // Eine Weiterleitung oder ein Fehler gilt nur für diesen Aufruf, ein Cookie nur für diesen Besucher
        $storable = http_response_code() === $start['status'] && !preg_grep('/^(Set-Cookie|Location):/i', $headers);

        $parts = $this->split($code);

        return new CacheEntry($parts, $headers, $tempvar, $storable && CacheEntry::isPlain([$parts, $tempvar]));
    }

    // Suche und Speichern brauchen dieselben Angaben ($param, $postId)
    public function save(
        CacheEntry $entry,
        array $param,
        ?int $postId,
        int $templateId,
        int $minutes,
        int $type
    ): void
    {
        $key = $entry->storable && $minutes > 0 ? $this->key($param, $postId) : null;

        if( $key === null || $this->isFull($key, $postId, $templateId) ) {
            return;
        }

        $expires = time() + $minutes * 60;

        if( $this->files->write($key, $entry, $expires) )
        {
            try {
                $this->entries->save($key, $postId, $templateId, $type, $expires, $_SERVER, cbBuildQuery($_GET));
            } catch( PDOException $e ) {
                error_log('PDO error OutputCache save: '. $e->getMessage());
            }
        }
    }

    // Gefundene Ausgabe samt ihren Kopfzeilen
    public function send(
        CacheEntry $entry
    ): void
    {
        $this->sendHeaders($entry);
        $this->output($entry);
    }

    public function sendHeaders(
        CacheEntry $entry
    ): void
    {
        $names = [];

        // Hat die Ausgabe schon begonnen, kann PHP keine Kopfzeilen mehr senden
        foreach( headers_sent() ? [] : $entry->headers as $line )
        {
            // Die erste Zeile eines Namens ersetzt die vorhandene, weitere kommen dazu
            $name = $this->headerName($line);
            header($line, !isset($names[$name]));
            $names[$name] = true;
        }
    }

    public function output(
        CacheEntry $entry
    ): void
    {
        foreach( $entry->parts as $part )
        {
            if( is_array($part) ) {
                $this->dynamic($part);
            } else {
                echo $part;
            }
        }
    }

    // Teil, der nie gecacht wird. Läuft eine Aufzeichnung, kommt statt des Ergebnisses ein Platzhalter in die Ausgabe, split()
    // macht daraus wieder den Aufruf. Der Platzhalter enthält einen Zufallswert, der nur jetzt gilt: Über Feldinhalte lässt
    // sich kein Aufruf einschleusen.
    public function dynamic(
        array $call
    ): void
    {
        if( !$this->open ) {
            ( $this->call )($call);
            return;
        }

        $token = bin2hex(random_bytes(16));
        $this->calls[$token] = $call;

        echo '<!--CUBECMS:dyn:'. $token .'-->';
    }

    // Aufgezeichnete Ausgabe an den Platzhaltern zerlegen
    private function split(
        string $code
    ): array
    {
        $split = preg_split('/<!--CUBECMS:dyn:([0-9a-f]{32})-->/', $code, -1, PREG_SPLIT_DELIM_CAPTURE);
        if( $split === false ) {
            return [$code];
        }

        $parts = [];
        foreach( $split as $i => $value )
        {
            // Ungerade Positionen sind Zufallswerte. Ein unbekannter stammt aus einem Inhalt und bleibt Text.
            if( $i % 2 === 1 ) {
                $parts[] = $this->calls[$value] ?? '<!--CUBECMS:dyn:'. $value .'-->';
            }
            elseif( $value !== '' ) {
                $parts[] = $value;
            }
        }

        return $parts;
    }

    // Kopfzeilen, die seit dem Start dazugekommen sind. Von einem Namen immer alle Zeilen, sonst fehlt beim Ersetzen eine.
    private function newHeaders(
        array $before,
        array $after
    ): array
    {
        $names = array_map($this->headerName(...), array_diff($after, $before));

        return array_values(array_filter($after, fn(string $line) => in_array($this->headerName($line), $names, true)));
    }

    private function headerName(
        string $line
    ): string
    {
        return strtolower(explode(':', $line, 2)[0]);
    }

    // Obergrenze für gleichzeitig gültige Dateien je Beitrag und Template, damit wechselnde Angaben in der Adresse nicht
    // den Speicher füllen. Vorhandene Dateien dürfen immer erneuert werden.
    private function isFull(
        CacheKey $key,
        ?int $postId,
        int $templateId
    ): bool
    {
        if( $this->files->exists($key) ) {
            return false;
        }

        try {
            return $this->entries->countVariants($postId, $templateId) >= $this->maxVariants;
        } catch( PDOException $e ) {
            error_log('PDO error OutputCache isFull: '. $e->getMessage());
            return false;
        }
    }

    private function key(
        array $param,
        ?int $postId
    ): ?CacheKey
    {
        return $this->enabled ? CacheKey::create($param, $postId, $_GET, $_SERVER) : null;
    }
}
