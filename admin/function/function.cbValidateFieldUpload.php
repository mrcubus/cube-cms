<?php

/* Inhalt vor dem Speichern validieren: Upload */

// Aufruf und Aufbau von $context und Rückgabe: siehe cbValidateField(). Geprüft wird in Cube\Post\UploadValidator.
function cbValidateFieldUpload(
    array $context,  # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    array $field,    # Einstellungen des Feldes
    mixed $value     # Wert(e)
): array
{
    // Eine Liste von Dateien schickt das Formular nie
    $files = is_string($context['files']['tmp_name'] ?? null) ? $context['files'] : [];
    $upload = null;

    if( is_uploaded_file($files['tmp_name'] ?? '') ) {
        // Mit dem Vorschaubild einer PDF, das prüft erst Cube\Post\PostFile
        $upload = array_intersect_key($files, array_flip(['name', 'full_path', 'type', 'tmp_name', 'error', 'size', 'pdfPreview']));
    }

    return ( new Cube\Post\UploadValidator($context, $field, cbValidateFieldUploadCurrent($context, $field)) )->validate($value, $upload, $files['error'] ?? UPLOAD_ERR_NO_FILE);
}



/* Bisherige Datei des Feldes, null = keine */

function cbValidateFieldUploadCurrent(
    array $context,
    array $field
): ?string
{
    if( $context['param']['action'] != 'edit' ) {
        return null;
    }

    try {
        $stmt = $context['pdo']->prepare("SELECT `content` FROM `". C_TABLEPREFIX ."content` WHERE `clientId` = :clientId AND `containerId` = :containerId AND `postId` = :postId AND `fieldId` = :fieldId LIMIT 1");
        $stmt->execute([
            ':clientId' => $context['permission']['clientId'],
            ':containerId' => $context['container']['id'],
            ':postId' => $context['postId'],
            ':fieldId' => $field['id']
        ]);

        return $stmt->fetchColumn() ?: null;

    } catch (PDOException $e) {
        error_log('PDO error cbValidateFieldUploadCurrent: ' . $e->getMessage());
        return null;
    }
}

?>