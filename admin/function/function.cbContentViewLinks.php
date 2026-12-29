<?php

/* Lesen-Ansicht: Gemeinsames von Link und Relation */

// Art ('content' oder 'media') der Container auslesen, sie bestimmt die Adresse ihrer Beiträge. Rückgabe: [Container-ID => Art]
function cbContentViewZones(
    array $context,
    array $containerIds
): array
{
    ['pdo' => $pdo, 'permission' => $permission] = $context;
    $containerIds = array_values(array_unique($containerIds));

    if( empty($containerIds) ) {
        return [];
    }

    $sql = "SELECT `id`, `type` FROM `". C_TABLEPREFIX ."content_container` WHERE `id` IN(". implode(', ', array_fill(0, count($containerIds), '?')) .") AND `clientId` = ?";
    // __pre($sql, 'select', '#01 - Art der Container auslesen');

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([...$containerIds, $permission['clientId']]);

        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    } catch (PDOException $e) {
        error_log('PDO error cbContentViewLinks #01: ' . $e->getMessage());
        return [];
    }
}

// Titel eines verknüpften Beitrags, mit Link, wenn der Benutzer den Container sehen darf
function cbContentViewPostLink(
    array $context,
    array $zones,         # Art je Container, siehe cbContentViewZones()
    int|string $postId,
    array $post
): string
{
    $permission = $context['permission'];
    $title = cbHtml($post['title'] ?? $context['lang']['untitled']);

    if( !in_array( $permission['type'], ['admin', 'user'] ) ) {
        return $title;
    }

    $zone = $zones[$post['containerId']];

    if( $permission['type'] == 'user' && !in_array( $post['containerId'], (array)$permission[$zone]['view'] ) ) {
        return $title;
    }

    return '<a href="'. C_BACKEND_URL . $zone .'/?'. cbBuildQuery(['id' => $postId]) .'">'. $title .'</a>';
}

?>
