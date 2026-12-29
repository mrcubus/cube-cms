<?php

/* Verfügbare Export-Formate für Beiträge (Schlüssel = Wert in `content_container`.`export`)
   Die Spalte erlaubt auch 'csv'; das Format wird erst hier aufgenommen, wenn der Export umgesetzt ist. */

// Höchstzahl an Posts beim Export einer Liste (Übersicht/Suchergebnisse)
const CB_EXPORT_MAX_POSTS = 1000;

function cbExportFormats(): array
{
    return [
        'json' => 'JSON'
    ];
}

?>
