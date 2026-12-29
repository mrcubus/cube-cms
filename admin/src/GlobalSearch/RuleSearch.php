<?php

namespace Cube\GlobalSearch;

use Cube\Overview\ListState;
use Cube\Rule\RuleOverview;
use PDO;

/* Suche in Regeln: Name und Funktion */

final class RuleSearch extends AreaSearch
{
    protected const CONTAINERS = 'rule_container';

    public const SORT_FIELDS = RuleOverview::SORT_FIELDS;
    public const FILTERS = [
        'active'   => ['check', 'active'],
        'inactive' => ['x', 'inactive']
    ];

    public function columns(
        array $lang
    ): array
    {
        return array_replace_recursive(RuleOverview::columns($lang), ['id' => ['sortable' => true]]);
    }

    protected function previewRows(
        string $like,
        array $containerIds,
        int $limit
    ): array
    {
        [$where, $params] = $this->where($like, null, $containerIds);

        $rows = $this->run("SELECT r.`id`, r.`name`, r.`containerId`, r.`status` FROM `{$this->prefix}rule` AS r WHERE {$where} ORDER BY r.`name`, r.`id` LIMIT {$limit}", $params)->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $row) => [
            'id' => (int)$row['id'],
            'title' => (string)( $row['name'] ?? '' ) !== '' ? $row['name'] : '#'. $row['id'],
            'containerId' => (int)$row['containerId'],
            'status' => ['status', $row['status']],
            'url' => C_BACKEND_URL .'rule/?'. cbBuildQuery(['id' => $row['id']])
        ], $rows);
    }

    protected function pageRows(
        string $like,
        ?string $filter,
        array $containerIds,
        ListState $list,
        array $lang
    ): array
    {
        [$where, $params] = $this->where($like, $filter, $containerIds);

        $rows = $this->run("SELECT r.`id`, r.`containerId`, r.`name`, r.`status`
FROM `{$this->prefix}rule` AS r
{$this->people($list->sort, 'r')}
WHERE {$where}
ORDER BY ". self::order($list, "r.`{$list->sort}`", 'r.`id`', $lang) ."
LIMIT {$list->offset()}, {$list->itemsPerPage}", $params)->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items' => array_column($rows, null, 'id'),
            'hits' => (int)$this->run("SELECT COUNT(*) FROM `{$this->prefix}rule` AS r WHERE {$where}", $params)->fetchColumn()
        ];
    }

    private function where(
        string $like,
        ?string $filter,
        array $containerIds
    ): array
    {
        [$in, $params] = self::in($containerIds);

        return [
            "r.`clientId` = :clientId AND r.`containerId` {$in} AND r.`deleted` IS NULL AND ( r.`name` LIKE :name OR r.`function` LIKE :function )". ( $filter === null ? '' : ' AND r.`status` = :status' ),
            $params + [':clientId' => $this->clientId, ':name' => $like, ':function' => $like] + ( $filter === null ? [] : [':status' => $filter] )
        ];
    }
}
