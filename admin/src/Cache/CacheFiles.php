<?php

namespace Cube\Cache;

/* Dateien im Cache-Verzeichnis lesen, schreiben und löschen */

// Wann eine Datei abläuft, steht in ihrem Änderungsdatum.
final class CacheFiles
{
    public function __construct(
        private readonly string $root  # C_CACHE_PATH
    ) {}

    public function read(
        CacheKey $key
    ): ?CacheEntry
    {
        $file = $this->file($key);
        $expires = is_file($file) ? @filemtime($file) : false;

        if( $expires === false || $expires < time() ) {
            return null;
        }

        // Inzwischen kann ein anderer Aufruf die Datei gelöscht haben
        $data = @file_get_contents($file);

        return $data === false ? null : CacheEntry::decode($data, $expires);
    }

    public function exists(
        CacheKey $key
    ): bool
    {
        return is_file($this->file($key));
    }

    public function write(
        CacheKey $key,
        CacheEntry $entry,
        int $expires
    ): bool
    {
        $dir = $this->root . $key->path;
        $file = $this->file($key);
        $temp = $file .'.'. uniqid('', true) .'.tmp';

        if( !is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir) ) {
            error_log('CacheFiles: Verzeichnis nicht anlegbar: '. $dir);
            return false;
        }

        // Erst fertig schreiben, dann umbenennen: So sieht ein anderer Aufruf nie eine halbe oder noch nicht datierte Datei
        if( file_put_contents($temp, $entry->encode(), LOCK_EX) === false ) {
            error_log('CacheFiles: Schreiben fehlgeschlagen: '. $temp);
            return false;
        }

        touch($temp, $expires, time());

        if( !rename($temp, $file) ) {
            @unlink($temp);
            error_log('CacheFiles: Umbenennen fehlgeschlagen: '. $file);
            return false;
        }

        return true;
    }

    // Einzelne Datei samt den Verzeichnissen, die dadurch leer werden
    public function delete(
        int $clientId,
        string $path,     # Aus der Datenbank
        string $filename
    ): void
    {
        // Nur was CacheKey vergibt, nie etwas außerhalb des Mandanten
        if( !preg_match('#^'. $clientId .'/(?:noid|\d+)/[0-9a-f]{3}/[0-9a-f]{3}$#D', $path) || !preg_match('/^[0-9a-f]{26}\.cache$/D', $filename) ) {
            return;
        }

        $dir = $this->root . $path;

        if( is_file("{$dir}/{$filename}") ) {
            @unlink("{$dir}/{$filename}");
        }

        // Drei Ebenen, der Ordner des Mandanten bleibt
        for( $level = 0; $level < 3 && is_dir($dir) && count(scandir($dir)) === 2; $level++ ) {
            @rmdir($dir);
            $dir = dirname($dir);
        }
    }

    public function deletePost(
        int $clientId,
        int $postId
    ): void
    {
        // Ohne gültige IDs zeigte der Pfad auf mehr als einen Beitrag
        if( $clientId > 0 && $postId > 0 ) {
            $this->deleteDirectory("{$this->root}{$clientId}/{$postId}");
        }
    }

    public function deleteClient(
        int $clientId
    ): void
    {
        if( $clientId > 0 ) {
            $this->deleteDirectory($this->root . $clientId);
        }
    }

    private function deleteDirectory(
        string $path
    ): void
    {
        $root = realpath($this->root);
        $real = realpath($path);

        // Nur unterhalb des Cache-Verzeichnisses, nie das Verzeichnis selbst
        if( $root === false || $real === false || !is_dir($real) || !str_starts_with($real, $root . DIRECTORY_SEPARATOR) ) {
            return;
        }

        foreach( array_diff(scandir($real) ?: [], ['.', '..']) as $item )
        {
            $child = $real . DIRECTORY_SEPARATOR . $item;

            // Verknüpfungen nur entfernen, nicht verfolgen
            if( is_dir($child) && !is_link($child) ) {
                $this->deleteDirectory($child);
            } else {
                @unlink($child);
            }
        }

        @rmdir($real);
    }

    private function file(
        CacheKey $key
    ): string
    {
        return $this->root . $key->path .'/'. $key->filename;
    }
}
