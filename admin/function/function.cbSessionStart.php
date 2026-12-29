<?php

/* Sichere Session starten */

// Wird beim Einbinden sofort ausgeführt. Voraussetzung: config.php ist geladen (C_BACKEND_URL).
// Verwendung: Backend (ini.php) und Vorschau im Frontend (index.php). Die API braucht keine Session.

// Name der Cookies: 'session' = Session von PHP, 'login' = Anmeldung im Backend (siehe LoginSession)
// Der Name hängt von der Installation ab. Sonst würden sich mehrere Installationen oder andere
// PHP-Anwendungen (Standardname PHPSESSID) auf derselben Domain gegenseitig abmelden.
function cbCookieName(
    string $type  # session|login
): string
{
    return 'cube_'. $type .'_'. substr(md5(C_BACKEND_URL), 0, 8);
}

function cbSessionStart(): void
{
    // Laufzeit ohne Aktivität: 4 Stunden (=14400 Sekunden). Gilt auch für das Login-Cookie (siehe LoginSession).
    $lifetime = 14400;

    // Cookie nur über HTTPS senden. Hinter einem Proxy fehlt $_SERVER['HTTPS'] oft, deshalb zählt auch die
    // Adresse aus der Konfiguration.
    $secure = (
        ( !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off' ) ||
        str_starts_with(strtolower(C_BACKEND_URL), 'https://')
    );

    $options = [
        // Session-ID nur aus Cookies lesen, nie aus der URL
        'session.use_only_cookies' => '1',

        // Von außen vorgegebene, unbekannte Session-IDs ablehnen
        'session.use_strict_mode' => '1',

        // Session-Daten genauso lange aufbewahren wie das Cookie. Der PHP-Standard sind nur 24 Minuten ohne
        // Aufruf: Wer länger an einem Beitrag schreibt, wäre beim Speichern abgemeldet und seine Eingaben verloren.
        'session.gc_maxlifetime' => (string) $lifetime,
    ];

    foreach( $options as $option => $value )
    {
        if( ini_set($option, $value) === false )
        {
            error_log('cbSessionStart: '. $option .' could not be set');
            http_response_code(500);
            echo 'Could not initiate a safe session.';
            exit;
        }
    }

    session_name(cbCookieName('session'));

    $cookieParams = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => $lifetime,
        'path' => $cookieParams['path'],
        'domain' => $cookieParams['domain'],
        'secure' => $secure,

        // Nicht über JavaScript zugänglich
        'httponly' => true,

        // Das Cookie wird bei POST-Anfragen fremder Seiten nicht mitgeschickt (CSRF-Schutz)
        'samesite' => 'Lax'
    ]);

    session_start();
}

// Session starten
cbSessionStart();

?>