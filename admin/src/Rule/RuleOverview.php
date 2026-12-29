<?php

namespace Cube\Rule;

use Cube\Database\Repository;
use Cube\Overview\ListState;
use Cube\Overview\SearchCriteria;
use PDO;

/* Abfragen für die Übersicht der Regeln eines Ordners, auch für Suchergebnisse und Papierkorb */

final class RuleOverview extends Repository
{
    public const FILTERS = ['active', 'inactive'];
    public const SORT_FIELDS = ['changed', 'changedBy', 'created', 'createdBy', 'function', 'status', 'name', 'id'];

    public function __construct(
        PDO $pdo,
        string $prefix,
        private readonly int $clientId
    )
    {
        parent::__construct($pdo, $prefix);
    }

    // Spalten der Tabelle für cbBuildTable()
    public static function columns(
        array $lang
    ): array
    {
        return [
            'id' => ['name' => $lang['table']['id'], 'secondary' => true],
            'name' => ['class' => 'main-cell', 'link' => true, 'name' => $lang['table']['name'], 'sortable' => true],
            'status' => ['name' => $lang['table']['status'], 'sortable' => true]
        ];
    }

    // Regeln einer Seite. $search ist die aktive Suche, siehe SearchCriteria, leer = keine.
    // Rückgabe: ['items' => [ID => Zeile für cbBuildTable()], 'total' => Anzahl aller Treffer]
    public function page(
        int $folderId,
        ListState $list,
        ?string $filter,
        array $search,
        array $lang
    ): array
    {
        $params = [':clientId' => $this->clientId, ':folderId' => $folderId];
        $where = "r.`clientId` = :clientId AND r.`containerId` = :folderId AND r.`deleted` ". ( $list->view === 'trash' ? '= 1' : 'IS NULL' );

        if( $filter !== null ) {
            $where .= " AND r.`status` = :status";
            $params[':status'] = $filter;
        }

        [$where, $params] = SearchCriteria::table('r', ['function', 'name'])->append($where, $params, $search);

        $rows = $this->run("SELECT r.`id`, r.`name`, r.`status`
FROM `{$this->prefix}rule` AS r
{$this->people($list->sort)}
WHERE {$where}
ORDER BY {$this->order($list, $lang)}
LIMIT {$list->offset()}, {$list->itemsPerPage}", $params)->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items' => array_column($rows, null, 'id'),
            'total' => (int)$this->run("SELECT COUNT(*) FROM `{$this->prefix}rule` AS r WHERE {$where}", $params)->fetchColumn()
        ];
    }

    // Namen der Personen nur dazuholen, wenn danach sortiert wird
    private function people(
        string $sort
    ): string
    {
        if( !in_array($sort, ['createdBy', 'changedBy'], true) ) {
            return '';
        }

        return "LEFT JOIN `{$this->prefix}user_group_client` AS ugc ON ugc.`id` = r.`{$sort}` AND ugc.`clientId` = r.`clientId`
LEFT JOIN `{$this->prefix}user` AS u ON u.`id` = ugc.`userId`";
    }

    // Bei gleichen Werten entscheidet die ID. Sonst könnte eine Regel beim Blättern zweimal oder gar nicht erscheinen.
    private function order(
        ListState $list,
        array $lang
    ): string
    {
        $columns = in_array($list->sort, ['createdBy', 'changedBy'], true)
            ? array_map(fn(string $part) => "u.`{$part}`", $lang['nameFormat']['structure'])
            : ["r.`{$list->sort}`"];

        return implode(', ', array_map(fn(string $column) => "{$column} {$list->order}", $columns)) .', r.`id`';
    }
}
