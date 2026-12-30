<?php

namespace Cube\GlobalSearch;

use Cube\Overview\ListState;
use PDO;

/* Suche in Beiträgen und Medien: Titel, URL und alle sichtbaren Textfelder */

// Private Beiträge findet nur, wer sie erstellt hat.
final class PostSearch extends AreaSearch
{
    protected const CONTAINERS = 'content_container';

    public const SORT_FIELDS = ['changed', 'changedBy', 'created', 'createdBy', 'id', 'title', 'workflow'];
    public const MEDIA_SORT_FIELDS = [...self::SORT_FIELDS, 'filesize', 'height', 'width'];
    public const DEFAULT_SORT = ['changed', 'desc'];
    public const FILTERS = [
        'active'    => ['check', 'active'],
        'inactive'  => ['x', 'inactive'],
        'planned'   => ['clock-hour-4', 'planned'],
        'unplanned' => ['history-toggle', 'unplanned'],
        'expired'   => ['clock-x', 'expired'],
        'draft'     => ['sketching', 'draft']
    ];

    public function columns(
        array $lang
    ): array
    {
        $names = $lang['table'];

        return [
            'id'       => ['name' => $names['id'], 'secondary' => true, 'sortable' => true],
            'title'    => ['name' => $names['title'], 'class' => 'main-cell', 'link' => true, 'sortable' => true],
            'workflow' => ['name' => $names['status'], 'sortable' => true]
        ] + ( $this->area === 'media' ? [
            'filesize' => ['name' => $names['filesize'], 'sortable' => true, 'type' => 'filesize'],
            'width'    => ['name' => $names['width'], 'sortable' => true, 'type' => 'dimensions'],
            'height'   => ['name' => $names['height'], 'sortable' => true, 'type' => 'dimensions']
        ] : [] ) + [
            'changed'   => ['name' => $names['changed'], 'type' => 'date', 'sortable' => true],
            'changedBy' => ['name' => $names['changedBy'], 'sortable' => true],
            'created'   => ['name' => $names['created'], 'type' => 'date', 'sortable' => true],
            'createdBy' => ['name' => $names['createdBy'], 'sortable' => true]
        ];
    }

    public function previewHeadings(
        array $lang
    ): array
    {
        return [$lang['table']['title'], $lang['globalSearch'][$this->area === 'media' ? 'folder' : 'contentType'], $lang['table']['status']];
    }

    // Treffer im Titel zuerst, dann die zuletzt geänderten
    protected function previewRows(
        string $like,
        array $containerIds,
        int $limit
    ): array
    {
        [$where, $params] = $this->where($like, null, $containerIds);

        $rows = $this->run("SELECT p.`id`, p.`title`, p.`containerId`, ". cbWorkflowCaseSql('p') ." AS `workflow`
FROM `{$this->prefix}posts` AS p
WHERE {$where}
ORDER BY ( p.`title` LIKE :first ) DESC, p.`changed` DESC, p.`id` DESC
LIMIT {$limit}", $params + [':first' => $like])->fetchAll(PDO::FETCH_ASSOC);

        $paths = cbFetchBreadcrumbs($this->pdo, array_map('intval', array_column($rows, 'id')));

        return array_map(fn(array $row) => [
            'id' => (int)$row['id'],
            'title' => (string)$row['title'],
            'path' => $paths[$row['id']] ?? '',
            'containerId' => (int)$row['containerId'],
            'status' => ['workflow', $row['workflow']],
            'url' => C_BACKEND_URL . $this->area .'/?'. cbBuildQuery(['id' => $row['id']])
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

        ['ids' => $ids, 'total' => $hits] = cbPostListFind($this->pdo, $where, $params, cbBuildSortClause($list->sort, 'p', $list->order), $list->itemsPerPage, $list->offset(), true);

        // Angaben der Beiträge wie in der Übersicht
        $posts = cbPostListRows($this->pdo, $ids, cbPostListColumns() .', p.`containerId`');
        $paths = $ids ? cbFetchBreadcrumbs($this->pdo, $ids) : [];
        $items = [];

        foreach( $posts as $id => $post ) {
            $items[$id] = ['path' => $paths[$id] ?? '', 'containerId' => (int)$post['containerId']] + $post;
        }

        return [
            'items' => $items ? cbContentOverviewNames($lang, $this->pdo, $this->clientId, $items) : [],
            'hits' => $hits
        ];
    }

    private function where(
        string $like,
        ?string $filter,
        array $containerIds
    ): array
    {
        include_once C_BACKEND_PATH .'function/function.cbContentOverview.php';

        [$in, $params] = self::in($containerIds);
        [$fieldIn, $fieldParams] = cbPostListIn($containerIds, 'fieldContainer');
        $status = cbBuildStatusFilterSql($filter, 'p');

        // Die Texte zuerst durchsuchen und sich die Beiträge merken: Für jeden Beitrag einzeln nachzusehen dauert viel länger

        return ["p.`clientId` = :clientId
    AND p.`containerId` {$in}
    AND p.`deleted` IS NULL
    AND ". cbBuildVisibilitySql('p', ':ugcId') ."
    AND (
        p.`title` LIKE :title
        OR p.`url` LIKE :url
        OR p.`id` IN ( SELECT `postId` FROM (
            SELECT DISTINCT c.`postId` FROM `{$this->prefix}content` AS c
            INNER JOIN `{$this->prefix}fields` AS f ON f.`id` = c.`fieldId` AND f.`clientId` = c.`clientId`
            WHERE c.`clientId` = :textClientId AND f.`containerId` {$fieldIn} AND f.`type` = 'text' AND f.`view` IS NOT NULL AND c.`content` LIKE :text
        ) AS found )
    )". ( $status === null ? '' : " AND {$status}" ), $params + $fieldParams + [
            ':clientId' => $this->clientId,
            ':textClientId' => $this->clientId,
            ':ugcId' => $this->access->ugcId(),
            ':title' => $like,
            ':url' => $like,
            ':text' => $like
        ]];
    }
}
