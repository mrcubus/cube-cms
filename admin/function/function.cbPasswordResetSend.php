<?php

/* Link zum Setzen eines neuen Passworts an einen Benutzer schicken */

// Erzeugt einen Einmal-Token und verschickt die E-Mail in der Sprache des Benutzers.
// Das bisherige Passwort bleibt gültig, bis der Benutzer über den Link ein neues setzt.
// Gibt true zurück, wenn die E-Mail verschickt wurde.
function cbPasswordResetSend(
    PDO $pdo,           # DB-Verbindung
    int $userId,        # cube_user.id
    ?int $createdBy     # ugcId des Auslösers
): bool
{
    // Token erzeugen
    include_once C_BACKEND_PATH . 'function/function.cbUserTokenCreate.php';
    $token = cbUserTokenCreate($pdo, $userId, 'passwordReset', C_PASSWORD_TOKEN_HOURS, $createdBy);

    if( is_null($token) ) {
        return false;
    }

    // E-Mail in der Sprache des Benutzers verschicken
    include_once C_BACKEND_PATH . 'function/function.cbUserMailSend.php';
    return cbUserMailSend(
        $pdo,
        $userId,
        'passwordReset',
        C_BACKEND_URL . 'password/?' . http_build_query(['token' => $token]),
        C_PASSWORD_TOKEN_HOURS
    );
}

?>
