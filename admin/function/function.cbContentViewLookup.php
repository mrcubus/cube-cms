<?php

/* Lesen-Ansicht: Link und Relation (Suchfeld) */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentView()
function cbContentViewLookup(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt des Feldes
): string
{
    if( empty($value['content']) ) {
        return '';
    }

    $zones = cbContentViewZones($context, array_column($value['content'], 'containerId'));

    $data = '                                                            <div class="card-plaintext">
                                                                <ul class="system-list">'."\n";

    foreach( $value['content'] as $postId => $post ) {
        $data .= '                                                                    <li>'. cbContentViewPostLink($context, $zones, $postId, $post) . cbContentViewSubfield($context, $post['subfield'] ?? []) ."</li>\n";
    }

    return $data ."                                                                </ul>
                                                            </div>\n";
}

// Zusatzfeld hinter dem Titel des verknüpften Beitrags
function cbContentViewSubfield(
    array $context,
    array $subfield
): string
{
    ['lang' => $lang, 'permission' => $permission, 'timeFormat' => $timeFormat] = $context;
    $content = $subfield['content'] ?? null;

    if( is_null($content) ) {
        return '';
    }

    if( $subfield['type'] == 'thumbnail' && file_exists(C_MEDIA_PATH . $content) ) {
        return '<div class="card-thumbnail"><img src="'. C_MEDIA_URL . $content . '"></div>';
    }

    if( $subfield['type'] == 'upload' && file_exists(C_MEDIA_PATH . $content) ) {
        return '<span><a href="'. C_MEDIA_URL . $content . '">'. cbHtml(basename($content)) .'</a></span>';
    }

    $html = match( true ) {
        $subfield['type'] == 'date' => date( $_SESSION['dateFormat'] .', '. $timeFormat, strtotime($content) ),
        $subfield['type'] == 'float' => number_format( $content, 2, $lang['decPoint'], $lang['thousandsSep'] ),
        $subfield['type'] == 'integer' => number_format( $content, 0, $lang['decPoint'], $lang['thousandsSep'] ),
        in_array( $subfield['fieldname'], ['changedBy', 'createdBy'] ) => ' '. cbContentViewUser($permission, $content, $content['deleted'] == 1),
        default => cbHtml($content)
    };

    return ' <span>'. $html .'</span>';
}

?>
