<?php

/* Bearbeiten-Maske: gemeinsame Teile von Link und Relation */

// Zone („content“ oder „media“) der Container: [Container-ID => Zone], null bei einem Datenbankfehler
function cbContentEditZones(
    array $context,       # Umgebung, siehe cbContentEdit()
    array $containerIds,  # Container-IDs, auch mehrfach
    string $errorNumber   # Nummer der Stelle im Fehlerprotokoll
): ?array
{
    ['pdo' => $pdo, 'permission' => $permission] = $context;

    $containerIds = array_values(array_unique($containerIds));
    $placeholders = implode(', ', array_fill(0, count($containerIds), '?'));

    $sql = "SELECT `id`, `type` FROM `". C_TABLEPREFIX ."content_container` WHERE `id` IN(". $placeholders .") AND `clientId` = ?";
    // __pre($sql, 'select', '#02 - Zone der Container auslesen');

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([...$containerIds, $permission['clientId']]);

        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    } catch (PDOException $e) {
        error_log('PDO error cbContentEdit #'. $errorNumber .': ' . $e->getMessage());
        return null;
    }
}



// Titel eines verknüpften Beitrags, mit Link, wenn der Benutzer dessen Container sehen darf
function cbContentEditPostLink(
    array $context,      # Umgebung, siehe cbContentEdit()
    int|string $postId,  # ID des verknüpften Beitrags
    array $post,         # ['containerId' => ..., 'title' => ...]
    array $zones         # Zonen der Container (cbContentEditZones)
): string
{
    ['lang' => $lang, 'permission' => $permission] = $context;

    $title = cbHtml( !is_null($post['title']) ? $post['title'] : $lang['untitled'] );

    if( $permission['type'] == 'admin' || ( $permission['type'] == 'user' && is_array($permission[$zones[$post['containerId']]]['view']) && in_array( $post['containerId'], $permission[$zones[$post['containerId']]]['view'] ) ) ) {
        return '<a href="'. C_BACKEND_URL . $zones[$post['containerId']] .'/?'. cbBuildQuery(['id' => $postId]) .'">'. $title .'</a>';
    }

    return $title;
}

?>
