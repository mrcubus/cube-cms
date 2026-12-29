<?php

/* Lesen-Ansicht: Relation (Absätze) */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentView()
function cbContentViewEmbed(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt des Feldes
): string
{
    ['lang' => $lang, 'pdo' => $pdo, 'permission' => $permission, 'change' => $change] = $context;
    $data = '';

    // Bei Änderungen auch neue und entfernte Absätze anzeigen
    $posts = $change['posts'] ?? $value['content'] ?? null;

    if( !empty($change['order']) ) {
        $data .= '                                                <p class="card-change-order">'. cbHtml($lang['checkout']['change']['order']) ."</p>\n";
    }

    if( !is_array($posts) ) {
        return $data;
    }

    // Container der Absätze mit seinen Feldern und seiner Struktur
    $container = cbContentContainerRead($pdo, $permission, json_decode($field['containers'])[0]);
    $fields = cbContentContainerFields($pdo, $permission, $container['id']);
    $structure = cbContentContainerStructure($lang, $pdo, $permission, $container['id'], $fields);

    $data .= '                                                <div class="card-embeds">'."\n";

    foreach( $posts as $postId => $post )
    {
        // Neuer, geänderter oder entfernter Absatz
        $state = $change['states'][$postId] ?? 'same';

        $data .= '                                                    <div class="card-embed'. ( $state != 'same' ? ' card-embed-'. $state : '' ) .'">'."\n";

        if( $state != 'same' ) {
            $data .= '                                                        <div class="card-embed-state">'. cbHtml($lang['checkout']['change']['paragraph'][$state]) ."</div>\n";
        }

        $data .= cbContentView(
            $lang,                                              # Sprachdatei
            $pdo,                                               # DB-Verbindung
            $permission,                                        # Zugriffsrechte
            $context['timeFormat'],                             # Zeitformat
            $postId,                                            # Post-ID
            $container['type'] == 'content' ? 'content' : 'media',  # Zone
            $container,                                         # Container
            $structure['view'] ?? [],                           # Struktur
            $fields['view'],                                    # Felder
            $posts,                                             # Inhalte
            $context['path'] .'['. $fieldId .']['. $postId .']',  # Pfad
            $context['param'],                                  # URL-Parameter
            $change['changes'][$postId] ?? []                   # Änderungen
        );

        $data .= "                                                    </div>\n";
    }

    return $data ."                                                </div>\n";
}

?>
