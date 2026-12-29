<?php

/**
 * Dateiart und passendes Symbol zu einer Dateiendung ermitteln
 *
 * Rückgabe:
 *   'type' => Dateiart (image, audio, video, word, text, pdf, excel, presentation, archive, database, xml, unknown)
 *   'icon' => Dateiname des Symbols in img/icon/
 *
 * $isImage: true, wenn für die Datei Maße vorliegen (unabhängig von der Endung ein Bild)
 */

function cbFileTypeIcon(
    ?string $extension,    # Dateiendung (Groß-/Kleinschreibung egal)
    bool $isImage = false  # Datei hat Breite/Höhe
): array
{
    $extension = strtolower((string)$extension);

    // Bild
    if( $isImage || in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg', 'bmp', 'tif', 'tiff', 'heic', 'heif', 'ico'], true) ) {
        return ['type' => 'image', 'icon' => 'photo.svg'];
    }

    // Zuordnung Dateiart => [Symbol, Endungen]
    $map = [
        'audio'        => ['music.svg',             ['mp3', 'ogg', 'oga', 'opus', 'wav', 'mid', 'midi', 'aac', 'm4a', 'wma', 'flac', 'alac', 'aif', 'aiff', 'ac3', 'au']],
        'video'        => ['video.svg',             ['mp4', 'm4v', 'webm', 'ogv', 'avi', 'mkv', 'mov', 'wmv', 'flv', 'mpeg', 'mpg', '3gp', 'mts']],
        'word'         => ['file-word.svg',         ['doc', 'docx', 'docm', 'dot', 'dotx', 'odt', 'ott', 'pages']],
        'text'         => ['file-text.svg',         ['txt', 'md', 'rtf', 'log']],
        'pdf'          => ['file-type-pdf.svg',     ['pdf']],
        'excel'        => ['file-excel.svg',        ['xls', 'xlsx', 'xlsm', 'xlt', 'xltx', 'ods', 'ots', 'numbers', 'csv', 'tsv']],
        'presentation' => ['file-presentation.svg', ['ppt', 'pptx', 'pptm', 'pps', 'ppsx', 'pot', 'potx', 'odp', 'otp', 'key']],
        'archive'      => ['file-zip.svg',          ['zip', 'rar', '7z', 'tar', 'gz', 'tgz', 'bz2', 'xz', 'iso', 'cab']],
        'database'     => ['database.svg',          ['sql', 'sqlite', 'db']],
        // Neue Uploads sind gesperrt, ältere Einträge können noch vorhanden sein
        'xml'          => ['file-type-xml.svg',     ['xml', 'xsl', 'xslt', 'dtd', 'rss', 'atom']],
    ];

    foreach( $map as $type => [$icon, $extensions] )
    {
        if( in_array($extension, $extensions, true) ) {
            return ['type' => $type, 'icon' => $icon];
        }
    }

    // Sonstige/Unbekannt
    return ['type' => 'unknown', 'icon' => 'file-unknown.svg'];
}

?>
