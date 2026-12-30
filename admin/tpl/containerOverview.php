<?php

/* Beitragsarten oder Medien-Ordner: Übersicht, Suchergebnisse und Papierkorb */

?>
<div class="body">
<?php

cbNavMain($lang, $permission, $navMain);
cbNavSub('settings', $navSub['headline'], $navSub['items']);

?>
    <div class="page">
        <div class="sticky">
<?php cbToptabs($toptabs); ?>
            <div class="page-header">
                <div class="col">
                    <h1><?php echo cbHtml($h1); ?></h1>
                </div>
<?php if( !empty($buttons) ) { ?>
                <div class="col">
                    <div class="buttons">
<?php

if( !empty($pagination) ) {
    echo '                        <div class="pagination">'."\n". $pagination ."                        </div>\n";
}

echo cbButtons($buttons);

if( isset($script) ) {
    echo $script;
}

?>
                    </div>
                </div>
<?php } ?>
            </div>
        </div>
<?php include C_BACKEND_PATH .'tpl/part/errors.php'; ?>
        <div class="page-body">
            <div class="row">
                <div class="col">
                    <div class="card">
                        <div class="card-overview-search">
                            <div class="row">
                                <div class="col quicklinks">
<?php

// Filter
$quicklinks = [
    ''        => ['menu-2.svg',  $lang['filter']['all'],       $baseUrl],
    'visible' => ['eye.svg',     $lang['filter']['visible'],   $baseUrl .'?'. cbBuildQuery(['filter' => 'visible'])],
    'hidden'  => ['eye-off.svg', $lang['filter']['invisible'], $baseUrl .'?'. cbBuildQuery(['filter' => 'hidden'])]
];

foreach( $quicklinks as $key => [$icon, $label, $url] )
{
    $isActive = $key === (string)$filter;

    echo '                                    <a href="'. $url .'"'. ( $isActive ? ' class="a"' : '' ) .'>'. cbRenderSvg(C_BACKEND_PATH .'img/icon/'. $icon) . cbHtml($label) ."</a>\n";
}

unset($key, $icon, $label, $url, $isActive);

?>
                                </div>
<?php if( $hits > 0 ) { ?>
                                <div class="col manage">
<?php

// Leere Parameter aus Array entfernen
$urlArray = array_filter($param, function($value) { return !empty($value); });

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

// Umkehren der Reihenfolge
$urlArray['order'] = ( $list->order == 'desc' ? 'asc' : 'desc' );
$urlArray['sort'] = $list->sort;

echo '                                        </ul>
                                        <a href="'. $baseUrl .'?'. cbBuildQuery($urlArray) .'" class="order" title="'. cbHtml( $list->order == 'asc' ? $lang['asc'] : $lang['desc'] ) .'">'. cbRenderSvg(C_BACKEND_PATH .'img/icon/'. ( $list->order == 'asc' ? 'arrow-up.svg' : 'arrow-down.svg' )) .'</a>
                                    </div>'."\n";

?>
                                </div>
<?php } ?>
                            </div>
                        </div>
<?php echo cbBuildTable( $lang, $permission, $timeFormat, $table, $items, $list->sort, $list->order, $baseUrl, $param, $zone, null, null, null ); ?>
<?php if( $hits > 10 ) { ?>
                                <div class="card-footer card-footer-pagination">
                                    <div class="col first">
                                        <ul>
<?php

// Einträge pro Seite (nur Stufen anzeigen, die bei der Trefferzahl sinnvoll sind)
foreach( [10, 25, 50, 100] as $step )
{
    if( $step == 10 || $hits > $step ) {
        echo '                                            <li><a href="'. $baseUrl .'?'. cbBuildQuery( $list->itemsQuery() + ['items' => $step] ) .'"'. ( $list->itemsPerPage == $step ? ' class="a"' : '' ) .'>'. $step ."</a></li>\n";
    }
}

unset($step);

?>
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
</div>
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
            <p><?php echo cbHtml($text['warning3']); ?></p>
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
