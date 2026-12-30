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
<?php

if( $list->view === 'overview' ) {
    echo '                <span class="badge badge-'. ( $group->active ? 'green badge-active' : 'lightgrey badge-inactive' ) .'">'. cbHtml($lang[$group->active ? 'active' : 'inactive']) ."</span>\n";
}

?>
            </div>
<?php

if( !empty($buttons) )
{
    echo '            <div class="col">
                <div class="buttons">'."\n";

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
        <div class="page-body">
            <div class="row">
                <div class="col">
                    <div class="card">
                        <div class="card-overview-search">
                            <div class="row">
                                <div class="col quicklinks">
                                    <a href="<?php echo $baseUrl .'?'. cbBuildQuery(['group' => $group->id]); ?>"<?php if( $filter === null ) { echo ' class="a"'; } ?>><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/menu-2.svg'); ?><?php echo $lang['filter']['all']; ?></a>
                                    <a href="<?php echo $baseUrl .'?'. cbBuildQuery(['group' => $group->id, 'filter' => 'active']); ?>"<?php if( $filter === 'active' ) { echo ' class="a"'; } ?>><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/check.svg'); ?><?php echo $lang['filter']['active']; ?></a>
                                    <a href="<?php echo $baseUrl .'?'. cbBuildQuery(['group' => $group->id, 'filter' => 'inactive']); ?>"<?php if( $filter === 'inactive' ) { echo ' class="a"'; } ?>><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/x.svg'); ?><?php echo $lang['filter']['inactive']; ?></a>
                                    <a href="<?php echo $baseUrl .'?'. cbBuildQuery(['group' => $group->id, 'filter' => 'verified']); ?>"<?php if( $filter === 'verified' ) { echo ' class="a"'; } ?>><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/circle-dashed-check.svg'); ?><?php echo $lang['filter']['unconfirmed']; ?></a>
                                    <a href="<?php echo $baseUrl .'?'. cbBuildQuery(['group' => $group->id, 'filter' => 'user']); ?>"<?php if( $filter === 'user' ) { echo ' class="a"'; } ?>><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/user.svg'); ?><?php echo $lang['filter']['user']; ?></a>
                                    <a href="<?php echo $baseUrl .'?'. cbBuildQuery(['group' => $group->id, 'filter' => 'admin']); ?>"<?php if( $filter === 'admin' ) { echo ' class="a"'; } ?>><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/crown.svg'); ?><?php echo $lang['filter']['admin']; ?></a>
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

// Spalten auswählen
echo '                                    <button type="button" class="config" data-modal="lightboxColumns" title="'. cbHtml($lang['overviewColumns']['button']) .'">'. cbRenderSvg(C_BACKEND_PATH .'img/icon/layout-columns.svg') . cbHtml($lang['overviewColumns']['button']) ."</button>\n";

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


<?php echo cbBuildTable( $lang, $permission, $timeFormat, $columns->table(), $items, $list->sort, $list->order, $baseUrl, $param, $zone, null, null, null ); ?>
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
    echo '                            <div class="col">'."\n". $pagination ."                            </div>\n";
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
<?php if( $hits > 0 ) { ?>

<div class="modal x" id="lightboxColumns">
    <div class="modal-content">
        <div class="modal-header">
            <div class="row">
                <div class="col"><h5><?php echo cbHtml($lang['overviewColumns']['headline']); ?></h5></div>
                <div class="col"><button type="button" class="close"><?php echo cbHtml($lang['closeModal']); ?></button></div>
            </div>
        </div>
        <form accept-charset="utf-8" action="<?php echo $baseUrl .'?'. cbBuildQuery(['action' => 'columns', 'group' => $group->id]); ?>" class="overview-columns-form" id="formColumns" method="post"<?php echo cbPart('columns'); ?>>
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
                        </label>
                    </li>
<?php } ?>
                </ul>
            </div>
            <div class="modal-footer">
                <div class="row">
                    <div class="col">
                        <button type="button" class="btn btn-ghost btn-white" data-columns-scope="reset"><?php echo cbHtml($lang['overviewColumns']['reset']); ?></button>
<?php if( $canSetColumnDefault && $columns->hasGroupDefault ) { ?>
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
            <input type="hidden" name="hash" value="<?php echo $csrf->token('columns', $group->id); ?>">
            <input type="hidden" name="returnAction" value="<?php echo $list->view === 'overview' ? '' : $list->view; ?>">
            <input type="hidden" name="scope" value="user">
            <input type="hidden" name="submitForm" value="1">
        </form>
    </div>
    <div class="modal-blur"></div>
</div>
<?php } ?>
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
            <p><?php echo cbHtml($lang['user']['warning2']); ?></p>
        </div>
        <div class="modal-footer">
            <div class="row">
                <div class="col"><button type="button" class="btn btn-ghost btn-white close"><?php echo cbHtml($lang['button']['cancel']); ?></button></div>
                <div class="col"><button type="button" class="btn btn-red focus" data-submit="formClearTrash"><?php echo cbHtml($lang['button']['emptyTrash']); ?></button></div>
            </div>
            <form accept-charset="utf-8" action="<?php echo $baseUrl .'?'. cbBuildQuery(['action' => 'clear', 'group' => $group->id]); ?>" class="x" enctype="multipart/form-data" id="formClearTrash" method="post">
                <input type="hidden" name="hash" value="<?php echo $csrf->token('clear', $group->id); ?>">
                <input type="hidden" name="id" value="<?php echo cbHtml($group->id); ?>">
                <input type="hidden" name="submitForm" value="1">
                <button type="submit" name="submitForm" value="1"></button>
            </form>
        </div>
    </div>
    <div class="modal-blur"></div>
</div>
<?php } ?>
