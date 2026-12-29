<?php

/* Zeitstempel der letzten Aktion eines Benutzers aktualisieren */

function cbUpdateLastAction(
    PDO $pdo,
    int $userId
)
{
    $sql = "UPDATE `". C_TABLEPREFIX ."user_group_client` SET `lastAction` = NOW() WHERE `id` = :userId";
    // __pre($sql, 'update', '#01 - Zeitstempel der letzten Aktion eines Benutzers aktualisieren');

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':userId' => $userId]);
    } catch (PDOException $e) {
        error_log('PDO error: ' . $e->getMessage());
        // __pre('Es ist ein technischer Fehler aufgetreten.', 'data');
    }

    return;
}

?>