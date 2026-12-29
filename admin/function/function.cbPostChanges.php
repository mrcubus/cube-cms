<?php

include_once C_BACKEND_PATH .'function/function.cbTextDiff.php';

/* Arbeitskopie mit dem veröffentlichten Beitrag vergleichen */

// Verglichen werden die Felder der Lesen-Ansicht. Nicht verglichen werden Dateien (Arbeitskopien enthalten
// keine Uploads) und Felder ohne eigenen Inhalt.
//
// Rückgabe: [fieldId => Änderung] in der Reihenfolge der Struktur, nur geänderte Felder:
//   normale Felder: ['new' => Feld-Array wie in $content]
//   Absätze:        ['posts' => [postId => Felder], 'states' => [postId => 'same'|'changed'|'new'|'removed'],
//                    'changes' => [postId => Änderungen des Absatzes], 'order' => Reihenfolge geändert?]
//                   (neue Absätze haben negative IDs)
function cbPostChanges(
    array $lang,        # Sprachdatei
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    array $live,        # Felder des veröffentlichten Beitrags (cbContentContainerContent)
    array $copy,        # Felder der Arbeitskopie (cbValidatePost)
    array $fields,      # Lesbare Felder des Containers
    ?array $structure   # Struktur der Lesen-Ansicht
): array
{
    $changes = [];

    foreach( cbPostChangesFieldIds($structure['fieldsets'] ?? []) as $fieldId )
    {
        $field = $fields[$fieldId] ?? null;

        if(
            is_null($field) ||
            in_array( $field['type'], ['action', 'headline', 'index', 'note', 'search', 'thumbnail', 'upload'] ) ||
            in_array( $field['fieldname'], ['changed', 'changedBy', 'created', 'createdBy'] ) ||
            !isset($copy[$fieldId]) ||
            !array_key_exists( 'content', $copy[$fieldId] )
        ) {
            continue;
        }

        $new = cbPostChangesNormalize($copy[$fieldId]);

        // Absätze
        if( $field['type'] == 'relation' && $field['mode'] == 'embed' )
        {
            $change = cbPostChangesEmbed($lang, $pdo, $permission, $live[$fieldId] ?? [], $copy[$fieldId], $field);

            if( !is_null($change) ) {
                $changes[$fieldId] = $change;
            }
            continue;
        }

        // Verknüpfungen auf gelöschte Beiträge fallen beim Prüfen der Arbeitskopie automatisch weg. Das ist
        // keine Änderung des Bearbeiters, deshalb zählen sie beim Vergleich nicht mit.
        $old = $live[$fieldId] ?? [];

        if( in_array( $field['type'], ['link', 'relation'] ) && is_array($old['content'] ?? null) )
        {
            $missing = array_diff_key( $old['content'], is_array($new['content']) ? $new['content'] : [] );
            $old['content'] = array_diff_key( $old['content'], cbPostChangesDeletedPosts($pdo, $permission, array_keys($missing)) );
        }

        if( cbPostChangesValue($field, $old) === cbPostChangesValue($field, $new) ) {
            continue;
        }

        // Zusatzinfos (z. B. Vorschaubilder) bereits verknüpfter Beiträge übernehmen
        if( in_array( $field['type'], ['link', 'relation'] ) && is_array($new['content']) )
        {
            foreach( $new['content'] as $id => $item ) {
                $new['content'][$id] = $live[$fieldId]['content'][$id] ?? $item;
            }
        }

        $changes[$fieldId] = ['new' => $new];
    }

    return $changes;
}

/* Beiträge, die im Papierkorb liegen oder nicht mehr existieren */

// Rückgabe: [postId => true]
function cbPostChangesDeletedPosts( PDO $pdo, array $permission, array $postIds ): array
{
    if( empty($postIds) ) {
        return [];
    }

    $placeholders = implode( ', ', array_fill(0, count($postIds), '?') );
    $sql = "SELECT `id` FROM `". C_TABLEPREFIX ."posts` WHERE `clientId` = ? AND `id` IN(". $placeholders .") AND `deleted` IS NULL";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute( array_merge([$permission['clientId']], $postIds) );

        return array_diff_key( array_fill_keys($postIds, true), array_flip($stmt->fetchAll(PDO::FETCH_COLUMN)) );

    } catch (PDOException $e) {
        // Im Zweifel als Änderung anzeigen
        error_log('PDO error cbPostChanges #01: ' . $e->getMessage());
        return [];
    }
}

/* Verwendete Felder einer Struktur bzw. eines Tabs in der Reihenfolge der Ausgabe */

function cbPostChangesFieldIds( array $fieldsets ): array
{
    $fieldIds = [];

    foreach( $fieldsets as $fieldset ) {
        foreach( $fieldset['rows'] ?? [] as $row ) {
            foreach( $row['blocks'] ?? [] as $block ) {
                foreach( $block as $key => $fieldId ) {
                    if( $key !== 'comment' ) {
                        $fieldIds[$fieldId] = $fieldId;
                    }
                }
            }
        }
    }

    return array_values($fieldIds);
}

/* Absätze vergleichen (null = keine Änderung) */

function cbPostChangesEmbed(
    array $lang,
    PDO $pdo,
    array $permission,
    array $live,
    array $copy,
    array $field
): ?array
{
    $livePosts = is_array($live['content'] ?? null) ? $live['content'] : [];
    $copyPosts = is_array($copy['content'] ?? null) ? $copy['content'] : [];

    if( empty($livePosts) && empty($copyPosts) ) {
        return null;
    }

    $containerId = (int)( json_decode((string)$field['containers'], true)[0] ?? 0 );
    $embedFields = cbContentContainerFields($pdo, $permission, $containerId);
    $embedStructure = cbContentContainerStructure($lang, $pdo, $permission, $containerId, $embedFields);

    $change = ['posts' => [], 'states' => [], 'changes' => [], 'order' => false];
    $newId = 0;

    foreach( $copyPosts as $id => $post )
    {
        if( isset($livePosts[$id]) )
        {
            $change['posts'][$id] = $livePosts[$id];
            $change['changes'][$id] = cbPostChanges($lang, $pdo, $permission, $livePosts[$id], (array)$post, $embedFields['view'], $embedStructure['view'] ?? null);
            $change['states'][$id] = empty($change['changes'][$id]) ? 'same' : 'changed';
        }
        else
        {
            $newId--;
            $change['posts'][$newId] = array_map('cbPostChangesNormalize', (array)$post);
            $change['states'][$newId] = 'new';
        }
    }

    // Reihenfolge der weiterhin vorhandenen Absätze
    $change['order'] = (
        array_keys(array_intersect_key($livePosts, $copyPosts)) !== array_keys(array_intersect_key($copyPosts, $livePosts))
    );

    // Entfernte Absätze
    foreach( array_diff_key($livePosts, $copyPosts) as $id => $post ) {
        $change['posts'][$id] = $post;
        $change['states'][$id] = 'removed';
    }

    if( !$change['order'] && array_unique(array_values($change['states'])) === ['same'] ) {
        return null;
    }

    return $change;
}

/* Feld der Arbeitskopie in das Format der Lesen-Ansicht bringen */

function cbPostChangesNormalize( array $field ): array
{
    $type = $field['type'] ?? null;
    $content = $field['content'] ?? null;

    // Leeres Datum
    if( $type == 'date' ) {
        $content = ( is_array($content) && trim((string)( $content['date'] ?? '' )) !== '' )
            ? ['date' => $content['date'], 'time' => (string)( $content['time'] ?? '' )]
            : null;
    }

    // Koordinaten liegen im Beitrag direkt im Feld
    elseif( $type == 'coordinates' )
    {
        foreach( ['lat', 'lng', 'zoom'] as $key ) {
            $value = $content[$key] ?? null;
            $field[$key] = is_numeric($value) ? $value : null;
        }
        $content = null;
    }

    // Zahlen
    elseif( in_array( $type, ['float', 'integer'] ) ) {
        $content = str_replace( ',', '.', trim((string)$content) );
        $content = is_numeric($content) ? $content : null;
    }

    // Absätze in einem neuen Absatz (neue Absätze haben noch keine ID)
    elseif( $type == 'relation' && ( $field['mode'] ?? null ) == 'embed' && is_array($content) )
    {
        $posts = [];
        $newId = 0;
        foreach( $content as $post ) {
            $posts[--$newId] = array_map('cbPostChangesNormalize', (array)$post);
        }
        $content = $posts;
    }

    $field['content'] = $content;

    return $field;
}

/* Vergleichbarer Wert eines Feldes (gleicher Inhalt in anderer Schreibweise gilt nicht als Änderung) */

function cbPostChangesValue( array $field, array $data ): string
{
    $content = $data['content'] ?? null;

    switch( $field['type'] )
    {
        case 'checkbox':
            return ( $content == 1 ) ? '1' : '';

        case 'coordinates':
            if( !is_numeric($data['lat'] ?? null) || !is_numeric($data['lng'] ?? null) ) {
                return '';
            }
            // Zehn gültige Stellen sind genauer als ein Zentimeter, gleichen aber verschiedene Schreibweisen an
            return sprintf( '%.10G/%.10G/%s', $data['lat'], $data['lng'], ( $field['showMap'] == 1 ? (int)( $data['zoom'] ?? 0 ) : '' ) );

        case 'date':
            if( !is_array($content) || trim((string)( $content['date'] ?? '' )) === '' ) {
                return '';
            }
            $value = trim( $content['date'] .' '. ( $field['time'] == 1 ? ( $content['time'] ?? '' ) : '' ) );
            $time = strtotime($value);
            return ( $time === false ) ? $value : date('Y-m-d H:i', $time);

        case 'float':
        case 'integer':
            $value = str_replace( ',', '.', trim((string)$content) );
            return is_numeric($value) ? (string)(float)$value : $value;

        case 'select':
            $values = is_string($content) ? json_decode($content, true) : null;
            $values = array_filter( array_map('strval', (array)$values), 'strlen' );
            sort($values);
            return json_encode($values);

        case 'link':
        case 'relation':
            $ids = is_array($content) ? array_keys($content) : [];
            if( $field['mode'] != 'lookup' ) {
                sort($ids);
            }
            return implode(',', $ids);

        default:
            $value = is_scalar($content) ? trim( str_replace("\r\n", "\n", (string)$content) ) : '';
            return !is_null($field['rte'] ?? null) ? html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8') : $value;
    }
}

/* Veröffentlichte Felder in das Format der Bearbeiten-Maske (POST) bringen */

// Damit lassen sich einzelne Felder einer Arbeitskopie auf den veröffentlichten Stand zurücksetzen. Die API
// ergänzt damit beim Aktualisieren die Felder, die der Client nicht mitschickt.
// $live muss im Modus „edit“ ausgelesen sein (cbContentContainerContent), damit bei Absätzen auch Felder
// enthalten sind, die bearbeitet, aber nicht gelesen werden dürfen.
//
// Rückgabe: [fieldId => Wert]; leere Texte und Zahlen als '', andere leere Felder fehlen
function cbPostChangesFormValues(
    PDO $pdo,
    array $permission,
    array $live,
    array $fields       # Bearbeitbare Felder des Containers
): array
{
    $values = [];

    foreach( $live as $fieldId => $data )
    {
        $field = $fields[$fieldId] ?? null;
        $content = $data['content'] ?? null;

        if( is_null($field) || in_array( $field['type'], ['action', 'headline', 'index', 'note', 'search', 'thumbnail'] ) ) {
            continue;
        }

        if( $field['type'] == 'coordinates' )
        {
            if( isset($data['lat'], $data['lng']) ) {
                $values[$fieldId] = ['lat' => (string)$data['lat'], 'lng' => (string)$data['lng'], 'zoom' => (string)( $data['zoom'] ?? '' )];
            }
        }
        elseif( $field['type'] == 'date' )
        {
            if( is_array($content) ) {
                // Sekunden nur, wenn sie gesetzt sind (das Formular kennt nur Stunden und Minuten)
                $values[$fieldId] = ['date' => $content['date'], 'time' => ( $field['time'] == 1 ? preg_replace('/^(\d+:\d+):00$/', '$1', $content['time']) : '' )];
            }
        }
        // Dateien selbst werden nicht übergeben; ohne den Fokuspunkt würde er beim Speichern gelöscht
        elseif( $field['type'] == 'upload' )
        {
            if( !empty($data['focus']) ) {
                $values[$fieldId] = ['focus' => $data['focus']];
            }
        }
        elseif( $field['type'] == 'select' )
        {
            $selected = is_string($content) ? json_decode($content, true) : null;

            if( !empty($selected) ) {
                $values[$fieldId] = (array)$selected;
            }
        }
        elseif( $field['type'] == 'relation' && $field['mode'] == 'embed' )
        {
            if( !empty($content) )
            {
                $embedFields = cbContentContainerFields($pdo, $permission, (int)( json_decode((string)$field['containers'], true)[0] ?? 0 ));

                foreach( $content as $embedId => $post ) {
                    $values[$fieldId][$embedId] = cbPostChangesFormValues($pdo, $permission, $post, $embedFields['edit'] ?? []);
                }
            }
        }
        elseif( in_array( $field['type'], ['link', 'relation'] ) )
        {
            if( !empty($content) ) {
                $values[$fieldId] = implode(',', array_keys($content));
            }
        }
        // Leere Textfelder und Zahlen schickt das Formular als leeren Text mit, eine leere Checkbox gar nicht
        elseif( is_scalar($content) || ( is_null($content) && $field['type'] != 'checkbox' ) ) {
            $values[$fieldId] = (string)$content;
        }
    }

    return $values;
}

/* Fassungen eines geänderten Feldes für die Ausgabe */

// Rückgabe: ['inline' => Feld] (Text mit markierten Wörtern) oder ['new' => Feld, 'old' => Feld]
function cbPostChangesVersions( array $field, array $live, array $new ): array
{
    if(
        $field['type'] == 'text' &&
        is_null($field['code'] ?? null) &&
        is_null($field['mask'] ?? null) &&
        is_string($live['content'] ?? null) &&
        is_string($new['content'] ?? null) &&
        // Markierungen mitten in einer Adresse würden den automatisch erzeugten Link zerstören
        !( ( $field['autolink'] ?? null ) == 1 && preg_match('/https?:\/\/|www\./i', $live['content'] . $new['content']) )
    )
    {
        $diff = cbTextDiff(
            str_replace("\r\n", "\n", $live['content']),
            str_replace("\r\n", "\n", $new['content']),
            !is_null($field['rte'] ?? null)
        );

        if( !is_null($diff) ) {
            return ['inline' => array_merge($new, ['content' => $diff])];
        }
    }

    return ['new' => $new, 'old' => $live];
}

?>