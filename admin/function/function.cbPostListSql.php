<?php

/* Bausteine für Abfragen, die Beiträge auflisten: Übersicht, globale Suche, Dashboard. Der Alias der Tabelle posts ist meist "p". */

// Spalten der Tabelle posts, nach denen sich sortieren und suchen lässt (Maße und Dateigröße haben nur Medien)
const CB_CORE_COLUMNS = ['id', 'parentId', 'title', 'online', 'offline', 'workflow', 'created', 'createdBy', 'changed', 'changedBy', 'filesize', 'width', 'height'];

// Spalten jeder Liste. "workflow" ist der Status, der gerade gilt.
function cbPostListColumns(): string
{
    return 'p.`id`, p.`parentId`, p.`title`, p.`online`, p.`offline`, '. cbWorkflowCaseSql('p') .' AS `workflow`, p.`created`, p.`createdBy`, p.`changed`, p.`changedBy`, p.`filesize`, p.`width`, p.`height`';
}

// Liste von IDs mit eigenen Platzhaltern. Rückgabe: ['IN(:name0, :name1)', [':name0' => ID, ...]]
function cbPostListIn(
    array $ids,
    string $name
): array
{
    $params = [];

    foreach( array_values($ids) as $i => $id ) {
        $params[":$name$i"] = (int)$id;
    }

    // Ohne IDs trifft die Bedingung nie zu
    return ['IN('. ( $params ? implode(', ', array_keys($params)) : 'NULL' ) .')', $params];
}

// IDs einer Seite in der Reihenfolge der Liste und die Anzahl aller Treffer. Die Angaben dazu liest danach cbPostListRows():
// Bei vielen Beiträgen ist das um ein Vielfaches schneller, weil die Datenbank nur IDs sortiert und nicht ganze Zeilen.
//
// Rückgabe: ['ids' => [ID, ...], 'total' => Anzahl ohne Rücksicht auf die Seite]
function cbPostListFind(
    PDO $pdo,
    string $where,
    array $params,
    array $sort,            # Ergebnis von cbBuildSortClause()
    int $limit,
    int $offset,
    bool $isSearch = false  # Teure Bedingung (Suche in Feldern): nur einmal prüfen und die Treffer dabei zählen
): array
{
    $from = 'FROM `'. C_TABLEPREFIX .'posts` AS p';
    $count = function() use ( $pdo, $from, $where, $params ): int {
        $stmt = $pdo->prepare("SELECT COUNT(*) $from WHERE $where");
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    };

    $total = $isSearch ? null : $count();

    if( $total === 0 ) {
        return ['ids' => [], 'total' => 0];
    }

    $stmt = $pdo->prepare('SELECT p.`id`'. ( $isSearch ? ', COUNT(*) OVER() AS `total`' : '' ) ." $from {$sort['join']} WHERE $where ORDER BY {$sort['order']} LIMIT $limit OFFSET $offset");
    $stmt->execute($params + $sort['params']);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Hinter der letzten Seite steht keine Zeile und damit auch keine Anzahl
    return [
        'ids' => array_map('intval', array_column($rows, 'id')),
        'total' => $total ?? ( $rows ? (int)$rows[0]['total'] : ( $offset > 0 ? $count() : 0 ) )
    ];
}

// Angaben zu Beiträgen in der Reihenfolge der IDs. Rückgabe: [ID => Zeile]
function cbPostListRows(
    PDO $pdo,
    array $ids,
    string $columns  # Ausdrücke für SELECT, "id" muss dabei sein
): array
{
    $rows = [];

    foreach( array_chunk(array_map('intval', $ids), 1000) as $chunk ) {
        $stmt = $pdo->prepare("SELECT $columns FROM `". C_TABLEPREFIX .'posts` AS p WHERE p.`id` IN('. implode(', ', $chunk) .')');
        $stmt->execute();
        $rows += array_column($stmt->fetchAll(PDO::FETCH_ASSOC), null, 'id');
    }

    // Inzwischen gelöschte Beiträge fehlen
    return array_replace(array_intersect_key(array_flip($ids), $rows), $rows);
}

// Private Beiträge sieht nur ihr Ersteller
function cbBuildVisibilitySql(
    string $alias = 'p',
    string $placeholder = ':currentUgcId'  # Benutzer (user_group_client.id)
): string
{
    return "({$alias}.`workflow` <> 'private' OR {$alias}.`createdBy` = {$placeholder})";
}

// Status, der gerade gilt: Veröffentlicht wird nur innerhalb des geplanten Zeitraums, ohne Status ist ein Beitrag privat
function cbWorkflowCaseSql(
    string $alias = 'p'
): string
{
    return "CASE
        WHEN {$alias}.`workflow` = 'active' AND {$alias}.`online` IS NULL THEN 'unplanned'
        WHEN {$alias}.`workflow` = 'active' AND {$alias}.`online` > NOW() THEN 'planned'
        WHEN {$alias}.`workflow` = 'active' AND {$alias}.`offline` IS NOT NULL AND {$alias}.`offline` < NOW() THEN 'expired'
        ELSE COALESCE({$alias}.`workflow`, 'private')
    END";
}

// Filter über der Liste, null = kein (gültiger) Filter
function cbBuildStatusFilterSql(
    ?string $filter,
    string $alias = 'p'
): ?string
{
    return in_array($filter, ['active', 'draft', 'expired', 'inactive', 'planned', 'unplanned'], true)
        ? cbWorkflowCaseSql($alias) ." = '$filter'"
        : null;
}

// Sortierung nach einer Spalte der Tabelle posts oder nach dem Inhalt eines Feldes
//
// Rückgabe: ['join' => SQL, 'order' => vollständige Reihenfolge, 'params' => [Platzhalter => Wert]]
function cbBuildSortClause(
    string $sort,           # Spalte oder Feldname
    string $alias = 'p',
    string $order = 'asc'
): array
{
    $order = strtoupper($order) === 'DESC' ? 'DESC' : 'ASC';
    $join = '';
    $params = [];

    if( in_array($sort, CB_CORE_COLUMNS, true) ) {
        $columns = [$sort === 'workflow' ? cbWorkflowCaseSql($alias) : "{$alias}.`{$sort}`"];
    }
    else
    {
        $join = 'LEFT JOIN `'. C_TABLEPREFIX ."content` AS sortField ON sortField.`postId` = {$alias}.`id` AND sortField.`fieldname` = :sortFieldName";
        $params = [':sortFieldName' => $sort];

        // Zahlen stehen als Text in der Tabelle (sonst 10 vor 9). Bei anderen Feldern ist der erste Ausdruck immer leer.
        $columns = ["CASE WHEN sortField.`type` IN('integer', 'float') THEN CAST(sortField.`content` AS DECIMAL(30,10)) END", 'sortField.`content`'];
    }

    // Die ID zuletzt: Bei gleichen Werten stünde sonst ein Beitrag auf zwei Seiten und ein anderer auf keiner
    return [
        'join' => $join,
        'order' => implode(', ', array_map(fn(string $column) => "$column $order", [...$columns, "{$alias}.`id`"])),
        'params' => $params
    ];
}

?>
