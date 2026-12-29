<?php

namespace Cube\Template;

use RuntimeException;

/* Dateien mit dem Code der Templates eines Mandanten: <Mandant>/<ID>_<random>.cube */

// Abfragen haben keine Datei.
final class TemplateFiles
{
    private readonly string $directory;

    public function __construct(
        private readonly string $root,  # C_TEMPLATE_PATH
        int $clientId
    )
    {
        $this->directory = rtrim($root, '/\\') .'/'. $clientId;
    }

    // Code des Templates, null = die Datei fehlt
    public function read(
        int $id,
        string $random
    ): ?string
    {
        $path = $this->path($id, $random);
        $code = is_file($path) ? file_get_contents($path) : false;

        return $code === false ? null : $code;
    }

    // Ohne das Verzeichnis aller Mandanten lassen sich keine Templates speichern
    public function usable(): bool
    {
        return is_dir($this->root) && is_writable($this->root);
    }

    // Erst daneben schreiben, dann austauschen: Das Frontend sieht nie eine halbe Datei
    public function write(
        int $id,
        string $random,
        string $code
    ): void
    {
        $path = $this->path($id, $random);
        $new = $path .'.neu';

        if( !is_dir($this->directory) ) {
            @mkdir($this->directory);
        }

        if( @file_put_contents($new, $code) !== strlen($code) || !@rename($new, $path) ) {
            @unlink($new);
            throw new RuntimeException("Template-Datei konnte nicht geschrieben werden: {$path}");
        }

        // OPcache prüft Dateien nur alle paar Sekunden oder gar nicht. Die Website führte sonst noch den alten Code aus und legte
        // ihn womöglich in den Cache.
        if( function_exists('opcache_invalidate') ) {
            @opcache_invalidate($path, true);
        }
    }

    // Dateien gelöschter Templates entfernen, danach auch das leere Verzeichnis
    public function delete(
        array $files  # [ID => random]
    ): void
    {
        foreach( $files as $id => $random )
        {
            $path = $this->path($id, $random);

            if( is_file($path) && !@unlink($path) ) {
                error_log("TemplateFiles: Konnte nicht gelöscht werden: {$path}");
            }
        }

        if( $files && is_dir($this->directory) && !array_diff(scandir($this->directory) ?: ['?'], ['.', '..']) ) {
            @rmdir($this->directory);
        }
    }

    private function path(
        int $id,
        string $random
    ): string
    {
        return "{$this->directory}/{$id}_{$random}.cube";
    }
}
