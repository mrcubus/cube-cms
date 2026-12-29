<?php

namespace Cube\TemplateFolder;

use Cube\Overview\SearchCriteria;
use Cube\Overview\TreeOverview;

/* Ordner für Templates für Übersicht, Suchergebnisse und Papierkorb */

final class TemplateFolderOverview extends TreeOverview
{
    public const SORT_FIELDS = ['id', 'name', 'visibility'];
    public const FILTERS = ['visible', 'hidden'];

    protected const TABLE = 'template_container';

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

        foreach( ['caching', 'changed', 'changedBy', 'comment', 'created', 'createdBy', 'id', 'itemsPerPage', 'name', 'order', 'sort', 'trash', 'versionControl', 'visibility'] as $field ) {
            $columns[$field] = "t.`$field`";
        }

        return new SearchCriteria($columns, ['changed', 'created']);
    }
}
