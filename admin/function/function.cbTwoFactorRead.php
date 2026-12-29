<?php

/* Zwei-Faktor-Anmeldung eines Kontos auslesen */

// Gibt zurück: Eintrag aus user_totp (eingeschaltet, zusätzlich 'codes' = Anzahl unbenutzter Notfall-Codes),
// false (ausgeschaltet) oder null (Fehler: beim Login wie eingeschaltet behandeln, also nicht anmelden).
function cbTwoFactorRead(
    PDO $pdo,       # DB-Verbindung
    int $userId     # user.id
): array|false|null
{
    try {
        $sql = "SELECT t.*, ( SELECT COUNT(*) FROM `". C_TABLEPREFIX ."user_recovery` AS r WHERE r.`userId` = t.`userId` ) AS `codes` FROM `". C_TABLEPREFIX ."user_totp` AS t WHERE t.`userId` = :userId";
        // __pre($sql, 'select', '#01 - Zwei-Faktor-Anmeldung auslesen');

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':userId' => $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Die Tabellen kommen erst mit dem Datenbank-Update. Der Superadmin muss sich vorher anmelden können,
        // um es auszuführen. Fehlt eine Tabelle, obwohl das Update schon lief, ist das ein Fehler.
        if( $e->getCode() === '42S02' )
        {
            include_once C_BACKEND_PATH . 'function/function.cbMigrationPending.php';
            if( cbMigrationPending($pdo)['db'] < 17 ) {
                return false;
            }
        }

        error_log('PDO error cbTwoFactorRead #01: ' . $e->getMessage());
        return null;
    }
}

?>