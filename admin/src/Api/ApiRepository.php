<?php

namespace Cube\Api;

use Cube\Database\Repository;
use Cube\Overview\ListState;
use Cube\Overview\SearchCriteria;
use InvalidArgumentException;
use PDO;

/* API-Zugänge in der Datenbank. Alle Abfragen für die Verwaltung der Zugänge stehen hier. */

// Der Mandant steht fest im Objekt und gilt für jede Abfrage. Eine PDOException wird an den Aufrufer weitergereicht.
// Welche Zugänge ein Token benutzen darf, prüft admin/api/v2/auth.php.
final class ApiRepository extends Repository
{
    public const SORT_FIELDS = ['id', 'name', 'status'];

    // Außerhalb der Frist gilt das Gegenteil des eingestellten Status, wie in Period::activeNow()
    private const STATUS = "CASE WHEN a.`valid` = 'limited' AND ( a.`validFrom` > NOW() OR a.`validTill` < NOW() ) THEN IF( a.`status` = 'active', 'inactive', 'active' ) ELSE a.`status` END";

    public function __construct(
        PDO $pdo,
        string $prefix,
        private readonly int $clientId
    )
    {
        parent::__construct($pdo, $prefix);
    }



    // Lesen ---------------------------------------------------------------------------------------

    public function find(
        int $id
    ): ?Api
    {
        $row = $this->run("SELECT * FROM `{$this->prefix}api` WHERE `id` = :id AND `clientId` = :clientId LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetch(PDO::FETCH_ASSOC);

        return $row ? Api::fromRow($row) : null;
    }

    public function hasTrash(): bool
    {
        return (bool)$this->run("SELECT `id` FROM `{$this->prefix}api` WHERE `clientId` = :clientId AND `deleted` = 1 LIMIT 1", [
            ':clientId' => $this->clientId
        ])->fetchColumn();
    }

    // Hat ein anderer Zugang außerhalb des Papierkorbs diesen Namen oder Issuer?
    public function taken(
        string $column,  # name|issuer
        string $value,
        ?int $exceptId = null
    ): bool
    {
        if( !in_array($column, ['name', 'issuer'], true) ) {
            throw new InvalidArgumentException("Unbekannte Spalte: $column");
        }

        $sql = "SELECT `id` FROM `{$this->prefix}api` WHERE `clientId` = :clientId AND `{$column}` = :value AND `deleted` IS NULL";
        $params = [':clientId' => $this->clientId, ':value' => $value];

        if( $exceptId !== null ) {
            $sql .= " AND `id` != :id";
            $params[':id'] = $exceptId;
        }

        return (bool)$this->run($sql .' LIMIT 1', $params)->fetchColumn();
    }

    // Gruppen, deren Benutzer den Zugang verwenden dürfen
    public function groupIds(
        int $id
    ): array
    {
        return array_map(intval(...), $this->run("SELECT ag.`groupId` FROM `{$this->prefix}api_group` AS ag INNER JOIN `{$this->prefix}api` AS a ON a.`id` = ag.`apiId` AND a.`clientId` = :clientId WHERE ag.`apiId` = :id", [
            ':clientId' => $this->clientId,
            ':id' => $id
        ])->fetchAll(PDO::FETCH_COLUMN));
    }

    // Alle auswählbaren Gruppen, sortiert wie im Baum: [ID => ['name' => ..., 'depth' => ...]]
    public function groupTree(
        array $lang
    ): array
    {
        require_once __DIR__ .'/../../function/function.cbBuildNestedParentArray.php';

        $rows = $this->run("SELECT `id`, `parentId`, `name` FROM `{$this->prefix}group` WHERE `clientId` = :clientId AND `deleted` IS NULL", [
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_ASSOC);

        $tree = cbBuildNestedParentArray($rows, $lang);
        cbSortNestedParentArray($tree, 'name', 'asc');

        return cbBuildFlatParentArray($tree);
    }

    // Wer hat den Zugang wann angelegt und zuletzt geändert?
    // Rückgabe: ['created' => [...], 'changed' => [...]] mit date, ugcId, groupId, deleted, firstname, lastname (ugcId null = unbekannt)
    public function history(
        int $id
    ): array
    {
        $history = [];

        foreach( ['created', 'changed'] as $event )
        {
            $history[$event] = $this->run("SELECT
    a.`{$event}` AS `date`,
    ugc.`id` AS `ugcId`,
    ugc.`groupId`,
    ( ugc.`deleted` = 1 OR g.`deleted` = 1 ) AS `deleted`,
    u.`firstname`,
    u.`lastname`
FROM `{$this->prefix}api` AS a
LEFT JOIN `{$this->prefix}user_group_client` AS ugc ON ugc.`id` = a.`{$event}By` AND ugc.`clientId` = a.`clientId`
LEFT JOIN `{$this->prefix}user` AS u ON u.`id` = ugc.`userId`
LEFT JOIN `{$this->prefix}group` AS g ON g.`id` = ugc.`groupId`
WHERE a.`id` = :id AND a.`clientId` = :clientId", [
                ':id' => $id,
                ':clientId' => $this->clientId
            ])->fetch(PDO::FETCH_ASSOC) ?: ['date' => null, 'ugcId' => null];
        }

        return $history;
    }



    // Übersicht -----------------------------------------------------------------------------------

    // Zugänge einer Seite. $status schränkt auf active oder inactive ein, null = alle.
    // $search ist die aktive Suche, siehe SearchCriteria, leer = keine.
    // Rückgabe: ['items' => [Zeile für cbBuildTable(), ...], 'total' => Anzahl aller Treffer]
    public function page(
        ListState $list,
        ?string $status,
        array $search = []
    ): array
    {
        $effective = self::STATUS;

        [$where, $params] = SearchCriteria::table('a', ['issuer', 'name'])->append(
            'a.`clientId` = :clientId AND a.`deleted` '. ( $list->view === 'trash' ? '= 1' : 'IS NULL' ),
            [':clientId' => $this->clientId],
            $search
        );

        if( $status !== null ) {
            $where .= " AND {$effective} = :status";
            $params[':status'] = $status;
        }

        // Sortierfeld und Reihenfolge lässt ListState nur aus festen Listen zu.
        // Bei gleichen Werten entscheidet die ID, sonst könnte ein Zugang beim Blättern zweimal oder gar nicht erscheinen.
        $sort = $list->sort === 'status' ? '`status`' : "a.`{$list->sort}`";

        return [
            'items' => $this->run("SELECT a.`id`, a.`name`, {$effective} AS `status` FROM `{$this->prefix}api` AS a WHERE {$where} ORDER BY {$sort} {$list->order}, a.`id` {$list->order} LIMIT {$list->offset()}, {$list->itemsPerPage}", $params)->fetchAll(PDO::FETCH_ASSOC),
            'total' => (int)$this->run("SELECT COUNT(*) FROM `{$this->prefix}api` AS a WHERE {$where}", $params)->fetchColumn()
        ];
    }



    // Speichern -----------------------------------------------------------------------------------

    // Rückgabe: ID des neuen Zugangs
    public function insert(
        array $columns,
        array $groupIds,
        int $ugcId
    ): int
    {
        return $this->transaction(function() use ( $columns, $groupIds, $ugcId ): int
        {
            [$set, $params] = $this->set($columns + ['clientId' => $this->clientId, 'createdBy' => $ugcId]);
            $this->run("INSERT INTO `{$this->prefix}api` SET {$set}, `created` = NOW()", $params);

            $id = (int)$this->pdo->lastInsertId();
            $this->replaceGroups($id, $groupIds);

            return $id;
        });
    }

    // Liegt der Zugang inzwischen im Papierkorb, bleibt er unverändert
    public function update(
        int $id,
        array $columns,
        array $groupIds,
        int $ugcId
    ): void
    {
        $this->transaction(function() use ( $id, $columns, $groupIds, $ugcId ): void
        {
            // Gesperrt lesen, damit ihn bis zum Speichern niemand löscht
            if( !$this->run("SELECT `id` FROM `{$this->prefix}api` WHERE `id` = :id AND `clientId` = :clientId AND `deleted` IS NULL FOR UPDATE", [':id' => $id, ':clientId' => $this->clientId])->fetchColumn() ) {
                return;
            }

            [$set, $params] = $this->set($columns + ['changedBy' => $ugcId]);
            $this->run("UPDATE `{$this->prefix}api` SET {$set}, `changed` = NOW() WHERE `id` = :id AND `clientId` = :clientId", $params + [':id' => $id, ':clientId' => $this->clientId]);

            $this->replaceGroups($id, $groupIds);
        });
    }

    private function replaceGroups(
        int $id,
        array $groupIds
    ): void
    {
        $this->run("DELETE FROM `{$this->prefix}api_group` WHERE `apiId` = :id", [':id' => $id]);

        foreach( $groupIds as $groupId ) {
            $this->run("INSERT INTO `{$this->prefix}api_group` SET `apiId` = :id, `groupId` = :groupId", [':id' => $id, ':groupId' => $groupId]);
        }
    }



    // Papierkorb ----------------------------------------------------------------------------------

    public function moveToTrash(
        int $id,
        int $ugcId
    ): void
    {
        $this->run("UPDATE `{$this->prefix}api` SET `deleted` = 1, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId AND `deleted` IS NULL", [
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    public function restore(
        int $id,
        int $ugcId
    ): void
    {
        $this->run("UPDATE `{$this->prefix}api` SET `deleted` = NULL, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId AND `deleted` = 1", [
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    // Zugänge im Papierkorb endgültig löschen, mit $id nur diesen einen.
    // Die Zuordnung der Gruppen löscht die Datenbank mit (Fremdschlüssel).
    public function deleteFromTrash(
        ?int $id = null
    ): void
    {
        $this->run("DELETE FROM `{$this->prefix}api` WHERE `clientId` = :clientId AND `deleted` = 1". ( $id !== null ? " AND `id` = :id" : '' ),
            [':clientId' => $this->clientId] + ( $id !== null ? [':id' => $id] : [] )
        );
    }
}
