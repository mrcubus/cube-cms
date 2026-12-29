<?php

namespace Cube\Security;

use Cube\Database\Repository;
use PDO;

/* Pflicht zur Zwei-Faktor-Anmeldung in der Datenbank. Sie gilt für alle Mandanten. */

// Gelesen wird die Stufe mit cbTwoFactorPolicyRead(), das auch SessionGuard nutzt.
final class SecurityRepository extends Repository
{
    // Freiwillig, Pflicht für Admins und Superadmins, Pflicht für alle
    public const POLICIES = ['none', 'admin', 'all'];

    public function savePolicy(
        string $policy  # Eine der POLICIES
    ): void
    {
        $this->run("INSERT INTO `{$this->prefix}system` (`name`, `value`, `changed`) VALUES ('twoFactorRequired', :value, NOW())
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), `changed` = VALUES(`changed`)", [':value' => $policy]);
    }

    // Aktive Konten aller Mandanten, bei denen die Zwei-Faktor-Anmeldung fehlt: Superadmins zuerst, dann Admins, dann alle
    // anderen. Eingeladene Konten ohne Passwort und inaktive Konten fehlen in der Liste, sie können sich nicht anmelden.
    // Rückgabe: ['items' => Konten der Seite, 'missing' => Anzahl ohne, 'total' => Anzahl aller aktiven Konten]
    public function unprotectedAccounts(
        int $page,
        int $itemsPerPage
    ): array
    {
        $from = "FROM `{$this->prefix}user` AS u
INNER JOIN `{$this->prefix}user_group_client` AS ugc ON
    ugc.`userId` = u.`id` AND
    ugc.`deleted` IS NULL AND
    CASE WHEN ( ugc.`valid` = 'limited' AND ( ugc.`validFrom` > NOW() OR ugc.`validTill` < NOW() ) ) THEN ugc.`status` = 'inactive'
         ELSE ugc.`status` = 'active'
         END
LEFT JOIN `{$this->prefix}client` AS c ON c.`id` = ugc.`clientId` AND c.`deleted` IS NULL
LEFT JOIN `{$this->prefix}user_totp` AS t ON t.`userId` = u.`id`
WHERE u.`verified` = 1 AND ( ugc.`type` = 'superadmin' OR c.`id` IS NOT NULL )";

        $count = $this->run("SELECT COUNT(DISTINCT u.`id`) AS `total`, COUNT(DISTINCT CASE WHEN t.`userId` IS NULL THEN u.`id` END) AS `missing` {$from}")->fetch(PDO::FETCH_ASSOC);
        $offset = ( $page - 1 ) * $itemsPerPage;

        return [
            'items' => $this->run("SELECT
    u.`firstname`,
    u.`lastname`,
    u.`email`,
    CASE WHEN MAX(ugc.`type` = 'superadmin') THEN 'superadmin' WHEN MAX(ugc.`type` = 'admin') THEN 'admin' ELSE 'user' END AS `type`,
    MAX(ugc.`lastLogin`) AS `lastLogin`,
    GROUP_CONCAT(DISTINCT c.`name` ORDER BY c.`name` SEPARATOR ', ') AS `clients`
{$from} AND t.`userId` IS NULL
GROUP BY u.`id`, u.`firstname`, u.`lastname`, u.`email`
ORDER BY MAX(ugc.`type` = 'superadmin') DESC, MAX(ugc.`type` = 'admin') DESC, u.`lastname` ASC, u.`firstname` ASC, u.`id` ASC
LIMIT {$offset}, {$itemsPerPage}")->fetchAll(PDO::FETCH_ASSOC),
            'missing' => (int)$count['missing'],
            'total' => (int)$count['total']
        ];
    }
}