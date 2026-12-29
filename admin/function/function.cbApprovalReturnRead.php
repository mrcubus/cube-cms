<?php

/* Letzte Rückgabe („Zur Überarbeitung“) an die einreichende Person auslesen */

// Wird am Beitrag angezeigt, damit der Grund beim Überarbeiten sichtbar ist:
//   - mit Arbeitskopie: solange dieselbe Arbeitskopie in Bearbeitung ist
//   - nur Statuswechsel: bis der Beitrag geändert oder erneut eine Freigabe angefragt wird
//
// Rückgabe: ['comment', 'created', 'name'] oder false
function cbApprovalReturnRead(
    PDO $pdo,
    array $permission,
    int $postId,
    ?int $checkoutId    # eigene Arbeitskopie oder null (nur Statuswechsel)
): array|false
{
    $sql = "SELECT ad.`comment`, ad.`created`, u.`firstname`, u.`lastname`
FROM `". C_TABLEPREFIX ."approval_request` AS ar
INNER JOIN `". C_TABLEPREFIX ."approval_decision` AS ad ON ad.`requestId` = ar.`id` AND ad.`decision` = 'return'
INNER JOIN `". C_TABLEPREFIX ."posts` AS p ON p.`id` = ar.`postId`
LEFT JOIN `". C_TABLEPREFIX ."user` AS u ON u.`id` = ad.`userId`
WHERE ar.`clientId` = :clientId AND ar.`postId` = :postId AND ar.`requestedBy` = :requestedBy AND ar.`status` = 'returned'";

    $values = [':clientId' => $permission['clientId'], ':postId' => $postId, ':requestedBy' => $permission['ugcId']];

    if( !is_null($checkoutId) ) {
        $sql .= " AND ar.`checkoutId` = :checkoutId";
        $values[':checkoutId'] = $checkoutId;
    } else {
        $sql .= " AND ar.`checkoutId` IS NULL AND ( p.`changed` IS NULL OR p.`changed` <= ar.`finished` )
AND NOT EXISTS ( SELECT 1 FROM `". C_TABLEPREFIX ."approval_request` AS newer WHERE newer.`postId` = ar.`postId` AND newer.`id` > ar.`id` )";
    }

    try {
        $stmt = $pdo->prepare($sql ." ORDER BY ad.`id` DESC LIMIT 1");
        $stmt->execute($values);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        error_log('PDO error cbApprovalReturnRead #01: ' . $e->getMessage());
        return false;
    }

    if( !$row ) {
        return false;
    }

    return [
        'comment' => $row['comment'],
        'created' => $row['created'],
        'name' => trim( ( $row['firstname'] ?? '' ) .' '. ( $row['lastname'] ?? '' ) )
    ];
}

?>