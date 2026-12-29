<?php

namespace Cube\Login;

use Cube\Access\Access;
use Cube\Database\Repository;
use PDO;

/* Datenbankabfragen der Anmeldung */

final class LoginRepository extends Repository
{
    // Zuordnungen eines Kontos, mit denen man sich anmelden kann, Superadmin zuerst
    public function assignments(
        string $email
    ): array
    {
        return $this->run("SELECT ugc.`id`, ugc.`userId`, ugc.`clientId`, ugc.`type`, u.`password`, u.`lastClient` ". $this->usable('u.`email` = :email'), [
            ':email' => $email
        ])->fetchAll(PDO::FETCH_ASSOC);
    }

    // Darf diese Zuordnung (user_group_client.id) sich anmelden und gehört sie einem Superadmin?
    public function isSuperadmin(
        int $ugcId
    ): bool
    {
        return (bool)$this->run('SELECT ugc.`id` '. $this->usable("ugc.`id` = :ugcId AND ugc.`type` = 'superadmin'"), [':ugcId' => $ugcId])->fetchColumn();
    }

    // Wer mit dieser Session angemeldet ist, mit den Angaben für jede Seite. null = niemand (mehr)
    public function account(
        string $sessionId,
        string $ip
    ): ?array
    {
        return $this->run("SELECT ugc.`id` AS `ugcId`, ugc.`userId`, ugc.`type`, u.`lastClient`, u.`email`, u.`firstname`, u.`lastname`, u.`previewKey`, u.`dateFormat`, u.`timeFormat`,
( SELECT l.`htmlLang` FROM `{$this->prefix}languages` AS l WHERE l.`id` = u.`language` AND l.`status` = 1 ) AS `htmlLang`
". $this->usable('ugc.`session` = :sessionId AND ugc.`ip` = :ip') .' LIMIT 1', [
            ':sessionId' => $sessionId,
            ':ip' => $ip
        ])->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // Nur die Zuordnung zur Session (user_group_client.id), ohne den Zugang zu prüfen
    public function ugcId(
        string $sessionId,
        string $ip
    ): ?int
    {
        return (int)$this->run("SELECT `id` FROM `{$this->prefix}user_group_client` WHERE `session` = :sessionId AND `ip` = :ip AND `deleted` IS NULL LIMIT 1", [
            ':sessionId' => $sessionId,
            ':ip' => $ip
        ])->fetchColumn() ?: null;
    }

    // Mandanten, in denen sich ein Benutzer anmelden kann: ID => Name
    public function clientsOf(
        int $userId
    ): array
    {
        return $this->run('SELECT c.`id`, c.`name` '. $this->usable("ugc.`userId` = :userId AND ugc.`type` != 'superadmin'"), [':userId' => $userId])->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    // Superadmins öffnen auch inaktive Mandanten: ID => Name
    public function allClients(): array
    {
        return $this->run("SELECT `id`, `name` FROM `{$this->prefix}client` WHERE `deleted` IS NULL")->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    // Das Konto muss bestätigt und die Zuordnung aktiv sein, außer beim Superadmin auch Gruppe und Mandant
    private function usable(
        string $where
    ): string
    {
        return "FROM `{$this->prefix}user` AS u
INNER JOIN `{$this->prefix}user_group_client` AS ugc ON ugc.`userId` = u.`id` AND ugc.`deleted` IS NULL
LEFT JOIN `{$this->prefix}group` AS g ON g.`id` = ugc.`groupId` AND g.`clientId` = ugc.`clientId` AND g.`deleted` IS NULL
LEFT JOIN `{$this->prefix}client` AS c ON c.`id` = ugc.`clientId` AND c.`deleted` IS NULL
WHERE {$where} AND u.`verified` = 1 AND ". self::active('ugc') ." AND ( ugc.`type` = 'superadmin' OR ( ". self::active('g') .' AND '. self::active('c') ." ) )
ORDER BY ugc.`type`, ugc.`id`";
    }

    // Außerhalb einer Befristung gilt der umgekehrte Status
    private static function active(
        string $alias
    ): string
    {
        return "CASE WHEN ( {$alias}.`valid` = 'limited' AND ( {$alias}.`validFrom` > NOW() OR {$alias}.`validTill` < NOW() ) ) THEN {$alias}.`status` = 'inactive' ELSE {$alias}.`status` = 'active' END";
    }

    // Mandanten, die nicht im Papierkorb liegen
    public function countClients(): int
    {
        return (int)$this->run("SELECT COUNT(*) FROM `{$this->prefix}client` WHERE `deleted` IS NULL")->fetchColumn();
    }

    public function clientExists(
        int $id
    ): bool
    {
        return (bool)$this->run("SELECT `id` FROM `{$this->prefix}client` WHERE `id` = :id AND `deleted` IS NULL", [':id' => $id])->fetchColumn();
    }

    public function newestClient(): ?int
    {
        return (int)$this->run("SELECT `id` FROM `{$this->prefix}client` WHERE `deleted` IS NULL ORDER BY `created` DESC LIMIT 1")->fetchColumn() ?: null;
    }

    // Passwort eines bestätigten Kontos, null = gibt es nicht (mehr)
    public function passwordHash(
        int $userId
    ): ?string
    {
        $hash = $this->run("SELECT `password` FROM `{$this->prefix}user` WHERE `id` = :userId AND `verified` = 1", [':userId' => $userId])->fetchColumn();

        return is_string($hash) ? $hash : null;
    }

    // Session eintragen und den geöffneten Mandanten am Konto merken
    public function open(
        Login $login,
        string $sessionId,
        string $ip
    ): void
    {
        $this->startSession($login->ugcId, $sessionId, $ip);

        $this->run("UPDATE `{$this->prefix}user` SET `previewKey` = :previewKey, `lastClient` = :clientId WHERE `id` = :userId", [
            ':previewKey' => bin2hex(random_bytes(50)),
            ':clientId' => $login->clientId,
            ':userId' => $login->userId
        ]);
    }

    // Angemeldeten Benutzer in einen anderen Mandanten versetzen. Session und Mandant ändern sich nur gemeinsam.
    // Darf er sich dort nicht anmelden, passiert nichts.
    public function switchClient(
        Access $access,
        int $clientId,
        string $sessionId,
        string $ip
    ): void
    {
        $this->transaction(function() use ( $access, $clientId, $sessionId, $ip ): void
        {
            // Superadmins haben nur eine Zuordnung für alle Mandanten, bei allen anderen zieht die Session um
            if( !$access->isSuperadmin() )
            {
                $ugcId = $this->run('SELECT ugc.`id` '. $this->usable('ugc.`userId` = :userId AND ugc.`clientId` = :clientId') .' LIMIT 1', [
                    ':userId' => $access->userId(),
                    ':clientId' => $clientId
                ])->fetchColumn();

                if( $ugcId === false ) {
                    return;
                }

                $this->close($sessionId);
                $this->startSession((int)$ugcId, $sessionId, $ip);
            }

            $this->run("UPDATE `{$this->prefix}user` SET `lastClient` = :clientId WHERE `id` = :userId", [
                ':clientId' => $clientId,
                ':userId' => $access->userId()
            ]);
        });
    }

    // SessionGuard erkennt den Benutzer an Session und IP-Adresse
    private function startSession(
        int $ugcId,
        string $sessionId,
        string $ip
    ): void
    {
        $this->run("UPDATE `{$this->prefix}user_group_client` SET `lastLogin` = NOW(), `lastAction` = NOW(), `ip` = :ip, `session` = :sessionId WHERE `id` = :ugcId", [
            ':ip' => $ip,
            ':sessionId' => $sessionId,
            ':ugcId' => $ugcId
        ]);
    }

    public function close(
        string $sessionId
    ): void
    {
        $this->run("UPDATE `{$this->prefix}user_group_client` SET `ip` = NULL, `session` = NULL WHERE `session` = :sessionId", [':sessionId' => $sessionId]);
    }
}
