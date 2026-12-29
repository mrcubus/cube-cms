<?php

namespace Cube\Superadmin;

use Cube\Database\Repository;
use Cube\Overview\ListState;
use Cube\User\AccountRepository;
use Cube\User\User;
use Cube\User\UserOverview;
use PDO;

/* Superadmins in der Datenbank. Alle Abfragen für ihre Zuordnung stehen hier, die für das Konto in AccountRepository. */

// Ein Superadmin ist ein Konto (Tabelle user) mit einer Zuordnung vom Typ "superadmin" ohne Gruppe und Mandant
// (Tabelle user_group_client, $id). Jede Abfrage gilt nur für diesen Typ.
final class SuperadminRepository extends Repository
{
    // Erlaubte Sortierfelder: [Feld in der Adresse => Spalte]. Bei Personen (@) gilt die Reihenfolge der Namen in der Sprache.
    private const SORT = [
        'changed'   => 'ugc.`changed`',
        'changedBy' => '@changer',
        'created'   => 'ugc.`created`',
        'createdBy' => '@creator',
        'email'     => 'u.`email`',
        'id'        => 'u.`id`',
        'name'      => '@u',
        'status'    => '`status`'
    ];

    public function __construct(
        PDO $pdo,
        string $prefix,
        private readonly AccountRepository $accounts
    )
    {
        parent::__construct($pdo, $prefix);
    }

    public static function sortFields(): array
    {
        return array_keys(self::SORT);
    }



    // Lesen ---------------------------------------------------------------------------------------

    public function find(
        int $id
    ): ?User
    {
        $row = $this->run("SELECT u.*, ugc.* FROM `{$this->prefix}user_group_client` AS ugc INNER JOIN `{$this->prefix}user` AS u ON u.`id` = ugc.`userId` WHERE ugc.`id` = :id AND ugc.`type` = 'superadmin' LIMIT 1", [':id' => $id])->fetch(PDO::FETCH_ASSOC);

        return $row ? User::fromRow($row) : null;
    }

    // Wer hat den Superadmin wann angelegt und zuletzt geändert?
    // Rückgabe: ['created' => [...], 'changed' => [...]] mit date, ugcId, deleted, firstname, lastname (ugcId null = unbekannt)
    public function history(
        int $id
    ): array
    {
        $history = [];

        foreach( ['created', 'changed'] as $event ) {
            $history[$event] = $this->run("SELECT ugc.`{$event}` AS `date`, by_ugc.`id` AS `ugcId`, by_ugc.`deleted`, u.`firstname`, u.`lastname`
FROM `{$this->prefix}user_group_client` AS ugc
LEFT JOIN `{$this->prefix}user_group_client` AS by_ugc ON by_ugc.`id` = ugc.`{$event}By` AND by_ugc.`type` = 'superadmin'
LEFT JOIN `{$this->prefix}user` AS u ON u.`id` = by_ugc.`userId`
WHERE ugc.`id` = :id AND ugc.`type` = 'superadmin'", [':id' => $id])->fetch(PDO::FETCH_ASSOC) ?: ['date' => null, 'ugcId' => null];
        }

        return $history;
    }

    public function hasTrash(): bool
    {
        return (bool)$this->run("SELECT `id` FROM `{$this->prefix}user_group_client` WHERE `type` = 'superadmin' AND `deleted` = 1 LIMIT 1")->fetchColumn();
    }

    // Hat ein anderes Konto außerhalb des Papierkorbs dieselbe Adresse? Auch eine vorgemerkte zählt, auf beiden Seiten.
    public function hasEmailConflict(
        User $user
    ): bool
    {
        $emails = array_values(array_filter([$user->email, $user->emailPending], fn(?string $email) => $email !== null));
        $placeholders = implode(', ', array_fill(0, count($emails), '?'));

        return (bool)$this->run("SELECT u.`id` FROM `{$this->prefix}user` AS u INNER JOIN `{$this->prefix}user_group_client` AS ugc ON ugc.`userId` = u.`id` AND ugc.`deleted` IS NULL WHERE u.`id` != ? AND ( u.`email` IN ({$placeholders}) OR u.`emailPending` IN ({$placeholders}) ) LIMIT 1", [$user->accountId, ...$emails, ...$emails])->fetchColumn();
    }



    // Übersicht -----------------------------------------------------------------------------------

    // Superadmins einer Seite. $search ist die aktive Suche, siehe SearchCriteria, leer = keine.
    // Rückgabe: ['items' => [user.id => Zeile für cbBuildTable()], 'total' => Anzahl aller Treffer]
    public function page(
        ListState $list,
        array $search,
        array $lang
    ): array
    {
        [$where, $params] = UserOverview::criteria()->append(
            "ugc.`type` = 'superadmin' AND ugc.`deleted` ". ( $list->view === 'trash' ? '= 1' : 'IS NULL' ),
            [],
            $search
        );
        $from = "FROM `{$this->prefix}user_group_client` AS ugc INNER JOIN `{$this->prefix}user` AS u ON u.`id` = ugc.`userId`";
        $status = UserOverview::STATUS;

        $rows = $this->run("SELECT
    ugc.`id` AS `ugcId`,
    u.`id`,
    u.`firstname`,
    u.`lastname`,
    u.`email`,
    IF( u.`verified` IS NULL, 'unconfirmed', {$status} ) AS `status`,
    ugc.`created`,
    ugc.`changed`,
    creator.`firstname` AS `creatorFirstname`,
    creator.`lastname` AS `creatorLastname`,
    changer.`firstname` AS `changerFirstname`,
    changer.`lastname` AS `changerLastname`
{$from}
LEFT JOIN `{$this->prefix}user_group_client` AS created_ugc ON created_ugc.`id` = ugc.`createdBy`
LEFT JOIN `{$this->prefix}user` AS creator ON creator.`id` = created_ugc.`userId`
LEFT JOIN `{$this->prefix}user_group_client` AS changed_ugc ON changed_ugc.`id` = ugc.`changedBy`
LEFT JOIN `{$this->prefix}user` AS changer ON changer.`id` = changed_ugc.`userId`
WHERE {$where}
ORDER BY {$this->order($list, $lang)}
LIMIT {$list->offset()}, {$list->itemsPerPage}", $params)->fetchAll(PDO::FETCH_ASSOC);

        $items = [];

        foreach( $rows as $row ) {
            $items[$row['id']] = [
                'name' => User::nameOf($row, $lang),
                'createdBy' => User::nameOf(['firstname' => $row['creatorFirstname'], 'lastname' => $row['creatorLastname']], $lang),
                'changedBy' => User::nameOf(['firstname' => $row['changerFirstname'], 'lastname' => $row['changerLastname']], $lang)
            ] + $row;
        }

        return [
            'items' => $items,
            'total' => (int)$this->run("SELECT COUNT(*) {$from} WHERE {$where}", $params)->fetchColumn()
        ];
    }

    // Bei gleichen Werten entscheidet die ID. Sonst könnte jemand beim Blättern zweimal oder gar nicht erscheinen.
    private function order(
        ListState $list,
        array $lang
    ): string
    {
        $column = self::SORT[$list->sort];

        $columns = $column[0] === '@'
            ? array_map(fn(string $part) => substr($column, 1) .".`{$part}`", $lang['nameFormat']['structure'])
            : [$column];

        return implode(', ', array_map(fn(string $column) => "{$column} {$list->order}", [...$columns, 'ugc.`id`']));
    }



    // Speichern -----------------------------------------------------------------------------------

    // Konto zum Superadmin machen. Rückgabe: ID der Zuordnung
    public function assign(
        int $accountId,
        array $columns,
        int $ugcId
    ): int
    {
        [$set, $params] = $this->set($columns + ['userId' => $accountId, 'createdBy' => $ugcId]);
        $this->run("INSERT INTO `{$this->prefix}user_group_client` SET {$set}, `type` = 'superadmin', `created` = NOW()", $params);

        return (int)$this->pdo->lastInsertId();
    }

    public function updateAssignment(
        int $id,
        array $columns,
        int $ugcId
    ): void
    {
        [$set, $params] = $this->set($columns + ['changedBy' => $ugcId]);
        $this->run("UPDATE `{$this->prefix}user_group_client` SET {$set}, `changed` = NOW() WHERE `id` = :id AND `type` = 'superadmin'", $params + [':id' => $id]);
    }



    // Papierkorb ----------------------------------------------------------------------------------

    public function moveToTrash(
        int $id,
        int $ugcId
    ): void
    {
        $this->run("UPDATE `{$this->prefix}user_group_client` SET `deleted` = 1, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `type` = 'superadmin' AND `deleted` IS NULL", [
            ':ugcId' => $ugcId,
            ':id' => $id
        ]);
    }

    // Wiederhergestellte Superadmins sind inaktiv, bis sie jemand wieder freischaltet. false = nicht (mehr) im Papierkorb
    public function restore(
        User $user,
        int $ugcId
    ): bool
    {
        return $this->transaction(function() use ( $user, $ugcId ): bool
        {
            $restored = $this->run("UPDATE `{$this->prefix}user_group_client` SET `deleted` = NULL, `status` = 'inactive', `valid` = 'permanent', `validFrom` = NULL, `validTill` = NULL, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `type` = 'superadmin' AND `deleted` = 1", [
                ':ugcId' => $ugcId,
                ':id' => $user->id
            ])->rowCount() === 1;

            if( $restored ) {
                $this->accounts->raiseVersion($user->accountId);
            }

            return $restored;
        });
    }

    // Endgültig aus dem Papierkorb löschen, ohne $id alle. Das Konto bleibt, wenn es noch zu einem Mandanten gehört.
    public function deleteFinal(
        ?int $id = null
    ): void
    {
        $this->transaction(function() use ( $id ): void
        {
            $from = "FROM `{$this->prefix}user_group_client` WHERE `type` = 'superadmin' AND `deleted` = 1". ( $id === null ? '' : " AND `id` = :id" );
            $params = $id === null ? [] : [':id' => $id];

            // Gesperrt lesen: Zwischen Lesen und Löschen darf nichts dazukommen
            $accountIds = $this->run("SELECT `userId` {$from} FOR UPDATE", $params)->fetchAll(PDO::FETCH_COLUMN);

            $this->run("DELETE {$from}", $params);
            $this->accounts->deleteOrphans($accountIds);
        });
    }
}
