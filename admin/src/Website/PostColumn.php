<?php

namespace Cube\Website;

/* Felder, deren Wert in der Tabelle "posts" steht */

// Wann ein Beitrag erstellt und geändert wurde, hält cbPostSave() dort fest. In "content" haben diese Felder zwar eine Zeile,
// aber nie einen Inhalt.
final class PostColumn
{
    public const DATES = ['created', 'changed'];

    // Spalte eines solchen Felds, null = der Wert steht in "content"
    public static function date(
        string $alias,  # Kürzel der Tabelle "posts"
        string $field
    ): ?string
    {
        $field = strtolower($field);

        return in_array($field, self::DATES, true) ? "{$alias}.`{$field}`" : null;
    }

    // Ausdruck zum Sortieren nach ID oder Datum, null = anderes Feld. Online- und Offline-Datum stehen in beiden Tabellen, in "posts"
    // sortiert die Datenbank sie viel schneller. Ein Beitrag, der seit dem Erstellen nicht geändert
    // wurde, steht bei "changed" mit dem Datum seiner Erstellung.
    public static function order(
        string $alias,
        string $field
    ): ?string
    {
        return match( strtolower($field) ) {
            'id' => "{$alias}.`id`",
            'created' => "{$alias}.`created`",
            'changed' => "COALESCE({$alias}.`changed`, {$alias}.`created`)",
            'onlinedate' => "{$alias}.`online`",
            'offlinedate' => "{$alias}.`offline`",
            default => null
        };
    }
}
