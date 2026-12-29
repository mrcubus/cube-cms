<?php

include_once(__DIR__ .'/function.cbPostAuthors.php');

/* Verknüpfte Beiträge eines Link- oder Relation-Feldes */

// Wirft bei einem Datenbankfehler eine PDOException, siehe cbContentContainerContent()
//
// Rückgabe: [Beitrag => ['containerId', 'title' und bei Bedarf 'subfield' => ['fieldname', 'content', 'type']]] in der
// gespeicherten Reihenfolge. Container und Titel sind null, wenn es den Beitrag nicht mehr gibt.
function cbContentContainerTargets(
    array $lang,      # Sprachdatei
    PDO $pdo,         # DB-Verbindung
    int $clientId,    # Mandant
    int $postId,      # Beitrag mit dem Feld
    int $fieldId,     # Feld
    ?int $subfieldId  # Zusätzliches Feld, das hinter dem Titel steht
): array
{
    $stmt = $pdo->prepare('SELECT r.`targetId`, p.`containerId`, p.`title`
        FROM `'. C_TABLEPREFIX .'relation` AS r
        LEFT JOIN `'. C_TABLEPREFIX .'posts` AS p ON p.`id` = r.`targetId`
        WHERE r.`fieldId` = ? AND r.`postId` = ?
        ORDER BY r.`order` ASC, p.`title` ASC');
    $stmt->execute([$fieldId, $postId]);
    $targets = [];

    foreach( $stmt->fetchAll(PDO::FETCH_ASSOC) as $row ) {
        $targets[$row['targetId']] = ['containerId' => $row['containerId'], 'title' => $row['title']];
    }

    if( $targets && $subfieldId )
    {
        foreach( cbContentContainerSubfields($lang, $pdo, $clientId, array_keys($targets), $subfieldId) as $targetId => $subfield ) {
            $targets[$targetId]['subfield'] = $subfield;
        }
    }

    return $targets;
}

// Inhalt des zusätzlichen Feldes für alle Beiträge auf einmal
function cbContentContainerSubfields(
    array $lang,
    PDO $pdo,
    int $clientId,
    array $postIds,
    int $fieldId
): array
{
    $stmt = $pdo->prepare('SELECT `postId`, `fieldname`, `content`, `type`
        FROM `'. C_TABLEPREFIX .'content`
        WHERE `clientId` = ? AND `fieldId` = ? AND `postId` IN('. implode(', ', array_fill(0, count($postIds), '?')) .')
        ORDER BY `id` ASC');
    $stmt->execute([$clientId, $fieldId, ...$postIds]);
    $subfields = [];

    foreach( $stmt->fetchAll(PDO::FETCH_ASSOC) as $row ) {
        $subfields[$row['postId']] ??= array_diff_key($row, ['postId' => 1]);
    }

    // Diese Angaben stehen in der Post-Tabelle
    $name = reset($subfields)['fieldname'] ?? null;

    if( in_array($name, CB_POST_AUTHOR_FIELDS) )
    {
        $authors = cbPostAuthors($lang, $pdo, $clientId, array_keys($subfields));

        foreach( $subfields as $postId => $subfield ) {
            $subfields[$postId]['content'] = $authors[$postId][$name] ?? null;
        }
    }

    return $subfields;
}

?>
