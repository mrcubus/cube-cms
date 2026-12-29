<?php

/* Offene Arbeitskopie (Auschecken) eines Beitrags auslesen */

// Offen = Status open (in Bearbeitung) oder submitted (zur Freigabe eingereicht). Pro Beitrag gibt es
// höchstens eine (eindeutiger Schlüssel auf lockPostId).
//
// Rückgabe: Datensatz inkl. 'name' (Vor- und Nachname der Person, die ausgecheckt hat) oder false
function cbPostCheckoutRead(
    PDO $pdo,
    int $clientId,
    int $postId
): array|false
{
    try {
        $stmt = $pdo->prepare("SELECT pc.*, u.`firstname`, u.`lastname` FROM `". C_TABLEPREFIX ."post_checkout` AS pc LEFT JOIN `". C_TABLEPREFIX ."user` AS u ON u.`id` = pc.`userId` WHERE pc.`clientId` = :clientId AND pc.`postId` = :postId AND pc.`status` IN('open', 'submitted') LIMIT 1");
        $stmt->execute([':clientId' => $clientId, ':postId' => $postId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        error_log('PDO error cbPostCheckoutRead #01: ' . $e->getMessage());
        return false;
    }

    if( !$row ) {
        return false;
    }

    $row['name'] = trim( ( $row['firstname'] ?? '' ) .' '. ( $row['lastname'] ?? '' ) );

    return $row;
}

?>
