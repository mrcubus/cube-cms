<?php

namespace Cube\Client;

/* Dateien der Mandanten: Medien, Cache, Templates und Regeln liegen je in einem Ordner mit der ID */

final class ClientFiles
{
    public function __construct(
        private readonly array $roots  # Pfade, die je Mandant einen Ordner enthalten
    ) {}

    // Alle Dateien eines Mandanten löschen. Was sich nicht löschen lässt, steht im Protokoll.
    public function delete(
        int $clientId
    ): void
    {
        foreach( $this->roots as $root )
        {
            $base = realpath($root);

            // Nur Ordner direkt darunter, nie den Pfad selbst
            if( $base !== false && realpath($base . DIRECTORY_SEPARATOR . $clientId) === $base . DIRECTORY_SEPARATOR . $clientId ) {
                self::deleteDirectory($base . DIRECTORY_SEPARATOR . $clientId);
            }
        }
    }

    private static function deleteDirectory(
        string $path
    ): void
    {
        foreach( array_diff(scandir($path) ?: [], ['.', '..']) as $item )
        {
            $child = $path . DIRECTORY_SEPARATOR . $item;

            // Verknüpfungen (auch Junctions unter Windows) nur entfernen, nicht verfolgen
            if( is_link($child) || realpath($child) !== $child ) {
                $done = @unlink($child) || @rmdir($child);
            } elseif( is_dir($child) ) {
                self::deleteDirectory($child);
                $done = true;
            } else {
                $done = @unlink($child);
            }

            if( !$done ) {
                error_log('ClientFiles: Konnte nicht gelöscht werden: '. $child);
            }
        }

        if( !@rmdir($path) ) {
            error_log('ClientFiles: Verzeichnis konnte nicht gelöscht werden: '. $path);
        }
    }
}
