<?php

/* Benutzer ohne Zuordnung löschen */

// Löscht von den übergebenen Benutzern (cube_user.id) alle, die keine Zuordnung in
// user_group_client mehr haben (auch keine im Papierkorb). Aufrufen, nachdem Zuordnungen
// entfernt wurden – direkt oder per Fremdschlüssel beim Löschen von Gruppen und Mandanten.
// Läuft in der Transaktion des Aufrufers; eine PDOException wird an ihn weitergereicht.
function cbUserDeleteOrphans(
    PDO $pdo,       # DB-Verbindung
    array $userIds  # Benutzer-IDs, deren Zuordnungen gerade entfernt wurden
): void
{
    // Nur positive Ganzzahlen, keine Duplikate
    $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds), fn($id) => $id > 0)));

    if( empty($userIds) ) {
        return;
    }

    $sql = "DELETE u FROM `". C_TABLEPREFIX ."user` AS u LEFT JOIN `". C_TABLEPREFIX ."user_group_client` AS ugc ON ugc.`userId` = u.`id` WHERE ugc.`id` IS NULL AND u.`id` IN (". implode(',', array_fill(0, count($userIds), '?')) .")";
    // __pre($sql, 'delete', 'Benutzer ohne Zuordnung löschen');

    $stmt = $pdo->prepare($sql);
    $stmt->execute($userIds);
}

?>
