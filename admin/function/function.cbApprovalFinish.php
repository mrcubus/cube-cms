<?php

/* Freigabe-Anfrage und/oder Arbeitskopie abschließen */

// $requestStatus:  approved|rejected|returned|withdrawn oder null (Anfrage unverändert lassen)
// $checkoutStatus: applied|rejected|discarded|open|submitted oder null (Arbeitskopie unverändert)
//                  open/submitted lassen die Arbeitskopie offen (z. B. Rückgabe zur Überarbeitung)
//
// Rückgabe: true bei Erfolg
function cbApprovalFinish(
    PDO $pdo,
    array $permission,
    ?int $requestId,
    ?string $requestStatus,
    ?int $checkoutId,
    ?string $checkoutStatus
): bool
{
    try {
        if( !is_null($requestId) && !is_null($requestStatus) )
        {
            $stmt = $pdo->prepare("UPDATE `". C_TABLEPREFIX ."approval_request` SET `status` = :status, `finished` = NOW(), `finishedBy` = :finishedBy WHERE `id` = :requestId AND `clientId` = :clientId AND `status` = 'open'");
            $stmt->execute([':status' => $requestStatus, ':finishedBy' => $permission['ugcId'], ':requestId' => $requestId, ':clientId' => $permission['clientId']]);
        }

        if( !is_null($checkoutId) && !is_null($checkoutStatus) )
        {
            $open = in_array( $checkoutStatus, ['open', 'submitted'], true );

            // lockPostId: Sperre des Beitrags nur, solange die Arbeitskopie offen oder eingereicht ist
            $stmt = $pdo->prepare("UPDATE `". C_TABLEPREFIX ."post_checkout` SET `status` = :status, `lockPostId` = ". ( $open ? "`postId`" : "NULL" ) .", `changed` = NOW(), `finished` = ". ( $open ? "NULL" : "NOW()" ) .", `finishedBy` = :finishedBy WHERE `id` = :checkoutId AND `clientId` = :clientId AND `status` IN('open', 'submitted')");
            $stmt->execute([':status' => $checkoutStatus, ':finishedBy' => ( $open ? null : $permission['ugcId'] ), ':checkoutId' => $checkoutId, ':clientId' => $permission['clientId']]);
        }

        return true;

    } catch (PDOException $e) {
        error_log('PDO error cbApprovalFinish #01: ' . $e->getMessage());
        return false;
    }
}

?>
