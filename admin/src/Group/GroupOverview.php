<?php

namespace Cube\Group;

use Cube\Overview\SearchCriteria;
use Cube\Overview\TreeOverview;

/* Gruppen für Übersicht, Suchergebnisse und Papierkorb */

final class GroupOverview extends TreeOverview
{
    public const SORT_FIELDS = ['id', 'name', 'role', 'status', 'visibility'];
    public const FILTERS = ['visible', 'hidden', 'active', 'inactive'];

    protected const TABLE = 'group';

    // Außerhalb eines begrenzten Zeitraums gilt das Gegenteil des eingestellten Status, siehe Form\Period::activeNow()
    private const STATUS = "( CASE WHEN t.`valid` = 'limited' AND ( t.`validFrom` > NOW() OR t.`validTill` < NOW() ) THEN IF( t.`status` = 'active', 'inactive', 'active' ) ELSE t.`status` END )";

    // Spalten der Tabelle für cbBuildTable()
    public static function columns(
        array $lang
    ): array
    {
        return [
            'id' => ['name' => $lang['table']['id'], 'secondary' => true],
            'name' => ['class' => 'main-cell', 'link' => true, 'name' => $lang['table']['name'], 'sortable' => true],
            'role' => ['name' => $lang['table']['role'], 'sortable' => true],
            'visibility' => ['name' => $lang['table']['visibility'], 'sortable' => true],
            'status' => ['name' => $lang['table']['status'], 'sortable' => true]
        ];
    }

    protected function filter(
        string $filter
    ): string
    {
        return match( $filter ) {
            'visible'  => "t.`visibility` = 'visible'",
            'hidden'   => "t.`visibility` <> 'visible'",
            'active'   => self::STATUS ." = 'active'",
            'inactive' => self::STATUS ." = 'inactive'"
        };
    }

    // Suche: nur diese Felder. Rolle und Status stehen nicht direkt in einer gleichnamigen Spalte.
    protected function criteria(): SearchCriteria
    {
        $columns = ['role' => 't.`roleId`', 'status' => self::STATUS];

        foreach( ['changed', 'changedBy', 'comment', 'created', 'createdBy', 'id', 'itemsPerPage', 'name', 'order', 'sort', 'trash', 'visibility'] as $field ) {
            $columns[$field] = "t.`$field`";
        }

        return new SearchCriteria($columns, ['changed', 'created']);
    }

    protected function sortColumn(
        string $sort
    ): string
    {
        return match( $sort ) {
            'role'   => 'r.`name`',
            'status' => self::STATUS,
            default  => parent::sortColumn($sort)
        };
    }

    protected function extraColumns(): string
    {
        return 'r.`name` AS `role`, '. self::STATUS .' AS `status`,';
    }

    protected function joins(): string
    {
        return "LEFT JOIN `{$this->prefix}role` AS r ON r.`id` = t.`roleId`";
    }
}
