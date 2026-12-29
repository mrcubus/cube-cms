<?php

namespace Cube\Client;

use Cube\Database\Repository;
use Cube\Overview\ListState;
use Cube\Overview\SearchCriteria;
use Cube\User\AccountRepository;
use Cube\User\User;
use PDO;

/* Mandanten in der Datenbank. Alle Abfragen des Bereichs stehen hier. */

final class ClientRepository extends Repository
{
    // Erlaubte Sortierfelder: [Feld in der Adresse => Spalte]. Bei Personen (@) gilt die Reihenfolge der Namen in der Sprache.
    private const SORT = [
        'changed'   => 'c.`changed`',
        'changedBy' => '@changer',
        'created'   => 'c.`created`',
        'createdBy' => '@creator',
        'id'        => 'c.`id`',
        'name'      => 'c.`name`',
        'status'    => '`status`'
    ];

    // Status mit Frist: Außerhalb des Zeitraums gilt das Gegenteil
    private const STATUS = "CASE WHEN c.`valid` = 'limited' AND ( c.`validFrom` > NOW() OR c.`validTill` < NOW() ) THEN IF( c.`status` = 'active', 'inactive', 'active' ) ELSE c.`status` END";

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
    ): ?Client
    {
        $row = $this->run("SELECT * FROM `{$this->prefix}client` WHERE `id` = :id LIMIT 1", [':id' => $id])->fetch(PDO::FETCH_ASSOC);

        return $row ? Client::fromRow($row) : null;
    }

    // Welcher Superadmin hat den Mandanten wann angelegt und zuletzt geändert?
    // Rückgabe: ['created' => [...], 'changed' => [...]] mit date, ugcId, deleted, firstname, lastname (ugcId null = unbekannt)
    public function history(
        int $id
    ): array
    {
        $history = [];

        foreach( ['created', 'changed'] as $event ) {
            $history[$event] = $this->run("SELECT c.`{$event}` AS `date`, ugc.`id` AS `ugcId`, ugc.`deleted`, u.`firstname`, u.`lastname`
FROM `{$this->prefix}client` AS c
LEFT JOIN `{$this->prefix}user_group_client` AS ugc ON ugc.`id` = c.`{$event}By` AND ugc.`type` = 'superadmin'
LEFT JOIN `{$this->prefix}user` AS u ON u.`id` = ugc.`userId`
WHERE c.`id` = :id", [':id' => $id])->fetch(PDO::FETCH_ASSOC) ?: ['date' => null, 'ugcId' => null];
        }

        return $history;
    }

    public function hasTrash(): bool
    {
        return (bool)$this->run("SELECT `id` FROM `{$this->prefix}client` WHERE `deleted` = 1 LIMIT 1")->fetchColumn();
    }

    // Hat ein anderer Mandant außerhalb des Papierkorbs die Domain?
    public function domainTaken(
        string $domain,
        ?int $exceptId
    ): bool
    {
        return (bool)$this->run("SELECT `id` FROM `{$this->prefix}client` WHERE `domain` = :domain AND `id` != :id AND `deleted` IS NULL LIMIT 1", [
            ':domain' => $domain,
            ':id' => $exceptId ?? 0
        ])->fetchColumn();
    }



    // Übersicht -----------------------------------------------------------------------------------

    // Mandanten einer Seite. $search ist die aktive Suche, siehe SearchCriteria, leer = keine.
    // Rückgabe: ['items' => [ID => Zeile für cbBuildTable()], 'total' => Anzahl aller Treffer]
    public function page(
        ListState $list,
        array $search,
        array $lang
    ): array
    {
        [$where, $params] = SearchCriteria::table('c', ['domain', 'name', 'port', 'protocol'], ['status' => '('. self::STATUS .')'])->append(
            'c.`deleted` '. ( $list->view === 'trash' ? '= 1' : 'IS NULL' ),
            [],
            $search
        );
        $status = self::STATUS;

        $rows = $this->run("SELECT
    c.`id`,
    c.`name`,
    {$status} AS `status`,
    c.`created`,
    c.`changed`,
    creator.`firstname` AS `creatorFirstname`,
    creator.`lastname` AS `creatorLastname`,
    changer.`firstname` AS `changerFirstname`,
    changer.`lastname` AS `changerLastname`
FROM `{$this->prefix}client` AS c
LEFT JOIN `{$this->prefix}user_group_client` AS created_ugc ON created_ugc.`id` = c.`createdBy` AND created_ugc.`type` = 'superadmin'
LEFT JOIN `{$this->prefix}user` AS creator ON creator.`id` = created_ugc.`userId`
LEFT JOIN `{$this->prefix}user_group_client` AS changed_ugc ON changed_ugc.`id` = c.`changedBy` AND changed_ugc.`type` = 'superadmin'
LEFT JOIN `{$this->prefix}user` AS changer ON changer.`id` = changed_ugc.`userId`
WHERE {$where}
ORDER BY {$this->order($list, $lang)}
LIMIT {$list->offset()}, {$list->itemsPerPage}", $params)->fetchAll(PDO::FETCH_ASSOC);

        $items = [];

        foreach( $rows as $row ) {
            $items[$row['id']] = [
                'createdBy' => User::nameOf(['firstname' => $row['creatorFirstname'], 'lastname' => $row['creatorLastname']], $lang),
                'changedBy' => User::nameOf(['firstname' => $row['changerFirstname'], 'lastname' => $row['changerLastname']], $lang)
            ] + $row;
        }

        return [
            'items' => $items,
            'total' => (int)$this->run("SELECT COUNT(*) FROM `{$this->prefix}client` AS c WHERE {$where}", $params)->fetchColumn()
        ];
    }

    // Bei gleichen Werten entscheidet die ID. Sonst könnte ein Mandant beim Blättern zweimal oder gar nicht erscheinen.
    private function order(
        ListState $list,
        array $lang
    ): string
    {
        $column = self::SORT[$list->sort];

        $columns = $column[0] === '@'
            ? array_map(fn(string $part) => substr($column, 1) .".`{$part}`", $lang['nameFormat']['structure'])
            : [$column];

        return implode(', ', array_map(fn(string $column) => "{$column} {$list->order}", [...$columns, 'c.`id`']));
    }



    // Speichern -----------------------------------------------------------------------------------

    // Rückgabe: ID des neuen Mandanten
    public function insert(
        array $columns,
        int $ugcId
    ): int
    {
        return $this->transaction(function() use ( $columns, $ugcId ): int
        {
            [$set, $params] = $this->set($columns + ['createdBy' => $ugcId]);
            $this->run("INSERT INTO `{$this->prefix}client` SET {$set}, `version` = 1, `created` = NOW()", $params);
            $id = (int)$this->pdo->lastInsertId();

            // Der einzige Mandant wird gleich für alle Superadmins aktiv, die noch keinen haben
            if( !$this->run("SELECT `id` FROM `{$this->prefix}client` WHERE `id` != :id AND `deleted` IS NULL LIMIT 1", [':id' => $id])->fetchColumn() ) {
                $this->run("UPDATE `{$this->prefix}user` AS u INNER JOIN `{$this->prefix}user_group_client` AS ugc ON ugc.`userId` = u.`id` AND ugc.`type` = 'superadmin' SET u.`lastClient` = :id WHERE u.`lastClient` IS NULL", [':id' => $id]);
            }

            return $id;
        });
    }

    public function update(
        int $id,
        array $columns,
        bool $raiseVersion,
        int $ugcId
    ): void
    {
        [$set, $params] = $this->set($columns + ['changedBy' => $ugcId]);
        $version = $raiseVersion ? ', `version` = COALESCE(`version`, 0)+1' : '';

        $this->run("UPDATE `{$this->prefix}client` SET {$set}, `changed` = NOW(){$version} WHERE `id` = :id AND `deleted` IS NULL", $params + [':id' => $id]);
    }



    // Papierkorb ----------------------------------------------------------------------------------

    public function moveToTrash(
        int $id,
        int $ugcId
    ): void
    {
        $this->transaction(function() use ( $id, $ugcId ): void
        {
            $this->run("UPDATE `{$this->prefix}client` SET `deleted` = 1, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `deleted` IS NULL", [
                ':ugcId' => $ugcId,
                ':id' => $id
            ]);

            $this->switchAwayFrom([$id]);
        });
    }

    // Wiederhergestellte Mandanten sind inaktiv, bis sie jemand wieder freischaltet
    public function restore(
        int $id,
        int $ugcId
    ): void
    {
        $this->run("UPDATE `{$this->prefix}client` SET `deleted` = NULL, `status` = 'inactive', `valid` = 'permanent', `validFrom` = NULL, `validTill` = NULL, `changed` = NOW(), `changedBy` = :ugcId, `version` = COALESCE(`version`, 0)+1 WHERE `id` = :id AND `deleted` = 1", [
            ':ugcId' => $ugcId,
            ':id' => $id
        ]);
    }

    // Endgültig aus dem Papierkorb löschen, ohne $id alle. Rückgabe: IDs der gelöschten Mandanten
    //
    // Das meiste löscht die Datenbank mit (ON DELETE CASCADE), hier steht der Rest:
    // Felder und der zuletzt aktive Mandant würden nur geleert, Freigaben der Workflows verhindern das Löschen der
    // Prozesse, und Konten hängen nicht am Mandanten.
    public function deleteFinal(
        ?int $id = null
    ): array
    {
        return $this->transaction(function() use ( $id ): array
        {
            // Gesperrt lesen: Zwischen Lesen und Löschen darf nichts dazukommen
            $ids = array_map(intval(...), $this->run(
                "SELECT `id` FROM `{$this->prefix}client` WHERE `deleted` = 1". ( $id === null ? '' : " AND `id` = :id" ) ." FOR UPDATE",
                $id === null ? [] : [':id' => $id]
            )->fetchAll(PDO::FETCH_COLUMN));

            if( !$ids ) {
                return [];
            }

            $in = self::placeholders($ids);

            $this->run("DELETE FROM `{$this->prefix}fields` WHERE `clientId` IN ({$in})", $ids);
            $this->run("DELETE wa FROM `{$this->prefix}workflow_approval` AS wa INNER JOIN `{$this->prefix}workflow` AS w ON w.`id` = wa.`workflowId` WHERE w.`clientId` IN ({$in})", $ids);
            $this->switchAwayFrom($ids);

            $accountIds = $this->run("SELECT DISTINCT `userId` FROM `{$this->prefix}user_group_client` WHERE `clientId` IN ({$in})", $ids)->fetchAll(PDO::FETCH_COLUMN);

            $this->run("DELETE FROM `{$this->prefix}client` WHERE `id` IN ({$in})", $ids);

            // Konten, die jetzt zu keinem Mandanten mehr gehören
            $this->accounts->deleteOrphans($accountIds);

            return $ids;
        });
    }

    // Wer zuletzt in diesen Mandanten war, landet im zuletzt geänderten anderen
    private function switchAwayFrom(
        array $ids
    ): void
    {
        $in = self::placeholders($ids);

        $this->run("UPDATE `{$this->prefix}user` SET `lastClient` = (
    SELECT `id` FROM `{$this->prefix}client` WHERE `deleted` IS NULL AND `id` NOT IN ({$in}) ORDER BY `changed` DESC, `id` DESC LIMIT 1
) WHERE `lastClient` IN ({$in})", [...$ids, ...$ids]);
    }

    private static function placeholders(
        array $values
    ): string
    {
        return implode(', ', array_fill(0, count($values), '?'));
    }
}
