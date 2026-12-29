<?php

/* Schlüssel der Authenticator-App ver- und entschlüsseln, Prüfwert der Notfall-Codes */

// Alles hängt an C_SALT aus der config.php: Mit der Datenbank allein lassen sich weder Codes berechnen noch
// Notfall-Codes durchprobieren. Ändert sich C_SALT, muss jeder die Zwei-Faktor-Anmeldung neu einrichten.

// Schlüssel für einen Zweck aus C_SALT ableiten (null = C_SALT fehlt)
function cbTotpKey(
    string $purpose     # Zweck, z. B. 'totp'
): ?string
{
    if( !defined('C_SALT') || strlen((string)C_SALT) < 16 ) {
        error_log('cbTotpKey: C_SALT fehlt in der config.php oder ist zu kurz.');
        return null;
    }

    return hash_hkdf('sha256', C_SALT, 32, 'cube-' . $purpose);
}

// Verschlüsseln (AES-256-GCM). Die Benutzer-ID geht in die Prüfsumme ein: Der Eintrag lässt sich nicht auf ein
// anderes Konto übertragen. null = nicht möglich.
function cbTotpEncrypt(
    string $secret,     # Schlüssel (Binärdaten)
    int $userId         # user.id
): ?string
{
    $key = cbTotpKey('totp');
    if( is_null($key) ) {
        return null;
    }

    $iv = random_bytes(12);
    $tag = '';
    $encrypted = openssl_encrypt($secret, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'user:' . $userId);

    return ( $encrypted === false ) ? null : base64_encode($iv . $tag . $encrypted);
}

// Entschlüsseln. null = nicht möglich (z. B. andere C_SALT, Daten verändert).
function cbTotpDecrypt(
    string $encrypted,  # Ergebnis von cbTotpEncrypt()
    int $userId         # user.id
): ?string
{
    $key = cbTotpKey('totp');
    $data = base64_decode($encrypted, true);
    if( is_null($key) || $data === false || strlen($data) <= 28 ) {
        return null;
    }

    $secret = openssl_decrypt(substr($data, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($data, 0, 12), substr($data, 12, 16), 'user:' . $userId);

    return ( $secret === false ) ? null : $secret;
}

// Prüfwert eines Notfall-Codes. Groß-/Kleinschreibung, Leerzeichen und Bindestriche sind egal, sonst müssen es
// genau zehn gültige Zeichen sein. null = kein Notfall-Code oder C_SALT fehlt.
function cbRecoveryHash(
    string $code,       # Notfall-Code
    int $userId         # user.id
): ?string
{
    $key = cbTotpKey('recovery');
    $code = strtoupper(preg_replace('/[\s\-]+/', '', $code));

    return ( is_null($key) || !preg_match('/^[A-Z2-7]{10}$/D', $code) ) ? null : hash_hmac('sha256', $userId . '|' . $code, $key);
}

?>