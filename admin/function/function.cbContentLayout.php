<?php

/* Tabs, Reihen und Blöcke eines Beitrags, gemeinsam für cbContentEdit() und cbContentView() */

// Struktur für die Ausgabe vorbereiten.
// Rückgabe: tabs und fieldsets wie in der Struktur, active = ID des offenen Tabs (null ohne Tabs), dazu zone, containerId und postId
function cbContentLayout(
    array $structure,            # Struktur-Array
    int|string $postId,          # Post-ID, leer bei einem neuen Beitrag
    string $path,                # Pfad
    string $zone,                # Zone
    int|string $containerId      # Container-ID
): array
{
    // Container ohne eingerichtete Struktur oder ohne Felder für den Benutzer
    $structure += ['tabs' => [], 'fieldsets' => []];

    $layout = ['active' => null, 'zone' => $zone, 'containerId' => $containerId, 'postId' => $postId];

    foreach( ['tabs', 'fieldsets'] as $part )
    {
        $layout[$part] = $structure[$part];

        // Mit mehreren Tabs gehashte IDs: So merkt sich jeder Absatz eines Beitrags seinen eigenen offenen Tab
        if( count($structure['tabs']) > 1 )
        {
            $layout[$part] = [];
            foreach( $structure[$part] as $tabId => $tab ) {
                $layout[$part][md5(serialize('aid:'. $postId .'___path:'. $path .'___tabId:'. cbHtml($tabId) ))] = $tab;
            }
        }
    }

    // Zuletzt geöffneter Tab, sonst der erste
    if( count($layout['tabs']) > 1 )
    {
        $layout['active'] = $_SESSION[$zone][$containerId][$postId]['tab'] ?? '';

        if( !isset($layout['tabs'][$layout['active']]) ) {
            $layout['active'] = array_key_first($layout['tabs']);
        }
    }

    return $layout;
}



/* Leiste mit den Tabs, leer bei nur einem Tab */

function cbContentLayoutTabs(
    array $layout,       # Aus cbContentLayout()
    array $badges = []   # HTML hinter dem Namen: [Tab-ID => HTML]
): string
{
    if( count($layout['tabs']) < 2 ) {
        return '';
    }

    $data = '                                <div class="card-tabs">
                                    <ul>'."\n";

    foreach( $layout['tabs'] as $tabId => $tab ) {
        $data .= '                                        <li><button type="button" data-area="'. $layout['zone'] .'" data-container="'. $layout['containerId'] .'" data-post="'. $layout['postId'] .'" data-tab="'. $tabId .'"'. ( $tabId === $layout['active'] ? ' class="a"' : '' ) .'><span>'. cbHtml($tab) . ( $badges[$tabId] ?? '' ) ."</span></button></li>\n";
    }

    return $data ."                                    </ul>
                                </div>\n";
}



/* Alle Reihen der Tabs. $renderField(Feld-ID) liefert das HTML eines Feldes. */

function cbContentLayoutRows(
    array $layout,          # Aus cbContentLayout()
    callable $renderField
): string
{
    $data = '';

    foreach( $layout['tabs'] as $tabId => $tabName )
    {
        foreach( $layout['fieldsets'][$tabId] as $fieldset )
        {
            $data .= '                                    <div class="card-fieldset _tab-'. $tabId . ( $layout['active'] !== null && $tabId !== $layout['active'] ? ' x' : '' ) .'"><!-- Tab ID: '. $tabId .' -->'."\n";

            foreach( $fieldset as $row ) {
                $data .= cbContentLayoutRow($row, $renderField);
            }

            $data .= "                                    </div>\n";
        }
    }

    return $data;
}



/* Eine Reihe, mehrere Blöcke stehen nebeneinander */

function cbContentLayoutRow(
    array $row,             # headline und blocks
    callable $renderField
): string
{
    $data = '';

    if( isset($row['headline']) && $row['headline'] != '' )
    {
        $data .= '                                        <div class="card-field">
                                            <div class="card-headline">
                                                <h2>'. cbHtml($row['headline']) .'</h2>
                                            </div>
                                        </div>'."\n";
    }

    $columns = [];

    foreach( $row['blocks'] as $block )
    {
        // Neben den Feld-IDs kann ein Kommentar für die Struktur-Seite im Block stehen
        unset($block['comment']);
        $columns[] = implode('', array_map($renderField, $block));
    }

    if( count($columns) < 2 ) {
        return $data . implode('', $columns);
    }

    $data .= '                                        <div class="row">'."\n";

    foreach( $columns as $column ) {
        $data .= '                                            <div class="col">
                                                <div class="card-fieldset">'."\n". $column .'                                                </div>
                                            </div>'."\n";
    }

    return $data ."                                        </div>\n";
}

?>