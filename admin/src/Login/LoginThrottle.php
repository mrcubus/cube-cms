<?php

namespace Cube\Login;

use Cube\Database\Repository;
use PDOException;

/* Sperre nach zu vielen Fehlversuchen (Brute-Force-Schutz), Zähler in der Tabelle login_attempts */

// Gezählt wird
// - pro IP-Adresse:             über alle Konten hinweg (bremst das Durchprobieren vieler Konten)
// - pro Konto und IP-Adresse:   niedrige Grenze, sperrt nur diese Adresse. So kann niemand ein fremdes Konto für alle sperren.
// - pro Konto insgesamt:        hohe Grenze, greift erst bei einem Angriff von vielen Adressen aus
// Den Code der Zwei-Faktor-Anmeldung zählt cbTwoFactorCheck() getrennt.
final class LoginThrottle extends Repository
{
    // Versuch zählen, immer VOR der Prüfung der Zugangsdaten. true = gesperrt, dann gar nicht erst prüfen.
    public function isLocked(
        string $email
    ): bool
    {
        include_once C_BACKEND_PATH .'function/function.cbLoginAttemptCount.php';
        $locked = false;

        try {
            foreach( [...self::accountLimits($email), ...self::ipLimit()] as $name => [$attempts, $minutes] ) {
                $locked = cbLoginAttemptCount($this->pdo, $name, $attempts, $minutes) || $locked;
            }
        } catch( PDOException $e ) {
            error_log('PDO error LoginThrottle isLocked: '. $e->getMessage());
        }

        return $locked;
    }

    // Nach richtigen Zugangsdaten. Bei der IP-Adresse zählt nur dieser Versuch nicht: Frühere Fehlversuche bleiben, sonst könnte
    // ein Angreifer sie mit einem eigenen Konto zurücksetzen.
    public function succeeded(
        string $email
    ): void
    {
        $this->unlock($email);

        try {
            // `attempts` ist UNSIGNED: nicht unter 0 rechnen
            $this->run("UPDATE `{$this->prefix}login_attempts` SET `attempts` = CASE WHEN `attempts` > 0 THEN `attempts` - 1 ELSE 0 END WHERE `identifier` = :name", [
                ':name' => array_key_first(self::ipLimit())
            ]);
        } catch( PDOException $e ) {
            error_log('PDO error LoginThrottle succeeded: '. $e->getMessage());
        }
    }

    // Sperre des Kontos aufheben, die der IP-Adresse bleibt
    public function unlock(
        string $email
    ): void
    {
        try {
            foreach( array_keys(self::accountLimits($email)) as $name ) {
                $this->run("DELETE FROM `{$this->prefix}login_attempts` WHERE `identifier` = :name", [':name' => $name]);
            }
        } catch( PDOException $e ) {
            error_log('PDO error LoginThrottle unlock: '. $e->getMessage());
        }
    }

    // [Name des Zählers => [erlaubte Versuche, Dauer der Sperre in Minuten]]
    private static function ipLimit(): array
    {
        return ['ip:'. self::ip() => [C_LOGIN_MAX_ATTEMPTS_IP, C_LOGIN_LOCK_MINUTES_IP]];
    }

    // Ohne E-Mail-Adresse gibt es keinen Zähler für das Konto
    private static function accountLimits(
        string $email
    ): array
    {
        // Die Spalte hat 191 Zeichen, eine echte Adresse ist praktisch nie so lang
        $email = mb_substr(mb_strtolower(trim($email)), 0, 140);

        // Ältere config.php kennen die Grenzen für das ganze Konto noch nicht
        return $email === '' ? [] : [
            'acc:'. self::ip() .'|'. $email => [C_LOGIN_MAX_ATTEMPTS_ACCOUNT, C_LOGIN_LOCK_MINUTES_ACCOUNT],
            $email => [
                defined('C_LOGIN_MAX_ATTEMPTS_ACCOUNT_TOTAL') ? C_LOGIN_MAX_ATTEMPTS_ACCOUNT_TOTAL : 50,
                defined('C_LOGIN_LOCK_MINUTES_ACCOUNT_TOTAL') ? C_LOGIN_LOCK_MINUTES_ACCOUNT_TOTAL : 15
            ]
        ];
    }

    private static function ip(): string
    {
        return mb_substr($_SERVER['REMOTE_ADDR'] ?? 'unknown', 0, 45);
    }
}
