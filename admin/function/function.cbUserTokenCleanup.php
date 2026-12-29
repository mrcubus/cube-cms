<?php

/* Abgelaufene Einmal-Tokens aufräumen */

// Läuft beim Erzeugen und Prüfen von Tokens mit. Ist ein Link zum Bestätigen einer neuen
// E-Mail-Adresse abgelaufen, wird die vorgemerkte Adresse (emailPending) wieder entfernt.
function cbUserTokenCleanup(
    PDO $pdo            # DB-Verbindung
): void
{
    try {
        // Nicht bestätigte neue E-Mail-Adressen entfernen
        $pdo->exec("UPDATE `". C_TABLEPREFIX ."user` AS u JOIN `". C_TABLEPREFIX ."user_token` AS t ON t.`userId` = u.`id` AND t.`type` = 'emailConfirm' AND t.`expires` < NOW() SET u.`emailPending` = NULL");

        // Abgelaufene Tokens löschen
        $pdo->exec("DELETE FROM `". C_TABLEPREFIX ."user_token` WHERE `expires` < NOW()");
    } catch (PDOException $e) {
        error_log('PDO error cbUserTokenCleanup #01: ' . $e->getMessage());
    }
}

?>
