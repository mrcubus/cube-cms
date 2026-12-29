<?php

/* Wer hat Beiträge wann erstellt und zuletzt geändert? */

const CB_POST_AUTHOR_FIELDS = ['created', 'createdBy', 'changed', 'changedBy'];

// Wirft bei einem Datenbankfehler eine PDOException
//
// Rückgabe: [Beitrag => ['created' => Zeitpunkt, 'createdBy' => Person, 'changed' => Zeitpunkt, 'changedBy' => Person]]
// Person: siehe cbPostAuthorPersons(), null = keine oder nicht mehr vorhanden
function cbPostAuthors(
    array $lang,    # Sprachdatei
    PDO $pdo,       # DB-Verbindung
    int $clientId,  # Mandant
    array $postIds  # IDs der Beiträge
): array
{
    if( !$postIds ) {
        return [];
    }

    $stmt = $pdo->prepare('SELECT `id`, `created`, `createdBy`, `changed`, `changedBy`
        FROM `'. C_TABLEPREFIX .'posts`
        WHERE `clientId` = ? AND `id` IN('. implode(', ', array_fill(0, count($postIds), '?')) .')');
    $stmt->execute([$clientId, ...$postIds]);
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $persons = cbPostAuthorPersons($lang, $pdo, $clientId, array_merge(array_column($posts, 'createdBy'), array_column($posts, 'changedBy')));
    $authors = [];

    foreach( $posts as $post )
    {
        $authors[$post['id']] = [
            'created' => $post['created'],
            'createdBy' => $persons[$post['createdBy'] ?? ''] ?? null,
            'changed' => $post['changed'],
            'changedBy' => $persons[$post['changedBy'] ?? ''] ?? null
        ];
    }

    return $authors;
}

// Konten des Mandanten und Superadmins, auch gelöschte. Außerhalb eines begrenzten Zeitraums gilt das Gegenteil des Status.
//
// Rückgabe: [ugcId => ['id' => Benutzer, 'deleted', 'groupId', 'groupDeleted', 'name', 'status', 'type', 'ugcId']]
function cbPostAuthorPersons(
    array $lang,
    PDO $pdo,
    int $clientId,
    array $ugcIds  # IDs aus user_group_client, auch mit null
): array
{
    $ugcIds = array_values(array_unique(array_filter($ugcIds)));

    if( !$ugcIds ) {
        return [];
    }

    $stmt = $pdo->prepare("SELECT ugc.`id` AS `ugcId`, ugc.`userId`, ugc.`type`, ugc.`deleted`, ugc.`groupId`, g.`deleted` AS `groupDeleted`, u.`firstname`, u.`lastname`,
            CASE WHEN ugc.`valid` = 'limited' AND ( ugc.`validFrom` > NOW() OR ugc.`validTill` < NOW() )
                THEN IF( ugc.`status` = 'active', 'inactive', 'active' ) ELSE ugc.`status` END AS `status`
        FROM `". C_TABLEPREFIX ."user_group_client` AS ugc
        LEFT JOIN `". C_TABLEPREFIX ."user` AS u ON u.`id` = ugc.`userId`
        LEFT JOIN `". C_TABLEPREFIX ."group` AS g ON g.`id` = ugc.`groupId` AND g.`clientId` = ?
        WHERE ( ugc.`clientId` = ? OR ugc.`type` = 'superadmin' ) AND ugc.`userId` IS NOT NULL AND ugc.`id` IN(". implode(', ', array_fill(0, count($ugcIds), '?')) .')');
    $stmt->execute([$clientId, $clientId, ...$ugcIds]);
    $persons = [];

    foreach( $stmt->fetchAll(PDO::FETCH_ASSOC) as $row )
    {
        $name = array_map(fn(string $part) => $row[$part] ?? null, $lang['nameFormat']['structure']);

        $persons[$row['ugcId']] = [
            'id' => $row['userId'],
            'deleted' => $row['deleted'],
            'groupId' => $row['groupId'],
            'groupDeleted' => $row['groupDeleted'],
            'name' => implode($lang['nameFormat']['divider'], array_filter($name, fn(?string $part) => !is_null($part))),
            'status' => $row['status'],
            'type' => $row['type'],
            'ugcId' => $row['ugcId']
        ];
    }

    return $persons;
}

?>
