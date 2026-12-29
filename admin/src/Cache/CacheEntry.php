<?php

namespace Cube\Cache;

/* Aufgezeichnete Ausgabe: Text, Aufrufe für Teile, die nie gecacht werden, Kopfzeilen und $tempvar des Templates */

// Cachedateien werden nur gelesen und NIE als PHP ausgeführt (kein include, kein eval). Sie enthalten Feldinhalte:
// Ein "<?php" aus einem Textfeld würde sonst auf dem Server laufen.
final class CacheEntry
{
    // Kennung am Anfang jeder Datei. Ändert sich der Aufbau, muss sie sich auch ändern: Dateien mit einer anderen
    // Kennung gelten als nicht vorhanden und werden ersetzt.
    private const FORMAT = "CUBECACHE5\n";

    public function __construct(
        public readonly array $parts,           # Text oder Aufruf (Array, siehe OutputCache::dynamic())
        public readonly array $headers,         # Zeilen wie "Content-Type: application/xml"
        public readonly mixed $tempvar = null, # Inhalt von $tempvar nach der Ausgabe, spätere Templates brauchen ihn
        public readonly bool $storable = true,  # false = gilt nur für diesen Aufruf
        public readonly int $expires = 0        # Zeitstempel, nur bei einer gelesenen Datei
    ) {}

    // Rückgabe: null = beschädigt oder altes Format
    public static function decode(
        string $data,
        int $expires
    ): ?self
    {
        if( !str_starts_with($data, self::FORMAT) ) {
            return null;
        }

        $content = @unserialize(substr($data, strlen(self::FORMAT)), ['allowed_classes' => false]);

        if( !is_array($content) || !is_array($content['parts'] ?? null) || !is_array($content['headers'] ?? null) ) {
            error_log('CacheEntry: Cachedatei beschädigt');
            return null;
        }

        return new self($content['parts'], $content['headers'], $content['tempvar'] ?? null, true, $expires);
    }

    public function encode(): string
    {
        return self::FORMAT . serialize(['parts' => $this->parts, 'headers' => $this->headers, 'tempvar' => $this->tempvar]);
    }

    // Nur Text, Zahlen und Arrays überstehen das Speichern
    public static function isPlain(
        array $values
    ): bool
    {
        $plain = true;
        array_walk_recursive($values, function(mixed $value) use ( &$plain ): void {
            $plain = $plain && ( $value === null || is_scalar($value) );
        });

        return $plain;
    }

    // Enthält sie Teile, die bei jedem Aufruf neu entstehen?
    public function hasDynamic(): bool
    {
        return (bool)array_filter($this->parts, 'is_array');
    }
}
