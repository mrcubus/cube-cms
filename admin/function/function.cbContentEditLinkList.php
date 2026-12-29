<?php

include_once(__DIR__ .'/function.cbContentEditLinks.php');

/* Bearbeiten-Maske: Link und Relation (Checkbox, Radio-Button, Auswahlfeld) */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentEdit()
function cbContentEditLinkList(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt und Meldungen des Feldes
): string
{
    ['lang' => $lang, 'pdo' => $pdo, 'permission' => $permission] = $context;
    $data = '';

    // Alle Posts aus Ziel-Container(n) auslesen
    $containers = json_decode($field['containers']);

    // Array für die Container-IDs erstellen
    $params = [];
    if( $field['type'] == 'link' ) {
        $params = $containers;
    } elseif (!empty($containers)) {
        $params[] = $containers[0];
    }

    // Bereits verknüpfte Beiträge, sie werden auch angeboten, wenn sie privat sind und jemand anderem gehören
    $linked = isset($value['content']) && is_array($value['content']) ? $value['content'] : [];
    $linkedSql = $linked ? ' OR `id` IN ('. implode(', ', array_fill(0, count($linked), '?')) .')' : '';

    // Platzhalter für die IN-Klausel erstellen
    $placeholders = implode(', ', array_fill(0, count($params), '?'));

    // Alle Posts aus Ziel-Container(n) auslesen
    $sql = "SELECT `id`, `parentId`, `containerId`, `title` FROM `". C_TABLEPREFIX ."posts` WHERE `containerId` IN (". $placeholders .") AND `clientId` = ? AND `deleted` IS NULL AND( `workflow` IN('active', 'inactive', 'draft') OR ( (`workflow` = 'private' OR `workflow` IS NULL) AND `createdBy` = ? )". $linkedSql ." )";
    // __pre($sql, 'select', '#03 - Alle Posts aus Ziel-Container(n) auslesen');

    $params[] = $permission['clientId'];
    $params[] = $permission['ugcId'];
    array_push($params, ...array_keys($linked));

    // Alle Posts aus Ziel-Container
    $posts = [];

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach( $result as $row )
        {
            $posts[$row['id']] = [
                'containerId' => $row['containerId'],
                'id' => $row['id'],
                'parentId' => $row['parentId'],
                'title' => ( !is_null($row['title']) ? $row['title'] : $lang['untitled'] .' ('. cbHtml($lang['content']['id']) .': '. $row['id'] .')' )
            ];
        }
        // __pre($posts, 'data', '#04 - Alle Posts aus Ziel-Container');

    } catch (PDOException $e) {
        error_log('PDO error cbContentEdit #03: ' . $e->getMessage());
    }

    // Nur Beiträge aus Containern anbieten, die der Benutzer sehen darf. Bereits verknüpfte bleiben immer stehen,
    // sonst ginge die Verknüpfung beim Speichern verloren.
    $access = new Cube\Access\Access($permission);
    $visible = [];

    foreach( array_unique(array_column($posts, 'containerId')) as $containerId ) {
        $visible[$containerId] = $access->containerView($containerId);
    }

    $posts = array_filter($posts, fn($post) => $visible[$post['containerId']] || isset($linked[$post['id']]));

    // Checkbox/Radio-Button
    if( in_array($field['mode'], ['checkbox', 'radio'] ) )
    {
        // Posts alphabetisch sortieren
        $posts = cbSortAlphabetAssoc($posts, 'title');

        return is_null($field['readonly']) ? cbContentEditLinkListBoxes($context, $field, $value, $posts) : cbContentEditLinkListBoxesRead($context, $field, $value, $posts);
    }

    // Auswahlfeld
    if( $field['mode'] == 'select' ) {
        return is_null($field['readonly']) ? cbContentEditLinkListSelect($context, $field, $value, $posts) : cbContentEditLinkListSelectRead($context, $value);
    }

    return $data;
}



// Checkbox/Radio-Button, nur Lesezugriff
function cbContentEditLinkListBoxesRead(
    array $context,  # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    array $field,    # Einstellungen des Feldes
    array $value,    # Inhalt und Meldungen des Feldes
    array $posts     # Beiträge, die zur Auswahl stehen
): string
{
    $data = '';

    // Relationen haben nur einen Ziel-Container
    $containers = json_decode($field['containers']) ?? [];
    $zones = cbContentEditZones($context, $field['type'] === 'link' ? $containers : array_slice($containers, 0, 1), '04') ?? [];

    $data .= '                                                <div class="card-content-checkbox">'."\n";

    foreach( $posts as $_postId => $_post )
    {
        $data .= '                                                    <span class="label">
                                                        <span class="'. $field['mode'] .'-read';

        if( isset($value['content']) && is_array($value['content']) && array_key_exists( $_postId, $value['content']) ) {
            $data .= ' checked';
        }

        $data .= '"></span>
                                                        <span class="outer"><span class="form-check-label">';

        $data .= cbContentEditPostLink($context, $_postId, $_post, $zones);

        $data .= "</span></span>
                                                    </span>\n";
    }

    $data .= "                                                </div>\n";

    return $data;
}



// Checkbox/Radio-Button
function cbContentEditLinkListBoxes(
    array $context,  # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    array $field,    # Einstellungen des Feldes
    array $value,    # Inhalt und Meldungen des Feldes
    array $posts     # Beiträge, die zur Auswahl stehen
): string
{
    ['lang' => $lang, 'path' => $path, 'hash' => $hash, 'inputName' => $inputName] = $context;
    $groupHash = substr(md5(serialize($path . $field['fieldname'])), 0, 8);
    $data = '                                                <div class="card-content-checkbox _'. $groupHash .'">'."\n";

    if( $field['mode'] == 'checkbox' && !is_null($field['selectAllOption']) )
    {
        $data .= '                                                    <label for="_'. $groupHash .'">
                                                        <input class="form-checkbox" data-cb="checkAll" id="_'. $groupHash .'" name="_'. $groupHash .'" type="checkbox" value="all">
                                                        <span class="outer"><span class="form-check-label">'. cbHtml($lang['field']['all']) .'</span></span>
                                                    </label>
                                                    <div class="all"></div>'."\n";
    }

    // Wenn es sich um hierarchische Elemente handelt,
    // sollen die Einträge hierarisch sortiert werden und
    // die Ebene ergänzt werden

    // Erst einmal werden die Einträge verschachtelt
    $items = [];
    foreach( $posts as $id => $item )
    {
        $items[$id] = $item;
        $items[$id]['children'] = [];
    }

    $tree = [];
    foreach( $items as $id => &$item )
    {
        // Oberste Ebene, auch wenn der übergeordnete Beitrag nicht in der Liste steht
        if( is_null($item['parentId']) || !isset($items[$item['parentId']]) ) {
            $tree[$id] = &$item;
        } else {
            $items[$item['parentId']]['children'][$id] = &$item;
        }
    }

    // Alphabetisch sortieren und Keys erhalten
    cbContentEditLinkListSort($tree);

    // Array wieder flach machen und Ebene ergänzen
    $posts = [];
    cbContentEditLinkListFlatten($tree, 0, $posts);

    foreach( $posts as $_postId => $_post )
    {
        $data .= '                                                    <label for="_'. $hash;

        if( key($posts) != $_postId ) {
            $data .= '-'. $_postId;
        }

        $data .= '"';

        if( !empty($_post['depth']) ) {
            $data .= ' style="margin: 0 0 0 '. ( $_post['depth'] * 30) .'px"';
        }

        $data .= '>
                                                        <input class="form-checkbox" type="'. $field['mode'] .'" name="'. $inputName;

        if( $field['mode'] == 'checkbox' ) {
            $data .= '[]';
        }

        $data .= '" id="_'. $hash;

        if( key($posts) != $_postId ) {
            $data .= '-'. $_postId;
        }

        $data .= '" value="'. cbHtml($_postId) .'"';

        if( isset($value['content']) && is_array($value['content']) && array_key_exists( $_postId, $value['content']) ) {
            $data .= ' checked';
        }

        $data .= '>
                                                        <span class="outer"><span class="form-check-label">'. cbHtml( ( is_null($_post['title']) ? $lang['untitled'] : $_post['title'] ) ) .'</span></span>
                                                    </label>'."\n";
    }

    $data .= "                                                </div>\n";

    return $data;
}



// Auswahlfeld, nur Lesezugriff
function cbContentEditLinkListSelectRead(
    array $context,  # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    array $value     # Inhalt und Meldungen des Feldes
): string
{
    $data = '';

    if( !empty($value['content']) )
    {
        $zones = is_array($value['content']) ? cbContentEditZones($context, array_column($value['content'], 'containerId'), '05') ?? [] : [];

        if( count($value['content']) > 1 )
        {
            $data .= '                                                <div class="card-plaintext">
                                                    <ul class="system-list">'."\n";

            foreach( $value['content'] as $_postId => $_post )
            {
                $data .= '                                                        <li>';

                $data .= cbContentEditPostLink($context, $_postId, $_post, $zones);

                $data .= "</li>\n";
            }

            $data .= "                                                    </ul>
                                                </div>\n";
        }

        else
        {
            $data .= '                                                <div class="card-plaintext">
                                                    <p>';

            foreach( $value['content'] as $_postId => $_post )
            {
                $data .= cbContentEditPostLink($context, $_postId, $_post, $zones);
            }

            $data .= "</p>
                                                </div>\n";
        }
    }

    return $data;
}



// Auswahlfeld
function cbContentEditLinkListSelect(
    array $context,  # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    array $field,    # Einstellungen des Feldes
    array $value,    # Inhalt und Meldungen des Feldes
    array $posts     # Beiträge, die zur Auswahl stehen
): string
{
    ['lang' => $lang, 'postId' => $postId, 'hash' => $hash, 'inputName' => $inputName] = $context;
    $data = '';

    // Verschachtelten Array aller Beiträge erstellen
    // und um Verschachtelungstiefe ergänzen. Eigenen
    // Post plus Kinder entfernen.
    $posts = cbBuildNestedParentArray($posts, $lang, $postId);
    // __pre($posts, 'data', '#06 - Verschachtelten Array aller Beiträge erstellen und um Verschachtelungstiefe ergänzen. Eigenen Post plus Kinder entfernen.');

    // Das "parent" Feld wird anders behandelt als
    // andere Felder. Das Array wird immer nach TITLE
    // aufsteigend sortiert.
    if( $field['fieldname'] == 'parent' ) {
        cbSortNestedParentArray($posts, 'title', 'asc');
    }

    // Verschachtelten Array in flachen Array umwandeln
    $posts = cbBuildFlatParentArray($posts);
    // __pre($posts, 'data', '#07 - Verschachtelten Array in flachen Array umwandeln');

    // LEER-Option am Anfang hinzufügen
    if( !is_null($field['emptyOption']) ) {
        $posts = [0 => ['id' => null, 'containerId' => null, 'depth' => 0, 'parentId' => null, 'title' => cbHtml($lang['content']['emptyOption'])]] + $posts;
    }

    $data .= '                                                <select class="form-select form-select-fit" name="'. $inputName .'" id="_'. $hash .'">'."\n";

    foreach( $posts as $_postId => $_post )
    {
        $data .= '                                                    <option value="'. cbHtml($_postId).'"';

        if( isset($value['content']) && is_array($value['content']) && array_key_exists( $_postId, $value['content']) ) {
            $data .= ' selected';
        }

        $data .= '>';

        // Werte einrücken, wenn es eine Tiefe gibt
        for( $i=0; $i < $_post['depth']; $i++) {
            $data .= " &nbsp; &nbsp;";
        }

        if( $_post['depth'] > 0 ) {
            $data .= ' &rdca; ';
        }

        $data .= cbHtml($_post['title']) ."</option>\n";
    }

    $data .= "                                                </select>\n";

    return $data;
}



// Array wieder flach machen und Ebene ergänzen
function cbContentEditLinkListFlatten($items, $depth = 0, &$result = [])
{
    foreach( $items as $key => $item )
    {
        $entry = $item;
        $entry['depth'] = $depth;
        unset($entry['children']);
        $result[$key] = $entry;
        if( !empty($item['children']) ) {
            cbContentEditLinkListFlatten($item['children'], $depth + 1, $result);
        }
    }
}



// Alphabetisch sortieren und Keys erhalten
function cbContentEditLinkListSort(&$items)
{
    uasort($items, function ($a, $b) {
        return strnatcasecmp($a['title'], $b['title']);
    });
    foreach( $items as &$item )
    {
        if( !empty($item['children']) ) {
            cbContentEditLinkListSort($item['children']);
        }
    }
}

?>
