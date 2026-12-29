<?php

/* Maße einer Bilddatei */

// Wie getimagesize(), aber SVG gilt in jeder PHP-Version als "kein Bild": Ab PHP 8.5 erkennt getimagesize() auch SVG,
// Vorschaubilder lassen sich daraus aber nicht erzeugen.
function cbImageSize(
    string $path  # Vollständiger Pfad
): array|false
{
    $info = getimagesize($path);

    return ( $info['mime'] ?? null ) === 'image/svg+xml' ? false : $info;
}

?>
