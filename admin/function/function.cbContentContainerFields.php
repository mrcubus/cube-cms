<?php

use Cube\Field\FieldLabel;

/* Alle Felder eines Containers auslesen */

function cbContentContainerFields(
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    int $containerId    # Container-ID
)
{
    $cachedrop = null;

    // Cachedrop-Einstellung eines Containers auslesen
    $sql = "SELECT `cachedrop`, `type` FROM `" . C_TABLEPREFIX . "content_container` WHERE `id` = :containerId AND `clientId` = :clientId LIMIT 1";
    // __pre($sql, 'select', '#01 - Cachedrop-Einstellung eines Containers auslesen');

    $cachedrop = null;
    $containerType = null;
    $failed = [];

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':containerId' => $containerId,
            ':clientId' => $permission['clientId']
        ]);

        // Ergebnis abrufen
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        // Daten zuweisen, wenn eine Zeile gefunden wurde
        if( $result ) {
            $cachedrop = $result['cachedrop'];
            $containerType = $result['type'];
        }

    } catch (PDOException $e) {
        error_log('PDO error cbContentContainerFields #01: ' . $e->getMessage());
        $failed = ['failed' => true];
    }

    // Felder eines Containers auslesen
    $sql = "SELECT f.*, f2.`fieldname` as `targetFieldname` FROM `" . C_TABLEPREFIX . "fields` AS f LEFT JOIN `" . C_TABLEPREFIX . "fields` AS f2 ON f2.`id` = f.`targetField` AND f2.`clientId` = :clientId1 WHERE f.`clientId` = :clientId2 AND f.`containerId` = :containerId";
    // __pre($sql, 'select', '#02 - Felder eines Containers auslesen');

    $allFields = [];
    $viewFields = [];
    $editFields = [];

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':clientId1' => $permission['clientId'],
            ':clientId2' => $permission['clientId'],
            ':containerId' => $containerId
        ]);

        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Ergebnisse abrufen und verarbeiten
        foreach( $result as $row )
        {
            // Grundsätzlich die Daten entfernen, die nur interne Zwecke haben
            unset($row['clientId']);
            unset($row['containerId']);
            unset($row['changed']);
            unset($row['changedBy']);
            unset($row['created']);
            unset($row['createdBy']);

            // Feste Felder heißen in jeder Sprache anders
            $row['label'] = FieldLabel::of($row['fieldname'], $row['label']);

            // Daten in Array aller Felder speichern
            $allFields[$row['id']] = $row;

            // Prüfen, ob es sich um reservierte Systemfelder handelt
            if( in_array($row['fieldname'], ['cachedrop', 'changed', 'changedBy', 'created', 'createdBy', 'id', 'offlinedate', 'onlinedate', 'parent', 'template', 'title', 'url', 'workflow']) || ($containerType == 'media' && in_array($row['fieldname'], ['file', 'preview'])) ) {
                $allFields[$row['id']]['reserved'] = true;
            } else {
                $allFields[$row['id']]['reserved'] = false;
            }

            // Daten entfernen, die nicht benötigt werden
            unset($allFields[$row['id']]['view']);
            unset($allFields[$row['id']]['edit']);

            if( !is_null($row['view']) )
            {
                // Daten in Array aller sichtbaren Felder speichern
                $viewFields[$row['id']] = $row;
                $viewFields[$row['id']]['reserved'] = $allFields[$row['id']]['reserved'];

                // Daten entfernen, die nicht benötigt werden
                unset($viewFields[$row['id']]['view']);
                unset($viewFields[$row['id']]['edit']);
            }

            if( !is_null($row['edit']) || $row['type'] == 'index' )
            {
                // Daten in Array aller bearbeitbaren Felder speichern
                $editFields[$row['id']] = $row;
                $editFields[$row['id']]['reserved'] = $allFields[$row['id']]['reserved'];

                // Daten entfernen, die nicht benötigt werden
                unset($editFields[$row['id']]['view']);
                unset($editFields[$row['id']]['edit']);
            }

            // Cachedrop nur anzeigen, wenn der Wert gesetzt werden kann
            if( $row['fieldname'] == 'cachedrop' )
            {
                unset($viewFields[$row['id']]);

                if( $cachedrop != 'optional' ) {
                    unset($editFields[$row['id']]);
                }
            }
        }
        // __pre($allFields, 'update', '#03 - Alle Felder des Containers (egal ob sichtbar oder unsichtbar)');
        // __pre($viewFields, 'red', '#04 - Alle sichtbaren Felder des Containers');
        // __pre($editFields, 'data', '#05 - Alle beschreibbaren Felder des Containers');

    } catch (PDOException $e) {
        error_log('PDO error cbContentContainerFields #02: ' . $e->getMessage());
        $failed = ['failed' => true];
    }

    // „failed“ gibt es nur nach einem Datenbankfehler, siehe cbContentContainerEmbed()
    return [
        'all' => $allFields,
        'view' => $viewFields,
        'edit' => $editFields
    ] + $failed;
}

?>