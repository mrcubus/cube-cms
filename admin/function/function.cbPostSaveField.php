<?php

include_once(__DIR__ .'/function.cbTransaction.php');

/* Zeilen der Content- und Relation-Tabelle für cbPostSave() */

// cbPostSave() sammelt zuerst alle Zeilen und schreibt sie danach in einem Rutsch.
//
//   cbPostSaveFieldExisting()  Bisherige Zeilen des Beitrags lesen
//   cbPostSaveField()          Anlegen oder ändern, je nachdem ob es das Feld im Beitrag schon gibt
//   cbPostSaveFieldInsert()    Neue Zeile
//   cbPostSaveFieldUpdate()    Geänderte Zeile
//   cbPostSaveFieldWrite()     Gesammelte Zeilen schreiben
//
// $post:   ['clientId' => ..., 'containerId' => ..., 'postId' => ...]
// $values: Spalten mit ihren Werten, z. B. ['content' => 'Text']. Beim Anlegen bleiben die übrigen leer, beim Ändern
//          unverändert

// Rückgabe: [Feld-ID => Zeile]. Fehlt ein Feld, muss seine Zeile angelegt werden.
function cbPostSaveFieldExisting( PDO $pdo, array $permission, array $container, int|string $postId ): array
{
    try {
        $sql = "SELECT `fieldId`, `content`, `hash`, `lat`, `lng`, `zoom`, `focus`, `filesize`, `width`, `height` FROM `". C_TABLEPREFIX ."content` WHERE `containerId` = :containerId AND `clientId` = :clientId AND `postId` = :postId";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':containerId' => $container['id'],
            ':clientId' => $permission['clientId'],
            ':postId' => $postId
        ]);

        return $stmt->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        throw new cbSaveException('PDO error cbPostSave #03: ' . $e->getMessage(), 0, $e);
    }
}

function cbPostSaveField(
    array &$insert,       # Neue Zeilen
    array &$update,       # Geänderte Zeilen
    bool $exists,         # Gibt es das Feld im Beitrag schon?
    array $post,          # Mandant, Container und Beitrag
    int|string $fieldId,  # Feld-ID
    ?string $fieldname,   # Feldname
    ?string $type,        # Feldtyp
    array $values         # Werte
): void
{
    if( $exists ) {
        $update[] = cbPostSaveFieldUpdate($post, $fieldId, $values);
    } else {
        $insert[] = cbPostSaveFieldInsert($post, $fieldId, $fieldname, $type, $values);
    }
}

function cbPostSaveFieldInsert( array $post, int|string|null $fieldId, ?string $fieldname, ?string $type, array $values = [] ): array
{
    return [
        'clientId' => $post['clientId'],
        'containerId' => $post['containerId'],
        'postId' => $post['postId'],
        'fieldId' => $fieldId,
        'fieldname' => $fieldname,
        'type' => $type
    ] + $values + [
        'content' => null,
        'hash' => null,
        'lat' => null,
        'lng' => null,
        'zoom' => null,
        'focus' => null,
        'filesize' => null,
        'width' => null,
        'height' => null
    ];
}

function cbPostSaveFieldUpdate( array $post, int|string $fieldId, array $values ): array
{
    return [
        'set' => $values,
        'where' => [
            'clientId' => $post['clientId'],
            'containerId' => $post['containerId'],
            'fieldId' => $fieldId,
            'postId' => $post['postId']
        ]
    ];
}


// $rows: [
//   'update'    => Zeilen von cbPostSaveFieldUpdate(),
//   'insert'    => Zeilen von cbPostSaveFieldInsert(),
//   'delete'    => [['postId' => [IDs], 'fieldId' => ...]], Zeilen leerer Verknüpfungen,
//   'relations' => [['fieldId', 'fieldname', 'postId', 'targetId', 'order']]
// ]
function cbPostSaveFieldWrite( PDO $pdo, array $post, array $rows ): void
{
    // Nummer der Fehlermeldung, je Schritt eine andere
    $step = '#16';

    try {
        foreach( $rows['update'] as $row )
        {
            $set = implode(', ', array_map(fn($column) => "`$column` = ?", array_keys($row['set'])));
            $where = implode(' AND ', array_map(fn($column) => "`$column` = ?", array_keys($row['where'])));

            $stmt = $pdo->prepare("UPDATE `". C_TABLEPREFIX ."content` SET $set WHERE $where");
            $stmt->execute([...array_values($row['set']), ...array_values($row['where'])]);
        }

        $step = '#17';

        foreach( $rows['insert'] as $i => $row )
        {
            // Alle neuen Zeilen haben dieselben Spalten, eine Abfrage reicht
            if( $i === 0 ) {
                $set = implode(', ', array_map(fn($column) => "`$column` = :$column", array_keys($row)));
                $stmt = $pdo->prepare("INSERT INTO `". C_TABLEPREFIX ."content` SET $set");
            }

            $stmt->execute($row);
        }

        $step = '#18';

        foreach( $rows['delete'] as $row )
        {
            $placeholders = implode(',', array_fill(0, count($row['postId']), '?'));

            $stmt = $pdo->prepare("DELETE FROM `". C_TABLEPREFIX ."content` WHERE `clientId` = ? AND `postId` IN(". $placeholders .") AND `fieldId` = ?");
            $stmt->execute([$post['clientId'], ...$row['postId'], $row['fieldId']]);
        }

        $step = '#19';

        if( $rows['relations'] )
        {
            $stmt = $pdo->prepare("INSERT INTO `". C_TABLEPREFIX ."relation` (`fieldId`, `fieldname`, `postId`, `targetId`, `order`) VALUES (:fieldId, :fieldname, :postId, :targetId, :order)");

            foreach( $rows['relations'] as $row ) {
                $stmt->execute($row);
            }
        }

    } catch (PDOException $e) {
        throw new cbSaveException("PDO error cbPostSave $step: " . $e->getMessage(), 0, $e);
    }
}

?>
