<?php

namespace Cube\Template;

use Cube\Database\Repository;
use Cube\Overview\ListState;
use Cube\Overview\SearchCriteria;
use PDO;

/* Abfragen für die Übersicht der Templates und Abfragen eines Ordners, auch für Suchergebnisse und Papierkorb */

final class TemplateOverview extends Repository
{
    public const FILTERS = ['code', 'query'];
    public const SORT_FIELDS = ['changed', 'changedBy', 'created', 'createdBy', 'filename', 'id', 'label', 'type'];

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
            'label' => ['class' => 'main-cell', 'link' => true, 'name' => $lang['table']['label'], 'sortable' => true],
            'filename' => ['name' => $lang['table']['filename'], 'sortable' => true],
            'type' => ['name' => $lang['table']['type'], 'sortable' => true]
        ];
    }

    // Einträge einer Seite. $search ist die aktive Suche, siehe SearchCriteria, leer = keine.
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
        $where = "t.`clientId` = :clientId AND t.`containerId` = :folderId AND t.`deleted` ". ( $list->view === 'trash' ? '= 1' : 'IS NULL' );

        if( $filter !== null ) {
            $where .= " AND t.`type` = :type";
            $params[':type'] = $filter;
        }

        [$where, $params] = $this->criteria()->append($where, $params, $search);

        $rows = $this->run("SELECT t.`id`, t.`label`, t.`filename`, t.`type`
FROM `{$this->prefix}template` AS t
{$this->people($list->sort)}
WHERE {$where}
ORDER BY {$this->order($list, $lang)}
LIMIT {$list->offset()}, {$list->itemsPerPage}", $params)->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items' => array_column($rows, null, 'id'),
            'total' => (int)$this->run("SELECT COUNT(*) FROM `{$this->prefix}template` AS t WHERE {$where}", $params)->fetchColumn()
        ];
    }

    // Suche: nur diese Felder. Nach dem Code sucht CodeSearch, Abfragen nennen ihre Beitragsarten und Medien-Ordner in "containers".
    private function criteria(): SearchCriteria
    {
        return SearchCriteria::table(
            't',
            ['cachetime', 'filename', 'label', 'type'],
            ['contentContainers' => 't.`containers`', 'mediaContainers' => 't.`containers`'],
            ['contentContainers', 'mediaContainers']
        );
    }

    // Aktive Templates mit einer Datei: [ID => random], siehe TemplateFiles
    public function files(
        int $folderId
    ): array
    {
        return $this->run("SELECT `id`, `random` FROM `{$this->prefix}template` WHERE `clientId` = :clientId AND `containerId` = :folderId AND `type` = 'code' AND `deleted` IS NULL", [
            ':clientId' => $this->clientId,
            ':folderId' => $folderId
        ])->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    // Namen der Personen nur dazuholen, wenn danach sortiert wird
    private function people(
        string $sort
    ): string
    {
        if( !in_array($sort, ['createdBy', 'changedBy'], true) ) {
            return '';
        }

        return "LEFT JOIN `{$this->prefix}user_group_client` AS ugc ON ugc.`id` = t.`{$sort}` AND ugc.`clientId` = t.`clientId`
LEFT JOIN `{$this->prefix}user` AS u ON u.`id` = ugc.`userId`";
    }

    // Bei gleichen Werten entscheidet die ID. Sonst könnte ein Eintrag beim Blättern zweimal oder gar nicht erscheinen.
    private function order(
        ListState $list,
        array $lang
    ): string
    {
        $columns = in_array($list->sort, ['createdBy', 'changedBy'], true)
            ? array_map(fn(string $part) => "u.`{$part}`", $lang['nameFormat']['structure'])
            : ["t.`{$list->sort}`"];

        return implode(', ', array_map(fn(string $column) => "{$column} {$list->order}", $columns)) .', t.`id`';
    }
}
