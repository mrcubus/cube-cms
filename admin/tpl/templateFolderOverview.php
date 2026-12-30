<div class="body">
<?php

// Hauptnavigation
cbNavMain(
    $lang,        # Sprachdatei
    $permission,  # Zugriffsrechte
    $navMain      # Navigationspunkte
);

// Subnavigation
cbNavSub('settings', $navSub['headline'], $navSub['items'], null, null);

?>
    <div class="page">
        <div class="sticky">
<?php cbToptabs($toptabs); ?>
            <div class="page-header">
                <div class="col">
                    <h1><?php echo cbHtml($h1); ?></h1>
                </div>
<?php

if( !empty($buttons) )
{
    echo '                    <div class="col">
                        <div class="buttons">'."\n";

    if( !empty($buttons) )
    {
        echo cbButtons($buttons);

        if( isset($script) ) {
            echo $script;
        }
    }

    echo "                        </div>
                    </div>\n";
}

?>
            </div>
        </div>
<?php if( !empty($errors) ) { ?>
        <ul class="page-error">
<?php

foreach( $errors as $error ) {
    echo '            <li><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 9v4"/><path d="M10.363 3.591l-8.106 13.534a1.914 1.914 0 0 0 1.636 2.871h16.214a1.914 1.914 0 0 0 1.636 -2.87l-8.106 -13.536a1.914 1.914 0 0 0 -3.274 0z"/><path d="M12 16h.01"/></svg><span>'. cbHtml($error) ."</span></li>\n";
}
unset($error);

?>
        </ul>
<?php } ?>
        <div class="page-body">
            <div class="row">
                <div class="col">
                    <div class="card">
                        <div class="card-overview-search">
                            <div class="row">
                                <div class="col quicklinks">
                                    <a href="<?php echo $baseUrl; ?>"<?php if( $filter === null ) { echo ' class="a"'; } ?>><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/menu-2.svg'); ?><?php echo $lang['filter']['all']; ?></a>
                                    <a href="<?php echo $baseUrl .'?'. cbBuildQuery(['filter' => 'visible']); ?>"<?php if( $filter === 'visible' ) { echo ' class="a"'; } ?>><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/eye.svg'); ?><?php echo $lang['filter']['visible']; ?></a>
                                    <a href="<?php echo $baseUrl .'?'. cbBuildQuery(['filter' => 'hidden']); ?>"<?php if( $filter === 'hidden' ) { echo ' class="a"'; } ?>><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/eye-off.svg'); ?><?php echo $lang['filter']['invisible']; ?></a>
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
echo '                                    <div class="dropdown">
                                        <button type="button" class="sort">'. cbHtml($sortArray[$list->sort]) .'</button>
                                        <ul class="x">'."\n";

// Sortierfelder ausgeben
foreach( cbSortAlphabet($sortArray) as $fieldname => $label )
{
    // Als Parameter für jeweiliges Feld in die URL schreiben
    $urlArray['sort'] = $fieldname;

    echo '                                            <li><a href="'. $baseUrl . '?'. cbBuildQuery($urlArray + ['order' => $list->order]) .'">'. cbHtml($label) ."</a></li>\n";
}

$urlArray['order'] = ( $list->order == 'desc'  ? 'asc' : 'desc' );
$urlArray['sort'] = $list->sort;

echo '                                        </ul>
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
<?php echo cbBuildTable( $lang, $permission, $timeFormat, $table, $items, $list->sort, $list->order, $baseUrl, $param, $zone, null, null, null ); ?>
<?php if( $hits > 10 ) { ?>
                                <div class="card-footer card-footer-pagination">
                                    <div class="col first">
                                        <ul>
                                            <li><a href="<?php echo $baseUrl .'?'. cbBuildQuery( $list->itemsQuery() + ['items' => 10] ); ?>"<?php if( $list->itemsPerPage == 10 ) { echo ' class="a"'; } ?>>10</a></li>
<?php if( $hits > 25 ) { ?>
                                            <li><a href="<?php echo $baseUrl .'?'. cbBuildQuery( $list->itemsQuery() + ['items' => 25] ); ?>"<?php if( $list->itemsPerPage == 25 ) { echo ' class="a"'; } ?>>25</a></li>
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
<?php if( $canClear ) { ?>

<div class="modal x" id="lightboxDelete">
    <div class="modal-content">
        <div class="modal-header">
            <div class="row">
                <div class="col"><h5><?php echo cbHtml($lang['headline']['clearTrash']); ?></h5></div>
                <div class="col"><button type="button" class="close"><?php echo cbHtml($lang['closeModal']); ?></button></div>
            </div>
        </div>
        <div class="modal-body">
            <p><?php echo cbHtml($lang['templateContainer']['warning3']); ?></p>
        </div>
        <div class="modal-footer">
            <div class="row">
                <div class="col"><button type="button" class="btn btn-ghost btn-white close"><?php echo cbHtml($lang['button']['cancel']); ?></button></div>
                <div class="col"><button type="button" class="btn btn-red focus" data-submit="formClearTrash"><?php echo cbHtml($lang['button']['emptyTrash']); ?></button></div>
            </div>
        </div>
        <form accept-charset="utf-8" action="<?php echo $baseUrl .'?'. cbBuildQuery(['action' => 'clear']); ?>" class="x" enctype="multipart/form-data" id="formClearTrash" method="post">
            <input type="hidden" name="hash" value="<?php echo $csrf->token('clear'); ?>">
            <input type="hidden" name="submitForm" value="1">
            <button type="submit" name="submitForm" value="1"></button>
        </form>
    </div>
    <div class="modal-blur"></div>
</div>
<?php } ?>
