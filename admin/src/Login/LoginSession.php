<?php

namespace Cube\Login;

use PDOException;

/* Anmeldung in Session, Cookies und Datenbank: anlegen, erkennen, beenden */

// Bei jedem weiteren Aufruf prüft SessionGuard die Anmeldung.
final class LoginSession
{
    public function __construct(
        private readonly LoginRepository $logins
    ) {}

    // Wer ist angemeldet? (user_group_client.id), null = niemand
    public function ugcId(): ?int
    {
        if( !$this->hasCookie() || !$this->isSameBrowser() ) {
            return null;
        }

        try {
            return $this->logins->ugcId($_SESSION['sessionId'], $_SERVER['REMOTE_ADDR']);
        } catch( PDOException $e ) {
            error_log('PDO error LoginSession ugcId: '. $e->getMessage());
            return null;
        }
    }

    // Gehört das Login-Cookie zur Session?
    public function hasCookie(): bool
    {
        return !empty($_SESSION['sessionId']) && ( $_COOKIE[cbCookieName('login')] ?? null ) === $_SESSION['sessionId'];
    }

    // Adresse und Browser wie beim Anmelden? Manche Browser nennen sich nicht, dann fehlt die Angabe beide Male.
    public function isSameBrowser(): bool
    {
        return ( $_SESSION['lastIP'] ?? null ) === ( $_SERVER['REMOTE_ADDR'] ?? null )
            && ( $_SESSION['lastUserAgent'] ?? null ) === ( $_SERVER['HTTP_USER_AGENT'] ?? null );
    }

    // Erst aufrufen, wenn Zugangsdaten und, falls eingeschaltet, der Code geprüft sind.
    // Rückgabe: Adresse, zu der es danach geht, null = Anmeldung gescheitert
    public function open(
        Login $login
    ): ?string
    {
        // Seite, die ohne Anmeldung aufgerufen wurde
        $destination = $_SESSION['redirectTo'] ?? C_BACKEND_URL .'dashboard/';
        unset($_SESSION['redirectTo'], $_SESSION['twoFactorSetup']);

        // Neue Session-ID, IP-Adresse und Browser merken: Schutz vor einer untergeschobenen oder gestohlenen Session
        session_regenerate_id(true);
        $_SESSION['sessionId'] = session_id();
        $_SESSION['lastIP'] = $_SERVER['REMOTE_ADDR'] ?? null;
        $_SESSION['lastUserAgent'] = $_SERVER['HTTP_USER_AGENT'] ?? null;

        try {
            $this->logins->open($login, $_SESSION['sessionId'], (string)$_SESSION['lastIP']);
        } catch( PDOException $e ) {
            error_log('PDO error LoginSession open: '. $e->getMessage());
            return null;
        }

        $this->extend();

        return $destination;
    }

    // Cookies setzen und bei jedem Aufruf verlängern: Die Anmeldung endet erst, wenn die Laufzeit aus
    // cbSessionStart() ohne Aktivität abgelaufen ist.
    public function extend(): void
    {
        $params = session_get_cookie_params();
        $expires = time() + $params['lifetime'];

        // Ohne Angabe einer Domain gilt das Cookie nur für den aktuellen Host. Eine aus dem Hostnamen berechnete
        // Domain verwirft der Browser z. B. bei IP-Adressen, Ports oder Endungen wie .co.uk.
        setcookie(cbCookieName('login'), session_id(), [
            'expires' => $expires,
            'path' => '/',
            'secure' => $params['secure'], // Wie beim Session-Cookie: Über HTTP verwirft der Browser ein "secure"-Cookie
            'httponly' => true, // Nicht über JavaScript zugänglich
            'samesite' => 'Lax', // SameSite-Attribut
        ]);

        // Session-Cookie: PHP setzt es nur beim Anlegen der Session und verlängert es nicht selbst
        setcookie(session_name(), session_id(), [
            'expires' => $expires,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'],
        ]);
    }

    // Abmelden. Danach gibt es eine neue, leere Session für das Formular.
    public function close(): void
    {
        setcookie(cbCookieName('login'), '', time() - 3600, '/', '', session_get_cookie_params()['secure'], true);

        try {
            $this->logins->close($_SESSION['sessionId']);
        } catch( PDOException $e ) {
            error_log('PDO error LoginSession close: '. $e->getMessage());
        }

        session_unset();
        session_destroy();
        session_start();
        session_regenerate_id(true);
    }
}
