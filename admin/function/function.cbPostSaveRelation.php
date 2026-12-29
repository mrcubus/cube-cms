<?php

include_once(__DIR__ .'/function.cbTransaction.php');
include_once(__DIR__ .'/function.cbPostSaveField.php');

/* Verknüpfungen für cbPostSave() */

// Felder vom Typ Link und Relation, außer Absätzen (siehe function.cbPostSaveEmbed.php). Läuft innerhalb der Transaktion
// von cbPostSave().
//
// Die Verknüpfungen stehen in der Tabelle „relation“. In der Content-Tabelle gibt es zu jedem Feld nur eine leere Zeile.
// Eine Relation steht zusätzlich beim Ziel (Back-Relation), ein Link nicht.
//
//   cbPostSaveRelation()          Einstieg
//   cbPostSaveRelationNew()       Feld gibt es im Beitrag noch nicht
//   cbPostSaveRelationUpdate()    Verknüpfungen hinzufügen, entfernen und sortieren
//   cbPostSaveRelationOrphans()   Ziele, die nach dem Entfernen keine Back-Relation mehr haben
//   cbPostSaveIsBackRelation()    Braucht die Verknüpfung eine Back-Relation?
//
// $post:   ['clientId' => ..., 'containerId' => ..., 'postId' => ...]
// $field:  Einstellungen des Feldes
// $data:   [ID des Ziels => ...] in der gewünschten Reihenfolge, null = keine Verknüpfungen
// $delete: zu löschende Zeilen der Content-Tabelle: ['postId' => [IDs], 'fieldId' => ...]
function cbPostSaveRelation(
    PDO $pdo,             # DB-Verbindung
    array $post,          # Mandant, Container und Beitrag
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    ?array $data,         # Gewünschte Verknüpfungen
    bool $exists,         # Gibt es das Feld im Beitrag schon?
    array &$insert,       # Neue Zeilen der Content-Tabelle
    array &$delete,       # Zu löschende Zeilen der Content-Tabelle
    array &$relations     # Neue Zeilen der Relation-Tabelle
): void
{
    if( $exists )
    {
        try {
            cbPostSaveRelationUpdate($pdo, $post, $fieldId, $field, $data, $delete);
        } catch (PDOException $e) {
            throw new cbSaveException('PDO error cbPostSave #05: ' . $e->getMessage(), 0, $e);
        }
    }

    // Nur anlegen, wenn es Verknüpfungen gibt
    elseif( !is_null($data) )
    {
        try {
            cbPostSaveRelationNew($pdo, $post, $fieldId, $field, $data, $insert, $relations);
        } catch (PDOException $e) {
            throw new cbSaveException('PDO error cbPostSave #06: ' . $e->getMessage(), 0, $e);
        }
    }
}



function cbPostSaveRelationNew(
    PDO $pdo,             # DB-Verbindung
    array $post,          # Mandant, Container und Beitrag
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $data,          # Gewünschte Verknüpfungen
    array &$insert,       # Neue Zeilen der Content-Tabelle
    array &$relations     # Neue Zeilen der Relation-Tabelle
): void
{
    $insert[] = cbPostSaveFieldInsert($post, $fieldId, $field['fieldname'], $field['type']);

    $found = [];
    $targetFieldname = null;

    // Bei Relationen braucht auch das Ziel eine Zeile in der Content-Tabelle
    if( $field['type'] == 'relation' )
    {
        $placeholders = implode(", ", array_fill(0, count($data), "?"));

        // Ziele, die diese Zeile schon haben
        $sql = "SELECT `postId` FROM `". C_TABLEPREFIX ."content` WHERE `clientId` = ? AND `fieldId` = ? AND `postId` IN(". $placeholders .")";
        // __pre($sql, 'select', '#17 - Ziele, die das Feld der Back-Relation schon haben');

        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge( [$post['clientId'], $field['targetField']], array_keys($data) ));
        $found = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Name des Ziel-Feldes
        $sql = "SELECT `fieldname` FROM `". C_TABLEPREFIX ."fields` WHERE `clientId` = :clientId AND `id` = :fieldId LIMIT 1";
        // __pre($sql, 'select', '#19 - Name des Ziel-Feldes');

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':clientId' => $post['clientId'],
            ':fieldId' => $field['targetField']
        ]);
        $targetFieldname = $stmt->fetchColumn() ?: null;
    }

    $order = 0;
    foreach( array_keys($data) as $targetId )
    {
        $order++;

        $relations[] = [
            'fieldId' => $fieldId,
            'fieldname' => $field['fieldname'],
            'postId' => $post['postId'],
            'targetId' => $targetId,
            'order' => $order
        ];

        if( !cbPostSaveIsBackRelation($post, $fieldId, $field, $targetId) ) {
            continue;
        }

        $relations[] = [
            'fieldId' => $field['targetField'],
            'fieldname' => $field['targetFieldname'],
            'postId' => $targetId,
            'targetId' => $post['postId'],
            'order' => 1
        ];

        if( !in_array($targetId, $found) ) {
            $insert[] = cbPostSaveFieldInsert(['containerId' => json_decode($field['containers'])[0], 'postId' => $targetId] + $post, $field['targetField'], $targetFieldname, 'relation');
        }
    }
}



function cbPostSaveRelationUpdate(
    PDO $pdo,             # DB-Verbindung
    array $post,          # Mandant, Container und Beitrag
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    ?array $data,         # Gewünschte Verknüpfungen
    array &$delete        # Zu löschende Zeilen der Content-Tabelle
): void
{
    // Bisherige Verknüpfungen: [ID des Ziels => Position]
    $sql = "SELECT `targetId`, `order` FROM `". C_TABLEPREFIX ."relation` WHERE `postId` = :postId AND `fieldId` = :fieldId";
    // __pre($sql, 'select', '#08 - Bisherige Verknüpfungen');

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':postId' => $post['postId'],
        ':fieldId' => $fieldId
    ]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Gewünschte Position jedes Ziels, ab 1
    $position = is_null($data) ? [] : array_flip(array_keys($data));
    $position = array_map(fn($index) => $index + 1, $position);

    $current = [];
    $remove = [];
    $move = [];

    foreach( $rows as $row )
    {
        $current[$row['targetId']] = true;

        if( !isset($position[$row['targetId']]) ) {
            $remove[] = $row['targetId'];
        } elseif( $position[$row['targetId']] != $row['order'] ) {
            $move[] = $row['targetId'];
        }
    }

    // Alle Verknüpfungen entfernt: Das Feld hat keine Zeile in der Content-Tabelle mehr
    if( $rows && is_null($data) ) {
        $delete[] = ['postId' => [$post['postId']], 'fieldId' => $fieldId];
    }

    // Dasselbe bei Zielen, die keine andere Back-Relation haben
    if( !empty($remove) && $field['type'] == 'relation' )
    {
        $orphans = cbPostSaveRelationOrphans($pdo, $post, $field['targetField'], $remove);

        if( !empty($orphans) ) {
            $delete[] = ['postId' => $orphans, 'fieldId' => $field['targetField']];
        }
    }

    // Neue Verknüpfungen --------------------------------------------------------------------------
    $add = [];

    foreach( array_diff_key($position, $current) as $targetId => $order )
    {
        $add[] = [
            ':fieldId' => $fieldId,
            ':fieldname' => $field['fieldname'],
            ':postId' => $post['postId'],
            ':targetId' => $targetId,
            ':order' => $order
        ];

        if( !cbPostSaveIsBackRelation($post, $fieldId, $field, $targetId) ) {
            continue;
        }

        $add[] = [
            ':fieldId' => $field['targetField'],
            ':fieldname' => $field['targetFieldname'],
            ':postId' => $targetId,
            ':targetId' => $post['postId'],
            ':order' => 1
        ];

        // Feld für Back-Relation erstellen, wenn es das Feld noch nicht gibt
        $sql = "INSERT INTO `". C_TABLEPREFIX ."content` (`containerId`, `clientId`, `postId`, `fieldId`, `fieldname`, `type`) SELECT :containerId, :clientId, :postId, :fieldId, :fieldname, 'relation' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `". C_TABLEPREFIX ."content` WHERE `postId` = :postId2 AND `fieldId` = :fieldId2)";
        // __pre($sql, 'insert', '#13 - Feld für Ziel-Relation erstellen, wenn es das Feld noch nicht gibt');

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':containerId' => json_decode($field['containers'])[0],
            ':clientId' => $post['clientId'],
            ':postId' => $targetId,
            ':fieldId' => $field['targetField'],
            ':fieldname' => $field['targetFieldname'],
            ':postId2' => $targetId,
            ':fieldId2' => $field['targetField']
        ]);
    }

    if( !empty($add) )
    {
        $sql = "INSERT INTO `". C_TABLEPREFIX ."relation` (`fieldId`, `fieldname`, `postId`, `targetId`, `order`) VALUES (:fieldId, :fieldname, :postId, :targetId, :order)";
        // __pre($sql, 'insert', '#14 - Verknüpfungen hinzufügen');

        $stmt = $pdo->prepare($sql);
        foreach( $add as $params ) {
            $stmt->execute($params);
        }
    }

    // Verknüpfungen entfernen ---------------------------------------------------------------------
    if( !empty($remove) )
    {
        $sql = "DELETE FROM `". C_TABLEPREFIX ."relation` WHERE `fieldId` = :fieldId AND `postId` = :postId AND `targetId` = :targetId";
        // __pre($sql, 'delete', '#15 - Verknüpfungen entfernen');

        $stmt = $pdo->prepare($sql);
        foreach( $remove as $targetId )
        {
            $stmt->execute([':fieldId' => $fieldId, ':postId' => $post['postId'], ':targetId' => $targetId]);

            // Bei Relationen die Back-Relation mit löschen
            if( $field['type'] == 'relation' ) {
                $stmt->execute([':fieldId' => $field['targetField'], ':postId' => $targetId, ':targetId' => $post['postId']]);
            }
        }
    }

    // Verknüpfungen neu sortieren -----------------------------------------------------------------
    if( !empty($move) && $field['mode'] == 'lookup' && !is_null($field['sortable']) )
    {
        $sql = "UPDATE `". C_TABLEPREFIX ."relation` SET `order` = :order WHERE `fieldId` = :fieldId AND `postId` = :postId AND `targetId` = :targetId";
        // __pre($sql, 'update', '#16 - Verknüpfungen neu sortieren');

        $stmt = $pdo->prepare($sql);
        foreach( $move as $targetId ) {
            $stmt->execute([':order' => $position[$targetId], ':fieldId' => $fieldId, ':postId' => $post['postId'], ':targetId' => $targetId]);
        }
    }
}



// Von $targetIds diejenigen, deren Feld $targetField nur mit diesem Beitrag verknüpft ist
function cbPostSaveRelationOrphans( PDO $pdo, array $post, int|string|null $targetField, array $targetIds ): array
{
    $placeholders = implode(', ', array_fill(0, count($targetIds), '?'));

    $sql = "SELECT c.`postId` FROM `". C_TABLEPREFIX ."content` AS c LEFT JOIN `". C_TABLEPREFIX ."relation` AS r ON r.`postId` = c.`postId` AND r.`fieldId` = c.`fieldId` AND r.`targetId` != ? WHERE c.`clientId` = ? AND c.`fieldId` = ? AND c.`postId` IN(". $placeholders .") AND r.`targetId` IS NULL";
    // __pre($sql, 'select', '#11 - Ziele ohne weitere Back-Relation');

    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge([$post['postId'], $post['clientId'], $targetField], $targetIds));

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Nur Relationen haben eine Back-Relation. Verknüpft sich ein Beitrag über dasselbe Feld mit sich selbst, wäre sie
// dieselbe Zeile noch einmal
function cbPostSaveIsBackRelation( array $post, int|string $fieldId, array $field, int|string $targetId ): bool
{
    return $field['type'] == 'relation' && !( $targetId == $post['postId'] && $field['targetField'] == $fieldId );
}

?>
