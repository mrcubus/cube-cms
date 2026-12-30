<?php

include_once(__DIR__ .'/function.cbContentContainerEmbed.php');
include_once(__DIR__ .'/function.cbTransaction.php');
include_once(__DIR__ .'/function.cbPostSaveField.php');
include_once(__DIR__ .'/function.cbPostSaveRelation.php');
include_once(__DIR__ .'/function.cbPostDelete.php');

/* Absätze für cbPostSave() */

// Absätze sind eigene Beiträge in einem anderen Container und mit dem Beitrag über ein Relation-Feld im Modus „embed“
// verknüpft. Jeder Absatz wird über cbPostSaveRun() gespeichert, also mit allen Feldern und eigenen Absätzen. Läuft
// innerhalb der Transaktion von cbPostSave().
//
//   cbPostSaveEmbed()           Einstieg
//   cbPostSaveEmbedPosts()      Absätze anlegen und ändern
//   cbPostSaveEmbedRemoved()    Aus dem Formular entfernte Absätze löschen
//   cbPostSaveEmbedRelations()  Verknüpfungen und Reihenfolge
//   cbPostSaveEmbedClear()      Beitrag ohne Absätze
//   cbPostSaveEmbedCurrent()    IDs der bisherigen Absätze
//   cbPostSaveEmbedHasRow()     Gibt es die Zeile des Feldes in der Content-Tabelle?
//
// Absätze werden nur gelöscht, wenn das Feld seine Aktionen vererbt („inherit“). Sonst wird nur die Verknüpfung entfernt.
//
// $post:   ['clientId' => ..., 'containerId' => ..., 'postId' => ...]
// $field:  Einstellungen des Feldes
// $data:   [ID des Absatzes oder „new-…“ => Felder] in der gewünschten Reihenfolge, null = keine Absätze
// $delete: zu löschende Zeilen der Content-Tabelle: ['postId' => [IDs], 'fieldId' => ...]
//
// Rückgabe: IDs der gespeicherten Absätze
function cbPostSaveEmbed(
    PDO $pdo,             # DB-Verbindung
    array $permission,    # Zugriffsrechte
    array $lang,          # Sprachdatei
    array $post,          # Mandant, Container und Beitrag
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    ?array $data,         # Gewünschte Absätze
    mixed $filesArray,    # FILES-Array
    bool $isNew,          # Wird der Beitrag gerade angelegt?
    array &$delete        # Zu löschende Zeilen der Content-Tabelle
): array
{
    // Container der Absätze
    $containerId = json_decode($field['containers'])[0];
    $embedIds = [];

    try {
        if( !is_null($data) )
        {
            $current = cbPostSaveEmbedCurrent($pdo, $post, $fieldId);
            $removed = array_values(array_filter($current, fn($id) => !array_key_exists($id, $data)));

            cbPostSaveEmbedRemoved($pdo, $permission, $post, $field, $containerId, $removed, $delete);
            $embedIds = cbPostSaveEmbedPosts($pdo, $permission, $lang, $containerId, $data, $filesArray);
        }

        if( !empty($embedIds) ) {
            cbPostSaveEmbedRelations($pdo, $post, $fieldId, $field, $embedIds, $current);
        } else {
            cbPostSaveEmbedClear($pdo, $permission, $post, $fieldId, $field, $containerId, $isNew, $delete);
        }

    } catch (PDOException $e) {
        throw new cbSaveException('PDO error cbPostSave #09: ' . $e->getMessage(), 0, $e);
    }

    return $embedIds;
}



function cbPostSaveEmbedPosts(
    PDO $pdo,                 # DB-Verbindung
    array $permission,        # Zugriffsrechte
    array $lang,              # Sprachdatei
    int|string $containerId,  # Container der Absätze
    array $data,              # Gewünschte Absätze
    mixed $filesArray         # FILES-Array
): array
{
    // Felder, Struktur und Einstellungen des Containers
    $embed = cbContentContainerEmbed($lang, $pdo, $permission, $containerId);

    $embedIds = [];

    foreach( $data as $id => $content )
    {
        $isNew = str_starts_with((string)$id, 'new-');
        $param = $isNew ? ['action' => 'new'] : ['action' => 'edit', 'id' => $id];

        $embedId = cbPostSaveRun(
            $pdo,                               # DB-Verbindung
            $permission,                        # Zugriffsrechte
            $lang,                              # Sprachdatei
            $param,                             # URL-Parameter
            [$id => $content],                  # POST-Array
            $filesArray,                        # FILES-Array
            $embed['structure']['edit'] ?? [],  # Struktur des Containers
            $embed['fields'],                   # Alle Felder des Containers
            $embed['container'],                # Einstellungen des Containers
            $embed['zone']                      # Zone des Containers
        );

        // Ohne speicherbare Felder gibt es keine ID: Ein vorhandener Absatz bleibt verknüpft
        if( is_null($embedId) && !$isNew ) {
            $embedId = $id;
        }

        if( !is_null($embedId) ) {
            $embedIds[] = $embedId;
        }
    }

    return $embedIds;
}



function cbPostSaveEmbedRemoved(
    PDO $pdo,                 # DB-Verbindung
    array $permission,        # Zugriffsrechte
    array $post,              # Mandant, Container und Beitrag
    array $field,             # Einstellungen des Feldes
    int|string $containerId,  # Container der Absätze
    array $removed,           # IDs der entfernten Absätze
    array &$delete            # Zu löschende Zeilen der Content-Tabelle
): void
{
    if( empty($removed) ) {
        return;
    }

    if( $field['inherit'] == 1 )
    {
        foreach( $removed as $embedId ) {
            cbPostDelete($pdo, $permission, $embedId, $containerId);
        }
    }

    // Absätze ohne andere Back-Relation brauchen die Zeile in der Content-Tabelle nicht mehr
    $orphans = cbPostSaveRelationOrphans($pdo, $post, $field['targetField'], $removed);

    if( !empty($orphans) ) {
        $delete[] = ['postId' => $orphans, 'fieldId' => $field['targetField']];
    }
}



function cbPostSaveEmbedRelations(
    PDO $pdo,             # DB-Verbindung
    array $post,          # Mandant, Container und Beitrag
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $embedIds,      # IDs der Absätze in der gewünschten Reihenfolge
    array $current        # IDs der bisherigen Absätze
): void
{
    // Vorhandene Verknüpfungen: [ID des Absatzes => ID der Verknüpfung]
    $placeholders = implode(", ", array_fill(0, count($embedIds), "?"));

    $sql = "SELECT `targetId`, `id` FROM `". C_TABLEPREFIX ."relation` WHERE `fieldId` = ? AND `targetId` IN(". $placeholders .")";
    // __pre($sql, 'select', '#38 - Vorhandene Verknüpfungen');

    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge([$fieldId], $embedIds));
    $existing = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $values = [];

    foreach( $embedIds as $index => $embedId )
    {
        if( isset($existing[$embedId]) )
        {
            $sql = "UPDATE `". C_TABLEPREFIX ."relation` SET `order` = :order WHERE `id` = :relationId";
            // __pre($sql, 'update', '#40 - Reihenfolge ändern');

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':order' => $index + 1,
                ':relationId' => $existing[$embedId]
            ]);
        }

        // Verknüpfung und Back-Relation
        else {
            array_push($values, $fieldId, $field['fieldname'], $post['postId'], $embedId, $index + 1);
            array_push($values, $field['targetField'], $field['targetFieldname'], $embedId, $post['postId'], 1);
        }
    }

    if( !empty($values) )
    {
        $placeholders = implode(", ", array_fill(0, count($values) / 5, '(?, ?, ?, ?, ?)'));

        $sql = "INSERT INTO `". C_TABLEPREFIX ."relation` (`fieldId`, `fieldname`, `postId`, `targetId`, `order`) VALUES ". $placeholders;
        // __pre($sql, 'insert', '#41 - Neue Verknüpfungen');

        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
    }

    // Verknüpfungen entfernter Absätze löschen
    foreach( $current as $embedId )
    {
        if( isset($existing[$embedId]) ) {
            continue;
        }

        $sql = "DELETE FROM `". C_TABLEPREFIX ."relation` WHERE ( `fieldId` = :fieldId1 AND `postId` = :postId1 AND `targetId` = :targetId1 ) OR ( `fieldId` = :fieldId2 AND `postId` = :postId2 AND `targetId` = :targetId2 )";
        // __pre($sql, 'delete', '#42 - Verknüpfungen entfernter Absätze löschen');

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':fieldId1' => $fieldId,
            ':postId1' => $post['postId'],
            ':targetId1' => $embedId,
            ':fieldId2' => $field['targetField'],
            ':postId2' => $embedId,
            ':targetId2' => $post['postId']
        ]);
    }
}



function cbPostSaveEmbedClear(
    PDO $pdo,                 # DB-Verbindung
    array $permission,        # Zugriffsrechte
    array $post,              # Mandant, Container und Beitrag
    int|string $fieldId,      # Feld-ID
    array $field,             # Einstellungen des Feldes
    int|string $containerId,  # Container der Absätze
    bool $isNew,              # Wird der Beitrag gerade angelegt?
    array &$delete            # Zu löschende Zeilen der Content-Tabelle
): void
{
    if( $field['inherit'] == 1 )
    {
        foreach( cbPostSaveEmbedCurrent($pdo, $post, $fieldId) as $embedId ) {
            cbPostDelete($pdo, $permission, $embedId, $containerId);
        }
    }

    // Ein neuer Post hat noch keine Feldinhalte
    if( !$isNew ) {
        $delete[] = ['postId' => [$post['postId']], 'fieldId' => $fieldId];
    }

    $sql = "DELETE FROM `". C_TABLEPREFIX ."relation` WHERE ( `fieldId` = :fieldId1 AND `postId` = :postId ) OR ( `fieldId` = :fieldId2 AND `targetId` = :targetId )";
    // __pre($sql, 'delete', '#45 - Verknüpfungen aller Absätze löschen');

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':fieldId1' => $fieldId,
        ':postId' => $post['postId'],
        ':fieldId2' => $field['targetField'],
        ':targetId' => $post['postId']
    ]);
}



function cbPostSaveEmbedCurrent( PDO $pdo, array $post, int|string $fieldId ): array
{
    $sql = "SELECT `targetId` FROM `". C_TABLEPREFIX ."relation` WHERE `fieldId` = :fieldId AND `postId` = :postId";
    // __pre($sql, 'select', '#26 - IDs der bisherigen Absätze');

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':fieldId' => $fieldId,
        ':postId' => $post['postId']
    ]);

    return array_unique($stmt->fetchAll(PDO::FETCH_COLUMN));
}



function cbPostSaveEmbedHasRow( PDO $pdo, array $post, int|string $fieldId ): bool
{
    try {
        $stmt = $pdo->prepare("SELECT 1 FROM `". C_TABLEPREFIX ."content` WHERE `clientId` = :clientId AND `postId` = :postId AND `fieldId` = :fieldId LIMIT 1");
        $stmt->execute([
            ':clientId' => $post['clientId'],
            ':postId' => $post['postId'],
            ':fieldId' => $fieldId
        ]);

        return $stmt->fetchColumn() !== false;

    } catch (PDOException $e) {
        throw new cbSaveException('PDO error cbPostSave #09: ' . $e->getMessage(), 0, $e);
    }
}

?>
