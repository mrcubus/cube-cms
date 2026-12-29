<?php

namespace Cube\Login;

use Cube\Database\Repository;
use Cube\User\AccountRepository;
use PDO;

/* Links aus E-Mails einlösen: neues Passwort, Einladung, neue E-Mail-Adresse */

// $userId ist immer user.id, ein Passwort und eine E-Mail-Adresse gelten in allen Mandanten.
final class LinkRepository extends Repository
{
    // Konto zu einem Link: ['email' => ..., 'emailPending' => ..., 'language' => z.B. de-DE oder null]
    public function account(
        int $userId
    ): ?array
    {
        return $this->run("SELECT u.`email`, u.`emailPending`, l.`htmlLang` AS `language` FROM `{$this->prefix}user` AS u LEFT JOIN `{$this->prefix}languages` AS l ON l.`id` = u.`language` AND l.`status` = 1 WHERE u.`id` = :userId LIMIT 1", [
            ':userId' => $userId
        ])->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // Neues Passwort speichern. Rückgabe: false = Der Link wurde inzwischen verwendet, ersetzt oder ist abgelaufen
    public function setPassword(
        int $userId,
        string $token,
        string $type,  # passwordReset oder invite
        string $passwordHash
    ): bool
    {
        return $this->transaction(function() use ( $userId, $token, $type, $passwordHash ): bool
        {
            if( !$this->redeem($userId, $token, $type) ) {
                return false;
            }

            // Wer den Link aus seinem Postfach öffnet, hat damit auch die E-Mail-Adresse bestätigt
            $this->run("UPDATE `{$this->prefix}user` SET `password` = :password, `passwordLastUpdate` = NOW(), `verified` = 1 WHERE `id` = :userId", [
                ':password' => $passwordHash,
                ':userId' => $userId
            ]);

            $this->deleteLinks($userId, ['passwordReset', 'invite']);

            $accounts = new AccountRepository($this->pdo, $this->prefix);
            if( $accounts->dropOwnEmailChange($userId) ) {
                $this->forgetNewEmail($userId);
            }

            // Bestehende Anmeldungen in allen Mandanten beenden
            $this->run("UPDATE `{$this->prefix}user_group_client` SET `session` = NULL WHERE `userId` = :userId", [':userId' => $userId]);

            return true;
        });
    }

    // Vorgemerkte E-Mail-Adresse übernehmen. Rückgabe: die bisherige, null = Der Link gilt nicht mehr oder die Änderung wurde abgebrochen.
    // Gehört die Adresse inzwischen einem anderen Konto, meldet die Datenbank Fehler 1062 (die Spalte ist eindeutig).
    public function confirmEmail(
        int $userId,
        string $token
    ): ?string
    {
        return $this->transaction(function() use ( $userId, $token ): ?string
        {
            if( !$this->redeem($userId, $token, 'emailConfirm') ) {
                return null;
            }

            $email = (string)$this->run("SELECT `email` FROM `{$this->prefix}user` WHERE `id` = :userId LIMIT 1 FOR UPDATE", [':userId' => $userId])->fetchColumn();

            $changed = $this->run("UPDATE `{$this->prefix}user` SET `email` = `emailPending`, `emailPending` = NULL, `verified` = 1, `version` = `version`+1 WHERE `id` = :userId AND `emailPending` IS NOT NULL", [
                ':userId' => $userId
            ])->rowCount();

            if( $changed !== 1 ) {
                return null;
            }

            // Passwort-Links und Einladungen gingen an die alte Adresse: Wer das alte Postfach lesen kann, darf kein Passwort mehr setzen
            $this->deleteLinks($userId, ['emailConfirm', 'passwordReset', 'invite']);

            return $email;
        });
    }

    // Änderung verwerfen, die bisherige Adresse bleibt
    public function cancelEmailChange(
        int $userId
    ): void
    {
        $this->transaction(function() use ( $userId ): void {
            $this->forgetNewEmail($userId);
            $this->deleteLinks($userId, ['emailConfirm']);
        });
    }

    // Jeder Link gilt nur einmal. Immer als Erstes: Bei zwei gleichzeitigen Aufrufen mit demselben Link löscht ihn nur einer.
    private function redeem(
        int $userId,
        string $token,
        string $type
    ): bool
    {
        return $this->run("DELETE FROM `{$this->prefix}user_token` WHERE `tokenHash` = :tokenHash AND `type` = :type AND `userId` = :userId AND `expires` >= NOW()", [
            ':tokenHash' => hash('sha256', $token),
            ':type' => $type,
            ':userId' => $userId
        ])->rowCount() === 1;
    }

    private function deleteLinks(
        int $userId,
        array $types
    ): void
    {
        $placeholders = implode(', ', array_fill(0, count($types), '?'));

        $this->run("DELETE FROM `{$this->prefix}user_token` WHERE `userId` = ? AND `type` IN ({$placeholders})", [$userId, ...$types]);
    }

    private function forgetNewEmail(
        int $userId
    ): void
    {
        $this->run("UPDATE `{$this->prefix}user` SET `emailPending` = NULL WHERE `id` = :userId", [':userId' => $userId]);
    }
}
