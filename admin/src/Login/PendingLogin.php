<?php

namespace Cube\Login;

use PDOException;

/* Anmeldung zwischen Passwort und Code der Zwei-Faktor-Anmeldung */

// Bis der Code stimmt, ist niemand angemeldet: Der Zwischenstand steht nur in der Session, nicht in der Datenbank (siehe SessionGuard).
final class PendingLogin
{
    private const KEY = 'twoFactor';
    private const SECONDS = 600;

    public function __construct(
        private readonly LoginRepository $logins
    ) {}

    public function start(
        Login $login
    ): void
    {
        $_SESSION[self::KEY] = [
            'ugcId' => $login->ugcId,
            'userId' => $login->userId,
            'clientId' => $login->clientId,
            'password' => hash('sha256', $login->passwordHash),
            'expires' => time() + self::SECONDS
        ] + self::browser();
    }

    // null = keiner oder nicht mehr gültig: Nach zehn Minuten, bei anderer IP-Adresse, anderem Browser oder geändertem Passwort
    // beginnt die Anmeldung von vorn
    public function current(): ?Login
    {
        $pending = $_SESSION[self::KEY] ?? null;

        if( !is_array($pending) ) {
            return null;
        }

        try {
            $passwordHash = $this->logins->passwordHash($pending['userId']);
        } catch( PDOException $e ) {
            error_log('PDO error PendingLogin current: '. $e->getMessage());
            $passwordHash = null;
        }

        if(
            $pending['expires'] < time() ||
            array_intersect_key($pending, self::browser()) !== self::browser() ||
            $passwordHash === null ||
            !hash_equals($pending['password'], hash('sha256', $passwordHash))
        ) {
            $this->cancel();
            return null;
        }

        return new Login($pending['ugcId'], $pending['userId'], $pending['clientId'], $passwordHash);
    }

    public function cancel(): void
    {
        unset($_SESSION[self::KEY]);
    }

    private static function browser(): array
    {
        return [
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            'userAgent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ];
    }
}
