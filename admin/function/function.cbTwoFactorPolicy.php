<?php

/* Pflicht zur Zwei-Faktor-Anmeldung (gilt für die ganze Installation, Einstellung auf der Seite "Sicherheit") */

// Stufe auslesen: 'none' = freiwillig, 'admin' = Pflicht für Admins und Superadmins, 'all' = Pflicht für alle.
// null = Fehler
function cbTwoFactorPolicyRead(
    PDO $pdo    # DB-Verbindung
): ?string
{
    try {
        $stmt = $pdo->query("SELECT `value` FROM `". C_TABLEPREFIX ."system` WHERE `name` = 'twoFactorRequired'");
        $value = $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('PDO error cbTwoFactorPolicyRead #01: ' . $e->getMessage());
        return null;
    }

    return in_array($value, ['admin', 'all'], true) ? $value : 'none';
}

// Ist die Zwei-Faktor-Anmeldung für ein Konto Pflicht? null = Fehler
// Sie gehört zum Konto, nicht zum Mandanten: Wer irgendwo Admin ist, braucht sie auch in den anderen Mandanten.
function cbTwoFactorRequired(
    PDO $pdo,       # DB-Verbindung
    int $userId     # user.id
): ?bool
{
    $policy = cbTwoFactorPolicyRead($pdo);
    if( $policy !== 'admin' ) {
        return is_null($policy) ? null : ( $policy === 'all' );
    }

    try {
        $sql = "SELECT 1 FROM `". C_TABLEPREFIX ."user_group_client` WHERE `userId` = :userId AND `type` IN('admin', 'superadmin') AND `deleted` IS NULL LIMIT 1";
        // __pre($sql, 'select', '#01 - Ist das Konto in einem Mandanten Admin?');

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':userId' => $userId]);
        return (bool)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('PDO error cbTwoFactorRequired #01: ' . $e->getMessage());
        return null;
    }
}

?>
