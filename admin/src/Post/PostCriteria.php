<?php

namespace Cube\Post;

use Cube\Overview\SearchCriteria;
use PDO;

/* Macht aus der Suche nach Beiträgen eine Bedingung für eine Abfrage der Tabelle posts (Alias "p") */

// Gesucht wird in Spalten der Tabelle posts und in den Feldern des Containers. Den Vergleich selbst baut SearchCriteria.
final class PostCriteria
{
    private const COLUMNS = ['id', 'title', 'online', 'offline', 'created', 'createdBy', 'changed', 'changedBy', 'width', 'height'];

    // Hängt die Suche an die Bedingung einer Abfrage an. Rückgabe: [Bedingung, Parameter]
    public static function append(
        PDO $pdo,
        string $prefix,   # Tabellen-Präfix
        string $where,
        array $params,
        array $criteria   # Aktive Suche, leer = keine. Jede Zeile nennt mit "type" die Art des Feldes.
    ): array
    {
        $columns = [
            // Wie in der Maske: Größe in KB, Status, der gerade gilt, und 0 für "kein Template"
            'filesize' => 'ROUND(p.`filesize` / 1024)',
            'template' => 'COALESCE(p.`templateId`, 0)',
            'workflow' => cbWorkflowCaseSql('p')
        ];

        foreach( self::COLUMNS as $column ) {
            $columns[$column] = "p.`{$column}`";
        }

        $datetimes = $choices = $relations = $lookups = [];

        foreach( $criteria as $blockId => $block )
        {
            foreach( $block as $lineId => $line )
            {
                $field = (string)$line['field'];
                $type = $line['type'] ?? 'text';

                if( in_array($type, ['date', 'datetime'], true) ) {
                    $datetimes[] = $field;
                }

                // Ohne Template
                if( $field === 'template' && $line['operator'] === 'empty' ) {
                    $criteria[$blockId][$lineId] = ['operator' => 'equal', 'value' => '0'] + $line;
                }

                if( isset($columns[$field]) ) {
                    continue;
                }

                // Feld des Containers: Der Name steht als Text in der Abfrage, weil der Ausdruck mehrmals vorkommen kann
                $name = $pdo->quote($field);

                if( in_array($type, ['link', 'relation'], true) ) {
                    $columns[$field] = 'r.`targetId`';
                    $relations[$field] = "SELECT 1 FROM `{$prefix}relation` AS r WHERE r.`postId` = p.`id` AND r.`fieldname` = $name";
                    continue;
                }

                // Zahlen und Daten stehen als Text in der Tabelle: "2026-05-01" läge sonst vor "2026-05-01 00:00:00"
                $value = match( true ) {
                    in_array($type, ['float', 'integer'], true) => "NULLIF(c.`content`, '') + 0",
                    in_array($type, ['date', 'datetime'], true) => "CAST(NULLIF(c.`content`, '') AS DATETIME)",
                    default => 'c.`content`'
                };
                $columns[$field] = "(SELECT $value FROM `{$prefix}content` AS c WHERE c.`postId` = p.`id` AND c.`fieldname` = $name LIMIT 1)";
                $lookups[$field] = ['column' => $value, 'match' => "p.`id` IN(SELECT c.`postId` FROM `{$prefix}content` AS c WHERE c.`fieldname` = $name"];

                if( $type === 'select' ) {
                    $choices[] = $field;
                }
            }
        }

        return ( new SearchCriteria($columns, $datetimes, choices: $choices, relations: $relations, lookups: $lookups) )->append($where, $params, $criteria);
    }
}
