<?php

namespace Cube\Overview;

use Cube\Database\Repository;
use PDO;

/* Einträge, die als Baum angeordnet sind, für Übersicht, Suchergebnisse und Papierkorb */

// Die Übersicht ist ein Baum: Es gibt Seiten für die oberste Ebene, darunter stehen die Unterpunkte der aufgeklappten Einträge.
// Suche, Filter und Papierkorb zeigen eine flache Liste, dort steht der Pfad der Eltern-Einträge dabei.
// Welche Spalten, Filter und Suchfelder es gibt, legt die abgeleitete Klasse fest, z.B. GroupOverview. Die Tabelle heißt
// in jeder Bedingung "t". Eine PDOException wird an den Aufrufer weitergereicht.
abstract class TreeOverview extends Repository
{
    // Tabelle ohne Präfix
    protected const TABLE = '';

    // Schutz vor einer endlosen Schleife, falls Einträge im Kreis verknüpft sind
    private const MAX_DEPTH = 50;

    public function __construct(
        PDO $pdo,
        string $prefix,
        private readonly int $clientId
    )
    {
        parent::__construct($pdo, $prefix);
    }

    // Bedingung zu einem Filter der Übersicht
    abstract protected function filter(
        string $filter
    ): string;

    // Felder, nach denen gesucht werden kann
    abstract protected function criteria(): SearchCriteria;

    // SQL-Ausdruck zu einem Sortierfeld. $sort ist eines der erlaubten Felder, siehe ListState.
    protected function sortColumn(
        string $sort
    ): string
    {
        return "t.`{$sort}`";
    }

    // Weitere Spalten der Abfrage, jede mit Komma am Ende
    protected function extraColumns(): string
    {
        return '';
    }

    protected function joins(): string
    {
        return '';
    }

    // Weitere Bedingung, wenn sich mehrere Arten von Einträgen eine Tabelle teilen: beginnt mit " AND"
    protected function scope(): string
    {
        return '';
    }

    private function table(): string
    {
        return "`{$this->prefix}". static::TABLE .'`';
    }

    // Eine Seite der Übersicht als Baum
    // Rückgabe wie bei flat(): ['items' => [ID => Zeile für cbBuildTable()], 'total' => Treffer auf allen Seiten]
    public function tree(
        ListState $list,
        array $open  # Aufgeklappte Einträge: [ID => 1]
    ): array
    {
        // Oberste Ebene. Auch Einträge, deren Eltern-Eintrag im Papierkorb liegt, sonst wären sie unerreichbar.
        $where = "t.`clientId` = :clientId AND t.`deleted` IS NULL{$this->scope()} AND NOT EXISTS (
    SELECT 1 FROM {$this->table()} AS p WHERE p.`id` = t.`parentId` AND p.`clientId` = t.`clientId` AND p.`deleted` IS NULL
)";
        $params = [':clientId' => $this->clientId];

        return [
            'items' => $this->withChildren($this->rows($where, $params, $this->order($list), $list), 1, $open),
            'total' => $this->count($where, $params)
        ];
    }

    // Unterpunkte eines Eintrags, der gerade aufgeklappt wird: [ID => Zeile]
    public function branch(
        int $parentId,
        array $open
    ): array
    {
        $depth = $this->depth($parentId);

        return $depth === 0 ? [] : $this->withChildren($this->childrenOf([$parentId])[$parentId] ?? [], $depth + 1, $open);
    }

    // Eine Seite der Suchergebnisse, einer gefilterten Übersicht oder des Papierkorbs
    public function flat(
        ListState $list,
        ?string $filter = null,  # Filter der Übersicht, siehe filter()
        array $search = []       # Suchfelder aus der Suchmaske
    ): array
    {
        $where = "t.`clientId` = :clientId AND t.`deleted` ". ( $list->view === 'trash' ? '= 1' : 'IS NULL' ) . $this->scope();
        $params = [':clientId' => $this->clientId];

        if( $filter !== null ) {
            $where .= ' AND '. $this->filter($filter);
        }

        [$where, $params] = $this->criteria()->append($where, $params, $search);

        $items = $this->rows($where, $params, $this->order($list), $list);
        $paths = $this->paths(array_keys($items));

        // Ein Treffer lässt sich nicht aufklappen
        foreach( $items as $id => $row ) {
            $items[$id] = ['depth' => 0, 'path' => $paths[$id] ?? '', 'hasChildren' => false] + $row;
        }

        return ['items' => $items, 'total' => $this->count($where, $params)];
    }

    // Unter jeden Eintrag seine Unterpunkte setzen, soweit er aufgeklappt ist
    private function withChildren(
        array $level,
        int $depth,
        array $open
    ): array
    {
        $children = $level ? $this->childrenOf(array_keys($open, 1)) : [];
        $items = [];

        $add = function(array $rows, int $depth) use ( &$add, &$items, $children ): void
        {
            foreach( $rows as $id => $row )
            {
                $items[$id] = ['depth' => $depth] + $row;

                if( isset($children[$id]) && $depth < self::MAX_DEPTH ) {
                    $add($children[$id], $depth + 1);
                }
            }
        };

        $add($level, $depth);

        return $items;
    }

    // Direkte Unterpunkte, immer nach Name sortiert: [ID des Eltern-Eintrags => [ID => Zeile]]
    private function childrenOf(
        array $parentIds
    ): array
    {
        if( !$parentIds ) {
            return [];
        }

        // IDs aus der Session, deshalb als Zahl eingesetzt
        $rows = $this->rows('t.`clientId` = :clientId AND t.`deleted` IS NULL AND t.`parentId` IN ('. implode(', ', array_map('intval', $parentIds)) .')'. $this->scope(), [
            ':clientId' => $this->clientId
        ], 't.`name`, t.`id`');

        $children = [];

        foreach( $rows as $id => $row ) {
            $children[$row['parentId']][$id] = $row;
        }

        return $children;
    }

    // Tiefe über die Eltern-Einträge (oberste Ebene = 1), 0 = Eintrag gibt es nicht oder er liegt im Papierkorb
    private function depth(
        int $id
    ): int
    {
        return (int)$this->run("WITH RECURSIVE `up` AS (
    SELECT `id`, `parentId`, 1 AS `level` FROM {$this->table()} WHERE `id` = :id AND `clientId` = :clientId1 AND `deleted` IS NULL
    UNION ALL
    SELECT p.`id`, p.`parentId`, u.`level` + 1 FROM {$this->table()} AS p INNER JOIN `up` AS u ON p.`id` = u.`parentId` WHERE p.`clientId` = :clientId2 AND p.`deleted` IS NULL AND u.`level` < ". self::MAX_DEPTH ."
)
SELECT COALESCE(MAX(`level`), 0) FROM `up`", [
            ':id' => $id,
            ':clientId1' => $this->clientId,
            ':clientId2' => $this->clientId
        ])->fetchColumn();
    }

    // Namen aller Eltern-Einträge, z.B. "Verwaltung > Personal": [ID => Pfad], ohne Eintrag für die oberste Ebene
    private function paths(
        array $ids
    ): array
    {
        if( !$ids ) {
            return [];
        }

        $rows = $this->run("WITH RECURSIVE `up` AS (
    SELECT `parentId`, `name`, `id` AS `entryId`, 0 AS `level` FROM {$this->table()} WHERE `id` IN (". implode(', ', array_map('intval', $ids)) .") AND `clientId` = :clientId1
    UNION ALL
    SELECT p.`parentId`, p.`name`, u.`entryId`, u.`level` + 1 FROM {$this->table()} AS p INNER JOIN `up` AS u ON p.`id` = u.`parentId` WHERE p.`clientId` = :clientId2 AND u.`level` < ". self::MAX_DEPTH ."
)
SELECT `entryId`, `name` FROM `up` WHERE `level` > 0 ORDER BY `entryId`, `level` DESC", [
            ':clientId1' => $this->clientId,
            ':clientId2' => $this->clientId
        ])->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);

        return array_map(fn(array $names) => implode(' > ', $names), $rows);
    }

    private function order(
        ListState $list
    ): string
    {
        return $this->sortColumn($list->sort) .( $list->order === 'desc' ? ' DESC' : ' ASC' ) .', t.`id`';
    }

    private function count(
        string $where,
        array $params
    ): int
    {
        return (int)$this->run("SELECT COUNT(*) FROM {$this->table()} AS t WHERE $where", $params)->fetchColumn();
    }

    // Zeilen der Tabelle, mit $list nur die aktuelle Seite: [ID => Zeile]
    private function rows(
        string $where,
        array $params,
        string $order,
        ?ListState $list = null
    ): array
    {
        $limit = $list ? "LIMIT {$list->offset()}, {$list->itemsPerPage}" : '';

        $rows = $this->run("SELECT
    t.`id`,
    t.`parentId`,
    t.`name`,
    t.`visibility`,
    ". $this->extraColumns() ."
    EXISTS( SELECT 1 FROM {$this->table()} AS c WHERE c.`parentId` = t.`id` AND c.`deleted` IS NULL ) AS `hasChildren`
FROM {$this->table()} AS t
". $this->joins() ."
WHERE $where
ORDER BY $order
$limit", $params)->fetchAll(PDO::FETCH_ASSOC);

        return array_column($rows, null, 'id');
    }
}
