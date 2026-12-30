<?php

namespace Cube\Website;

use Cube\Database\Repository;
use PDO;

/* Beiträge für eine Liste suchen: cbTemplate() mit einer Abfrage */

final class ListRepository extends Repository
{
    private const MAX = 10000;

    public function __construct(
        PDO $pdo,
        string $prefix,
        private readonly int $clientId
    )
    {
        parent::__construct($pdo, $prefix);
    }

    // Rückgabe: ['ids' => Beiträge im Ausschnitt, 'total' => Anzahl ohne "skip" und "max"]
    public function find(
        array $query,   # Zeile der Abfrage aus der Tabelle "template"
        array $options  # Angaben im Aufruf: sort, order, random, skip, max, sv
    ): array
    {
        $containers = $this->containers($query);
        if( !$containers ) {
            return ['ids' => [], 'total' => 0];
        }

        [$join, $search, $params] = ( new ListSearch($this->prefix) )->build($options['sv'] ?? null);

        $where = 'p.`containerId` IN ('. implode(', ', $containers) .") AND p.`clientId` = :clientId{$search} AND ". PostVisibility::sql('p');
        $params[':clientId'] = $this->clientId;

        // Durch die JOINs kann ein Beitrag mehrmals vorkommen
        $count = fn() => (int)$this->run("SELECT COUNT(*) FROM ( SELECT DISTINCT p.`id` FROM `{$this->prefix}posts` AS p{$join} WHERE {$where} ) AS `total`", $params)->fetchColumn();

        // Eine Suche ist teuer: nur einmal ausführen und die Treffer dabei zählen
        $isSearch = $search !== '';
        $total = $isSearch ? null : $count();
        if( $total === 0 ) {
            return ['ids' => [], 'total' => 0];
        }

        [$sortJoin, $order, $sortParams] = $this->order($query, $options);

        $skip = max(0, (int)( $options['skip'] ?? 0 ));
        $max = (int)( $options['max'] ?? self::MAX );
        $max = $max > 0 ? $max : self::MAX;

        $rows = $this->run('SELECT p.`id`'. ( $isSearch ? ', COUNT(*) OVER() AS `total`' : '' ) ." FROM `{$this->prefix}posts` AS p{$sortJoin}{$join} WHERE {$where} GROUP BY p.`id` ORDER BY {$order} LIMIT {$skip}, {$max}", $params + $sortParams)->fetchAll(PDO::FETCH_ASSOC);

        // Hinter dem letzten Treffer steht keine Zeile und damit auch keine Anzahl
        return [
            'ids' => array_column($rows, 'id'),
            'total' => $total ?? ( $rows ? (int)$rows[0]['total'] : ( $skip > 0 ? $count() : 0 ) )
        ];
    }

    // Container, die in der Abfrage ausgewählt sind
    private function containers(
        array $query
    ): array
    {
        $containers = json_decode((string)( $query['containers'] ?? '' ), true);

        if( !is_array($containers) ) {
            error_log('ListRepository: ungültige Container-Angabe in Abfrage '. ( $query['id'] ?? '?' ));
            return [];
        }

        return array_map('intval', array_filter($containers, 'is_numeric'));
    }

    // Eine Angabe im Aufruf geht vor, sonst gilt die der Abfrage. Rückgabe: [JOIN, Reihenfolge, Parameter]
    private function order(
        array $query,
        array $options
    ): array
    {
        if( ( $options['random'] ?? null ) === true ) {
            return ['', 'RAND()', []];
        }

        $option = function(string $name) use ( $query, $options ): string {
            $value = $options[$name] ?? '';
            return (string)( $value === '' ? $query[$name] ?? '' : $value );
        };

        $sort = $option('sort');
        $direction = strtolower($option('order')) === 'desc' ? 'DESC' : 'ASC';

        // Die ID am Ende macht die Reihenfolge eindeutig, sonst könnte ein Beitrag auf zwei Seiten einer Liste stehen
        return match( true ) {
            $sort === '' => ['', "p.`id` {$direction}", []],
            in_array($sort, ['title', 'url'], true) => ['', "p.`{$sort}` {$direction}, p.`id` ASC", []],
            PostColumn::order('p', $sort) !== null => ['', PostColumn::order('p', $sort) ." {$direction}, p.`id` ASC", []],
            default => [
                " LEFT JOIN `{$this->prefix}content` AS c ON c.`postId` = p.`id` AND c.`fieldname` = :sort",
                NumberColumn::order('c', $direction, true) .', p.`id` ASC',
                [':sort' => $sort]
            ]
        };
    }
}
