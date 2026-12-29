<?php

/* Vorschaubild einer PDF prüfen und als Quelle für Thumbnails bereitstellen */

// Das Vorschaubild wird im Browser mit pdf.js aus der ersten Seite erzeugt und mitgeschickt.
// Es ist daher nicht vertrauenswürdig: Nur JPEG/PNG in vernünftiger Größe wird angenommen und
// mit GD neu kodiert, damit keine fremden Daten in der Datei verbleiben.
//
// Rückgabe: Pfad zu einer temporären JPEG-Datei (Name = $filename) oder NULL.
// Der Aufrufer löscht die Datei samt Verzeichnis nach dem Erzeugen der Thumbnails.

function cbPdfPreviewSource(
    array $upload,      # Eintrag aus $_FILES (tmp_name, error, size)
    string $filename    # Dateiname ohne Endung (bereits bereinigt)
): ?string
{
    // GD wird zum Neu-Kodieren benötigt
    if( !extension_loaded('gd') ) {
        return null;
    }

    // Datei wurde korrekt hochgeladen und ist nicht zu groß (max. 10 MB)
    if( empty($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name']) || ( $upload['error'] ?? 1 ) !== UPLOAD_ERR_OK || ( $upload['size'] ?? 0 ) > 10485760 ) {
        return null;
    }

    // Nur JPEG oder PNG mit max. 2500 Pixel Kantenlänge
    $info = getimagesize($upload['tmp_name']);

    if( $info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true) || $info[0] < 1 || $info[1] < 1 || $info[0] > 2500 || $info[1] > 2500 ) {
        return null;
    }

    $source = ( $info[2] === IMAGETYPE_JPEG ? imagecreatefromjpeg($upload['tmp_name']) : imagecreatefrompng($upload['tmp_name']) );

    if( $source === false ) {
        return null;
    }

    // Neu zeichnen auf weißem Hintergrund (entfernt Metadaten und Transparenz)
    $image = imagecreatetruecolor($info[0], $info[1]);
    imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
    imagecopy($image, $source, 0, 0, 0, 0, $info[0], $info[1]);
    imagedestroy($source);

    // Temporäres Verzeichnis, damit der Dateiname dem Namen der PDF entspricht
    $tmpDir = rtrim(sys_get_temp_dir(), '/\\') .'/cbpdf_'. bin2hex(random_bytes(8));

    if( !mkdir($tmpDir, 0700) ) {
        imagedestroy($image);
        return null;
    }

    $path = $tmpDir .'/'. ( $filename !== '' ? $filename : 'datei' ) .'.jpg';

    $saved = imagejpeg($image, $path, 90);
    imagedestroy($image);

    if( !$saved ) {
        @rmdir($tmpDir);
        return null;
    }

    return $path;
}

?>
