<div class="body">
<?php

// Hauptnavigation
cbNavMain(
    $lang,        # Sprachdatei
    $permission,  # Zugriffsrechte
    $navMain      # Navigationspunkte
);

// Subnavigation
cbNavSub( $zone, $navSub['headline'], $navSub['items'], null, null);

// Kurzformen
$sg = $searchGlobal;

$list = $sg['list'];

?>
    <div class="page">
        <div class="sticky">
            <div class="page-header">
                <div class="col flex-row">
                    <h1><?php

echo cbHtml($lang['searchGlobal']['headline'][$zone]);

if( $sg['term'] !== '' ) {
    echo ': '. cbHtml( sprintf($lang['globalSearch']['resultsFor'], $sg['term']) );
}

?></h1>
                </div>
<?php

// Pagination und Buttons (Zurücksetzen) wie in den Übersichten
if( !empty($sg['pagination']) || !empty($buttons) )
{
    echo '                <div class="col">
                    <div class="buttons">'."\n";

    if( !empty($sg['pagination']) ) {
        echo '                        <div class="pagination">'."\n". $sg['pagination'] ."                        </div>\n";
    }

    if( !empty($buttons) ) {
        echo cbButtons($buttons);
    }

    echo '                    </div>
                </div>'."\n";
}

?>
            </div>
        </div>
        <div class="page-body">
            <div class="row">
                <div class="col">
                    <div class="card">
                        <div class="card-overview-search">
                            <div class="row">
                                <div class="col">
                                    <form action="<?php echo cbHtml($baseUrl); ?>" method="get">
                                        <input type="hidden" name="action" value="searchGlobal">
                                        <input class="form-input" id="searchGlobal" aria-label="<?php echo cbHtml($lang['searchGlobal']['headline'][$zone]); ?>" name="s" type="search" placeholder="<?php echo cbHtml($lang['searchGlobal']['placeholder'][$zone]); ?>" value="<?php echo cbHtml($sg['term']); ?>" maxlength="200"<?php if( $sg['term'] === '' ) { echo ' autofocus'; } ?>>
                                        <button type="submit" aria-label="<?php echo cbHtml($lang['searchGlobal']['headline'][$zone]); ?>"><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/search.svg'); ?></button>
                                    </form>
                                </div>
<?php

// Einschränkung auf Container (Beitragsarten, Ordner, Gruppen) neben dem Suchfeld; immer anzeigen,
// damit sich die Auswahl auch ohne Treffer ändern und schon vor der Suche festlegen lässt
if( count($sg['containers']) > 1 )
{
    $containerQuery = ['action' => 'searchGlobal'] + ( $sg['filter'] === null ? [] : ['filter' => $sg['filter']] );
    $checkIcon = cbRenderSvg(C_BACKEND_PATH . 'img/icon/check.svg');

    echo '                                <div class="col manage">
                                    <div class="dropdown containers'. ( !empty($sg['selected']) ? ' selected' : '' ) .'">
                                        <button type="button" class="sort">'. cbRenderSvg(C_BACKEND_PATH . 'img/icon/'. ( $zone == 'user' ? 'users.svg' : 'folder.svg' )) .'<span>'. cbHtml($sg['containerLabel']) .'</span></button>
                                        <ul class="x">
                                            <li><a href="'. $baseUrl .'?'. cbBuildQuery( $containerQuery + ['in' => 0] ) .'"'. ( empty($sg['selected']) ? ' class="a"' : '' ) .'><span class="check">'. ( empty($sg['selected']) ? $checkIcon : '' ) .'</span>'. cbHtml($lang['searchGlobal']['containerAll'][$zone]) ."</a></li>\n";

    // Baum: Unter-Container (z. B. "Absatz" unter "Ratgeber") eingerückt unter ihrem Eltern-Container
    foreach( $sg['containers'] as $containerId => $containerItem )
    {
        $isSelected = in_array($containerId, $sg['selected'], true);
        // Einrückung je Ebene
        $indent = ( $containerItem['level'] > 0 ? ' style="padding-left: '. ( 8 + 20 * $containerItem['level'] ) .'px"' : '' );

        echo '                                            <li><a href="'. $baseUrl .'?'. cbBuildQuery( $containerQuery + ['in' => $containerId] ) .'"'. ( $isSelected ? ' class="a"' : '' ) . $indent .' title="'. cbHtml($containerItem['label']) .'"><span class="check">'. ( $isSelected ? $checkIcon : '' ) .'</span>'. cbHtml($containerItem['name']) ."</a></li>\n";
    }

    echo '                                        </ul>
                                    </div>
                                </div>'."\n";
}

?>
                            </div>
<?php if( $sg['active'] ) { ?>
                            <div class="row">
                                <div class="col quicklinks">
                                    <a href="<?php echo $baseUrl .'?'. cbBuildQuery(['action' => 'searchGlobal']); ?>"<?php if( is_null($sg['filter']) ) { echo ' class="a"'; } ?>><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/menu-2.svg'); ?><?php echo cbHtml($lang['filter']['all']); ?></a>
<?php

// Filter wie in der Übersicht des Bereichs
foreach( $sg['filters'] as $filterKey => [$filterIcon, $filterText] ) {
    echo '                                    <a href="'. $baseUrl .'?'. cbBuildQuery(['action' => 'searchGlobal', 'filter' => $filterKey]) .'"'. ( $sg['filter'] === $filterKey ? ' class="a"' : '' ) .'>'. cbRenderSvg(C_BACKEND_PATH ."img/icon/$filterIcon.svg") . cbHtml($lang['filter'][$filterText]) ."</a>\n";
}


?>
                                </div>
                                <div class="col manage">
<?php

// Sortierung nur bei Treffern
if( $sg['hits'] > 0 )
{

// Leere Parameter aus Array entfernen
$urlArray = array_filter($sg['param'], function($value) { return !empty($value); });

// Array mit Sortierfeldern erstellen
$sortArray = [];

foreach( $list->sortFields as $sortField ) {
    $sortArray[$sortField] = $lang['sortBy'][$sortField];
}

// Auswahl des Sortierfelds
echo '                                    <div class="dropdown">
                                        <button type="button" class="sort">'. cbHtml($sortArray[$list->sort]) .'</button>
                                        <ul class="x">'."\n";

// Sortierfelder ausgeben
foreach( cbSortAlphabet($sortArray) as $fieldname => $label )
{
    $urlArray['sort'] = $fieldname;

    echo '                                            <li><a href="'. $baseUrl .'?'. cbBuildQuery($urlArray + ['order' => $list->order]) .'">'. cbHtml($label) ."</a></li>\n";
}

$urlArray['order'] = ( $list->order == 'desc' ? 'asc' : 'desc' );
$urlArray['sort'] = $list->sort;

echo '                                        </ul>
                                        <a href="'. $baseUrl .'?'. cbBuildQuery($urlArray) .'" class="order" title="'. cbHtml( $list->order == 'asc' ? $lang['asc'] : $lang['desc'] ) .'">';

echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/'. ( $list->order == 'asc' ? 'arrow-up.svg' : 'arrow-down.svg' ));

echo '</a>
                                    </div>'."\n";

}

?>
                                </div>
                            </div>
<?php } ?>
                        </div>
<?php

// Hinweis (Suchbegriff zu kurz)
if( !is_null($sg['notice']) )
{
    echo '                        <div class="card-body">
                            <p>'. cbHtml($sg['notice']) .'</p>
                        </div>'."\n";
}

// Treffer bzw. "keine Treffer" (gleiche Darstellung wie in den Übersichten)
elseif( $sg['active'] )
{
    echo cbBuildTable( $lang, $permission, $timeFormat, $sg['table'], $sg['items'], $list->sort, $list->order, $baseUrl, ( $sg['hits'] > 0 ? $sg['param'] : ['action' => 'searchResult'] + $sg['param'] ), $zone, null, null, null );
}

// Einträge pro Seite und Pagination
if( $sg['active'] && $sg['hits'] > 10 )
{
    echo '                        <div class="card-footer card-footer-pagination">
                            <div class="col first">
                                <ul>'."\n";

    foreach( [10, 25, 50, 100] as $count )
    {
        // 25, 50 und 100 nur anbieten, wenn es mehr Treffer gibt (wie in den Übersichten)
        if( $count > 10 && $sg['hits'] <= $count ) {
            continue;
        }

        echo '                                    <li><a href="'. $baseUrl .'?'. cbBuildQuery( ['items' => $count] + array_diff_key($list->itemsQuery(), ['page' => 1]) ) .'"'. ( $list->itemsPerPage == $count ? ' class="a"' : '' ) .'>'. $count ."</a></li>\n";
    }

    echo '                                </ul>
                            </div>'."\n";

    if( !empty($sg['pagination']) ) {
        echo '                            <div class="col">'."\n". $sg['pagination'] ."                            </div>\n";
    }

    echo "                        </div>\n";
}

?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php if( isset($script) ) { echo $script; } ?>
