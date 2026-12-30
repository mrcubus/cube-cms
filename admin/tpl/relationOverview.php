<main class="page page-lightbox">
    <div class="container-xl">
        <div class="row">
            <div class="col">
<?php cbToptabs($toptabs); ?>
                <div class="page-header">
                    <div class="col">
                        <h1><?php echo cbHtml($h1); ?></h1>
                    </div>
<?php

// Bereich auch ohne Buttons ausgeben, damit die Pagination immer erscheint
if( !empty($buttons) || !empty($pagination) )
{
    echo '                    <div class="col">
                        <div class="buttons">'."\n";

    if( !empty($pagination) ) {
        echo '                    <div class="pagination">'."\n". $pagination ."                    </div>\n";
    }

    if( !empty($buttons) ) {
        cbButtons($buttons);
    }

    echo "                        </div>
                    </div>\n";
}

?>
                </div>

                <div class="page-body"<?php echo cbPart('selectPost', ['replace' => (bool)$field->replaceSelection]); ?>>
                    <div class="row">
                        <div class="col">
                            <div class="card">
                                <div class="card-overview-search">
                                    <div class="row">
                                        <div class="col quicklinks">
<?php

// Der Filter behält das Feld, die Seite beginnt von vorn
$filterQuery = array_intersect_key($param, array_flip(['action', 'container', 'field', 'hash', 'lightbox', 'view']));
$filterActive = in_array($param['filter'], ['active', 'inactive'], true) ? $param['filter'] : null;

foreach( ['' => ['all', 'menu-2'], 'active' => ['active', 'check'], 'inactive' => ['inactive', 'x']] as $filter => [$filterText, $filterIcon] ) {
    $filter = $filter === '' ? null : $filter;
    echo '                                            <a href="'. $baseUrl .'?'. cbBuildQuery(array_filter($filterQuery + ['filter' => $filter])) .'"'. ( $filter === $filterActive ? ' class="a"' : '' ) .'>'. cbRenderSvg(C_BACKEND_PATH ."img/icon/$filterIcon.svg") . cbHtml($lang['filter'][$filterText]) ."</a>\n";
}

?>
                                        </div>
<?php if( $hits > 0 ) { ?>
                                        <div class="col manage">
<?php

// Leere Parameter aus Array entfernen
$urlArray = array_filter($param, function($value) { return !empty($value); });

// Array mit Sortierfeldern erstellen
foreach( $list->sortFields as $sortField ) {
    $sortArray[$sortField] = $lang['sortBy'][$sortField];
}

// Auswahl des Sortierfelds
echo '                                            <div class="dropdown">
                                                <button type="button" class="sort">'. cbHtml($sortArray[$list->sort]) .'</button>
                                                <ul class="x">'."\n";

// Sortierfelder ausgeben
foreach( cbSortAlphabet($sortArray) as $fieldname => $label )
{
    // Als Parameter für jeweiliges Feld in die URL schreiben
    $urlArray['sort'] = $fieldname;

    echo '                                                    <li><a href="'. $baseUrl . '?'. cbBuildQuery($urlArray + ['order' => $list->order]) .'">'. cbHtml($label) ."</a></li>\n";
}

$urlArray['order'] = ( $list->order == 'desc'  ? 'asc' : 'desc' );
$urlArray['sort'] = $list->sort;

echo '                                                </ul>
                                                <a href="'. $baseUrl . '?'. cbBuildQuery($urlArray) .'" class="order" title="'. ( $list->order == 'asc' ? $lang['asc'] : $lang['desc'] ) .'">';

if( $list->order == 'asc' ) {
    echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/arrow-up.svg');
} else {
    echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/arrow-down.svg');
}

echo '</a>
                                            </div>
                                        </div>'."\n";
?>
<?php } ?>
                                    </div>
                                </div>

<?php

if( $isGrid ) {
    echo cbBuildGrid( $lang, $permission, $timeFormat, $table, $items, $list->sort, $list->order, $baseUrl, $param, $zone, $parentId, null );
} else {
    echo cbBuildTable( $lang, $permission, $timeFormat, $table, $items, $list->sort, $list->order, $baseUrl, $param, $zone, $parentId, null, 1 );
}

?>
<?php if( $hits > 10 ) { ?>
                                <div class="card-footer card-footer-pagination">
                                    <div class="col first">
                                        <ul>
                                            <li><a href="<?php echo $baseUrl .'?'. cbBuildQuery( $list->itemsQuery() + ['items' => 10] ); ?>" class="btn btn-<?php echo ( ( $list->itemsPerPage == 10 ) ? 'black' : 'white' ); ?>">10</a></li>
<?php if( $hits > 25 ) { ?>
                                            <li><a href="<?php echo $baseUrl .'?'. cbBuildQuery( $list->itemsQuery() + ['items' => 25] ); ?>" class="btn btn-<?php echo ( ( $list->itemsPerPage == 25 ) ? 'black' : 'white' ); ?>">25</a></li>
<?php } ?>
<?php if( $hits > 50 ) { ?>
                                            <li><a href="<?php echo $baseUrl .'?'. cbBuildQuery( $list->itemsQuery() + ['items' => 50] ); ?>"<?php if( $list->itemsPerPage == 50 ) { echo ' class="a"'; } ?>>50</a></li>
<?php } ?>
<?php if( $hits > 100 ) { ?>
                                            <li><a href="<?php echo $baseUrl .'?'. cbBuildQuery( $list->itemsQuery() + ['items' => 100] ); ?>"<?php if( $list->itemsPerPage == 100 ) { echo ' class="a"'; } ?>>100</a></li>
<?php } ?>
                                        </ul>
                                    </div>
<?php

if( !empty($pagination) ) {
    echo '                                    <div class="col">'."\n". $pagination ."                                    </div>\n";
}

?>
                                </div>
<?php } ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

