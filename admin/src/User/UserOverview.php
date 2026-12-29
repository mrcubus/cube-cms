<?php

namespace Cube\User;

use Cube\Database\Repository;
use Cube\Overview\ListState;
use Cube\Overview\SearchCriteria;
use PDO;

/* Abfragen für die Übersicht der Benutzer einer Gruppe, auch für Suchergebnisse und Papierkorb */

final class UserOverview extends Repository
{
    public const FILTERS = ['active', 'inactive', 'verified', 'user', 'admin'];

    // Erlaubte Sortierfelder: [Feld in der Adresse => Spalten]. Bei Personen (@) gilt die Reihenfolge der Namen in der Sprache.
    private const SORT = [
        'address'      => ['u.`city`', 'u.`street`', 'u.`hnr`'],
        'changed'      => ['ugc.`changed`'],
        'changedBy'    => ['@u2'],
        'city'         => ['u.`city`'],
        'created'      => ['ugc.`created`'],
        'createdBy'    => ['@u1'],
        'dateFormat'   => ['u.`dateFormat`'],
        'department'   => ['u.`department`'],
        'email'        => ['u.`email`'],
        'emailPending' => ['u.`emailPending`'],
        'firstname'    => ['u.`firstname`'],
        'hnr'          => ['u.`hnr`'],
        'id'           => ['u.`id`'],
        'language'     => ['u.`language`'],
        'lastAction'   => ['ugc.`lastAction`'],
        'lastLogin'    => ['ugc.`lastLogin`'],
        'lastname'     => ['u.`lastname`'],
        'name'         => ['@u'],
        'organization' => ['u.`organization`'],
        'phone'        => ['u.`phone`'],
        'position'     => ['u.`position`'],
        'postalCode'   => ['u.`postalCode`'],
        'status'       => ['`status`'],
        'street'       => ['u.`street`'],
        'timeFormat'   => ['u.`timeFormat`'],
        'type'         => ['ugc.`type`'],
        'verified'     => ['u.`verified`']
    ];

    // Außerhalb eines begrenzten Zeitraums gilt das Gegenteil des eingestellten Status, siehe Form\Period::activeNow()
    public const STATUS = "( CASE WHEN ugc.`valid` = 'limited' AND ( ugc.`validFrom` > NOW() OR ugc.`validTill` < NOW() ) THEN IF( ugc.`status` = 'active', 'inactive', 'active' ) ELSE ugc.`status` END )";

    public function __construct(
        PDO $pdo,
        string $prefix,
        private readonly int $clientId
    )
    {
        parent::__construct($pdo, $prefix);
    }

    public static function sortFields(): array
    {
        return array_keys(self::SORT);
    }

    // Suche nach Benutzern und Superadmins, für Abfragen mit den Tabellen "u" (user) und "ugc" (user_group_client)
    public static function criteria(): SearchCriteria
    {
        $columns = ['status' => "IF( u.`verified` IS NULL, 'unconfirmed', ". self::STATUS .' )'];

        foreach( ['city', 'dateFormat', 'department', 'email', 'emailPending', 'firstname', 'hnr', 'id', 'language', 'lastname', 'organization', 'phone', 'position', 'postalCode', 'street', 'timeFormat', 'verified'] as $field ) {
            $columns[$field] = "u.`{$field}`";
        }

        foreach( ['changed', 'changedBy', 'created', 'createdBy', 'lastAction', 'lastLogin', 'type'] as $field ) {
            $columns[$field] = "ugc.`{$field}`";
        }

        return new SearchCriteria($columns, ['changed', 'created', 'lastAction', 'lastLogin']);
    }

    // Benutzer einer Seite. $search ist die aktive Suche, siehe SearchCriteria, leer = keine.
    // Rückgabe: ['items' => [user.id => Zeile für cbBuildTable()], 'total' => Anzahl aller Treffer]
    public function page(
        int $groupId,
        ListState $list,
        ?string $filter,
        array $search,
        array $lang
    ): array
    {
        $params = [':clientId' => $this->clientId, ':groupId' => $groupId];
        $where = "ugc.`clientId` = :clientId AND ugc.`groupId` = :groupId AND ugc.`type` != 'superadmin' AND ugc.`deleted` ". ( $list->view === 'trash' ? '= 1' : 'IS NULL' );

        if( $filter === 'verified' ) {
            $where .= " AND u.`verified` IS NULL";
        }

        elseif( in_array($filter, ['active', 'inactive'], true) ) {
            $where .= " AND u.`verified` = 1 AND ". self::STATUS ." = :status";
            $params[':status'] = $filter;
        }

        elseif( $filter !== null ) {
            $where .= " AND ugc.`type` = :type";
            $params[':type'] = $filter;
        }

        [$where, $params] = self::criteria()->append($where, $params, $search);

        $from = "FROM `{$this->prefix}user_group_client` AS ugc INNER JOIN `{$this->prefix}user` AS u ON u.`id` = ugc.`userId`";

        $rows = $this->run("SELECT
    ugc.`id` AS `ugcId`,
    u.`id`,
    ugc.`type`,
    u.`firstname`,
    u.`lastname`,
    u.`email`,
    u.`organization`,
    u.`department`,
    u.`position`,
    u.`street`,
    u.`hnr`,
    u.`postalCode`,
    u.`city`,
    u.`phone`,
    IF( u.`verified` IS NULL, 'unconfirmed', ". self::STATUS ." ) AS `status`
{$from}
{$this->creators($list->sort)}
WHERE {$where}
ORDER BY {$this->order($list, $lang)}
LIMIT {$list->offset()}, {$list->itemsPerPage}", $params)->fetchAll(PDO::FETCH_ASSOC);

        $items = [];

        foreach( $rows as $row )
        {
            // Adresse: "Straße Hausnummer, PLZ Ort", leere Teile entfallen
            $address = array_filter([trim("{$row['street']} {$row['hnr']}"), trim("{$row['postalCode']} {$row['city']}")], fn(string $part) => $part !== '');

            $items[$row['id']] = ['name' => User::nameOf($row, $lang), 'address' => implode(', ', $address)] + $row;
        }

        return [
            'items' => $items,
            'total' => (int)$this->run("SELECT COUNT(*) {$from} WHERE {$where}", $params)->fetchColumn()
        ];
    }

    // Namen der Personen nur dazuholen, wenn danach sortiert wird. Gelöschte zählen nicht.
    private function creators(
        string $sort
    ): string
    {
        $joins = ['createdBy' => 'u1', 'changedBy' => 'u2'];

        if( !isset($joins[$sort]) ) {
            return '';
        }

        return "LEFT JOIN `{$this->prefix}user_group_client` AS by_ugc ON by_ugc.`id` = ugc.`{$sort}` AND ( by_ugc.`clientId` = ugc.`clientId` OR by_ugc.`type` = 'superadmin' ) AND by_ugc.`deleted` IS NULL
LEFT JOIN `{$this->prefix}user` AS {$joins[$sort]} ON {$joins[$sort]}.`id` = by_ugc.`userId`";
    }

    // Bei gleichen Werten entscheidet die ID. Sonst könnte ein Benutzer beim Blättern zweimal oder gar nicht erscheinen.
    private function order(
        ListState $list,
        array $lang
    ): string
    {
        $columns = [];

        foreach( self::SORT[$list->sort] as $column ) {
            $columns = [...$columns, ...( $column[0] === '@'
                ? array_map(fn(string $part) => substr($column, 1) .".`{$part}`", $lang['nameFormat']['structure'])
                : [$column] )];
        }

        return implode(', ', array_map(fn(string $column) => "{$column} {$list->order}", [...$columns, 'ugc.`id`']));
    }
}
