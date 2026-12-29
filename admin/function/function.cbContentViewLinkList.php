<?php

/* Lesen-Ansicht: Link und Relation (Checkbox, Radio-Button) */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentView()
function cbContentViewLinkList(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt des Feldes
): string
{
    // Angezeigt werden nur Beiträge aus den eingestellten Containern. Verknüpfte Beiträge aus anderen fallen heraus.
    $containerIds = json_decode($field['containers']) ?: [];

    if( $field['type'] == 'relation' ) {
        $containerIds = array_slice($containerIds, 0, 1);
    }

    $posts = cbContentViewLinkListPosts($context, $containerIds);
    $zones = cbContentViewZones($context, $containerIds);
    $linked = is_array($value['content'] ?? null) ? $value['content'] : [];

    $data = '                                                <div class="card-content-checkbox">'."\n";

    foreach( cbContentViewLinkListTree($posts) as $postId => $post )
    {
        $data .= '                                                   <span class="label"'. ( $post['depth'] > 0 ? ' style="margin: 0 0 0 '. ( $post['depth'] * 30 ) .'px"' : '' ) .'>
                                                        <span class="'. $field['mode'] .'-read'. ( isset($linked[$postId]) ? ' checked' : '' ) .'"></span>
                                                        <span class="outer"><span class="form-check-label">'. cbContentViewPostLink($context, $zones, $postId, $post) ."</span></span>
                                                    </span>\n";
    }

    return $data ."                                                </div>\n";
}

// Beiträge der Container, private nur vom Benutzer selbst. Rückgabe: [Post-ID => containerId, parentId, title]
function cbContentViewLinkListPosts(
    array $context,
    array $containerIds
): array
{
    ['lang' => $lang, 'pdo' => $pdo, 'permission' => $permission] = $context;

    if( empty($containerIds) ) {
        return [];
    }

    $sql = "SELECT `id`, `parentId`, `containerId`, `title` FROM `". C_TABLEPREFIX ."posts` WHERE `containerId` IN(". implode(', ', array_fill(0, count($containerIds), '?')) .") AND `clientId` = ? AND `deleted` IS NULL AND ( `workflow` IN('active', 'inactive', 'draft') OR ( (`workflow` = 'private' OR `workflow` IS NULL) AND `createdBy` = ? ) )";
    // __pre($sql, 'select', '#01 - Beiträge der Container auslesen');

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([...$containerIds, $permission['clientId'], $permission['ugcId']]);
        $posts = $stmt->fetchAll(PDO::FETCH_ASSOC | PDO::FETCH_UNIQUE);

    } catch (PDOException $e) {
        error_log('PDO error cbContentViewLinkList #01: ' . $e->getMessage());
        return [];
    }

    foreach( $posts as $postId => $post ) {
        $posts[$postId]['title'] = $post['title'] ?? $lang['untitled'] .' ('. cbHtml($lang['content']['id']) .': '. $postId .')';
    }

    return $posts;
}

// Untergeordnete Beiträge hinter ihren Eltern-Beitrag sortieren, je Ebene alphabetisch, und die Ebene ("depth") ergänzen
function cbContentViewLinkListTree(
    array $posts
): array
{
    // Gleichlautende Titel behalten ihre Reihenfolge, deshalb erst die gewohnte Sortierung mit Umlauten
    uasort($posts, fn($a, $b) => cbSortArrayAlphabetical($a, $b, 'title'));
    uasort($posts, fn($a, $b) => strnatcasecmp($a['title'], $b['title']));

    // Oberste Ebene, auch wenn der übergeordnete Beitrag nicht in der Liste steht
    $children = [];
    foreach( $posts as $postId => $post ) {
        $children[isset($posts[$post['parentId'] ?? '']) ? $post['parentId'] : 0][] = $postId;
    }

    $sorted = [];
    $add = function(int $parentId, int $depth) use ( &$add, &$sorted, $children, $posts ): void
    {
        foreach( $children[$parentId] ?? [] as $postId ) {
            $sorted[$postId] = $posts[$postId] + ['depth' => $depth];
            $add($postId, $depth + 1);
        }
    };
    $add(0, 0);

    return $sorted;
}

?>
