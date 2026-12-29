<?php

include_once C_BACKEND_PATH .'function/function.cbCreateThumbnail.php';

/* Vorschaubild beim Speichern eines Posts erzeugen */

// Ein Vorschaubild, das sich nicht erzeugen lässt (z. B. beschädigtes Bild), verhindert das Speichern nicht.
//
// Rückgabe: ['path', 'filesize', 'width', 'height'] oder null, wenn kein Bild entstanden ist.
function cbPostSaveThumbnail(
    PDO $pdo,                # DB-Verbindung
    array $permission,       # Zugriffsrechte
    int $fieldId,            # Feld-ID
    array $settings,         # Eigenschaften
    array $sourceFile,       # Ausgangsbild
    mixed $sourceDimensions, # Abmessungen des Ausgangsbilds
    int $postId,             # Post-ID
    mixed $sourceFocus,      # Fokuspunkt
    mixed $newPath           # Pfad neu erzeugen
): ?array
{
    try {
        $path = cbCreateThumbnail($pdo, $permission, $fieldId, $settings, $sourceFile, $sourceDimensions, $postId, $sourceFocus, $newPath);
    } catch (Throwable $e) {
        error_log('cbPostSaveThumbnail: Post '. $postId .', Feld '. $fieldId .': '. $e->getMessage());
        return null;
    }

    if( empty($path) || !is_file(C_MEDIA_PATH . $path) ) {
        error_log('cbPostSaveThumbnail: Post '. $postId .', Feld '. $fieldId .': kein Vorschaubild erzeugt');
        return null;
    }

    $info = getimagesize(C_MEDIA_PATH . $path);

    return [
        'path'     => $path,
        'filesize' => filesize(C_MEDIA_PATH . $path),
        'width'    => $info[0] ?? null,
        'height'   => $info[1] ?? null
    ];
}

?>
