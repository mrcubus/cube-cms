<?php

/* Freigabe-Anfrage anlegen */

// $checkoutId: Arbeitskopie (Einchecken) oder null (nur Statuswechsel, Inhalt ist bereits gespeichert)
//
// Rückgabe: ID der Anfrage oder false
function cbApprovalRequestCreate(
    PDO $pdo,
    array $permission,
    int $postId,
    ?int $checkoutId,
    int $processId,
    string $transition,
    ?string $fromStatus,
    ?string $toStatus
): int|false
{
    try {
        $stmt = $pdo->prepare("INSERT INTO `". C_TABLEPREFIX ."approval_request` SET `clientId` = :clientId, `postId` = :postId, `checkoutId` = :checkoutId, `processId` = :processId, `transition` = :transition, `fromStatus` = :fromStatus, `toStatus` = :toStatus, `stepNumber` = 1, `status` = 'open', `requested` = NOW(), `requestedBy` = :requestedBy, `requestedByUserId` = :requestedByUserId");
        $stmt->execute([
            ':clientId' => $permission['clientId'],
            ':postId' => $postId,
            ':checkoutId' => $checkoutId,
            ':processId' => $processId,
            ':transition' => $transition,
            ':fromStatus' => $fromStatus,
            ':toStatus' => $toStatus,
            ':requestedBy' => $permission['ugcId'],
            ':requestedByUserId' => $permission['userId']
        ]);

        return (int)$pdo->lastInsertId();

    } catch (PDOException $e) {
        error_log('PDO error cbApprovalRequestCreate #01: ' . $e->getMessage());
        return false;
    }
}

?>
