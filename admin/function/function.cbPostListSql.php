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
