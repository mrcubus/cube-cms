<?php

namespace Cube\GlobalSearch;

use Cube\Overview\ListState;
use Cube\Template\TemplateOverview;
use PDO;

/* Suche in Templates und Abfragen: Bezeichnung und Dateiname */

final class TemplateSearch extends AreaSearch
{
    protected const CONTAINERS = 'template_container';

    public const SORT_FIELDS = TemplateOverview::SORT_FIELDS;
    public const DEFAULT_SORT = ['label', 'asc'];
    public const FILTERS = [
        'code'  => ['code', 'code'],
        'query' => ['database', 'query']
    ];

    public function columns(
        array $lang
    ): array
    {
        return array_replace_recursive(TemplateOverview::columns($lang), ['id' => ['sortable' => true]]);
    }

    public function previewHeadings(
        array $lang
    ): array
    {
        return [$lang['table']['name'], $lang['globalSearch']['folder'], $lang['table']['type']];
    }

    protected function previewRows(
        string $like,
        array $containerIds,
        int $limit
    ): array
    {
        [$where, $params] = $this->where($like, null, $containerIds);

        $rows = $this->run("SELECT t.`id`, t.`label`, t.`filename`, t.`containerId`, t.`type` FROM `{$this->prefix}template` AS t WHERE {$where} ORDER BY t.`label`, t.`id` LIMIT {$limit}", $params)->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $row) => [
            'id' => (int)$row['id'],
            'title' => (string)( $row['label'] ?? '' ) !== '' ? $row['label'] : (string)$row['filename'],
            'path' => (string)$row['filename'],
            'containerId' => (int)$row['containerId'],
            'status' => ['templateType', $row['type']],
            'url' => C_BACKEND_URL .'template/?'. cbBuildQuery(['id' => $row['id']])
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

        $rows = $this->run("SELECT t.`id`, t.`containerId`, t.`label`, t.`filename`, t.`type`
FROM `{$this->prefix}template` AS t
{$this->people($list->sort, 't')}
WHERE {$where}
ORDER BY ". self::order($list, "t.`{$list->sort}`", 't.`id`', $lang) ."
LIMIT {$list->offset()}, {$list->itemsPerPage}", $params)->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items' => array_column($rows, null, 'id'),
            'hits' => (int)$this->run("SELECT COUNT(*) FROM `{$this->prefix}template` AS t WHERE {$where}", $params)->fetchColumn()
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
            "t.`clientId` = :clientId AND t.`containerId` {$in} AND t.`deleted` IS NULL AND ( t.`label` LIKE :label OR t.`filename` LIKE :filename )". ( $filter === null ? '' : ' AND t.`type` = :type' ),
            $params + [':clientId' => $this->clientId, ':label' => $like, ':filename' => $like] + ( $filter === null ? [] : [':type' => $filter] )
        ];
    }
}
