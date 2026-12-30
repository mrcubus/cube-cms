<?php

namespace Cube\Website;

/* Zahlenfelder (Ganzzahl, Kommazahl): Ihr Wert steht als Text in der Tabelle "content", gilt beim Sortieren und Vergleichen aber als Zahl */

// Sonst stünde 10 vor 9. Welche Zeile eine Zahl ist, sagt ihr Feldtyp: Eine Postleitzahl in einem Textfeld bleibt Text.
// Die Übersichten im Backend rechnen genauso, siehe cbBuildSortClause().
final class NumberColumn
{
    private const DECIMAL = 'DECIMAL(30,10)';

    // Bedingung: Die Zeile gehört zu einem Zahlenfeld
    public static function is(
        string $alias  # Kürzel der Tabelle "content"
    ): string
    {
        return "{$alias}.`type` IN('integer', 'float')";
    }

    // Wert als Zahl, NULL = leer oder kein Zahlenfeld
    public static function value(
        string $alias
    ): string
    {
        return 'CASE WHEN '. self::is($alias) .' THEN '. self::cast("NULLIF({$alias}.`content`, '')") .' END';
    }

    // Ein Text oder Platzhalter als Zahl
    public static function cast(
        string $sql
    ): string
    {
        return "CAST({$sql} AS ". self::DECIMAL .')';
    }

    // Reihenfolge nach dem Inhalt eines Felds: Zahlen nach ihrem Wert, alles andere als Text
    public static function order(
        string $alias,
        string $direction,     # ASC|DESC
        bool $grouped = false  # Abfrage mit GROUP BY: je Beitrag zählt der kleinste Wert
    ): string
    {
        $columns = [self::value($alias), "{$alias}.`content`"];

        return implode(', ', array_map(fn(string $column) => ( $grouped ? "MIN({$column})" : $column ) ." {$direction}", $columns));
    }
}
