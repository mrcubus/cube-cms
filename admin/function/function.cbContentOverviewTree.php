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
    [$where, $params] = cbContentOverviewTreeWhere($containerIds, $parentId === null ? null : [$parentId], $ugcId);
    ['ids' => $ids, 'total' => $total] = cbPostListFind($pdo, $where, $params, $sort, $limit, $offset);

    $level = cbContentOverviewTreeRows($pdo, $ids, $ugcId);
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

// Alle Unterbeiträge dieser Beiträge. Rückgabe: [ID => Zeile]
function cbContentOverviewTreeLevel(
    PDO $pdo,
    array $containerIds,
    array $parentIds,
    array $sort,
    int $ugcId
): array
{
    [$where, $params] = cbContentOverviewTreeWhere($containerIds, $parentIds, $ugcId);

    $stmt = $pdo->prepare('SELECT p.`id` FROM `'. C_TABLEPREFIX ."posts` AS p {$sort['join']} WHERE $where ORDER BY {$sort['order']}");
    $stmt->execute($params + $sort['params']);

    return cbContentOverviewTreeRows($pdo, $stmt->fetchAll(PDO::FETCH_COLUMN), $ugcId);
}

// Rückgabe: [ID => Zeile]
function cbContentOverviewTreeRows(
    PDO $pdo,
    array $ids,
    int $ugcId
): array
{
    $parents = [];

    foreach( array_chunk(array_map('intval', $ids), 1000) as $chunk ) {
        $stmt = $pdo->prepare('SELECT DISTINCT p.`parentId` FROM `'. C_TABLEPREFIX .'posts` AS p WHERE p.`parentId` IN('. implode(', ', $chunk) .') AND p.`deleted` IS NULL AND '. cbBuildVisibilitySql('p'));
        $stmt->execute([':currentUgcId' => $ugcId]);
        $parents += array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    return array_map(
        fn(array $row) => ['depth' => (int)$row['depth'], 'hasChildren' => isset($parents[$row['id']])] + $row,
        cbPostListRows($pdo, $ids, cbPostListColumns() .', p.`depth`')
    );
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
