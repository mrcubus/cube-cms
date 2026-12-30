<?php

namespace Cube\Website;

/* Macht aus der Angabe "sv" in cbTemplate() und cbData() Bedingungen für eine Abfrage */

// "sv" besteht aus Gruppen, die alle zutreffen müssen. In einer Gruppe genügt eine der Bedingungen:
// [Gruppe => [Bedingung => ['field', 'operator', 'value', 'condition' => 'include' oder 'exclude']]]
//
// Felder: id, title, url, created, changed, ein anderes Feld des Beitrags oder ein Feld hinter Verknüpfungen, z.B. "autor.verlag.title".
// Zahlenfelder vergleicht "equal", "greater", "greaterEqual" und "in" mit einer Liste nach ihrem Wert, wenn auch der gesuchte Wert eine Zahl ist.
// Eine ungültige Bedingung trifft nie zu und wird protokolliert.
final class ListSearch
{
    // Vergleiche: [trifft zu, trifft nicht zu]. "empty" braucht keinen Wert und steht in compare().
    private const OPERATORS = [
        'equal'        => ['=', '!='],
        'greater'      => ['>', '<='],
        'greaterEqual' => ['>=', '<'],
        'like'         => ['LIKE', 'NOT LIKE'],
        'start'        => ['LIKE', 'NOT LIKE'],
        'end'          => ['LIKE', 'NOT LIKE'],
        'regex'        => ['REGEXP', 'NOT REGEXP'],
        'in'           => ['LIKE', 'NOT LIKE'],  # Mit einer Liste IN, mit einem Text ein LIKE, das % und _ auswertet
        'empty'        => []
    ];

    private string $join = '';
    private array $params = [];
    private int $joins = 0;

    public function __construct(
        private readonly string $prefix  # C_TABLEPREFIX
    ) {}

    // Für Abfragen, in denen die gesuchten Beiträge das Kürzel "p" haben. Die Platzhalter beginnen alle mit ":sv".
    // Rückgabe: [JOINs, Bedingung mit führendem AND oder leer, Parameter]
    public function build(
        mixed $sv
    ): array
    {
        $this->join = '';
        $this->params = [];
        $this->joins = 0;
        $where = '';

        foreach( is_array($sv) ? $sv : [] as $group )
        {
            if( is_array($group) && $group ) {
                $where .= ' AND ( '. implode(' OR ', array_map($this->condition(...), $group)) .' )';
            }
        }

        return [$this->join, $where, $this->params];
    }

    private function condition(
        mixed $condition
    ): string
    {
        $field = is_array($condition) ? $condition['field'] ?? null : null;

        if( !is_string($field) || !preg_match('/^[a-z0-9_]+(\.[a-z0-9_]+)*$/iD', $field) ) {
            return $this->invalid('ungültige Feldangabe', $field);
        }

        $operator = $condition['operator'] ?? '';
        $value = $condition['value'] ?? '';
        $exclude = ( $condition['condition'] ?? null ) === 'exclude';

        if( !is_string($operator) || !isset(self::OPERATORS[$operator]) ) {
            return $this->invalid('unbekannter Vergleich', $operator);
        }

        if( is_array($value) )
        {
            if( $operator !== 'in' ) {
                return $this->invalid('Liste als Wert bei', $operator);
            }

            $value = array_values(array_filter($value, 'is_scalar'));

            // Eine leere Liste enthält nichts und schließt nichts aus
            if( !$value ) {
                return $exclude ? '1 = 1' : '1 = 0';
            }
        }

        return str_contains($field, '.')
            ? $this->related(explode('.', $field), $operator, $value, $exclude)
            : $this->direct($field, $operator, $value, $exclude);
    }

    // Feld des Beitrags selbst
    private function direct(
        string $field,
        string $operator,
        mixed $value,
        bool $exclude
    ): string
    {
        $content = null;

        if( in_array($field, ['id', 'title', 'url'], true) ) {
            $column = "p.`{$field}`";
        }
        elseif( ( $date = PostColumn::date('p', $field) ) !== null ) {
            $column = $date;
        }
        else {
            $alias = $content = 'sv'. $this->joins++;
            $column = "{$alias}.`content`";

            // Gesucht ist ein Wert: zuerst die passenden Inhalte finden, statt für jeden Beitrag dort nachzusehen
            if( !$exclude && $operator !== 'empty' ) {
                return "COALESCE( p.`id` IN ( SELECT {$alias}.`postId` FROM `{$this->prefix}content` AS {$alias} WHERE {$alias}.`fieldname` = ". $this->bind($field) .' AND ( '
                    . $this->compare($column, $operator, $value, false, $content) .' ) ), 0 )';
            }

            $this->join .= " LEFT JOIN `{$this->prefix}content` AS {$alias} ON {$alias}.`postId` = p.`id` AND {$alias}.`fieldname` = ". $this->bind($field);
        }

        $sql = $this->compare($column, $operator, $value, $exclude, $content);

        // Beiträge ohne Wert werden nicht ausgeschlossen
        return $exclude && $operator !== 'empty' ? "( {$sql} OR {$column} IS NULL )" : "( {$sql} )";
    }

    // Feld hinter Verknüpfungen: Gibt es einen verknüpften Beitrag, auf den die Bedingung zutrifft? Alle Beiträge auf dem Weg
    // dorthin müssen sichtbar sein.
    private function related(
        array $relations,  # Feldnamen der Verknüpfungen, zuletzt das gesuchte Feld
        string $operator,
        mixed $value,
        bool $exclude
    ): string
    {
        $field = array_pop($relations);
        $from = '';

        foreach( $relations as $i => $relation )
        {
            // Der erste Schritt geht vom gesuchten Beitrag aus, die Bedingung dazu steht am Ende
            $from .= $i === 0
                ? "`{$this->prefix}relation` AS r0"
                : " INNER JOIN `{$this->prefix}relation` AS r{$i} ON r{$i}.`postId` = t". ( $i - 1 ) .".`id` AND r{$i}.`fieldname` = ". $this->bind($relation);
            $from .= " INNER JOIN `{$this->prefix}posts` AS t{$i} ON t{$i}.`id` = r{$i}.`targetId` AND ". PostVisibility::sql("t{$i}");
        }

        $target = 't'. ( count($relations) - 1 );
        $column = PostColumn::date($target, $field) ?? "{$target}.`id`";
        $content = null;

        if( $field !== 'id' && PostColumn::date($target, $field) === null ) {
            $from .= " INNER JOIN `{$this->prefix}content` AS c0 ON c0.`postId` = {$target}.`id` AND c0.`fieldname` = ". $this->bind($field);
            $content = 'c0';
            $column = 'c0.`content`';
        }

        // "leer" heißt: Kein verknüpfter Beitrag hat einen Wert
        if( $operator === 'empty' ) {
            $not = !$exclude;
            $compare = $this->compare($column, 'empty', null, true);
        } else {
            $not = $exclude;
            $compare = $this->compare($column, $operator, $value, false, $content);
        }

        return '( '. ( $not ? 'NOT ' : '' ) ."EXISTS ( SELECT 1 FROM {$from} WHERE r0.`postId` = p.`id` AND r0.`fieldname` = ". $this->bind($relations[0]) ." AND {$compare} ) )";
    }

    private function compare(
        string $column,
        string $operator,
        mixed $value,
        bool $not,
        ?string $content = null  # Kürzel der Tabelle "content", wenn die Spalte der Inhalt eines Felds ist
    ): string
    {
        if( $operator === 'empty' ) {
            return $not ? "{$column} != '' AND {$column} IS NOT NULL" : "{$column} = '' OR {$column} IS NULL";
        }

        $number = $content === null ? null : $this->compareNumber($content, $operator, $value, $not);
        $text = $this->compareText($column, $operator, $value, $not);

        return $number === null ? $text : 'CASE WHEN '. NumberColumn::is($content) ." THEN {$number} ELSE {$text} END";
    }

    // Vergleich für Zahlenfelder, null = nur als Text vergleichbar
    private function compareNumber(
        string $content,
        string $operator,
        mixed $value,
        bool $not
    ): ?string
    {
        $isList = is_array($value);

        if( !$isList && !in_array($operator, ['equal', 'greater', 'greaterEqual'], true) ) {
            return null;
        }

        // In einer Liste kann nur eine Zahl dem Feld entsprechen
        $numbers = array_filter($isList ? $value : [$value], 'is_numeric');
        if( !$numbers ) {
            return null;
        }

        $numbers = array_map(fn(mixed $number) => NumberColumn::cast($this->bind($number)), $numbers);
        $column = NumberColumn::value($content);
        $sql = $isList
            ? $column .( $not ? ' NOT' : '' ) .' IN ('. implode(', ', $numbers) .')'
            : $column .' '. self::OPERATORS[$operator][(int)$not] .' '. $numbers[0];

        // Beiträge ohne Wert werden nicht ausgeschlossen
        return $not ? "( {$sql} OR {$column} IS NULL )" : $sql;
    }

    private function compareText(
        string $column,
        string $operator,
        mixed $value,
        bool $not
    ): string
    {
        if( is_array($value) ) {
            return $column .( $not ? ' NOT' : '' ) .' IN ('. implode(', ', array_map($this->bind(...), $value)) .')';
        }

        // % und _ im Wert sind keine Platzhalter
        $text = fn() => addcslashes((string)$value, '\\%_');

        return $column .' '. self::OPERATORS[$operator][(int)$not] .' '. $this->bind(match( $operator ) {
            'like'  => '%'. $text() .'%',
            'start' => $text() .'%',
            'end'   => '%'. $text(),
            default => $value
        });
    }

    // Rückgabe: Platzhalter für den Wert, jeder kommt nur einmal vor
    private function bind(
        mixed $value
    ): string
    {
        $name = ':sv'. count($this->params);
        $this->params[$name] = $value;

        return $name;
    }

    private function invalid(
        string $reason,
        mixed $value
    ): string
    {
        error_log("ListSearch: {$reason} in sv: ". ( is_string($value) ? $value : gettype($value) ));

        return '1 = 0';
    }
}
