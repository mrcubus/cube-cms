<?php

namespace Cube\Template;

/* Suche im Code der Templates */

// Der Code steht nicht in der Datenbank, sondern in Dateien. Jede Zeile der Suche nach dem Code wird deshalb durch eine
// Zeile nach den IDs der Templates ersetzt, auf deren Code sie zutrifft. Alles andere prüft wie sonst die Datenbank.
final class CodeSearch
{
    public static function isNeeded(
        array $search  # Wie in der Session: [Block => [Zeile => [condition, field, operator, type, value]]]
    ): bool
    {
        foreach( $search as $block ) {
            if( in_array('code', array_column($block, 'field'), true) ) {
                return true;
            }
        }

        return false;
    }

    public static function resolve(
        array $search,
        array $codes  # Code der Templates, die in Frage kommen: [ID => Code]
    ): array
    {
        foreach( $search as &$block )
        {
            foreach( $block as &$line )
            {
                if( $line['field'] !== 'code' ) {
                    continue;
                }

                $wanted = ( $line['condition'] ?? 'include' ) !== 'exclude';
                $ids = array_keys(array_filter($codes, fn(string $code) => self::matches($code, (string)$line['operator'], $line['value'] ?? '') === $wanted));

                // Kein Treffer: ID 0 gibt es nicht
                $line = ['condition' => 'include', 'field' => 'id', 'operator' => 'in', 'type' => 'integer', 'value' => implode(',', $ids ?: [0])];
            }
        }

        return $search;
    }

    private static function matches(
        string $code,
        string $operator,
        mixed $value
    ): bool
    {
        $value = is_scalar($value) ? (string)$value : '';

        return match( $operator ) {
            'like'         => $value === '' || mb_stripos($code, $value) !== false,
            'start'        => mb_stripos($code, $value) === 0,
            'end'          => $value === '' || mb_strtolower(mb_substr($code, -mb_strlen($value))) === mb_strtolower($value),
            'equal'        => $code === $value,
            'empty'        => trim($code) === '',
            'greater'      => strcmp($code, $value) > 0,
            'greaterEqual' => strcmp($code, $value) >= 0,
            'regex'        => @preg_match('~'. str_replace('~', '\~', $value) .'~u', $code) === 1,
            default        => false
        };
    }
}
