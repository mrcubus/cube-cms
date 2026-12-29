<?php

/* SVG lesen und im Code anzeigen */

function cbRenderSvg(
    string $filePath
): string
{
    // 1. Prüfen, ob Datei existiert, lesbar ist und die Endung .svg hat
    if( !file_exists($filePath) || !is_readable($filePath) || strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) !== 'svg' ) {
        return '';
    }

    // 2. Optional: Inhaltlich absichern (MIME-Type Prüfung gegen gefälschte Endungen)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $filePath);

    // Manchmal liefern Server image/svg+xml oder text/xml für SVGs
    if( !in_array($mimeType, ['image/svg+xml', 'text/xml', 'image/svg'], true) ) {
        return '';
    }

    return file_get_contents($filePath);
}

?>