<?php

namespace Cube\RuleFolder;

use Cube\Overview\SearchCriteria;
use Cube\Overview\TreeOverview;

/* Ordner für Regeln für Übersicht, Suchergebnisse und Papierkorb */

final class RuleFolderOverview extends TreeOverview
{
    public const SORT_FIELDS = ['id', 'name', 'visibility'];
    public const FILTERS = ['visible', 'hidden'];

    protected const TABLE = 'rule_container';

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

        foreach( ['changed', 'changedBy', 'comment', 'created', 'createdBy', 'id', 'itemsPerPage', 'name', 'order', 'sort', 'trash', 'visibility'] as $field ) {
            $columns[$field] = "t.`$field`";
        }

        return new SearchCriteria($columns, ['changed', 'created']);
    }
}
