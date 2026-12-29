<?php

/* Übersicht der Beiträge als flache Liste mit Pfad: Suche, Filter nach Status und Papierkorb */

use Cube\Post\PostCriteria;

// Aufruf: cbContentOverview(). Im Papierkorb nur gelöschte Beiträge, sonst nur die übrigen.
function cbContentOverviewSearch(
    PDO $pdo,
    array $containerIds,
    array $criteria,      # Aktive Suche, siehe SearchCriteria
    ?string $status,      # Ergebnis von cbBuildStatusFilterSql()
    array $sort,          # Ergebnis von cbBuildSortClause()
    int $limit,
    int $offset,
    int $ugcId,
    bool $trash = false
): array
{
    $match = cbContentOverviewMatch($pdo, $containerIds, $criteria, $status, $ugcId, $trash);
    $total = cbContentOverviewMatchCount($pdo, $match);

    if( $total === 0 ) {
        return ['items' => [], 'total' => 0];
    }

    [$where, $params] = $match;

    $stmt = $pdo->prepare('SELECT '. cbPostListColumns() .' FROM `'. C_TABLEPREFIX ."posts` AS p
        {$sort['join']}
        WHERE $where
        ORDER BY {$sort['order']}
        LIMIT $limit OFFSET $offset");
    $stmt->execute($params + $sort['params']);

    $items = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), null, 'id');
    $paths = cbFetchBreadcrumbs($pdo, array_keys($items));

    foreach( $items as $id => $item ) {
        $items[$id]['path'] = $paths[$id] ?? '';
    }

    return ['items' => $items, 'total' => $total];
}

// Bedingung der Suche für die Tabelle posts. Rückgabe: [SQL, Parameter]
function cbContentOverviewMatch(
    PDO $pdo,
    array $containerIds,
    array $criteria,
    ?string $status,
    int $ugcId,
    bool $trash = false
): array
{
    [$in, $params] = cbPostListIn($containerIds, 'container');

    return PostCriteria::append(
        $pdo,
        C_TABLEPREFIX,
        "p.`containerId` $in AND p.`deleted` ". ( $trash ? '= 1' : 'IS NULL' ) .' AND '. cbBuildVisibilitySql('p') .( $status === null ? '' : " AND $status" ),
        $params + [':currentUgcId' => $ugcId],
        $criteria
    );
}

function cbContentOverviewMatchCount(
    PDO $pdo,
    array $match  # Ergebnis von cbContentOverviewMatch()
): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM `'. C_TABLEPREFIX ."posts` AS p WHERE {$match[0]}");
    $stmt->execute($match[1]);

    return (int)$stmt->fetchColumn();
}

// IDs aller Treffer in der Reihenfolge der Liste, für den Export
function cbContentOverviewMatchIds(
    PDO $pdo,
    array $match,
    array $sort   # Ergebnis von cbBuildSortClause()
): array
{
    $stmt = $pdo->prepare('SELECT p.`id` FROM `'. C_TABLEPREFIX ."posts` AS p {$sort['join']} WHERE {$match[0]} ORDER BY {$sort['order']}");
    $stmt->execute($match[1] + $sort['params']);

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Titel der übergeordneten Beiträge, z.B. "Baumarkt > Werkzeug". Beiträge auf der obersten Ebene fehlen im Ergebnis.
// Rückgabe: [ID => Pfad]
function cbFetchBreadcrumbs(
    PDO $pdo,
    array $ids
): array
{
    if( !$ids ) {
        return [];
    }

    [$in, $params] = cbPostListIn($ids, 'id');

    $stmt = $pdo->prepare('WITH RECURSIVE up AS (
            SELECT `parentId`, `title`, `id` AS `postId`, 0 AS `distance` FROM `'. C_TABLEPREFIX ."posts` WHERE `id` $in
            UNION ALL
            SELECT p.`parentId`, p.`title`, up.`postId`, up.`distance` + 1 FROM `". C_TABLEPREFIX .'posts` AS p INNER JOIN up ON p.`id` = up.`parentId`
        )
        SELECT `postId`, `title` FROM up WHERE `distance` > 0 ORDER BY `postId`, `distance` DESC');
    $stmt->execute($params);

    return array_map(fn(array $titles) => implode(' > ', $titles), $stmt->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN));
}

// Angaben einzelner Beiträge wie in der Übersicht. Rückgabe: [ID => Zeile]
function cbFetchPostsByIds(
    PDO $pdo,
    array $containerIds,
    array $ids
): array
{
    [$containerIn, $containerParams] = cbPostListIn($containerIds, 'container');
    [$in, $params] = cbPostListIn($ids, 'id');

    $stmt = $pdo->prepare('SELECT '. cbPostListColumns() .' FROM `'. C_TABLEPREFIX ."posts` AS p WHERE p.`containerId` $containerIn AND p.`id` $in");
    $stmt->execute($containerParams + $params);

    return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), null, 'id');
}

?>
