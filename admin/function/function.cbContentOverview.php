<?php

/* Übersicht der Beiträge und Medien: Baum, Suche, Filter und Papierkorb */

include_once __DIR__ .'/function.cbContentOverviewSearch.php';
include_once __DIR__ .'/function.cbContentOverviewTree.php';
include_once __DIR__ .'/function.cbPostAuthors.php';
include_once __DIR__ .'/function.cbPostListSql.php';

// Ohne Suche und Filter ein Baum: je Zeile "depth" und "hasChildren". Sonst eine flache Liste: je Zeile "path".
// Wirft bei einem Datenbankfehler eine PDOException.
//
// Rückgabe: ['items' => [ID => Zeile], 'total' => Anzahl ohne Rücksicht auf die Seite]
function cbContentOverview(
    array $lang,
    PDO $pdo,
    array $permission,
    array $param,            # Parameter der Seite, benutzt werden action, filter und im Auswahl-Dialog field
    int|array $containerId,  # Container, im Auswahl-Dialog auch mehrere
    string $sort,            # Spalte oder Feldname
    string $order,           # asc|desc
    int $itemsPerPage,
    int $page,
    string $zone,            # content|media|relation, daraus stammt die Suche
    string $base,            # content|media, Art der Container
    ?int $parentId,          # Nur die Unterbeiträge dieses Beitrags, null = oberste Ebene
    ?array $openPosts        # Aufgeklappte Beiträge: [ID => 1]
): array
{
    $containerIds = (array)$containerId;
    $action = $param['action'] ?? '';
    $status = cbBuildStatusFilterSql($param['filter'] ?? null);
    $criteria = $action === 'searchResult' ? cbContentOverviewCriteria($zone, $param, $containerId) : [];
    $ugcId = (int)( $permission['ugcId'] ?? 0 );

    // Gelöschte Beiträge können unter nicht gelöschten stehen, im Baum wären sie nicht zu erreichen
    $trash = $action === 'trash' && in_array($zone, ['content', 'media'], true);

    $sort = cbBuildSortClause($sort, 'p', $order);
    $limit = max(1, $itemsPerPage);
    $offset = ( max(1, $page) - 1 ) * $limit;

    $result = $trash || $criteria || $status !== null
        ? cbContentOverviewSearch($pdo, $containerIds, $criteria, $status, $sort, $limit, $offset, $ugcId, $trash)
        : cbContentOverviewTree($pdo, $containerIds, $parentId, array_keys($openPosts ?? []), $sort, $limit, $offset, $ugcId);

    if( $base === 'media' ) {
        $result['items'] = cbContentOverviewFiles($pdo, $result['items']);
    }

    $result['items'] = cbContentOverviewNames($lang, $pdo, (int)$permission['clientId'], $result['items']);

    return $result;
}

// Gemerkte Suche ohne leere Blöcke und unvollständige Zeilen
function cbContentOverviewCriteria(
    string $zone,
    array $param,
    int|array $containerId
): array
{
    // Im Auswahl-Dialog hat jedes Feld seine eigene Suche
    $key = $zone === 'relation' ? $param['field'] ?? '' : ( is_array($containerId) ? '' : $containerId );
    $blocks = $_SESSION[$zone][$key]['search']['fields'] ?? null;

    return array_filter(array_map(
        fn(mixed $block) => array_filter((array)$block, fn(mixed $line) => is_array($line) && isset($line['field'], $line['operator'])),
        is_array($blocks) ? $blocks : []
    ));
}

// Ersteller und Änderer: Name statt ID
function cbContentOverviewNames(
    array $lang,
    PDO $pdo,
    int $clientId,
    array $items
): array
{
    $persons = cbPostAuthorPersons($lang, $pdo, $clientId, [...array_column($items, 'createdBy'), ...array_column($items, 'changedBy')]);

    foreach( $items as $id => $item )
    {
        foreach( ['createdBy', 'changedBy'] as $column )
        {
            if( $item[$column] === null ) {
                continue;
            }

            $person = $persons[$item[$column]] ?? null;
            $items[$id][$column] = $person && !$person['deleted'] && $person['name'] !== '' ? $person['name'] : $lang['user']['deleted'];
        }
    }

    return $items;
}

// Medien: Vorschaubild ("preview") und Datei ("upload")
function cbContentOverviewFiles(
    PDO $pdo,
    array $items
): array
{
    [$in, $params] = cbPostListIn(array_keys($items), 'post');

    $stmt = $pdo->prepare('SELECT `postId`, `type`, `content` FROM `'. C_TABLEPREFIX ."content`
        WHERE `postId` $in AND ( ( `fieldname` = 'preview' AND `type` = 'thumbnail' ) OR ( `fieldname` = 'file' AND `type` = 'upload' ) )");
    $stmt->execute($params);

    foreach( $items as $id => $item ) {
        $items[$id] += ['preview' => null, 'upload' => null];
    }

    foreach( $stmt->fetchAll(PDO::FETCH_ASSOC) as $row ) {
        $items[$row['postId']][$row['type'] === 'thumbnail' ? 'preview' : 'upload'] = $row['content'];
    }

    return $items;
}

?>
