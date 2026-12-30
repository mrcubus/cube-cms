<?php

namespace Cube\Website\Field;

use Cube\Database\Repository;
use Cube\Website\ListSearch;
use Cube\Website\NumberColumn;
use Cube\Website\PostColumn;
use Cube\Website\PostVisibility;
use Cube\Website\Preload;
use PDO;

/* Inhalte und Verknüpfungen von Beiträgen für die Website lesen */

// Ob der Beitrag selbst erscheinen darf, prüft der Aufrufer (PostVisibility). Bei Verknüpfungen zählen hier nur sichtbare Beiträge.
// Gelesenes wird für den Rest des Seitenaufrufs gemerkt, $ids sind die Beiträge zum Vorladen (Preload::ids()).
final class FieldRepository extends Repository
{
    private const MAX = 10000;

    private array $fields = [];   # [Post-ID => [Feldname => Zeile]]
    private array $related = [];  # [Verknüpfung:Feld => [Post-ID => Zeilen]]

    // Alle Felder eines Beitrags. Rückgabe: [Feldname in Kleinbuchstaben => Zeile], denn auch die Datenbank unterscheidet bei
    // Feldnamen nicht zwischen groß und klein.
    public function fields(
        int $postId,
        array $ids
    ): array
    {
        if( isset($this->fields[$postId]) ) {
            return $this->fields[$postId];
        }

        $ids = $this->missing($ids, $this->fields);

        $rows = $this->run("SELECT c.`id`, c.`postId`, c.`fieldname`, c.`type`, c.`content`, c.`lat`, c.`lng`, c.`filesize`, c.`width`, c.`height`, p.`created`, p.`changed`
FROM `{$this->prefix}content` AS c
INNER JOIN `{$this->prefix}posts` AS p ON p.`id` = c.`postId`
WHERE c.`postId` IN (". $this->marks($ids) .") AND c.`fieldname` IS NOT NULL AND p.`deleted` IS NULL", $ids)->fetchAll(PDO::FETCH_ASSOC);

        // Bei doppelten Feldern gilt das erste
        usort($rows, fn($a, $b) => $a['id'] <=> $b['id']);

        // Auch Beiträge ohne Felder merken
        $loaded = array_fill_keys($ids, []);
        foreach( $rows as $row )
        {
            $loaded[$row['postId']][strtolower($row['fieldname'])] ??= $row;

            // Diese Angaben stehen nur beim Beitrag selbst
            foreach( PostColumn::DATES as $name ) {
                $loaded[$row['postId']][$name] = ['fieldname' => $name, 'type' => 'date', 'content' => $row[$name]];
            }
        }

        $this->fields = Preload::keep($this->fields, $loaded);

        return $loaded[$postId];
    }

    // Ein Feld aller Beiträge hinter einer einzelnen Verknüpfung, in deren Reihenfolge. Rückgabe: Zeilen wie bei relatedField()
    public function relatedPreloaded(
        int $postId,
        string $relation,
        string $field,
        array $ids
    ): array
    {
        $known = $this->related["{$relation}:{$field}"] ?? [];
        if( isset($known[$postId]) ) {
            return $known[$postId];
        }

        $ids = $this->missing($ids, $known);
        $date = PostColumn::date('p', $field);

        $columns = $date !== null
            ? "{$date} AS `content`, 'date' AS `type`"
            : 'c.`content`, c.`type`, c.`lat`, c.`lng`, c.`filesize`, c.`height`, c.`width`';
        $join = $date !== null
            ? ''
            : "\nLEFT JOIN `{$this->prefix}content` AS c ON c.`postId` = p.`id` AND c.`fieldname` = ?";

        $rows = $this->run("SELECT r.`postId`, r.`order`, p.`id`, {$columns}
FROM `{$this->prefix}relation` AS r
INNER JOIN `{$this->prefix}posts` AS p ON p.`id` = r.`targetId`{$join}
WHERE r.`postId` IN (". $this->marks($ids) .") AND r.`fieldname` = ? AND ". PostVisibility::sql('p'), [...( $date === null ? [$field] : [] ), ...$ids, $relation])->fetchAll(PDO::FETCH_ASSOC);

        usort($rows, fn($a, $b) => [$a['order'], $a['id']] <=> [$b['order'], $b['id']]);

        // Ein doppelt verknüpfter Beitrag zählt nur einmal
        $loaded = array_fill_keys($ids, []);
        foreach( $rows as $row ) {
            $loaded[$row['postId']][$row['id']] ??= $row;
        }
        $loaded = array_map('array_values', $loaded);

        $this->related["{$relation}:{$field}"] = Preload::keep($known, $loaded);

        return $loaded[$postId];
    }

    // Ein Feld der Beiträge am Ende einer Kette von Verknüpfungen
    public function relatedField(
        int|string $postId,
        array $relations,  # Feldnamen der Verknüpfungen
        string $field,
        array $options     # sort, order, random, skip, max
    ): array
    {
        [$from, $where, $params] = $this->chain($postId, $relations);

        if( $field === 'id' ) {
            $columns = 'p.`id` AS `content`, NULL AS `type`';
        }
        elseif( ( $date = PostColumn::date('p', $field) ) !== null ) {
            $columns = "{$date} AS `content`, 'date' AS `type`";
        }
        else {
            $columns = 'MIN(c.`content`) AS `content`, MIN(c.`type`) AS `type`, MIN(c.`lat`) AS `lat`, MIN(c.`lng`) AS `lng`, MIN(c.`filesize`) AS `filesize`, MIN(c.`height`) AS `height`, MIN(c.`width`) AS `width`';
            $from .= " LEFT JOIN `{$this->prefix}content` AS c ON c.`postId` = p.`id` AND c.`fieldname` = :field";
            $params[':field'] = $field;
        }

        $sort = $this->sort($options);
        $direction = $this->direction($options);
        $orders = array_map(fn(int $i) => "MIN(r{$i}.`order`)", range(1, count($relations)));

        if( ( $options['random'] ?? null ) === true ) {
            $order = 'RAND()';
        }
        elseif( $sort === null ) {
            $order = implode(" {$direction}, ", $orders) ." {$direction}, p.`id` ASC";
        }
        else
        {
            // title und url stehen auch in der Tabelle "posts"
            if( in_array($sort, ['title', 'url'], true) ) {
                $order = "p.`{$sort}` {$direction}";
            } elseif( PostColumn::order('p', $sort) !== null ) {
                $order = PostColumn::order('p', $sort) ." {$direction}";
            } else {
                $from .= " LEFT JOIN `{$this->prefix}content` AS cs ON cs.`postId` = p.`id` AND cs.`fieldname` = :sort";
                $params[':sort'] = $sort;
                $order = NumberColumn::order('cs', $direction, true);
            }

            // Bei gleichem Wert entscheidet die Reihenfolge der Verknüpfungen
            $order .= ', '. implode(' ASC, ', $orders) .' ASC, p.`id` ASC';
        }

        // Ein Beitrag kann über mehrere Wege verknüpft sein
        return $this->run("SELECT {$columns} FROM {$from} WHERE {$where} GROUP BY p.`id` ORDER BY {$order}". $this->limit($options), $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Beiträge am Ende einer Kette von Verknüpfungen. Rückgabe: ['ids' => im Ausschnitt, 'total' => Anzahl ohne "skip" und "max"]
    public function relatedPosts(
        int|string $postId,
        array $relations,
        array $options     # sort, order, random, skip, max, sv
    ): array
    {
        [$from, $where, $params] = $this->chain($postId, $relations);
        [$searchJoin, $searchWhere, $searchParams] = ( new ListSearch($this->prefix) )->build($options['sv'] ?? null);

        $from .= $searchJoin;
        $where .= $searchWhere;
        $params += $searchParams;

        $total = (int)$this->run("SELECT COUNT(*) FROM ( SELECT DISTINCT p.`id` FROM {$from} WHERE {$where} ) AS `total`", $params)->fetchColumn();
        if( $total === 0 ) {
            return ['ids' => [], 'total' => 0];
        }

        $sort = $this->sort($options);
        $direction = $this->direction($options);

        // Die ID am Ende macht die Reihenfolge eindeutig, sonst liefert "max" bei gleicher Reihenfolge wechselnde Beiträge
        if( ( $options['random'] ?? null ) === true ) {
            $order = 'RAND()';
        }
        elseif( $sort === null ) {
            $order = "r1.`order` {$direction}, p.`id` ASC";
        }
        elseif( PostColumn::order('p', $sort) !== null ) {
            $order = PostColumn::order('p', $sort) ." {$direction}, r1.`order` ASC, p.`id` ASC";
        }
        else {
            $from .= " LEFT JOIN `{$this->prefix}content` AS cs ON cs.`postId` = p.`id` AND cs.`fieldname` = :sort";
            $params[':sort'] = $sort;
            $order = NumberColumn::order('cs', $direction) .', r1.`order` ASC, p.`id` ASC';
        }

        return [
            'ids' => $this->run("SELECT DISTINCT p.`id` FROM {$from} WHERE {$where} ORDER BY {$order}". $this->limit($options), $params)->fetchAll(PDO::FETCH_COLUMN),
            'total' => $total
        ];
    }

    // Container eines Beitrags, null = im Papierkorb oder unbekannt
    public function containerId(
        int|string|null $postId
    ): ?int
    {
        return $this->column('containerId', $postId, 'AND `deleted` IS NULL');
    }

    public function parentId(
        int $postId
    ): ?int
    {
        return $this->column('parentId', $postId);
    }

    private function column(
        string $column,
        int|string|null $postId,
        string $where = ''
    ): ?int
    {
        $value = $this->run("SELECT `{$column}` FROM `{$this->prefix}posts` WHERE `id` = ? {$where}", [$postId])->fetchColumn();

        return $value === false ? null : $value;
    }

    // Vom Beitrag über alle Verknüpfungen zu den gesuchten Beiträgen (Kürzel "p"), die auf dem Weg dorthin heißen t1, t2, ...
    // Rückgabe: [Tabellen, Bedingung, Parameter]
    private function chain(
        int|string $postId,
        array $relations
    ): array
    {
        $from = "`{$this->prefix}relation` AS r1";
        $params = [':postId' => $postId, ':relation1' => $relations[0]];

        for( $i = 1, $last = count($relations); $i <= $last; $i++ )
        {
            if( $i > 1 ) {
                $from .= " INNER JOIN `{$this->prefix}relation` AS r{$i} ON r{$i}.`postId` = t". ( $i - 1 ) .".`id` AND r{$i}.`fieldname` = :relation{$i}";
                $params[":relation{$i}"] = $relations[$i - 1];
            }

            $from .= $i === $last
                ? " INNER JOIN `{$this->prefix}posts` AS p ON p.`id` = r{$i}.`targetId`"
                : " INNER JOIN `{$this->prefix}posts` AS t{$i} ON t{$i}.`id` = r{$i}.`targetId` AND ". PostVisibility::sql("t{$i}");
        }

        return [$from, 'r1.`postId` = :postId AND r1.`fieldname` = :relation1 AND '. PostVisibility::sql('p'), $params];
    }

    private function sort(
        array $options
    ): ?string
    {
        $sort = $options['sort'] ?? null;

        return is_scalar($sort) && preg_match('/^[a-zA-Z0-9_]+$/', (string)$sort) ? (string)$sort : null;
    }

    private function direction(
        array $options
    ): string
    {
        $order = $options['order'] ?? null;

        return is_string($order) && strtolower($order) === 'desc' ? 'DESC' : 'ASC';
    }

    private function limit(
        array $options
    ): string
    {
        $number = fn(string $name, int $default) => is_numeric($options[$name] ?? null) ? (int)$options[$name] : $default;

        return ' LIMIT '. $number('skip', 0) .', '. $number('max', self::MAX);
    }

    // Beiträge, die noch nicht gemerkt sind
    private function missing(
        array $ids,
        array $known
    ): array
    {
        return array_values(array_filter($ids, fn($id) => !isset($known[$id])));
    }

    private function marks(
        array $values
    ): string
    {
        return implode(', ', array_fill(0, count($values), '?'));
    }
}
