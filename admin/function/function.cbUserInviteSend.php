<?php

/* Einladung an einen neuen (noch nicht bestätigten) Benutzer schicken */

// Erzeugt einen Einmal-Token vom Typ 'invite' und verschickt den Link zum Festlegen des Passworts.
// Über den Link setzt der Benutzer sein Passwort; damit ist die E-Mail-Adresse bestätigt
// (siehe Login\PasswordController). Eine ältere Einladung wird dabei ungültig.
// Gibt true zurück, wenn die E-Mail verschickt wurde.
function cbUserInviteSend(
    PDO $pdo,           # DB-Verbindung
    int $userId,        # cube_user.id
    ?int $clientId,     # Mandant, zu dem eingeladen wird (null = Superadmin)
    ?int $createdBy     # ugcId des Auslösers
): bool
{
    // Bereits bestätigte Benutzer haben ein Passwort und bekommen keine Einladung
    try {
        $stmt = $pdo->prepare("SELECT `verified` FROM `". C_TABLEPREFIX ."user` WHERE `id` = :userId LIMIT 1");
        $stmt->execute([':userId' => $userId]);
        $verified = $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('PDO error cbUserInviteSend #01: ' . $e->getMessage());
        return false;
    }

    if( $verified === false || $verified == 1 ) {
        return false;
    }

    // Token erzeugen
    include_once C_BACKEND_PATH . 'function/function.cbUserTokenCreate.php';
    $token = cbUserTokenCreate($pdo, $userId, 'invite', C_INVITE_TOKEN_HOURS, $createdBy);

    if( is_null($token) ) {
        return false;
    }

    // E-Mail in der Sprache des Benutzers verschicken
    include_once C_BACKEND_PATH . 'function/function.cbUserMailSend.php';
    return cbUserMailSend(
        $pdo,
        $userId,
        'invite',
        C_BACKEND_URL . 'password/?' . http_build_query(['token' => $token]),
        C_INVITE_TOKEN_HOURS,
        $clientId,
        null,
        ( is_null($clientId) ? 'introSuperadmin' : 'intro' )
    );
}

?>
