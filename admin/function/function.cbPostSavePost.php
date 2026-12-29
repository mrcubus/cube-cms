<?php

use Cube\Cache\CacheCleaner;

include_once(__DIR__ .'/function.cbCleanString.php');
include_once(__DIR__ .'/function.cbTransaction.php');

/* Zeile der Post-Tabelle für cbPostSave() */

// Läuft innerhalb der Transaktion von cbPostSave().
//
//   cbPostSavePostInsert()    Neuen Beitrag anlegen
//   cbPostSavePostTouch()     Vorhandener Beitrag: Wann und von wem geändert?
//   cbPostSavePostCache()     Cache des Beitrags nach dem Speichern leeren
//   cbPostSavePostColumns()   Werte, die zusätzlich in der Post-Tabelle stehen
//   cbPostSavePostDepth()     Ebene unter dem übergeordneten Beitrag
//   cbPostSavePostChildren()  Ebene aller Nachfahren anpassen
//
// $post: ['clientId' => ..., 'containerId' => ..., 'postId' => ...]

function cbPostSavePostInsert( PDO $pdo, array $permission, array $container ): string
{
    try {
        $sql = "INSERT INTO `". C_TABLEPREFIX ."posts` SET `clientId` = :clientId, `containerId` = :containerId, `deleted` = NULL, `created` = NOW(), `createdBy` = :createdBy";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':clientId' => $permission['clientId'],
            ':containerId' => $container['id'],
            ':createdBy' => $permission['ugcId']
        ]);

        return $pdo->lastInsertId();

    } catch (PDOException $e) {
        throw new cbSaveException('PDO error cbPostSave #02: ' . $e->getMessage(), 0, $e);
    }
}

function cbPostSavePostTouch( PDO $pdo, array $permission, int|string $postId ): void
{
    try {
        $sql = "UPDATE `". C_TABLEPREFIX ."posts` SET `changed` = NOW(), `changedBy` = :changedBy WHERE `id` = :postId";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':changedBy' => $permission['ugcId'],
            ':postId' => $postId
        ]);

    } catch (PDOException $e) {
        throw new cbSaveException('PDO error cbPostSave #03: ' . $e->getMessage(), 0, $e);
    }
}



// Je nach Container immer („forced“) oder wenn das Häkchen „cachedrop“ gesetzt ist („optional“)
function cbPostSavePostCache(
    PDO $pdo,            # DB-Verbindung
    array $permission,   # Zugriffsrechte
    array $container,    # Einstellungen des Containers
    int|string $postId,  # Post-ID
    array $input         # Geprüfte Inhalte: [Feld-ID => ['type', 'fieldname', 'content']]
): void
{
    $checked = fn() => array_filter($input, fn($field) => $field['type'] == 'checkbox' && $field['fieldname'] == 'cachedrop' && ( $field['content'] ?? null ) == 1);

    if( $container['cachedrop'] == 'forced' || ( $container['cachedrop'] == 'optional' && $checked() ) )
    {
        // Erst nach dem Speichern, sonst landet der alte Stand sofort wieder im Cache
        cbTransactionAfterCommit(fn() => ( new CacheCleaner($pdo, C_TABLEPREFIX, C_CACHE_PATH, (int) $permission['clientId']) )->post((int) $postId));
    }
}



// $columns: nur die Werte, die das Formular enthält, z. B. ['title' => 'Text', 'parentId' => 5]
function cbPostSavePostColumns( PDO $pdo, array $post, array $columns ): void
{
    if( empty($columns) ) {
        return;
    }

    try {
        // Eine leere Adresse ist NULL
        if( array_key_exists('url', $columns) ) {
            $url = cbCleanString($columns['url'], true);
            $columns['url'] = $url === '' ? null : $url;
        }

        if( array_key_exists('parentId', $columns) ) {
            $columns['depth'] = cbPostSavePostDepth($pdo, $post, $columns['parentId']);
        }

        $set = implode(', ', array_map(fn($column) => "`$column` = ?", array_keys($columns)));
        $sql = "UPDATE `". C_TABLEPREFIX ."posts` SET $set WHERE `id` = ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([...array_values($columns), $post['postId']]);

        if( isset($columns['depth']) ) {
            cbPostSavePostChildren($pdo, $post, $columns['depth']);
        }

    } catch (PDOException $e) {
        throw new cbSaveException('PDO error cbPostSave #14: ' . $e->getMessage(), 0, $e);
    }
}



// Beiträge der obersten Ebene haben die 1. Das gilt auch, wenn es den übergeordneten Beitrag nicht (mehr) gibt.
function cbPostSavePostDepth( PDO $pdo, array $post, int|string|null $parentId ): int
{
    if( is_null($parentId) ) {
        return 1;
    }

    $sql = "SELECT `depth` FROM `". C_TABLEPREFIX ."posts` WHERE `id` = :parentId AND `clientId` = :clientId";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':parentId' => $parentId,
        ':clientId' => $post['clientId']
    ]);

    return (int)$stmt->fetchColumn() + 1;
}

function cbPostSavePostChildren( PDO $pdo, array $post, int $depth ): void
{
    // Alle Nachfahren mit ihrem Abstand zum Beitrag (1 = Kind, 2 = Enkel, ...)
    $sql = "WITH RECURSIVE `descendants` AS (
                SELECT `id`, 1 AS `level` FROM `". C_TABLEPREFIX ."posts` WHERE `parentId` = :postId AND `clientId` = :clientId1
                UNION ALL
                SELECT p.`id`, d.`level` + 1 FROM `". C_TABLEPREFIX ."posts` AS p INNER JOIN `descendants` AS d ON p.`parentId` = d.`id` WHERE p.`clientId` = :clientId2
            )
            SELECT `level`, `id` FROM `descendants`";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':postId' => $post['postId'],
        ':clientId1' => $post['clientId'],
        ':clientId2' => $post['clientId']
    ]);

    // Ein UPDATE je Ebene
    foreach( $stmt->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN) as $level => $ids )
    {
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));

        $sql = "UPDATE `". C_TABLEPREFIX ."posts` SET `depth` = ? WHERE `clientId` = ? AND `id` IN(". $placeholders .")";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$depth + $level, $post['clientId'], ...$ids]);
    }
}

?>
