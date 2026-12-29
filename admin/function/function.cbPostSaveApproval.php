<?php

include_once(__DIR__ .'/function.cbPostSave.php');
include_once(__DIR__ .'/function.cbApprovalRequestCreate.php');

/* Beitrag speichern und bei Bedarf die Freigabe für den Statuswechsel anfragen */

// Beides gelingt gemeinsam oder gar nicht: Sonst wäre der Inhalt gespeichert, der gewünschte Status aber
// stillschweigend verloren.
//
// $statusApproval: Ergebnis von cbContentStatusApproval() (null = keine Freigabe nötig)
//
// Rückgabe: wie cbPostSave() (false = nichts gespeichert)
function cbPostSaveApproval(
    PDO $pdo,               # DB-Verbindung
    array $permission,      # Zugriffsrechte
    array $lang,            # Sprachdatei
    array $param,           # URL-Parameter
    array $content,         # POST-Array
    mixed $filesArray,      # FILES-Array
    array $structure,       # Struktur des Containers
    array $allFields,       # Alle Felder des Containers
    array $container,       # Einstellungen des Containers
    string $zone,           # Zone des Containers
    ?array $statusApproval  # Freigabe für den Statuswechsel
): int|string|false|null
{
    // Ohne Freigabe reicht das Speichern
    if( is_null($statusApproval) ) {
        return cbPostSave($pdo, $permission, $lang, $param, $content, $filesArray, $structure, $allFields, $container, $zone);
    }

    try {
        return cbTransaction($pdo, function() use ( $pdo, $permission, $lang, $param, $filesArray, $structure, $allFields, $container, $zone, $statusApproval ): int|string|null
        {
            // Inhalt mit dem bisherigen Status speichern
            $postId = cbPostSave($pdo, $permission, $lang, $param, $statusApproval['content'], $filesArray, $structure, $allFields, $container, $zone);

            if( $postId === false ) {
                throw new cbSaveException('Beitrag wurde nicht gespeichert');
            }

            if( !is_null($postId) && cbApprovalRequestCreate($pdo, $permission, (int)$postId, null, $statusApproval['processId'], $statusApproval['transition'], $statusApproval['from'], $statusApproval['to']) === false ) {
                throw new cbSaveException('Freigabe-Anfrage konnte nicht angelegt werden');
            }

            return $postId;
        });

    } catch (cbSaveException | PDOException $e) {
        error_log('cbPostSaveApproval: '. $e->getMessage());
        return false;
    }
}

?>