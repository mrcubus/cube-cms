<?php

namespace Cube\Login;

use PDOException;

/* Zugangsdaten prüfen */

// Meldet noch niemanden an: Danach folgt, falls eingeschaltet, der Code der Zwei-Faktor-Anmeldung und dann LoginSession::open().
final class Authenticator
{
    public function __construct(
        private readonly LoginRepository $logins
    ) {}

    // null = abgelehnt. Warum, erfährt der Benutzer nicht, sonst ließe sich herausfinden, welche Konten es gibt.
    public function check(
        string $email,
        string $password,
        string $clientId = ''  # Eingegebene Mandanten-ID, leer = keine
    ): ?Login
    {
        $clientId = trim($clientId);

        // Nur Ziffern: Die Datenbank würde z.B. "2abc" als 2 lesen
        if( $email === '' || $password === '' || ( $clientId !== '' && !ctype_digit($clientId) ) ) {
            return null;
        }

        try {
            $assignments = $this->logins->assignments($email);

            $hash = $assignments[0]['password'] ?? '';

            // Ohne Konto oder ohne Passwort trotzdem prüfen, siehe dummyHash()
            if( !password_verify($password, $hash === '' ? self::dummyHash() : $hash) || $hash === '' ) {
                return null;
            }

            return $assignments[0]['type'] === 'superadmin'
                ? $this->superadmin($assignments[0], (int)$clientId)
                : $this->member($assignments, (int)$clientId);
        } catch( PDOException $e ) {
            error_log('PDO error Authenticator check: '. $e->getMessage());
            return null;
        }
    }

    // Superadmins öffnen jeden Mandanten: den eingegebenen, sonst den zuletzt geöffneten, sonst den neuesten
    private function superadmin(
        array $assignment,
        int $wanted  # 0 = keiner eingegeben
    ): ?Login
    {
        if( $wanted > 0 ) {
            return $this->logins->clientExists($wanted) ? self::login($assignment, $wanted) : null;
        }

        $last = (int)$assignment['lastClient'];

        return self::login($assignment, $last > 0 && $this->logins->clientExists($last) ? $last : $this->logins->newestClient());
    }

    // Alle anderen nur ihre eigenen: den eingegebenen, sonst den zuletzt geöffneten, sonst den ersten
    private function member(
        array $assignments,
        int $wanted
    ): ?Login
    {
        $byClient = array_column($assignments, null, 'clientId');
        $assignment = $wanted > 0
            ? $byClient[$wanted] ?? null
            : $byClient[(int)$assignments[0]['lastClient']] ?? $assignments[0];

        return $assignment ? self::login($assignment, (int)$assignment['clientId']) : null;
    }

    private static function login(
        array $assignment,
        ?int $clientId
    ): Login
    {
        return new Login((int)$assignment['id'], (int)$assignment['userId'], $clientId, $assignment['password']);
    }

    // Hash eines unbekannten Passworts mit denselben Kosten wie die gespeicherten. Damit dauert die Prüfung auch ohne passendes
    // Konto gleich lang, sonst verriete die Antwortzeit, welche E-Mail-Adressen es gibt.
    private static function dummyHash(): string
    {
        return sprintf('$2y$%02d$9RunrckHjMsq2fzLosndXu7Sh4ThDOS4I2XfJm6eHiyc8ncsQjO8q', PASSWORD_BCRYPT_DEFAULT_COST);
    }
}
