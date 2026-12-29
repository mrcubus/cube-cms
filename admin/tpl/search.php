<div class="body">
<?php

// Hauptnavigation
cbNavMain(
    $lang,        # Sprachdatei
    $permission,  # Zugriffsrechte
    $navMain      # Navigationspunkte
);

?>
    <div class="page">
        <div class="sticky">
            <div class="page-header">
                <div class="col flex-row">
                    <h1><?php

echo cbHtml($lang['globalSearch']['headline']);

if( $globalSearchTerm !== '' ) {
    echo ': '. cbHtml( sprintf($lang['globalSearch']['resultsFor'], $globalSearchTerm) );
}

?></h1>
                </div>
<?php

if( !empty($buttons) )
{
    echo '            <div class="col">
                <div class="buttons">'."\n";

    echo cbButtons($buttons);

    echo "                </div>
            </div>\n";
}

?>
            </div>
        </div>
        <div class="page-body">
            <div class="row">
                <div class="col">
                    <div class="card">
<?php

// Hinweis (kein Suchbegriff, zu kurz)
if( !is_null($notice) )
{
    echo '                        <div class="card-body">
                            <p>'. cbHtml($notice) .'</p>
                        </div>'."\n";
}

// Keine Treffer: gleiche Darstellung wie bei der Suche in den Bereichen
elseif( empty($sections) )
{
    echo cbBuildTable( $lang, $permission, '', [], [], '', '', $baseUrl, ['action' => 'searchResult'], $zone, null, null, null );
}

else
{
    // Filter-Links: alle Bereiche oder nur ein Bereich (wie die Status-Filter der Übersichten)
    echo '                        <div class="card-overview-search">
                            <div class="row">
                                <div class="col quicklinks">
                                    <a href="'. cbHtml( $baseUrl .'?'. cbBuildQuery(['s' => $globalSearchTerm]) ) .'"'. ( is_null($filter) ? ' class="a"' : '' ) .'>'. cbRenderSvg(C_BACKEND_PATH . 'img/icon/menu-2.svg') . cbHtml($lang['filter']['all']) .'</a>'."\n";

    foreach( $sections as $area => $section )
    {
        echo '                                    <a href="'. cbHtml( $baseUrl .'?'. cbBuildQuery(['s' => $globalSearchTerm, 'filter' => $area]) ) .'"'. ( $filter == $area ? ' class="a"' : '' ) .'>'. $section['icon'] . cbHtml($section['name']) .' ('. count($section['items']) . ( $section['more'] ? '+' : '' ) .')</a>'."\n";
    }

    echo '                                </div>
                            </div>
                        </div>'."\n";

    // Bereiche: bei "Alle" je Bereich die ersten Treffer, sonst alle Treffer des gewählten Bereichs
    foreach( $sections as $area => $section )
    {
        if( !is_null($filter) && $filter != $area ) {
            continue;
        }

        $items = is_null($filter) ? array_slice($section['items'], 0, $limitAll) : $section['items'];

        // Überschrift des Bereichs nur in der Ansicht "Alle"
        if( is_null($filter) ) {
            echo '                        <div class="card-header"><h2 class="search-area">'. cbHtml($section['name']) ."</h2></div>\n";
        }

        // Treffertabelle
        include C_BACKEND_PATH .'tpl/searchHits.php';

        // Ansicht "Alle": Link auf alle Treffer des Bereichs
        if( is_null($filter) && ( count($section['items']) > $limitAll || $section['more'] ) )
        {
            echo '                        <div class="card-body search-more"><a href="'. cbHtml( $baseUrl .'?'. cbBuildQuery(['s' => $globalSearchTerm, 'filter' => $area]) ) .'" class="btn btn-blue">'. cbHtml( sprintf($lang['globalSearch']['showAll'], $section['name']) ) ."</a></div>\n";
        }

        // Gefilterte Ansicht: Hinweis, wenn nicht alle Treffer angezeigt werden
        elseif( !is_null($filter) && $section['more'] ) {
            echo '                        <div class="card-body search-more"><p class="form-hint">'. cbHtml( sprintf($lang['globalSearch']['more'], $limit) ) ."</p></div>\n";
        }
    }
}

?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
