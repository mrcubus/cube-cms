<?php

/* Einmal-Token eines Benutzers prüfen */

// Gibt die Benutzer-ID (cube_user.id) zurück, wenn der Token existiert, zum Typ passt und noch nicht
// abgelaufen ist – sonst null. Abgelaufene Tokens werden dabei aufgeräumt.
function cbUserTokenCheck(
    PDO $pdo,           # DB-Verbindung
    mixed $token,       # Token aus dem Link
    string $type        # Typ, z. B. 'passwordReset'
): ?int
{
    // Nur Tokens im erzeugten Format (64 Hex-Zeichen) zulassen
    if( !is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token) ) {
        return null;
    }

    // Abgelaufene Tokens entfernen
    include_once C_BACKEND_PATH . 'function/function.cbUserTokenCleanup.php';
    cbUserTokenCleanup($pdo);

    try {
        // Suche über den Hash: Der Vergleich findet in der DB über einen eindeutigen Index statt,
        // der Token selbst ist nirgends gespeichert
        $sql = "SELECT `userId` FROM `". C_TABLEPREFIX ."user_token` WHERE `tokenHash` = :tokenHash AND `type` = :type AND `expires` >= NOW() LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':tokenHash' => hash('sha256', $token),
            ':type' => $type
        ]);
        $userId = $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('PDO error cbUserTokenCheck #01: ' . $e->getMessage());
        return null;
    }

    return ( $userId === false ) ? null : (int)$userId;
}

?>
