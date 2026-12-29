<?php

/* Sind E-Mail-Adresse und Profildaten eines Kontos für den angemeldeten Benutzer gesperrt? */

// Ein Konto (cube_user) gilt mandantenübergreifend. Gehört es auch zu einem anderen Mandanten oder einem
// Superadmin, darf es der Admin eines einzelnen Mandanten nicht ändern: Über eine neue E-Mail-Adresse und
// "Passwort vergessen" könnte er es sonst übernehmen. Zuordnungen im Papierkorb zählen mit, da sie
// wiederhergestellt werden können.
// Status, Gültigkeit, Gruppe und Rolle gehören zur Zuordnung im eigenen Mandanten und bleiben änderbar.
function cbUserAccountLocked(
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    int $userId         # cube_user.id
): bool
{
    // Superadmins dürfen alle Konten ändern, jeder Benutzer sein eigenes
    if( $permission['type'] == 'superadmin' || $userId == $permission['userId'] ) {
        return false;
    }

    try {
        $sql = "SELECT 1 FROM `". C_TABLEPREFIX ."user_group_client` WHERE `userId` = :userId AND ( `clientId` IS NULL OR `clientId` != :clientId OR `type` = 'superadmin' ) LIMIT 1";
        // __pre($sql, 'select', '#01 - Gibt es weitere Zuordnungen des Kontos?');

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':userId' => $userId,
            ':clientId' => $permission['clientId']
        ]);

        return (bool)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('PDO error cbUserAccountLocked #01: ' . $e->getMessage());

        // Im Zweifel sperren
        return true;
    }
}

?>
