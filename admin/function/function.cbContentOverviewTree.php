<?php

/* Übersicht der Beiträge als Baum: eine Ebene, dazu die Unterbeiträge aufgeklappter Beiträge */

// Aufruf: cbContentOverview(). "total" zählt nur die Ebene von $parentId.
function cbContentOverviewTree(
    PDO $pdo,
    array $containerIds,
    ?int $parentId,       # Übergeordneter Beitrag, null = oberste Ebene
    array $openIds,       # Aufgeklappte Beiträge, auch aus anderen Containern
    array $sort,          # Ergebnis von cbBuildSortClause()
    int $limit,
    int $offset,
    int $ugcId
): array
{
    $total = cbContentOverviewTreeCount($pdo, $containerIds, $parentId, $ugcId);

    if( $total === 0 ) {
        return ['items' => [], 'total' => 0];
    }

    $level = cbContentOverviewTreeLevel($pdo, $containerIds, $parentId === null ? null : [$parentId], $sort, $ugcId, [$limit, $offset]);
    $items = $level;

    // Ebene für Ebene: nur, was unter einem sichtbaren und aufgeklappten Beitrag steht
    while( $open = array_intersect(array_keys($level), $openIds) )
    {
        // Schon geladene Beiträge auslassen, falls Beiträge im Kreis untereinander hängen
        $level = array_diff_key(cbContentOverviewTreeLevel($pdo, $containerIds, $open, $sort, $ugcId), $items);
        $items += $level;
    }

    return ['items' => cbContentOverviewTreeOrder($items), 'total' => $total];
}

function cbContentOverviewTreeCount(
    PDO $pdo,
    array $containerIds,
    ?int $parentId,
    int $ugcId
): int
{
    [$where, $params] = cbContentOverviewTreeWhere($containerIds, $parentId === null ? null : [$parentId], $ugcId);

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM `'. C_TABLEPREFIX ."posts` AS p WHERE $where");
    $stmt->execute($params);

    return (int)$stmt->fetchColumn();
}

// Rückgabe: [ID => Zeile]
function cbContentOverviewTreeLevel(
    PDO $pdo,
    array $containerIds,
    ?array $parentIds,   # null = oberste Ebene
    array $sort,
    int $ugcId,
    ?array $limit = null  # [Anzahl, ab der wievielten Zeile], null = alle
): array
{
    [$where, $params] = cbContentOverviewTreeWhere($containerIds, $parentIds, $ugcId);

    $stmt = $pdo->prepare('SELECT '. cbPostListColumns() .', p.`depth`, EXISTS(
            SELECT 1 FROM `'. C_TABLEPREFIX .'posts` AS c
            WHERE c.`parentId` = p.`id` AND c.`deleted` IS NULL AND '. cbBuildVisibilitySql('c', ':childUgcId') .'
        ) AS `hasChildren`
        FROM `'. C_TABLEPREFIX ."posts` AS p
        {$sort['join']}
        WHERE $where
        ORDER BY {$sort['order']}". ( $limit ? " LIMIT {$limit[0]} OFFSET {$limit[1]}" : '' ));
    $stmt->execute($params + $sort['params'] + [':childUgcId' => $ugcId]);
    $rows = [];

    foreach( $stmt->fetchAll(PDO::FETCH_ASSOC) as $row ) {
        $rows[(int)$row['id']] = ['depth' => (int)$row['depth'], 'hasChildren' => (bool)$row['hasChildren']] + $row;
    }

    return $rows;
}

// Rückgabe: [Bedingung, Parameter]
function cbContentOverviewTreeWhere(
    array $containerIds,
    ?array $parentIds,
    int $ugcId
): array
{
    [$in, $params] = cbPostListIn($containerIds, 'container');
    [$parentIn, $parentParams] = $parentIds === null ? ['IS NULL', []] : cbPostListIn($parentIds, 'parent');

    return [
        "p.`containerId` $in AND p.`parentId` $parentIn AND p.`deleted` IS NULL AND ". cbBuildVisibilitySql('p'),
        $params + $parentParams + [':currentUgcId' => $ugcId]
    ];
}

// Unterbeiträge direkt hinter ihren übergeordneten Beitrag stellen, sonst bleibt die Reihenfolge
function cbContentOverviewTreeOrder(
    array $items
): array
{
    $children = [];

    foreach( $items as $id => $item ) {
        $children[isset($items[$item['parentId'] ?? '']) ? $item['parentId'] : 0][] = $id;
    }

    $ordered = [];
    $add = function(int $parentId) use ( &$add, &$ordered, $children, $items ): void
    {
        foreach( $children[$parentId] ?? [] as $id ) {
            $ordered[$id] = $items[$id];
            $add($id);
        }
    };
    $add(0);

    return $ordered;
}

?>
