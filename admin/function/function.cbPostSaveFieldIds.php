<?php

include_once(__DIR__ .'/function.cbContentContainerFieldIds.php');
include_once(__DIR__ .'/function.cbTransaction.php');

/* Welche Felder speichert cbPostSave()? */

// Gespeichert werden
// - alle bearbeitbaren Felder der Struktur, die nicht nur lesbar sind
// - ausgeblendete und nur lesbare Felder mit einer Regel, wenn sie bei dieser Änderung lief. Dann enthält $input das Feld
//   (cbValidatePostRules). Sonst ginge der gespeicherte Wert verloren.
//
// Rückgabe: IDs der Felder
function cbPostSaveFieldIds(
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    array $container,   # Einstellungen des Containers
    array $structure,   # Struktur des Containers
    array $allFields,   # Alle Felder des Containers
    array $input        # Geprüfte Inhalte: [Feld-ID => ['content' => ...]]
): array
{
    $fieldIds = array_values(array_filter(
        cbContentContainerFieldIds($structure),
        fn($fieldId) => isset($allFields['edit'][$fieldId]) && is_null($allFields['edit'][$fieldId]['readonly'])
    ));

    // Felder mit aktiven Regeln
    $sql = "SELECT ccr.`fieldId` FROM `". C_TABLEPREFIX ."content_container_rules` AS ccr INNER JOIN `". C_TABLEPREFIX ."rule` AS r ON r.`id` = ccr.`ruleId` WHERE ccr.`clientId` = :clientId AND ccr.`containerId` = :containerId AND ccr.`status` = 'active' AND r.`deleted` IS NULL AND r.`status` = 'active' ORDER BY ccr.`order` + 0, ccr.`id`";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':clientId' => $permission['clientId'],
            ':containerId' => $container['id']
        ]);
        $ruleIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

    } catch (PDOException $e) {
        throw new cbSaveException('PDO error cbPostSave #01: ' . $e->getMessage(), 0, $e);
    }

    foreach( $ruleIds as $fieldId ) {
        if( isset($allFields['all'][$fieldId], $input[$fieldId]) && !in_array($fieldId, $fieldIds) ) {
            $fieldIds[] = $fieldId;
        }
    }

    return $fieldIds;
}

?>
