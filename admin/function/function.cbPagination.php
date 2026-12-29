<?php

/* Pagination */

function cbPagination(
    array $lang,        # Sprachdatei
    array $paramArray,  # URL-Parameter
    string $sort,       # Sortierfeld
    string $order,      # Reihenfolge
    int $hits,          # Treffer
    int $page,          # Seite
    int $itemsPerPage,  # Einträge pro Seite
    string $url         # URL
)
{
    // URL-Parameter, aus denen der Query-String zusammengebaut wird
    $urlArray = [];
    if($order) { $urlArray['order'] = $order; }
    if($sort) { $urlArray['sort'] = $sort; }

    // Parameter setzen sofern vorhanden
    if( !is_null($paramArray['action']) ) { $urlArray['action'] = $paramArray['action']; }
    if( !is_null($paramArray['container']) ) { $urlArray['container'] = $paramArray['container']; }
    if( !is_null($paramArray['field']) ) { $urlArray['field'] = $paramArray['field']; }
    if( !is_null($paramArray['filter']) ) { $urlArray['filter'] = $paramArray['filter']; }
    if( !is_null($paramArray['group']) ) { $urlArray['group'] = $paramArray['group']; }
    if( !is_null($paramArray['hash']) ) { $urlArray['hash'] = $paramArray['hash']; }
    if( !is_null($paramArray['lightbox']) ) { $urlArray['lightbox'] = $paramArray['lightbox']; }
    if( !is_null($paramArray['view']) ) { $urlArray['view'] = $paramArray['view']; }

    // Für Pagination in Versionen
    if( isset($paramArray['action']) && $paramArray['action'] == 'versions' )
    {
        $urlArray['action'] = 'versions';
        if( isset($paramArray['id']) && !empty($paramArray['id']) ) { $urlArray['id'] = $paramArray['id']; }
        if( isset($paramArray['items']) && !empty($paramArray['items']) ) { $urlArray['items'] = $paramArray['items']; }
    }

    $data = '                                        <ul>
                                            <li>'. $hits .' '. cbHtml($lang['items']) .' &nbsp; &ndash; &nbsp; '. cbHtml($lang['page']) .'</li>'."\n";

    // Aktuelle Seitenzahl
    if( !empty($page) ) {
        $currentPage = $page;
    } else {
        $currentPage = 1;
    }

    // Anzahl der blätterbaren Seiten
    $pagesTotal = ceil($hits/$itemsPerPage);

    // Link zur ersten Seite wird immer angezeigt, wenn man auf einer Seite > 3 ist
    if( ($currentPage-2) > 1 )
    {
        // Seite ergänzen und Array sortieren
        $urlArray['page'] = 1;
        ksort($urlArray);

        $data .= '                                            <li><a href="'. $url;

        if( !empty($urlArray) ) {
            $data .= '?'. cbBuildQuery($urlArray);
        }

        $data .= '"><span>1</span></a></li>'."\n";
    }

    // [...] wird immer angezeigt, wenn man auf einer Seite > 4 ist
    if( ($currentPage-2) > 2 ) { $data .= '                                            <li><span class="hellip">&hellip;</span>'."\n"; }

    // Zwischenschritt wird immer angezeigt, wenn man auf einer Seite > 6 ist
    if( ($currentPage-3) > 3 )
    {
        // Seite ergänzen und Array sortieren
        $urlArray['page'] = (floor(($currentPage-3)/2)+1);
        ksort($urlArray);

        $data .= '                                            <li><a href="'. $url .'?'. cbBuildQuery($urlArray) .'"><span>'. cbHtml(floor(($currentPage-3)/2)+1) .'</span></a>'."\n";
        $data .= '                                            <li><span class="hellip">&hellip;</span>'."\n";
    }

    // Pagination zum blättern ausgeben
    for( $i = 1; $i <= $pagesTotal; $i++ )
    {
        // Aktuelle Seite sowie (optional) die 2 vorherigen und folgenden Links ausgeben.
        if( ( $i >= $currentPage && $i <= ($currentPage+2) ) || ( $i <= $currentPage && $i >= ($currentPage-2) ) )
        {
            // Seite ergänzen und Array sortieren
            $urlArray['page'] = $i;
            ksort($urlArray);

            $data .= '                                            <li><a href="'. $url .'?'. cbBuildQuery($urlArray) .'"';

            if( $i == $currentPage ) {
                $data .= ' class="a"';
            }

            $data .= '><span>'. number_format( $i, 0, $lang['decPoint'], $lang['thousandsSep'] ) .'</span></a></li>'."\n";
        }
    }

    // Zwischenschritt wird immer angezeigt, wenn die letzte Seite mindestens 6 von der
    // aktuellen Seite entfernt ist
    if( $currentPage < ($pagesTotal-5) )
    {
        // Seite ergänzen und Array sortieren
        $urlArray['page'] = ($pagesTotal-floor( ($pagesTotal-$currentPage-2)/2));
        ksort($urlArray);

        $data .= '                                            <li><span class="hellip">&hellip;</span></li>'."\n";
        $data .= '                                            <li><a href="'. $url .'?'. cbBuildQuery($urlArray) .'"><span>'. cbHtml($pagesTotal-floor( ($pagesTotal-$currentPage-2)/2)) .'</span></a></li>'."\n";
    }

    // [...] wird immer angezeigt, wenn die letzte Seite mindestens 4 von der aktuellen
    // Seite entfernt ist
    if( ($currentPage+3) < $pagesTotal ) { $data .= '                                            <li><span class="hellip">&hellip;</span></li>'."\n"; }

    // Link zur letzten Seite wird immer angezeigt, wenn die letzte Seite mindestens 2 von
    // der aktuellen Seite entfernt ist.
    if( $currentPage < ($pagesTotal-2) )
    {
        // Seite ergänzen und Array sortieren
        $urlArray['page'] = $pagesTotal;
        ksort($urlArray);

        $data .= '                                            <li><a href="'. $url .'?'. cbBuildQuery($urlArray) .'"><span>'. cbHtml($pagesTotal) .'</span></a></li>'."\n";
    }

    $data .= "                                        </ul>\n";

    return $data;
}

?>