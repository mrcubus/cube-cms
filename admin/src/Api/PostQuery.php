<?php

namespace Cube\Api;

use Cube\Post\PostCriteria;
use PDO;

/* Liste der API: Beiträge eines Containers filtern, sortieren und blättern */

// Angaben in der Adresse: limit, page, sort, order und filter[Feldname][Vergleich]=Wert, alle Filter müssen zutreffen.
// Erlaubt sind Spalten der Tabelle posts und Felder, die im Lesen-Modus sichtbar sind: Sonst ließen sich verborgene Inhalte
// über die Treffer erraten. Die Bedingungen baut wie im Backend Post\PostCriteria.
final class PostQuery
{
    private const MAX_LIMIT = 100;

    // Spalten der Tabelle posts. "status" ist der Status, der gerade gilt, "workflow" der gespeicherte.
    private const COLUMNS = [
        'id' => 'integer', 'title' => 'text', 'workflow' => 'choice', 'status' => 'choice', 'online' => 'datetime', 'offline' => 'datetime',
        'created' => 'datetime', 'createdBy' => 'integer', 'changed' => 'datetime', 'changedBy' => 'integer'
    ];
    private const MEDIA_COLUMNS = ['width' => 'integer', 'height' => 'integer'];

    // Diese Namen gehören zu Spalten: Ein gleichnamiges Feld würde PostCriteria dort suchen
    private const RESERVED = ['width', 'height', 'filesize'];

    // Vergleiche je Feldtyp, andere Feldtypen lassen sich nicht filtern
    private const OPERATORS = [
        'text'     => ['equal', 'not', 'like', 'start', 'end', 'in', 'empty'],
        'integer'  => ['equal', 'not', 'greater', 'greaterEqual', 'less', 'lessEqual', 'in', 'empty'],
        'float'    => ['equal', 'not', 'greater', 'greaterEqual', 'less', 'lessEqual', 'in', 'empty'],
        'date'     => ['equal', 'not', 'greater', 'greaterEqual', 'less', 'lessEqual', 'empty'],
        'datetime' => ['equal', 'not', 'greater', 'greaterEqual', 'less', 'lessEqual', 'empty'],
        'select'   => ['equal', 'not', 'empty'],
        'checkbox' => ['empty'],
        'link'     => ['equal', 'not', 'in', 'empty'],
        'relation' => ['equal', 'not', 'in', 'empty'],
        'choice'   => ['equal', 'not', 'in']
    ];

    // Verknüpfungen haben mehrere Werte, danach lässt sich nicht sortieren
    private const UNSORTABLE = ['link', 'relation'];

    private readonly int $limit;
    private readonly int $page;
    private readonly string $sort;
    private readonly string $order;
    private readonly array $types;      # Erlaubte Felder: [Name => Typ]
    private array $criteria = [];       # Für PostCriteria, siehe SearchCriteria
    private array $where = [];          # Bedingungen zum gespeicherten Status
    private array $params = [];

    public function __construct(
        private readonly PDO $pdo,
        private readonly string $prefix,     # Tabellen-Präfix
        private readonly array $permission,  # Zugriffsrechte
        private readonly array $container,   # Einstellungen des Containers
        array $viewFields,                   # Im Lesen-Modus sichtbare Felder
        array $query                         # Angaben aus der Adresse
    )
    {
        include_once C_BACKEND_PATH .'function/function.cbPostListSql.php';
        include_once C_BACKEND_PATH .'function/function.cbValidateDate.php';

        $this->types = $this->types($viewFields);
        $this->limit = $this->number($query, 'limit', self::MAX_LIMIT, self::MAX_LIMIT);
        $this->page = $this->number($query, 'page', 1, 1000000);
        $this->sort = $this->sort($query);
        $this->order = $this->order($query);

        $filter = $query['filter'] ?? [];
        if( !is_array($filter) ) {
            throw new RequestError('Parameter "filter" must have the form filter[field]=value or filter[field][operator]=value');
        }

        foreach( $filter as $name => $conditions ) {
            foreach( is_array($conditions) ? $conditions : ['equal' => $conditions] as $operator => $value ) {
                $this->filter((string)$name, (string)$operator, $value);
            }
        }
    }

    // Rückgabe: ['posts' => Zeilen, 'pagination' => ['page', 'limit', 'total', 'pages']]
    public function read(): array
    {
        // Private Beiträge (Status 'private' oder keiner) sieht nur der Ersteller, wie bei cbPostRead()
        $where = "p.`containerId` = :containerId AND p.`clientId` = :clientId AND p.`deleted` IS NULL
            AND ( p.`workflow` IN('active', 'inactive', 'draft') OR ( ( p.`workflow` = 'private' OR p.`workflow` IS NULL ) AND p.`createdBy` = :ugcId ) )"
            . implode('', array_map(fn(string $sql) => " AND $sql", $this->where));

        [$where, $params] = PostCriteria::append($this->pdo, $this->prefix, $where, $this->params + [
            ':containerId' => (int)$this->container['id'],
            ':clientId' => (int)$this->permission['clientId'],
            ':ugcId' => (int)$this->permission['ugcId']
        ], $this->criteria);

        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM `{$this->prefix}posts` AS p WHERE $where");
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        // In der Übersicht heißt der Status, der gerade gilt, "workflow"
        $sort = $this->sort === 'workflow'
            ? ['join' => '', 'order' => "p.`workflow` {$this->order}, p.`id` {$this->order}", 'params' => []]
            : cbBuildSortClause($this->sort === 'status' ? 'workflow' : $this->sort, 'p', $this->order);
        $offset = ( $this->page - 1 ) * $this->limit;

        $stmt = $this->pdo->prepare('SELECT p.`id`, p.`title`, p.`url`, p.`workflow`, '. cbWorkflowCaseSql('p') ." AS `status`, p.`online`, p.`offline`, p.`created`, p.`changed`
            FROM `{$this->prefix}posts` AS p {$sort['join']}
            WHERE $where
            ORDER BY {$sort['order']}
            LIMIT {$this->limit} OFFSET $offset");
        $stmt->execute($params + $sort['params']);

        return [
            'posts' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'pagination' => ['page' => $this->page, 'limit' => $this->limit, 'total' => $total, 'pages' => (int)ceil($total / $this->limit)]
        ];
    }

    private function types(
        array $viewFields
    ): array
    {
        $types = self::COLUMNS + ( $this->container['type'] === 'media' ? self::MEDIA_COLUMNS : [] );

        foreach( $viewFields as $field )
        {
            // Absätze sind eigene Beiträge
            $isEmbed = $field['type'] === 'relation' && $field['mode'] === 'embed';

            if( isset(self::OPERATORS[$field['type']]) && !$isEmbed && !in_array($field['fieldname'], self::RESERVED, true) ) {
                $types += [$field['fieldname'] => $field['type']];
            }
        }

        return $types;
    }

    private function number(
        array $query,
        string $name,
        int $default,
        int $max
    ): int
    {
        $value = $query[$name] ?? (string)$default;

        if( !is_string($value) || !preg_match('/^\d{1,7}$/D', $value) || (int)$value < 1 || (int)$value > $max ) {
            throw new RequestError("Parameter \"$name\" must be a number from 1 to $max");
        }

        return (int)$value;
    }

    private function sort(
        array $query
    ): string
    {
        $sort = $query['sort'] ?? 'id';

        if( !is_string($sort) || !isset($this->types[$sort]) || in_array($this->types[$sort], self::UNSORTABLE, true) ) {
            throw new RequestError('Parameter "sort" must be the name of a sortable field');
        }

        return $sort;
    }

    // Ohne Angaben stehen die neuesten Beiträge vorn
    private function order(
        array $query
    ): string
    {
        $order = $query['order'] ?? ( isset($query['sort']) ? 'asc' : 'desc' );

        if( !in_array($order, ['asc', 'desc'], true) ) {
            throw new RequestError('Parameter "order" must be "asc" or "desc"');
        }

        return strtoupper($order);
    }

    private function filter(
        string $name,
        string $operator,
        mixed $value
    ): void
    {
        $type = $this->types[$name] ?? null;

        if( $type === null ) {
            throw new RequestError("Filter \"$name\": unknown field or not filterable");
        }
        if( !in_array($operator, self::OPERATORS[$type], true) ) {
            throw new RequestError("Filter \"$name\": operator must be one of ". implode(', ', self::OPERATORS[$type]));
        }
        if( !is_string($value) ) {
            throw new RequestError("Filter \"$name\": value must be a text");
        }

        if( $operator === 'empty' )
        {
            if( !in_array($value, ['0', '1'], true) ) {
                throw new RequestError("Filter \"$name\": value of \"empty\" must be 1 or 0");
            }
            // Eine nicht gesetzte Checkbox kann auch 0 enthalten
            $type === 'checkbox'
                ? $this->add($name, $type, $value === '1' ? 'booleanFalse' : 'booleanTrue', '')
                : $this->add($name, $type, 'empty', '', $value === '0');
            return;
        }

        $value = $this->value($name, $type, $operator, $value);

        if( $name === 'workflow' ) {
            $this->workflow($operator, $value);
            return;
        }

        // Kleiner ist das Gegenteil von größer oder gleich, Beiträge ohne Wert gehören aber nicht dazu
        if( in_array($operator, ['less', 'lessEqual'], true) ) {
            $this->add($name, $type, $operator === 'less' ? 'greaterEqual' : 'greater', $value, true);
            $this->add($name, $type, 'empty', '', true);
            return;
        }

        $this->add($name, $type, $operator === 'not' ? 'equal' : $operator, $value, $operator === 'not');
    }

    // Wert prüfen. Rückgabe: Form, die SearchCriteria erwartet
    private function value(
        string $name,
        string $type,
        string $operator,
        string $value
    ): string|array
    {
        if( in_array($type, ['date', 'datetime'], true) )
        {
            if( !preg_match('/^(\d{4}-\d\d-\d\d)(?:[T ](\d\d:\d\d(?::\d\d)?))?$/D', $value, $m) || cbValidateDate($m[1] .( isset($m[2]) ? ' '. $m[2] : '' ), 'datetime') === false ) {
                throw new RequestError("Filter \"$name\": value must be a date like 2026-05-01 or 2026-05-01 09:30");
            }
            return ['date' => $m[1], 'time' => $m[2] ?? ''];
        }

        $values = $operator === 'in' ? array_map('trim', explode(',', $value)) : [$value];

        if( in_array($type, ['integer', 'float'], true) && count(array_filter($values, 'is_numeric')) !== count($values) ) {
            throw new RequestError("Filter \"$name\": value must be a number");
        }
        if( in_array($type, ['link', 'relation'], true) && count(array_filter($values, 'ctype_digit')) !== count($values) ) {
            throw new RequestError("Filter \"$name\": value must be the ID of a post");
        }

        return $value;
    }

    // Gespeicherter Status, ohne Angabe ist ein Beitrag privat
    private function workflow(
        string $operator,
        string $value
    ): void
    {
        $marks = [];

        foreach( $operator === 'in' ? array_map('trim', explode(',', $value)) : [$value] as $status ) {
            $marks[] = $mark = ':workflow'. count($this->params);
            $this->params[$mark] = $status;
        }

        $this->where[] = "COALESCE(p.`workflow`, 'private') ". ( $operator === 'not' ? 'NOT ' : '' ) .'IN('. implode(', ', $marks) .')';
    }

    private function add(
        string $name,
        string $type,
        string $operator,
        string|array $value,
        bool $exclude = false
    ): void
    {
        $this->criteria[] = [[
            'field' => $name === 'status' ? 'workflow' : $name,
            'type' => $type,
            'operator' => $operator,
            'value' => $value,
            'condition' => $exclude ? 'exclude' : 'include'
        ]];
    }
}
