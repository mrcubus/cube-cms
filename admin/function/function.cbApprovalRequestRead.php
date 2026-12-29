<?php

/* Offene Freigabe-Anfrage eines Beitrags auslesen */

// Rückgabe: Datensatz inkl. 'processName' und 'requestedByName' oder false (keine offene Anfrage)
function cbApprovalRequestRead(
    PDO $pdo,
    int $clientId,
    int $postId
): array|false
{
    try {
        $stmt = $pdo->prepare("SELECT ar.*, ap.`name` AS `processName`, u.`firstname`, u.`lastname` FROM `". C_TABLEPREFIX ."approval_request` AS ar LEFT JOIN `". C_TABLEPREFIX ."approval_process` AS ap ON ap.`id` = ar.`processId` LEFT JOIN `". C_TABLEPREFIX ."user` AS u ON u.`id` = ar.`requestedByUserId` WHERE ar.`clientId` = :clientId AND ar.`postId` = :postId AND ar.`status` = 'open' ORDER BY ar.`id` DESC LIMIT 1");
        $stmt->execute([':clientId' => $clientId, ':postId' => $postId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        error_log('PDO error cbApprovalRequestRead #01: ' . $e->getMessage());
        return false;
    }

    if( !$row ) {
        return false;
    }

    $row['requestedByName'] = trim( ( $row['firstname'] ?? '' ) .' '. ( $row['lastname'] ?? '' ) );

    return $row;
}

?>
