<?php

namespace Cube\Container;

use Cube\Overview\SearchCriteria;
use Cube\Overview\TreeOverview;
use PDO;

/* Beitragsarten oder Medien-Ordner für Übersicht, Suchergebnisse und Papierkorb */

final class ContainerOverview extends TreeOverview
{
    public const SORT_FIELDS = ['id', 'name', 'visibility'];
    public const FILTERS = ['visible', 'hidden'];

    protected const TABLE = 'content_container';

    public function __construct(
        PDO $pdo,
        string $prefix,
        int $clientId,
        private readonly ContainerType $type
    )
    {
        parent::__construct($pdo, $prefix, $clientId);
    }

    // Beide Arten stehen in derselben Tabelle
    protected function scope(): string
    {
        return " AND t.`type` = '{$this->type->value}'";
    }

    // Spalten der Tabelle für cbBuildTable()
    public static function columns(
        array $lang
    ): array
    {
        return [
            'id' => ['name' => $lang['table']['id'], 'secondary' => true],
            'name' => ['class' => 'main-cell', 'link' => true, 'name' => $lang['table']['name'], 'sortable' => true],
            'visibility' => ['name' => $lang['table']['visibility'], 'sortable' => true]
        ];
    }

    protected function filter(
        string $filter
    ): string
    {
        return $filter === 'visible' ? "t.`visibility` = 'visible'" : "t.`visibility` <> 'visible'";
    }

    // Suche: nur diese Felder
    protected function criteria(): SearchCriteria
    {
        $columns = [];

        foreach( ['cachedrop', 'changed', 'changedBy', 'comment', 'created', 'createdBy', 'defaultTemplate', 'defaultWorkflow', 'id', 'itemsPerPage', 'name', 'order', 'sort', 'trash', 'versionControl', 'visibility'] as $field ) {
            $columns[$field] = "t.`$field`";
        }

        return new SearchCriteria($columns, ['changed', 'created']);
    }
}
