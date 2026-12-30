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

?>
    <div class="page">
        <div class="sticky">
<?php cbToptabs($toptabs); ?>
        <div class="page-header">
            <div class="col flex-row">
                <h1><?php echo cbHtml($h1); ?></h1>
            </div>
<?php

// Bereich auch ohne Buttons ausgeben, damit die Pagination immer erscheint
if( !empty($buttons) || !empty($pagination) )
{
    echo '            <div class="col">
                <div class="buttons">'."\n";

    if( !empty($pagination) ) {
        echo '                    <div class="pagination">'."\n". $pagination ."                    </div>\n";
    }

    if( !empty($buttons) )
    {
        echo cbButtons($buttons);

        if( isset($script) ) {
            echo $script;
        }
    }

    echo "                </div>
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
                                    <a href="<?php echo $baseUrl .'?'. cbBuildQuery(['container' => $container['id']]); ?>"<?php if( !in_array($param['filter'], ['active', 'inactive', 'planned', 'unplanned', 'expired', 'draft'])) { echo ' class="a"'; } ?>><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/menu-2.svg'); ?><?php echo $lang['filter']['all']; ?></a>
                                    <a href="<?php echo $baseUrl .'?'. cbBuildQuery(['container' => $container['id'], 'filter' => 'active']); ?>"<?php if( $param['filter'] == 'active') { echo ' class="a"'; } ?>><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/check.svg'); ?><?php echo $lang['filter']['active']; ?></a>
                                    <a href="<?php echo $baseUrl .'?'. cbBuildQuery(['container' => $container['id'], 'filter' => 'inactive']); ?>"<?php if( $param['filter'] == 'inactive') { echo ' class="a"'; } ?>><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/x.svg'); ?><?php echo $lang['filter']['inactive']; ?></a>
                                    <a href="<?php echo $baseUrl .'?'. cbBuildQuery(['container' => $container['id'], 'filter' => 'planned']); ?>"<?php if( $param['filter'] == 'planned') { echo ' class="a"'; } ?>><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/clock-hour-4.svg'); ?><?php echo $lang['filter']['planned']; ?></a>
                                    <a href="<?php echo $baseUrl .'?'. cbBuildQuery(['container' => $container['id'], 'filter' => 'unplanned']); ?>"<?php if( $param['filter'] == 'unplanned') { echo ' class="a"'; } ?>><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/history-toggle.svg'); ?><?php echo $lang['filter']['unplanned']; ?></a>
                                    <a href="<?php echo $baseUrl .'?'. cbBuildQuery(['container' => $container['id'], 'filter' => 'expired']); ?>"<?php if( $param['filter'] == 'expired') { echo ' class="a"'; } ?>><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/clock-x.svg'); ?><?php echo $lang['filter']['expired']; ?></a>
                                    <a href="<?php echo $baseUrl .'?'. cbBuildQuery(['container' => $container['id'], 'filter' => 'draft']); ?>"<?php if( $param['filter'] == 'draft') { echo ' class="a"'; } ?>><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/sketching.svg'); ?><?php echo $lang['filter']['draft']; ?></a>
                                </div>
<?php if( $hits > 0 ) { ?>
                                <div class="col manage">
<?php

// Leere Parameter aus Array entfernen
$urlArray = array_filter($param, function($value) { return !empty($value); });

// Array mit Sortierfeldern erstellen (Feld-Spalten mit dem Label des Feldes)
foreach( $list->sortFields as $sortField ) {
    $sortArray[$sortField] = $lang['sortBy'][$sortField] ?? ( $columns->available[$sortField]['label'] ?? $sortField );
}

// Spalten auswählen (nicht in der Kachel-Ansicht der Medien)
if( $zone != 'media' || $param['view'] == 'list' ) {
    echo '                                    <button type="button" class="config" data-modal="lightboxColumns" title="'. cbHtml($lang['overviewColumns']['button']) .'">'. cbRenderSvg(C_BACKEND_PATH .'img/icon/layout-columns.svg') . cbHtml($lang['overviewColumns']['button']) ."</button>\n";
}

// Umschalter Kacheln/Liste bei Medien (zeigt jeweils die andere Ansicht an)
if( $zone == 'media' )
{
    $viewNext = ( $param['view'] == 'list' ) ? 'grid' : 'list';
    $viewIcon = ( $viewNext == 'grid' ) ? 'layout-grid.svg' : 'list.svg';

    echo '                                    <a href="'. $baseUrl .'?'. cbBuildQuery(['view' => $viewNext] + $urlArray) .'" class="tile" title="'. cbHtml($lang['button'][$viewNext]) .'">'. cbRenderSvg(C_BACKEND_PATH .'img/icon/'. $viewIcon) . cbHtml($lang['button'][$viewNext]) ."</a>\n";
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
} ?>
                            </div><!--col-->
                        </div>
<?php

if( $zone == 'media' && $param['view'] == 'grid' ) {
    echo cbBuildGrid( $lang, $permission, $timeFormat, $table, $items, $list->sort, $list->order, $baseUrl, $param, $zone, null, null );
} else {
    echo cbBuildTable( $lang, $permission, $timeFormat, $table, $items, $list->sort, $list->order, $baseUrl, $param, $zone, null, null, null );
}

?>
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
<?php if( $hits > 0 && ( $zone != 'media' || $param['view'] == 'list' ) ) {

?>

<div class="modal x" id="lightboxColumns">
    <div class="modal-content">
        <div class="modal-header">
            <div class="row">
                <div class="col"><h5><?php echo cbHtml($lang['overviewColumns']['headline']); ?></h5></div>
                <div class="col"><button type="button" class="close"><?php echo cbHtml($lang['closeModal']); ?></button></div>
            </div>
        </div>
        <form accept-charset="utf-8" action="<?php echo $baseUrl .'?'. cbBuildQuery(['action' => 'columns', 'container' => $container['id']]); ?>" class="overview-columns-form" id="formColumns" method="post"<?php echo cbPart('columns'); ?>>
            <div class="modal-body">
                <p><?php echo cbHtml($lang['overviewColumns']['info']); ?> <?php echo cbHtml($lang['overviewColumns']['source'][$columns->source]); ?></p>
                <ul class="overview-columns" id="overviewColumnsList">
<?php foreach( $columns->keys() as $key ) {
    $column = $columns->available[$key];
    $required = !empty($column['required']);
?>
                    <li>
                        <span class="handle" title="<?php echo cbHtml($lang['overviewColumns']['move']); ?>"><?php echo cbRenderSvg(C_BACKEND_PATH .'img/icon/grip-vertical.svg'); ?></span>
                        <label>
                            <input class="form-checkbox" name="columns[]" type="checkbox" value="<?php echo cbHtml($key); ?>"<?php if( in_array($key, $columns->selected, true) ) { echo ' checked'; } ?><?php if( $required ) { echo ' data-required="1"'; } ?>>
                            <span><?php echo cbHtml($column['label']); ?></span>
<?php if( isset($column['fieldname']) ) { ?>
                            <small><?php echo cbHtml($column['fieldname']); ?></small>
<?php } ?>
                        </label>
                    </li>
<?php } ?>
                </ul>
            </div>
            <div class="modal-footer">
                <div class="row">
                    <div class="col">
                        <button type="button" class="btn btn-ghost btn-white" data-columns-scope="reset"><?php echo cbHtml($lang['overviewColumns']['reset']); ?></button>
<?php if( $canSetColumnDefault && $columns->hasContainerDefault ) { ?>
                        <button type="button" class="btn btn-ghost btn-white" data-columns-scope="containerReset"><?php echo cbHtml($lang['overviewColumns']['resetDefault']); ?></button>
<?php } ?>
                    </div>
                    <div class="col">
<?php if( $canSetColumnDefault ) { ?>
                        <button type="button" class="btn btn-white" data-columns-scope="container" title="<?php echo cbHtml($lang['overviewColumns']['saveDefaultTitle']); ?>"><?php echo cbHtml($lang['overviewColumns']['saveDefault']); ?></button>
<?php } ?>
                        <button type="button" class="btn btn-blue focus" data-columns-scope="user"><?php echo cbHtml($lang['overviewColumns']['apply']); ?></button>
                    </div>
                </div>
            </div>
            <input type="hidden" name="hash" value="<?php echo $csrf->token('columns', $container['id']); ?>">
            <input type="hidden" name="returnAction" value="<?php echo cbHtml( in_array($param['action'], ['searchResult', 'trash'], true) ? $param['action'] : '' ); ?>">
            <input type="hidden" name="scope" value="user">
            <input type="hidden" name="submitForm" value="1">
        </form>
    </div>
    <div class="modal-blur"></div>
</div>
<?php } ?>
<?php if( $canClear ) { ?>

<div class="modal x" id="lightboxClearTrash">
    <div class="modal-content">
        <div class="modal-header">
            <div class="row">
                <div class="col"><h5><?php echo cbHtml($lang['headline']['clearTrash']); ?></h5></div>
                <div class="col"><button type="button" class="close"><?php echo cbHtml($lang['closeModal']); ?></button></div>
            </div>
        </div>
        <div class="modal-body">
            <p><?php echo cbHtml($lang['content']['warning3']); ?></p>
            <p><?php echo cbHtml($lang['content']['clearTrashNote']); ?></p>
        </div>
        <div class="modal-footer">
            <div class="row">
                <div class="col"><button type="button" class="btn btn-ghost btn-white close" data-lightbox="lightboxClearTrash"><?php echo cbHtml($lang['button']['cancel']); ?></button></div>
                <div class="col"><button type="button" class="btn btn-red focus" data-submit="formClearTrash"><?php echo cbHtml($lang['button']['clearTrashConfirm']); ?></button></div>
            </div>
        </div>
        <form accept-charset="utf-8" action="<?php echo $baseUrl .'?'. cbBuildQuery(['action' => 'clear', 'container' => $container['id']]); ?>" class="x" enctype="multipart/form-data" id="formClearTrash" method="post">
            <input type="hidden" name="hash" value="<?php echo $csrf->token('clear', $container['id']); ?>">
            <input type="hidden" name="submitForm" value="1">
            <button type="submit" name="submitForm" value="1"></button>
        </form>
    </div>
    <div class="modal-blur"></div>
</div>
<?php } ?>
