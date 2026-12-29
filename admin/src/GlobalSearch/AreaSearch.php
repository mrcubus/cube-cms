<?php

namespace Cube\GlobalSearch;

use Cube\Access\Access;
use Cube\Database\Repository;
use Cube\Overview\ListState;
use PDO;

/* Suche in allen Containern eines Bereichs, auf die der Benutzer zugreifen darf */

// Je Bereich gibt es eine abgeleitete Klasse. Sie bedient das Suchfeld im Kopf (preview()) und die Allgemeine Suche des
// Bereichs (page()). Was gefunden wird, steht für beide in where(): nichts aus dem Papierkorb und nichts aus
// ausgeblendeten Containern.
abstract class AreaSearch extends Repository
{
    // Bereiche in der Reihenfolge der Hauptnavigation => Symbol
    public const AREAS = [
        'content'  => 'file',
        'media'    => 'photo',
        'template' => 'code',
        'rule'     => 'status-change',
        'user'     => 'users'
    ];

    // Kürzere Suchbegriffe würden fast alles finden
    public const MIN_LENGTH = 2;

    // Tabelle der Container, Ordner oder Gruppen
    protected const CONTAINERS = '';

    // Erlaubte Sortierfelder und Standard der Allgemeinen Suche
    public const SORT_FIELDS = [];
    public const DEFAULT_SORT = ['name', 'asc'];

    // Schnellfilter: Wert in der Adresse => [Symbol, Text aus $lang['filter']]
    public const FILTERS = [];

    private ?array $containers = null;

    final public function __construct(
        PDO $pdo,
        string $prefix,
        public readonly string $area,
        protected readonly int $clientId,  # 0 = Superadmin ohne gewählten Mandanten
        protected readonly Access $access
    )
    {
        parent::__construct($pdo, $prefix);
    }

    // $permission ist das Ergebnis von cbPermission()
    public static function create(
        PDO $pdo,
        array $permission,
        string $area
    ): self
    {
        $class = match( $area ) {
            'content', 'media' => PostSearch::class,
            'template'         => TemplateSearch::class,
            'rule'             => RuleSearch::class,
            'user'             => UserSearch::class
        };

        return new $class($pdo, C_TABLEPREFIX, $area, (int)( $permission['clientId'] ?? 0 ), new Access($permission));
    }

    // Spalten der Allgemeinen Suche für cbBuildTable()
    abstract public function columns(
        array $lang
    ): array;

    // Überschriften der Treffer im Kopf: Name, Container, Status
    public function previewHeadings(
        array $lang
    ): array
    {
        return [$lang['table']['name'], $lang['globalSearch']['folder'], $lang['table']['status']];
    }

    // Treffer im Kopf: ['id', 'title', 'path', 'containerId', 'status' => [Art, Wert], 'url'], höchstens $limit
    abstract protected function previewRows(
        string $like,
        array $containerIds,
        int $limit
    ): array;

    // Eine Seite der Allgemeinen Suche: ['items' => Zeilen für cbBuildTable(), 'hits' => Anzahl aller Treffer]
    abstract protected function pageRows(
        string $like,
        ?string $filter,
        array $containerIds,
        ListState $list,
        array $lang
    ): array;

    // Recht "Allgemeine Suche" der Rolle
    public function canSearch(): bool
    {
        return $this->clientId > 0 && $this->access->searchGlobal($this->area);
    }

    // Container, die der Benutzer sehen darf, null = alle
    protected function visible(): ?array
    {
        return $this->access->isAdmin() ? null : $this->access->containers($this->area, 'view');
    }

    // Durchsuchte Container, alphabetisch: [ID => ['name' => ..., 'parentId' => ...]]
    public function containers(): array
    {
        return $this->containers ??= $this->readContainers();
    }

    private function readContainers(): array
    {
        $visible = $this->visible();

        if( !$this->clientId || $visible === [] ) {
            return [];
        }

        $where = "`clientId` = :clientId AND `deleted` IS NULL AND `visibility` = 'visible'";
        $params = [':clientId' => $this->clientId];

        // Beitragsarten und Medien-Ordner stehen in derselben Tabelle
        if( static::CONTAINERS === 'content_container' ) {
            $where .= " AND `type` = :type";
            $params[':type'] = $this->area;
        }

        if( $visible !== null ) {
            [$in, $ids] = self::in($visible);
            $where .= " AND `id` {$in}";
            $params += $ids;
        }

        $containers = [];

        foreach( $this->run("SELECT `id`, `name`, `parentId` FROM `{$this->prefix}". static::CONTAINERS ."` WHERE {$where}", $params)->fetchAll(PDO::FETCH_ASSOC) as $row ) {
            $containers[(int)$row['id']] = ['name' => (string)$row['name'], 'parentId' => (int)$row['parentId'] ?: null];
        }

        uasort($containers, fn(array $a, array $b) => strnatcasecmp($a['name'], $b['name']));

        return $containers;
    }

    // Treffer für das Suchfeld im Kopf. Rückgabe: ['items' => [...], 'more' => gibt es weitere?]
    public function preview(
        string $term,
        int $limit
    ): array
    {
        $containers = $this->containers();
        $items = [];

        // Einer mehr zeigt, ob es weitere gibt
        foreach( $containers ? $this->previewRows(self::like($term), array_keys($containers), $limit + 1) : [] as $row ) {
            $items[] = $row + ['path' => '', 'container' => $containers[$row['containerId']]['name']];
        }

        return ['items' => array_slice($items, 0, $limit), 'more' => count($items) > $limit];
    }

    // Eine Seite der Allgemeinen Suche. Rückgabe wie pageRows(), dazu bei jeder Zeile der Pfad unter dem Namen.
    public function page(
        string $term,
        ?string $filter,  # Aus FILTERS, null = alle
        array $selected,  # Nur diese Container, leer = alle erlaubten
        ListState $list,
        array $lang
    ): array
    {
        $containers = $this->containers();
        $ids = $selected ? array_values(array_intersect(array_keys($containers), $selected)) : array_keys($containers);

        if( !$ids ) {
            return ['items' => [], 'hits' => 0];
        }

        $result = $this->pageRows(self::like($term), $filter, $ids, $list, $lang);

        // Pfad: Container, bei Unterbeiträgen auch die Beiträge darüber
        foreach( $result['items'] as &$item ) {
            $item['path'] = implode(' > ', array_filter([$containers[$item['containerId']]['name'], $item['path'] ?? ''], fn(string $part) => $part !== ''));
        }

        return $result;
    }

    // Prozent und Unterstrich im Suchbegriff sind keine Platzhalter
    private static function like(
        string $term
    ): string
    {
        return '%'. addcslashes($term, '\\%_') .'%';
    }

    // Liste von IDs: [SQL, Parameter]
    protected static function in(
        array $ids
    ): array
    {
        $params = [];

        foreach( array_values($ids) as $i => $id ) {
            $params[":containerId{$i}"] = $id;
        }

        return ['IN('. implode(', ', array_keys($params)) .')', $params];
    }

    // Namen der Personen nur dazuholen, wenn danach sortiert wird (Alias "person"). $alias ist die Tabelle der Einträge.
    protected function people(
        string $sort,
        string $alias
    ): string
    {
        if( !in_array($sort, ['createdBy', 'changedBy'], true) ) {
            return '';
        }

        return "LEFT JOIN `{$this->prefix}user_group_client` AS by_ugc ON by_ugc.`id` = {$alias}.`{$sort}` AND ( by_ugc.`clientId` = {$alias}.`clientId` OR by_ugc.`type` = 'superadmin' )
LEFT JOIN `{$this->prefix}user` AS person ON person.`id` = by_ugc.`userId`";
    }

    // Reihenfolge der Namen in der Sprache, sonst $column. Bei gleichen Werten entscheidet die ID ($id).
    protected static function order(
        ListState $list,
        string $column,
        string $id,
        array $lang
    ): string
    {
        $columns = match( $list->sort ) {
            'createdBy', 'changedBy' => self::nameColumns('person', $lang),
            default                  => [$column]
        };

        return implode(', ', array_map(fn(string $column) => "{$column} {$list->order}", $columns)) .", {$id}";
    }

    protected static function nameColumns(
        string $alias,
        array $lang
    ): array
    {
        return array_map(fn(string $part) => "{$alias}.`{$part}`", $lang['nameFormat']['structure']);
    }
}
