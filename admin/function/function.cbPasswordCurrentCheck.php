<?php

/* Aktuelles Passwort eines angemeldeten Benutzers prüfen, mit Sperre nach zu vielen Fehlversuchen */

// Für Änderungen, die zusätzlich zur Anmeldung das Passwort verlangen (Profil). Ohne Sperre könnte jemand
// mit Zugriff auf eine offene Sitzung das Passwort durchprobieren.
// Es gelten die Grenzen des Logins pro Konto, aber mit eigenem Zähler: Fehlversuche hier sperren den
// Login nicht und umgekehrt.
// Gibt die Fehlermeldung zurück oder null, wenn das Passwort korrekt ist.
function cbPasswordCurrentCheck(
    PDO $pdo,           # DB-Verbindung
    array $lang,        # Sprachdatei
    int $userId,        # cube_user.id
    ?string $password   # Eingegebenes Passwort
): ?string
{
    if( is_null($password) || $password === '' ) {
        return $lang['user']['error'][23];
    }

    try {
        $stmt = $pdo->prepare("SELECT `password` FROM `". C_TABLEPREFIX ."user` WHERE `id` = :userId LIMIT 1");
        $stmt->execute([':userId' => $userId]);
        $hash = (string)$stmt->fetchColumn();

        // Name des Zählers: enthält einen nicht erratbaren Teil, weil beim Login die eingegebene
        // E-Mail-Adresse als Name dient. Sonst könnte ein Fremder diesen Zähler über den Login hochtreiben.
        $identifier = 'profile:' . hash('sha256', $userId . '|' . $hash);

        // Versuch VOR der Prüfung zählen. Gesperrt: Passwort gar nicht erst prüfen
        include_once C_BACKEND_PATH . 'function/function.cbLoginAttemptCount.php';
        if( cbLoginAttemptCount($pdo, $identifier, C_LOGIN_MAX_ATTEMPTS_ACCOUNT, C_LOGIN_LOCK_MINUTES_ACCOUNT) ) {
            return sprintf( $lang['user']['error'][28], C_LOGIN_LOCK_MINUTES_ACCOUNT );
        }

        if( !password_verify($password, $hash) ) {
            return $lang['user']['error'][24];
        }

        // Korrekt: Zähler löschen
        $stmt = $pdo->prepare("DELETE FROM `". C_TABLEPREFIX ."login_attempts` WHERE `identifier` = :identifier");
        $stmt->execute([':identifier' => $identifier]);
    } catch (PDOException $e) {
        error_log('PDO error cbPasswordCurrentCheck #01: ' . $e->getMessage());
        return $lang['user']['error'][25];
    }

    return null;
}

?>
