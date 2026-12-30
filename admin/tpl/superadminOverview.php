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
<?php cbToptabs($toptabs); ?>
        <div class="page-header">
            <div class="col">
                <h1><?php echo cbHtml($h1); ?></h1>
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

        <div class="page-body">
            <div class="row">
                <div class="col">
                    <div class="card">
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
<?php if( $list->view === 'trash' ) { ?>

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
            <form accept-charset="utf-8" action="<?php echo $baseUrl .'?'. cbBuildQuery(['action' => 'clear']); ?>" class="x" enctype="multipart/form-data" id="formClearTrash" method="post">
                <input type="hidden" name="hash" value="<?php echo $csrf->token('clear'); ?>">
                <input type="hidden" name="submitForm" value="1">
                <button type="submit" name="submitForm" value="1"></button>
            </form>
        </div>
    </div>
    <div class="modal-blur"></div>
</div>
<?php } ?>
