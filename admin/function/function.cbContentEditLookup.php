<?php

include_once(__DIR__ .'/function.cbContentEditLinks.php');

/* Bearbeiten-Maske: Link und Relation (Suche) */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentEdit()
function cbContentEditLookup(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt und Meldungen des Feldes
): string
{
    ['lang' => $lang, 'hash' => $hash, 'inputName' => $inputName] = $context;
    $data = '';

    // Nur Lesezugriff
    if( !is_null($field['readonly']) )
    {
        if( isset($value['content']) && is_array($value['content']) )
        {
            $zones = cbContentEditZones($context, array_column($value['content'], 'containerId'), '02');

            if( !is_null($zones) )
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
        }
    }

    // Feld bearbeitbar
    else
    {
        $data .= '                                                <input id="_'. $hash .'" name="'. $inputName .'" type="hidden" value="';

        // Bestehende/vorhandene Posts
        if( isset($value['content']) ) {
            $data .= implode(',', array_keys($value['content']));
        }

        $data .= '">
                                                <ul class="card-lookup';

        if( !is_null($field['sortable']) ) {
            $data .= ' sortable';
        }

        $data .= ' _lookup_'. $hash .'"'. cbPart('lookup', ['sortable' => !is_null($field['sortable'])]) .' data-remove="'. cbHtml($lang['aria']['linkRemove']) .'">'."\n";

        // Bestehende/vorhandene Posts
        if( isset($value['content']) )
        {
            foreach( $value['content'] as $linkId => $link )
            {
                $data .= '                                                    <li data-article="'. cbHtml($linkId) .'">
                                                        <div>
                                                            <span class="name"><span>'. cbHtml( !is_null($link['title']) ? $link['title'] : $lang['untitled'] ) .'</span></span>
                                                            <span class="remove"><button type="button" aria-label="'. cbHtml($lang['aria']['linkRemove'] .': '. ( $link['title'] ?? $lang['untitled'] )) .'"></button></span>
                                                        </div>
                                                    </li>'."\n";
            }
        }

        $data .= '                                                </ul>'."\n";

        // Auswahl-Dialog nur, wenn der Benutzer mindestens einen Ziel-Container sehen darf (siehe relation.php)
        $access = new Cube\Access\Access($context['permission']);
        $targets = array_filter(json_decode($field['containers'] ?? '[]') ?: [], fn($id) => $access->containerView($id));

        if( $targets ) {
            $data .= '                                                <a class="btn btn-icon btn-blue addRelation openLightbox" href="'. C_BACKEND_URL .'relation/?'. cbBuildQuery(['container' => json_decode($field['containers'])[0], 'field' => $field['id'], 'hash' => '_'. $hash, 'lightbox' => 1]) .'">'. cbRenderSvg(C_BACKEND_PATH . 'img/icon/plus.svg') . cbHtml($lang['content']['addRelation']) ."</a>\n";
        }
    }

    return $data;
}

?>
