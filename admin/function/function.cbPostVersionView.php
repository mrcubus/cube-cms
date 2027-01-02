<?php

use Cube\Field\FieldLabel;

include_once(__DIR__ .'/function.cbPostVersion.php');
include_once(__DIR__ .'/function.cbPostChanges.php');
include_once(__DIR__ .'/function.cbContentContainerFields.php');

/* Versionen eines Beitrags ansehen */

// Aufbau:
//   cbPostVersionList()     Alle Versionen eines Beitrags (ohne Inhalt)
//   cbPostVersionRead()     Eine Version mit Inhalt (Aufbau: siehe cbPostVersionSnapshot)
//   cbPostVersionContent()  Felder einer Version wie von cbContentContainerContent()
//   cbPostVersionLost()     Was sich nicht wiederherstellen lässt
//   cbPostVersionForm()     Formulardaten zum Wiederherstellen (gespeichert wird erst durch das Formular)
//   cbPostVersionRejected() Werte, die das Formular nicht übernommen hat
//
// Zugeordnet wird über die ID eines Feldes: Umbenannte und verschobene Felder passen weiterhin, ein neu angelegtes Feld mit
// demselben Namen nicht.



/* Alle Versionen eines Beitrags, neueste zuerst */

// Rückgabe: [Version => ['version', 'title', 'changed' => Datum des Standes, 'name' => geändert von]]
function cbPostVersionList( PDO $pdo, array $permission, int $postId, ?int $version = null ): array
{
    $versions = [];

    try {
        $stmt = $pdo->prepare("SELECT v.`version`, v.`title`, v.`changed`, u.`firstname`, u.`lastname` FROM `". C_TABLEPREFIX ."post_version` AS v LEFT JOIN `". C_TABLEPREFIX ."user_group_client` AS ugc ON ugc.`id` = v.`changedBy` LEFT JOIN `". C_TABLEPREFIX ."user` AS u ON u.`id` = ugc.`userId` WHERE v.`postId` = :postId AND v.`clientId` = :clientId". ( is_null($version) ? '' : ' AND v.`version` = '. $version ) ." ORDER BY v.`version` DESC");
        $stmt->execute([':postId' => $postId, ':clientId' => $permission['clientId']]);

        foreach( $stmt->fetchAll(PDO::FETCH_ASSOC) as $row ) {
            $versions[(int)$row['version']] = [
                'version' => (int)$row['version'],
                'title' => $row['title'],
                'changed' => $row['changed'],
                'name' => trim( ( $row['firstname'] ?? '' ) .' '. ( $row['lastname'] ?? '' ) )
            ];
        }
    } catch (PDOException $e) {
        error_log('PDO error cbPostVersionView #01: ' . $e->getMessage());
    }

    return $versions;
}

/* Eine Version mit Inhalt */

// Rückgabe: wie ein Eintrag von cbPostVersionList(), dazu 'post' => Beitrag. null, wenn es sie nicht gibt
function cbPostVersionRead( PDO $pdo, array $permission, int $postId, int $version ): ?array
{
    $entry = cbPostVersionList($pdo, $permission, $postId, $version)[$version] ?? null;

    if( is_null($entry) ) {
        return null;
    }

    try {
        $stmt = $pdo->prepare("SELECT `data` FROM `". C_TABLEPREFIX ."post_version` WHERE `postId` = :postId AND `clientId` = :clientId AND `version` = :version");
        $stmt->execute([':postId' => $postId, ':clientId' => $permission['clientId'], ':version' => $version]);
        $entry['post'] = json_decode((string)$stmt->fetchColumn(), true);

    } catch (PDOException $e) {
        error_log('PDO error cbPostVersionView #02: ' . $e->getMessage());
    }

    return is_array($entry['post']['fields'] ?? null) ? $entry : null;
}

/* Passt ein Feld der Version noch zum heutigen Feld? */

// Absätze und normale Verknüpfungen sind verschieden aufgebaut
function cbPostVersionFits( array $old, ?array $field ): bool
{
    $embed = fn( array $field ): bool => ( $field['type'] == 'relation' && $field['mode'] == 'embed' );

    return !is_null($field) && $field['type'] === $old['type'] && $embed($field) === $embed($old);
}

/* Felder einer Version in das Format von cbContentContainerContent() bringen */

// $mode: 'view' oder 'edit', nur Felder mit diesem Recht
// Felder, die nicht mehr passen, fehlen. Leere Felder sind enthalten.
function cbPostVersionContent( PDO $pdo, array $permission, array $post, array $allFields, string $mode ): array
{
    $content = [];

    foreach( $post['fields'] as $fieldId => $old )
    {
        $field = $allFields[$mode][$fieldId] ?? null;

        if( !cbPostVersionFits($old, $field) ) {
            continue;
        }

        $data = ['fieldname' => $field['fieldname'], 'type' => $field['type'], 'mode' => $field['mode'], 'containers' => $field['containers'], 'targetField' => $field['targetField'], 'subfield' => $field['subfield'], 'content' => $old['content']];

        if( $field['type'] == 'date' && !empty($old['content']) ) {
            $data['content'] = ['date' => date('Y-m-d', strtotime($old['content'])), 'time' => date('H:i:s', strtotime($old['content']))];
        }
        elseif( $field['type'] == 'coordinates' ) {
            $data = array_merge($data, array_intersect_key($old, ['lat' => 1, 'lng' => 1, 'zoom' => 1]));
            $data['content'] = ['lat' => $data['lat'], 'lng' => $data['lng'], 'zoom' => $data['zoom']];
        }
        elseif( isset($old['posts']) )
        {
            $data['content'] = [];
            $embedFields = cbContentContainerFields($pdo, $permission, (int)( json_decode((string)$field['containers'], true)[0] ?? 0 ));

            foreach( $old['posts'] as $embed ) {
                $data['content'][(int)$embed['id']] = cbPostVersionContent($pdo, $permission, $embed, $embedFields, $mode);
            }
        }
        elseif( isset($old['targets']) )
        {
            $data['content'] = [];

            foreach( $old['targets'] as $target ) {
                $data['content'][(int)$target['id']] = ['containerId' => $target['containerId'], 'title' => $target['title']];
            }
        }

        $content[$fieldId] = $data;
    }

    return $content;
}

/* Was sich nicht wiederherstellen lässt */

// $live:       Beitrag im heutigen Stand (cbPostVersionSnapshot), zum Vergleich von Dateien und Status. null = Absatz ist gelöscht
// $allDeleted: Auch gelöschte Felder? Ihre Leserechte sind nicht mehr bekannt, deshalb nur für Personen, die den Container
//              verwalten dürfen
//
// Rückgabe: [['reason' => 'field'|'file'|'target'|'status', 'label' => Feld (bei Absätzen mit Titel davor), 'text' => Wert], ...]
function cbPostVersionLost( array $lang, PDO $pdo, array $permission, array $post, ?array $live, bool $allDeleted, string $path = '', bool $isEmbed = false ): array
{
    $lost = [];
    $fields = cbContentContainerFields($pdo, $permission, (int)$post['containerId']);

    foreach( $post['fields'] as $fieldId => $old )
    {
        $label = $path . FieldLabel::of($old['fieldname'], $old['label']);
        $field = $fields['all'][$fieldId] ?? null;
        $fits = cbPostVersionFits($old, $field);

        // Gelöscht oder heute anders aufgebaut
        if( !$fits )
        {
            if( is_null($field) ? $allDeleted : isset($fields['view'][$fieldId]) )
            {
                $text = cbPostVersionText($lang, $old);

                if( $text !== '' ) {
                    $lost[] = ['reason' => 'field', 'label' => $label, 'text' => $text];
                }

                // Felder der Absätze einzeln, dabei zählen die heutigen Leserechte
                foreach( $old['posts'] ?? [] as $embed ) {
                    $lost = array_merge($lost, cbPostVersionLostEmbed($lang, $pdo, $permission, $embed, $allDeleted, $label .' › '. $embed['title'] .' › '));
                }
            }
            continue;
        }

        if( !isset($fields['view'][$fieldId]) ) {
            continue;
        }

        $label = $path . $field['label'];

        if( $old['type'] == 'upload' )
        {
            if( !empty($old['content']) && $old['content'] !== ( $live['fields'][$fieldId]['content'] ?? null ) ) {
                $lost[] = ['reason' => 'file', 'label' => $label, 'text' => basename($old['content'])];
            }
        }
        elseif( isset($old['targets']) )
        {
            $deleted = cbPostChangesDeletedPosts($pdo, $permission, array_column($old['targets'], 'id'));
            $titles = [];

            foreach( $old['targets'] as $target ) {
                if( isset($deleted[$target['id']]) ) {
                    $titles[] = $target['title'] ?? $lang['untitled'];
                }
            }

            if( !empty($titles) ) {
                $lost[] = ['reason' => 'target', 'label' => $label, 'text' => implode(', ', $titles)];
            }
        }
        elseif( isset($old['posts']) )
        {
            $livePosts = array_column($live['fields'][$fieldId]['posts'] ?? [], null, 'id');

            foreach( $old['posts'] as $embed ) {
                $lost = array_merge($lost, cbPostVersionLost($lang, $pdo, $permission, $embed, $livePosts[$embed['id']] ?? null, $allDeleted, $label .' › '. $embed['title'] .' › ', true));
            }
        }
        // Status und Zeitraum bleiben, wie sie sind, sonst ginge ein Beitrag versehentlich online oder offline
        elseif( !$isEmbed && in_array($old['fieldname'], C_POST_VERSION_KEEP) )
        {
            $text = cbPostVersionText($lang, $old);

            if( $text !== cbPostVersionText($lang, $live['fields'][$fieldId] ?? $old) ) {
                $lost[] = ['reason' => 'status', 'label' => $label, 'text' => $text === '' ? $lang['mdash'] : $text];
            }
        }
    }

    return $lost;
}

// Felder, die beim Wiederherstellen den heutigen Wert behalten
const C_POST_VERSION_KEEP = ['workflow', 'onlinedate', 'offlinedate', 'cachedrop'];

// Alle Felder eines Absatzes, dessen Absatzfeld es nicht mehr gibt
function cbPostVersionLostEmbed( array $lang, PDO $pdo, array $permission, array $post, bool $allDeleted, string $path ): array
{
    $lost = [];
    $fields = cbContentContainerFields($pdo, $permission, (int)$post['containerId']);

    foreach( $post['fields'] as $fieldId => $old )
    {
        if( isset($fields['all'][$fieldId]) ? !isset($fields['view'][$fieldId]) : !$allDeleted ) {
            continue;
        }

        $text = cbPostVersionText($lang, $old);

        if( $text !== '' && !in_array($old['fieldname'], C_POST_VERSION_KEEP) ) {
            $lost[] = ['reason' => 'field', 'label' => $path . FieldLabel::of($old['fieldname'], $old['label']), 'text' => $text];
        }

        foreach( $old['posts'] ?? [] as $embed ) {
            $lost = array_merge($lost, cbPostVersionLostEmbed($lang, $pdo, $permission, $embed, $allDeleted, $path . FieldLabel::of($old['fieldname'], $old['label']) .' › '. $embed['title'] .' › '));
        }
    }

    return $lost;
}

/* Formulardaten zum Wiederherstellen */

// Werte der Version in dem Format, das auch das Bearbeiten-Formular abschickt. Den heutigen Wert behalten: Felder, die es damals
// noch nicht gab oder die nicht mehr passen, schreibgeschützte Felder, Dateien sowie Status und Zeitraum.
//
// $live: heutiger Beitrag (cbContentContainerContent, Modus „edit“), null = gelöschter Absatz, der neu angelegt wird
// $ids:  wird gefüllt mit [ID des Absatzes in der Version => ID im Formular]
//
// Rückgabe: [fieldId => Wert]
function cbPostVersionForm( PDO $pdo, array $permission, array $post, ?array $live, array $allFields, array &$ids, bool $isEmbed = false ): array
{
    $fields = $allFields['edit'];
    $values = is_null($live) ? [] : cbPostChangesFormValues($pdo, $permission, $live, $fields);
    $content = cbPostVersionContent($pdo, $permission, $post, $allFields, 'edit');
    $versionValues = cbPostChangesFormValues($pdo, $permission, $content, $fields);

    foreach( array_keys($content) as $fieldId )
    {
        $field = $fields[$fieldId];

        if( $field['type'] == 'upload' || ( !is_null($live) && ( $field['readonly'] == 1 || in_array($field['fieldname'], C_POST_VERSION_KEEP) ) ) ) {
            continue;
        }

        unset($values[$fieldId]);

        if( $field['type'] == 'relation' && $field['mode'] == 'embed' )
        {
            $embedFields = cbContentContainerFields($pdo, $permission, (int)( json_decode((string)$field['containers'], true)[0] ?? 0 ));
            $livePosts = is_array($live[$fieldId]['content'] ?? null) ? $live[$fieldId]['content'] : [];

            foreach( $post['fields'][$fieldId]['posts'] as $embed )
            {
                // Entfernte Absätze sind gelöscht und werden neu angelegt
                $ids[$embed['id']] = isset($livePosts[$embed['id']]) ? $embed['id'] : 'new-'. bin2hex(random_bytes(5));
                $values[$fieldId][$ids[$embed['id']]] = cbPostVersionForm($pdo, $permission, $embed, $livePosts[$embed['id']] ?? null, $embedFields, $ids, true);
            }
        }
        elseif( isset($versionValues[$fieldId]) ) {
            $values[$fieldId] = $versionValues[$fieldId];
        }
    }

    return $values;
}

/* Werte, die das Formular nicht übernommen hat */

// Zum Beispiel eine Auswahl, die es nicht mehr gibt. Texte fehlen hier, unzulässige Texte meldet das Formular am Feld.
//
// $data: geprüfte Formulardaten des Beitrags (cbValidatePost), $ids: von cbPostVersionForm()
//
// Rückgabe: wie cbPostVersionLost() mit 'reason' => 'value'
function cbPostVersionRejected( array $lang, PDO $pdo, array $permission, array $post, array $data, array $allFields, array $ids, string $path = '', bool $isNew = false ): array
{
    $rejected = [];

    foreach( cbPostVersionContent($pdo, $permission, $post, $allFields, 'edit') as $fieldId => $old )
    {
        $field = $allFields['edit'][$fieldId];
        $label = $path . $field['label'];

        if( in_array($field['type'], ['text', 'password', 'upload']) || ( !$isNew && ( $field['readonly'] == 1 || in_array($field['fieldname'], C_POST_VERSION_KEEP) ) ) || !isset($data[$fieldId]) ) {
            continue;
        }

        if( $field['type'] == 'relation' && $field['mode'] == 'embed' )
        {
            $embedFields = cbContentContainerFields($pdo, $permission, (int)( json_decode((string)$field['containers'], true)[0] ?? 0 ));

            foreach( $post['fields'][$fieldId]['posts'] as $embed ) {
                $id = $ids[$embed['id']] ?? null;
                $rejected = array_merge($rejected, cbPostVersionRejected($lang, $pdo, $permission, $embed, (array)( $data[$fieldId]['content'][$id] ?? [] ), $embedFields, $ids, $label .' › '. $embed['title'] .' › ', !is_numeric($id)));
            }
            continue;
        }

        // Gelöschte Beiträge meldet cbPostVersionLost()
        if( in_array($field['type'], ['link', 'relation']) ) {
            $old['content'] = array_diff_key($old['content'], cbPostChangesDeletedPosts($pdo, $permission, array_keys($old['content'])));
        }

        // Eine Auswahl, die es nicht mehr gibt, zeigt das Formular nicht an
        $unknown = ( $field['type'] == 'select' && !in_array($field['fieldname'], ['template', 'workflow']) )
            ? array_diff_key(array_flip(array_map('strval', array_filter((array)json_decode((string)$old['content'], true), 'is_scalar'))), cbPostVersionSelectItems($field['selectItems']))
            : [];

        if( !empty($unknown) || cbPostChangesValue($field, cbPostChangesNormalize($data[$fieldId] + ['type' => $field['type'], 'mode' => $field['mode']])) !== cbPostChangesValue($field, $old) ) {
            $rejected[] = ['reason' => 'value', 'label' => $label, 'text' => cbPostVersionText($lang, $post['fields'][$fieldId])];
        }
    }

    return $rejected;
}

/* Lesbarer Wert eines Feldes, nur aus den Angaben der Version */

function cbPostVersionText( array $lang, array $field ): string
{
    $content = (string)( $field['content'] ?? '' );

    switch( $field['type'] )
    {
        case 'checkbox':
            return $content === '1' ? '✓' : '';

        case 'coordinates':
            return isset($field['lat'], $field['lng']) ? $field['lat'] .' / '. $field['lng'] : '';

        case 'date':
            return $content === '' ? '' : date( str_ends_with($content, '00:00:00') ? 'd.m.Y' : 'd.m.Y H:i', strtotime($content) );

        case 'link':
        case 'relation':
            return implode(', ', array_map(fn($target) => (string)( $target['title'] ?? $lang['untitled'] ), $field['targets'] ?? $field['posts'] ?? []));

        case 'password':
            return $content === '' ? '' : '••••••';

        case 'select':
            return $field['fieldname'] == 'workflow' ? ( $lang['status'][ json_decode($content, true)[0] ?? '' ] ?? '' ) : (string)( $field['text'] ?? '' );

        case 'upload':
            return basename($content);

        default:
            // Formatierter Text: nur der sichtbare Inhalt
            if( !empty($field['rte']) ) {
                $content = html_entity_decode( strip_tags( preg_replace('/<(br|\/p|\/li|\/h\d)\b[^>]*>/i', "$0\n", $content) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
            }
            return trim($content);
    }
}

?>
