<?php

namespace Cube\View;

/* Namen der JavaScript-Module mit ihrer Adresse, für <script type="importmap"> in htmlStart.php */

// Eine Seite darf nur eine Import-Map haben, und sie muss vor dem ersten Modul stehen.
// Die Versionsnummer an der Adresse sorgt dafür, dass der Browser nach einem Update keine alte Datei nimmt.
final class ImportMap
{
    public static function json(
        string $path,       # Ordner des Backends auf dem Server, mit / am Ende
        string $url,        # Adresse des Backends, mit / am Ende
        bool $hasEditor     # CKEditor wird auf dieser Seite gebraucht
    ): string
    {
        $imports = [];

        // Bausteine und Themen aus js/cb und js/page, z.B. "cb/map"
        foreach( ['cb', 'page'] as $folder ) {
            foreach( glob($path ."js/$folder/*.js") ?: [] as $file ) {
                $name = $folder .'/'. basename($file, '.js');
                $imports[$name] = "{$url}js/$name.js?v=". filemtime($file);
            }
        }

        $imports['pdfjs'] = $url .'js/pdfjs/pdf.min.mjs';

        if( $hasEditor ) {
            $imports['ckeditor5'] = $url .'js/ckeditor5/ckeditor5.js';
            $imports['ckeditor5/'] = $url .'js/ckeditor5/';
        }

        return json_encode(['imports' => (object)$imports], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    }
}
