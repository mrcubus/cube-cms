<?php

namespace Cube\Overview;

/* Macht aus den Angaben der Suchmaske eine Bedingung für eine Abfrage */

// Die Suche besteht aus Blöcken, die alle zutreffen müssen. In einem Block genügt eine der Zeilen:
// [Block => [Zeile => [condition, field, operator, value]]]
final class SearchCriteria
{
    private array $params = [];

    public function __construct(
        private readonly array $columns,         # Erlaubte Felder: [Feld der Suchmaske => SQL-Ausdruck]
        private readonly array $datetimes = [],  # Felder mit Datum und Uhrzeit
        private readonly array $lists = [],      # Felder mit einer JSON-Liste von IDs, z.B. [1,4]
        private readonly array $choices = [],    # Felder mit einer JSON-Liste von Texten, z.B. ["rot","blau"]
        private readonly array $relations = [],  # Mehrere Werte aus einer anderen Tabelle: [Feld => Abfrage, in der die Spalte vorkommt]
        private readonly array $lookups = []     # Wert aus einer anderen Tabelle: [Feld => ['column' => Spalte dort, 'match' => 'p.id IN(SELECT ... WHERE ...']]
    ) {}

    // Felder, die in einer gleichnamigen Spalte stehen, dazu andere wie im Konstruktor. Immer dabei: ID, Kommentar, wer und wann.
    public static function table(
        string $alias,          # Kürzel der Tabelle in der Abfrage
        array $fields,          # Weitere Spalten
        array $columns = [],
        array $lists = []
    ): self
    {
        foreach( ['id', 'comment', 'created', 'createdBy', 'changed', 'changedBy', ...$fields] as $field ) {
            $columns[$field] ??= "{$alias}.`{$field}`";
        }

        return new self($columns, ['created', 'changed'], $lists);
    }

    // Hängt die Suche an die Bedingung einer Abfrage an. Rückgabe: [Bedingung, Parameter]
    public function append(
        string $where,
        array $params,
        array $criteria  # Aktive Suche, leer = keine
    ): array
    {
        [$search, $searchParams] = $this->build($criteria);

        return [$search === '' ? $where : "$where AND $search", $params + $searchParams];
    }

    // Rückgabe: [Bedingung, Parameter], die Bedingung ist leer, wenn es nichts zu prüfen gibt
    public function build(
        array $criteria
    ): array
    {
        $this->params = [];
        $blocks = [];

        foreach( $criteria as $block )
        {
            $lines = [];

            foreach( is_array($block) ? $block : [] as $line ) {
                if( is_array($line) && isset($line['field'], $line['operator']) ) {
                    $lines[] = $this->line($line);
                }
            }

            if( $lines ) {
                $blocks[] = '('. implode(' OR ', $lines) .')';
            }
        }

        return [implode(' AND ', $blocks), $this->params];
    }

    private function line(
        array $line
    ): string
    {
        $field = (string)$line['field'];
        $column = $this->columns[$field] ?? null;

        // Unbekanntes Feld: trifft nie zu
        if( $column === null ) {
            return '1=0';
        }

        $operator = (string)$line['operator'];
        $value = $line['value'] ?? '';

        // Gesucht ist ein Wert: zuerst die passenden Zeilen der anderen Tabelle finden, statt für jeden Eintrag dort nachzusehen.
        // Ob nichts eingetragen ist, zeigt nur der Blick vom Eintrag aus, denn dann kann die Zeile dort fehlen.
        $lookup = in_array($operator, ['empty', 'booleanFalse'], true) ? null : $this->lookups[$field] ?? null;
        $column = $lookup['column'] ?? $column;

        if( isset($this->relations[$field]) ) {
            $sql = $operator === 'empty' ? "NOT EXISTS({$this->relations[$field]})" : "EXISTS({$this->relations[$field]} AND ". $this->value($column, $operator, is_array($value) ? '' : (string)$value) .')';
        } elseif( $operator === 'empty' ) {
            $isList = in_array($field, $this->lists, true) || in_array($field, $this->choices, true);
            $sql = "$column IS NULL OR CAST($column AS CHAR) = ''". ( $isList ? " OR $column IN('[]', '[null]')" : '' );
        } elseif( in_array($field, $this->choices, true) ) {
            $sql = $operator === 'equal' && is_scalar($value) ? $this->choice($column, (string)$value) : '1=0';
        } elseif( in_array($field, $this->lists, true) ) {
            $sql = $operator === 'equal' && is_scalar($value) && ctype_digit((string)$value) ? "JSON_CONTAINS($column, ". $this->param((string)(int)$value) .')' : '1=0';
        } elseif( in_array($field, $this->datetimes, true) ) {
            $sql = $this->datetime($column, $operator, is_array($value) ? $value : []);
        } else {
            $sql = $this->value($column, $operator, is_array($value) ? '' : (string)$value);
        }

        if( $lookup ) {
            // COALESCE: Sonst sieht die Datenbank manchmal doch wieder für jeden Eintrag einzeln nach
            $sql = "COALESCE({$lookup['match']} AND ($sql)), 0)";
        }

        // Ausschließen: COALESCE, damit Einträge ohne Angabe im Feld erhalten bleiben
        return ( $line['condition'] ?? 'include' ) === 'exclude' ? "NOT COALESCE(($sql), 0)" : "($sql)";
    }

    private function value(
        string $column,
        string $operator,
        string $value
    ): string
    {
        // %, _ und \ sind in der Suche normale Zeichen
        $like = addcslashes($value, '\\%_');

        return match( $operator ) {
            'equal'        => "$column = ". $this->param($value),
            'like'         => "$column LIKE ". $this->param("%$like%"),
            'start'        => "$column LIKE ". $this->param("$like%"),
            'end'          => "$column LIKE ". $this->param("%$like"),
            'greater'      => "$column > ". $this->param($value),
            'greaterEqual' => "$column >= ". $this->param($value),
            'regex'        => "$column REGEXP ". $this->param($value),
            'in'           => $this->oneOf($column, $value),
            'booleanTrue'  => "COALESCE($column, '') NOT IN('', '0')",  # Die Spalte enthält 1 oder einen Text
            'booleanFalse' => "COALESCE($column, '') IN('', '0')",
            default        => '1=0'
        };
    }

    // Einer der gewählten Texte. Über die API gespeicherte Zahlen können ohne Anführungszeichen in der Liste stehen.
    private function choice(
        string $column,
        string $value
    ): string
    {
        $sql = "JSON_CONTAINS($column, ". $this->param(json_encode($value)) .')';

        return preg_match('/^(0|-?[1-9]\d{0,17})$/D', $value) ? "$sql OR JSON_CONTAINS($column, ". $this->param($value) .')' : $sql;
    }

    // Einer von mehreren Werten, durch Komma getrennt
    private function oneOf(
        string $column,
        string $values
    ): string
    {
        $values = array_filter(array_map('trim', explode(',', $values)), fn($value) => $value !== '');

        return $values ? "$column IN (". implode(', ', array_map($this->param(...), $values)) .')' : '1=0';
    }

    // Ohne Uhrzeit ist der ganze Tag gemeint, ohne Sekunden die ganze Minute
    private function datetime(
        string $column,
        string $operator,
        array $value  # ['date' => ..., 'time' => ...]
    ): string
    {
        require_once __DIR__ .'/../../function/function.cbValidateDate.php';

        $part = fn(string $key) => is_scalar($value[$key] ?? null) ? trim((string)$value[$key]) : '';

        $time = $part('time');
        $moment = $time === '' ? cbValidateDate($part('date'), 'date') : cbValidateDate($part('date') .' '. $time, 'datetime');

        if( $moment === false ) {
            return '1=0';
        }

        if( $time === '' ) {
            [$from, $till] = ["$moment 00:00:00", "$moment 23:59:59"];
        } elseif( substr_count($time, ':') >= 2 ) {
            [$from, $till] = [$moment, $moment];
        } else {
            $minute = substr($moment, 0, 16);
            [$from, $till] = ["$minute:00", "$minute:59"];
        }

        return match( $operator ) {
            'equal', 'like', 'start', 'end' => "$column BETWEEN ". $this->param($from) .' AND '. $this->param($till),
            'greater'                       => "$column > ". $this->param($till),
            'greaterEqual'                  => "$column >= ". $this->param($from),
            default                         => '1=0'
        };
    }

    // Wert merken, Rückgabe: Name des Platzhalters. Jeder kommt nur einmal vor, wie es PDO verlangt.
    private function param(
        string $value
    ): string
    {
        $name = ':search'. count($this->params);
        $this->params[$name] = $value;

        return $name;
    }
}
