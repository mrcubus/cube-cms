<?php

include_once(__DIR__ .'/function.cbTransaction.php');
include_once(__DIR__ .'/function.cbCleanString.php');
include_once(__DIR__ .'/function.cbThumbnailSize.php');
include_once(__DIR__ .'/function.cbThumbnailWatermark.php');
include_once(__DIR__ .'/function.cbThumbnailImage.php');

/* Thumbnail generieren */

// Maße und Ausschnitt berechnet cbThumbnailSize(), das Wasserzeichen platziert cbThumbnailWatermarkPlace(),
// das Bild schreibt cbThumbnailWrite() mit Imagick oder GD. Hier stehen Ablauf und Ablage.
//
// Rückgabe: Pfad des Thumbnails, relativ zu C_MEDIA_PATH
function cbCreateThumbnail(
    PDO $pdo,                 # DB-Verbindung
    array $permission,        # Zugriffsrechte
    int $fieldId,             # Feld-ID
    array $settings,          # Eigenschaften
    array $sourceFile,        # Ausgangsbild
    array $sourceDimensions,  # Abmessungen des Ausgangsbilds
    int $postId,              # Post-ID
    mixed $sourceFocus,       # Fokuspunkt
    $newPath                  # Pfad neu erzeugen
): string
{
    $watermark = cbThumbnailWatermark($pdo, $permission['clientId'], $fieldId);
    $size = cbThumbnailSize($settings, $sourceDimensions[0], $sourceDimensions[1], $sourceFocus);
    $fieldDirectory = $permission['clientId'] .'/'. $postId .'/'. $fieldId .'/';

    $basename = cbCleanString($sourceFile['filename']) .'.'. cbThumbnailExtension($settings['filetype'], $sourceFile['extension'] ?? '');

    // Das bisherige Thumbnail wird überschrieben. Heißt das neue anders, bekommt es ein eigenes Verzeichnis.
    $currentPath = cbThumbnailCurrentPath($settings['currentPath'] ?? null);
    $isReplaced = $currentPath !== null && basename($currentPath) === $basename;
    $directory = $isReplaced ? dirname($currentPath) : cbThumbnailDirectory($fieldDirectory, $fieldId);
    $path = $directory .'/'. $basename;

    if( !file_exists(C_MEDIA_PATH . $directory) ) {
        mkdir(C_MEDIA_PATH . $directory, 0777, true);
    }

    // Bisheriges Bild sichern, falls das Speichern scheitert
    cbFileBeforeWrite($path);

    if( $watermark !== null ) {
        $watermark = cbThumbnailWatermarkPlace($watermark, $size['width'], $size['height']);
    }

    try {
        cbThumbnailWrite($sourceFile['dirname'] .'/'. $sourceFile['basename'], $sourceDimensions[2], $size, $watermark, $settings, $path);
    } catch (Throwable $e) {
        cbMediaDeleteEmptyDirectories(C_MEDIA_PATH . $directory);
        throw $e;
    }

    // Erst wenn das neue da ist, das bisherige löschen (beim Speichern eines Posts erst nach dem Commit)
    if( !$isReplaced ) {
        cbFileDeleteLater($currentPath);
    }

    // Unter neuem Pfad ablegen
    if( !is_null($newPath) && file_exists(C_MEDIA_PATH . $path) ) {
        return cbThumbnailMove($path, cbThumbnailDirectory($fieldDirectory, $fieldId));
    }

    return $path;
}



// Pfad des bisherigen Thumbnails, null = Es gibt keines
function cbThumbnailCurrentPath(
    ?string $path  # Pfad laut Datenbank
): ?string
{
    if( empty($path) ) {
        return null;
    }

    // Die Datei fehlt: leere Verzeichnisse entfernen
    if( !file_exists(C_MEDIA_PATH . $path) ) {
        cbMediaDeleteEmptyDirectories(dirname(C_MEDIA_PATH . $path));
        return null;
    }

    return $path;
}



// Neues Verzeichnis. Der zufällige Name verhindert, dass sich Adressen von Dateien erraten lassen.
function cbThumbnailDirectory(
    string $fieldDirectory,  # Verzeichnis des Felds mit / am Ende
    int $fieldId             # Feld-ID
): string
{
    return $fieldDirectory . substr(sha1($fieldId . C_MEDIA_SALT . rand(1,1000) . microtime()), 0, 10);
}



// Dateiendung: gewünschtes Format, ohne Angabe das des Ausgangsbilds, sonst jpg
function cbThumbnailExtension(
    mixed $filetype,   # Einstellung des Felds, leer oder 0 = Format des Ausgangsbilds
    string $extension  # Endung des Ausgangsbilds
): string
{
    $extension = empty($filetype) ? $extension : $filetype;
    return in_array($extension, ['gif', 'jpg', 'png', 'webp'], true) ? $extension : 'jpg';
}



// Rückgabe: neuer Pfad
function cbThumbnailMove(
    string $path,      # Bisheriger Pfad
    string $directory  # Neues Verzeichnis
): string
{
    $newPath = $directory .'/'. basename($path);

    if( !is_dir(C_MEDIA_PATH . $directory) ) {
        mkdir(C_MEDIA_PATH . $directory, 0755, true);
    }

    cbFileBeforeWrite($newPath);
    rename(C_MEDIA_PATH . $path, C_MEDIA_PATH . $newPath);
    cbMediaDeleteEmptyDirectories(dirname(C_MEDIA_PATH . $path));

    return $newPath;
}

?>
