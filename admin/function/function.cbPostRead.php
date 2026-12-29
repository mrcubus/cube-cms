<?php

/* Post auslesen */

function cbPostRead(
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    int $id             # Post-ID
)
{
    // Basisdaten des Posts auslesen.
    // Es können nur Posts ausgelesen werden, die nicht privat sind oder deren Ersteller man ist.
    $sql = "SELECT p.*, t.`deleted` AS `templateDeleted` FROM `" . C_TABLEPREFIX . "posts` AS p LEFT JOIN `" . C_TABLEPREFIX . "template` AS t ON t.`id` = p.`templateId` AND t.`clientId` = p.`clientId` WHERE p.`id` = :postId AND p.`clientId` = :clientId AND ( p.`workflow` IN('active', 'inactive', 'draft') OR ( ( p.`workflow` = 'private' OR p.`workflow` IS NULL ) AND p.`createdBy` = :createdBy ) ) LIMIT 1";
    // __pre($sql, 'select', '#01 - Basisdaten des Posts auslesen');

    $post = null;

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':postId' => $id,
            ':clientId' => $permission['clientId'],
            ':createdBy' => $permission['ugcId']
        ]);

        $post = $stmt->fetch(PDO::FETCH_ASSOC);

        if( !$post ) {
            return false;
        }

        // Wenn der Workflow nicht gesetzt ist, wird der Post als Privat behandelt
        $post['workflow'] = (is_null($post['workflow']) ? 'private' : $post['workflow']);

        if( $post['templateDeleted'] == 1 ) {
            $post['templateId'] = null;
        }

        // Die unnötige Spalte wieder entfernen
        unset($post['templateDeleted']);

        return $post;

    } catch (PDOException $e) {
        error_log('PDO error cbPostRead #01: ' . $e->getMessage());
        return false;
    }
}

?>