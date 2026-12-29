<?php

/* Neues Passwort gegen die Passwort-Regeln prüfen */

// Gemeinsame Regeln für das Profil und die Seite zum Setzen eines neuen Passworts.
// Gibt die erste verletzte Regel als Fehlermeldung zurück, sonst null.
function cbPasswordRules(
    array $lang,        # Sprachdatei
    ?string $password,  # Neues Passwort
    ?string $repeat     # Wiederholung
): ?string
{
    include_once C_BACKEND_PATH . 'function/function.cbPasswordStrength.php';

    $password = $password ?? '';

    // Neues Passwort stimmt nicht mit Wiederholung überein
    if( $password !== ( $repeat ?? '' ) ) {
        return $lang['user']['error'][3];
    }

    // Neues Passwort ist zu kurz
    if( mb_strlen($password, 'UTF-8') < 8 ) {
        return sprintf( $lang['user']['error'][4], 8 );
    }

    // Neues Passwort enthält keinen Großbuchstaben
    if( !preg_match('/[A-Z]/', $password) ) {
        return $lang['user']['error'][5];
    }

    // Neues Passwort enthält keinen Kleinbuchstaben
    if( !preg_match('/[a-z]/', $password) ) {
        return $lang['user']['error'][6];
    }

    // Neues Passwort enthält keine Zahl
    if( !preg_match('/[0-9]/', $password) ) {
        return $lang['user']['error'][7];
    }

    // Neues Passwort enthält kein Sonderzeichen
    if( !preg_match('/[^a-zA-Z0-9]+/', $password) ) {
        return $lang['user']['error'][8];
    }

    // Neues Passwort ist zu schwach
    if( cbPasswordStrength($password) < 75 ) {
        return $lang['user']['error'][9];
    }

    return null;
}

?>
