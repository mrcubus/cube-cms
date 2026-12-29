<?php

/* Workflow speichern */

function cbThis(
    PDO $pdo,
    string $fieldname,
    array $container,
    array $data
)
{
    // Keine Daten übermittelt
    if( !is_array($data) ) {
        return false;
    }

    // Array des übergebenen Array
    $current = current($data);

    // Daten sind leer
    if( empty($current) ) {
        return false;
    }

    try {
        $sql = "SELECT `id` FROM `". C_TABLEPREFIX ."fields` WHERE `fieldname` = :fieldname AND `containerId` = :containerId LIMIT 1";
        // __pre($sql, 'select', '#01 - Feld-ID zu einem Feldnamen auslesen');

        // Prepared Statement
        $stmt = $pdo->prepare($sql);

        // Parameter binden (entweder via bindValue/bindParam oder direkt im execute-Array)
        $stmt->execute([
            ':fieldname' => $fieldname,
            ':containerId' => $container['id']
        ]);

        // Ergebnis abrufen
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        // Prüfen, ob eine ID gefunden wurde UND ob dieser Schlüssel im $current-Array existiert
        if( $result && isset( $current[$result['id']] ) ) {
            return $current[$result['id']];
        }

        // ID nicht gefunden oder Wert fehlt im Array
        return false;

    } catch (PDOException $e) {
        error_log('PDO-Fehler cbThis #01: ' . $e->getMessage());
        return false;
    }
}

?>