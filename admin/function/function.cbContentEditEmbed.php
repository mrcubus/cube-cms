<?php

/* Bearbeiten-Maske: Absätze */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentEdit()
function cbContentEditEmbed(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt und Meldungen des Feldes
): string
{
    ['lang' => $lang, 'pdo' => $pdo, 'permission' => $permission, 'timeFormat' => $timeFormat, 'path' => $path, 'param' => $param, 'errors' => $errors] = $context;
    $data = '';

    if( isset($value['content']) && is_array($value['content']) )
    {
        $containerEmbed = cbContentContainerRead(
            $pdo,             # DB-Verbindung
            $permission,      # Zugriffsrechte
            json_decode($field['containers'])[0]
        );
        // __pre($containerEmbed, 'data', '#07 - Relation auf den Container '. cbHtml($containerEmbed['id']));

        $zoneEmbed = ( $containerEmbed['type'] == 'content' ? 'content' : 'media' );
        // __pre($zoneEmbed, 'data', '#08 - Embedded Container Zone');

        // Alle Felder eines Containers auslesen
        $allFieldsEmbed = cbContentContainerFields(
            $pdo,             # DB-Verbindung
            $permission,      # Zugriffsrechte
            $containerEmbed['id']  # Container-ID
        );
        // __pre($allFieldsEmbed['edit'], 'insert', '#09 - Alle lesbaren Felder eines Containers');

        // Struktur eines Containers auslesen
        $allStructureEmbed = cbContentContainerStructure(
            $lang,                  # Sprachdatei
            $pdo,                   # DB-Verbindung
            $permission,            # Zugriffsrechte
            $containerEmbed['id'],  # Container-ID
            $allFieldsEmbed         # Alle Felder eines Containers
        );

        $data .= '                                                <div class="card-embeds';

        if( $field['sortable'] == 1 ) {
            $data .= ' sortable';
        }

        $data .= '" data-embed="'. cbHtml($path .'|'. $fieldId) .'" data-embeds="_'. substr(md5(serialize($path .'_'. $fieldId)), 0, 8) .'"'. ( $field['sortable'] == 1 ? cbPart('embeds') : '' ) .'>'."\n";

        // Absätze
        foreach( $value['content'] as $embedId => $post )
        {
            // Neuen Pfad zusammenbauen
            $pathNew = $path .'|'. $fieldId .'|'. $embedId;

            // Kennung zum Auf- und Zuklappen
            $toggle = substr(md5(serialize($path .'_'. $fieldId .'_'. $embedId)), 0, 8);

            $data .= '                                                    <div class="card-embed">
                                                        <div class="card-embed-controls">
                                                            <button type="button" class="open-close';

            // Icon je nach Zustand als Plus oder Minus anzeigen
            if( !isset($_SESSION['embed']['_'. $toggle]) || $_SESSION['embed']['_'. $toggle] != 1 ) {
                $data .= ' close';
                $expanded = 'true';
            } else {
                $expanded = 'false';
            }

            $data .= '" data-toggle="_'. $toggle .'" aria-expanded="'. $expanded .'" aria-label="'. cbHtml($lang['aria']['embed']) .'"></button>
                                                            <span class="space"></span>
                                                            <button type="button" class="delete" aria-label="'. cbHtml($lang['aria']['embedDelete']) .'">'. cbRenderSvg(C_BACKEND_PATH . 'img/icon/trash.svg') .'</button>
                                                        </div>
                                                        <div class="toggle-class';

            // Absatz je nach Zustand offen oder geschlossen anzeigen
            if( isset($_SESSION['embed']['_'. $toggle]) && $_SESSION['embed']['_'. $toggle] == 1 ) {
                $data .= ' x';
            }

            $data .= '" data-attr="_'. $toggle .'">'."\n";

            // Absatz immer mitschicken: Ohne ausgefüllte Felder (nur lesbar, abgewählte Checkbox) stünde
            // er sonst nicht im Formular und würde beim Speichern als entfernt gelten
            $data .= '                                                            <input type="hidden" name="content'. cbContentPath($pathNew) .'[embed]" value="1">'."\n";

            $data .= cbContentEdit(
                $lang,                       # Sprachdatei
                $pdo,                        # DB-Verbindung
                $permission,                 # Zugriffsrechte
                $timeFormat,                 # Zeitformat
                $embedId,                    # Absatz-ID
                $zoneEmbed,                  # Zone
                $containerEmbed,             # Container (Array)
                $allStructureEmbed['edit'] ?? [], # Struktur (Array)
                $allFieldsEmbed['edit'],     # Felder (Array)
                [$embedId => $post],         # Inhalte (Array)
                $pathNew,                    # Pfad
                $param,                      # URL-Parameter
                $errors                      # Aufgetretene Fehler
            );

            $data .= "                                                        </div>
                                                    </div>\n";
        }

        $data .= "                                                </div>\n";
    }

    $data .= '                                                <button type="button" class="btn btn-icon btn-blue addRelation" data-target="'. json_decode($field['containers'])[0] .'" data-field="'. $fieldId .'" data-path="'. cbHtml($path .'|'. $fieldId) .'" data-sortable="'. ( ( $field['sortable'] == 1 ) ? '1' : '0' ) .'">'. cbRenderSvg(C_BACKEND_PATH . 'img/icon/plus.svg') . cbHtml($lang['content']['addEmbed']) ."</button>\n";

    return $data;
}

?>
