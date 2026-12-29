<?php

namespace Cube\GlobalSearch;

use Cube\Overview\ListState;
use Cube\User\User;
use Cube\User\UserOverview;
use Cube\User\UserPolicy;
use PDO;

/* Suche in Benutzern: Vorname, Nachname und E-Mail-Adresse */

// Die Container sind hier die Gruppen. Superadmins dürfen in allen Gruppen des gewählten Mandanten suchen.
final class UserSearch extends AreaSearch
{
    protected const CONTAINERS = 'group';

    public const SORT_FIELDS = ['changed', 'changedBy', 'created', 'createdBy', 'email', 'id', 'name', 'status', 'type'];
    public const FILTERS = [
        'active'   => ['check', 'active'],
        'inactive' => ['x', 'inactive'],
        'verified' => ['circle-dashed-check', 'unconfirmed'],
        'user'     => ['user', 'user'],
        'admin'    => ['crown', 'admin']
    ];

    private const STATUS = "IF( u.`verified` IS NULL, 'unconfirmed', ". UserOverview::STATUS ." )";

    // Das Recht steht in der Rolle bei den Gruppen
    public function canSearch(): bool
    {
        return $this->clientId > 0 && ( ( new UserPolicy($this->access) )->isManager() || $this->access->searchGlobal('group') );
    }

    protected function visible(): ?array
    {
        return ( new UserPolicy($this->access) )->visibleGroups();
    }

    public function columns(
        array $lang
    ): array
    {
        $names = $lang['table'];

        return [
            'id'     => ['name' => $names['id'], 'class' => 'id', 'sortable' => true],
            'name'   => ['name' => $names['name'], 'class' => 'main-cell', 'link' => true, 'sortable' => true],
            'email'  => ['name' => $names['email'], 'sortable' => true],
            'type'   => ['name' => $names['type'], 'sortable' => true],
            'status' => ['name' => $names['status'], 'sortable' => true]
        ];
    }

    public function previewHeadings(
        array $lang
    ): array
    {
        return [$lang['table']['name'], $lang['globalSearch']['group'], $lang['table']['status']];
    }

    protected function previewRows(
        string $like,
        array $containerIds,
        int $limit
    ): array
    {
        [$where, $params] = $this->where($like, null, $containerIds);

        $rows = $this->run("SELECT ugc.`id` AS `ugcId`, u.`id`, ugc.`groupId`, u.`firstname`, u.`lastname`, u.`email`, ". self::STATUS ." AS `status` {$this->from()} WHERE {$where} ORDER BY u.`lastname`, u.`firstname`, ugc.`id` LIMIT {$limit}", $params)->fetchAll(PDO::FETCH_ASSOC);

        return array_map(function(array $row): array
        {
            $name = trim("{$row['firstname']} {$row['lastname']}");

            return [
                'id' => (int)$row['id'],
                'title' => $name !== '' ? $name : (string)$row['email'],
                'path' => $name !== '' ? (string)$row['email'] : '',
                'containerId' => (int)$row['groupId'],
                'status' => ['status', $row['status']],
                'url' => C_BACKEND_URL .'user/?'. cbBuildQuery(['id' => $row['ugcId']])
            ];
        }, $rows);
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

        $columns = match( $list->sort ) {
            'name'        => implode(" {$list->order}, ", self::nameColumns('u', $lang)),
            'status'      => '`status`',
            'email', 'id' => "u.`{$list->sort}`",
            default       => "ugc.`{$list->sort}`"
        };

        $rows = $this->run("SELECT ugc.`id` AS `ugcId`, u.`id`, ugc.`groupId` AS `containerId`, ugc.`type`, u.`firstname`, u.`lastname`, u.`email`, ". self::STATUS ." AS `status`
{$this->from()}
{$this->people($list->sort, 'ugc')}
WHERE {$where}
ORDER BY ". self::order($list, $columns, 'ugc.`id`', $lang) ."
LIMIT {$list->offset()}, {$list->itemsPerPage}", $params)->fetchAll(PDO::FETCH_ASSOC);

        $items = [];

        foreach( $rows as $row ) {
            $items[$row['ugcId']] = ['name' => User::nameOf($row, $lang)] + $row;
        }

        return [
            'items' => $items,
            'hits' => (int)$this->run("SELECT COUNT(*) {$this->from()} WHERE {$where}", $params)->fetchColumn()
        ];
    }

    private function from(): string
    {
        return "FROM `{$this->prefix}user_group_client` AS ugc INNER JOIN `{$this->prefix}user` AS u ON u.`id` = ugc.`userId`";
    }

    private function where(
        string $like,
        ?string $filter,
        array $containerIds
    ): array
    {
        [$in, $params] = self::in($containerIds);

        $where = "ugc.`clientId` = :clientId
    AND ugc.`groupId` {$in}
    AND ugc.`type` != 'superadmin'
    AND ugc.`deleted` IS NULL
    AND ( CONCAT_WS(' ', u.`firstname`, u.`lastname`) LIKE :name OR CONCAT_WS(' ', u.`lastname`, u.`firstname`) LIKE :reversed OR u.`email` LIKE :email )";
        $params += [':clientId' => $this->clientId, ':name' => $like, ':reversed' => $like, ':email' => $like];

        if( $filter === 'verified' ) {
            $where .= ' AND u.`verified` IS NULL';
        }

        elseif( in_array($filter, ['active', 'inactive'], true) ) {
            $where .= ' AND u.`verified` = 1 AND '. UserOverview::STATUS .' = :filter';
            $params[':filter'] = $filter;
        }

        elseif( $filter !== null ) {
            $where .= ' AND ugc.`type` = :filter';
            $params[':filter'] = $filter;
        }

        return [$where, $params];
    }
}
