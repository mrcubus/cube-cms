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
                <div class="col">
                    <h1><?php echo cbHtml($h1); ?></h1>
                </div>
<?php

if( !empty($buttons) )
{
    echo '                <div class="col">
                    <div class="buttons">'."\n";

    if( !empty($buttons) )
    {
        echo cbButtons($buttons);

        if( isset($script) ) {
            echo $script;
        }
    }

    echo "                    </div>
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
                                <div class="card-tabs">
                                    <ul>
<?php

foreach( $tabs->all() as $number => $tab ) {
    echo '                                        <li><button type="button" data-area="fields" data-tab="'. $number .'"'. ( $number === $tabs->active ? ' class="a"' : '' ) .'><span>'. cbHtml($lang['tab'][$tab]) ."</span></button></li>\n";
}

?>
                                    </ul>
                                </div>
                                <div class="card-body">
<?php foreach( $tabs->all() as $number => $tab ) { ?>
                                    <div class="card-fieldset _tab-<?php echo $number . ( $number === $tabs->active ? '' : ' x' ); ?>">
<?php

foreach( $tabs->parts($tab) as $part ) {
    include __DIR__ ."/fieldView/$part.php";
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
</main>
<?php if( $field['reserved'] === false ) { ?>

<div class="modal x" id="lightboxDelete">
    <div class="modal-content">
        <div class="modal-header">
            <div class="row">
                <div class="col"><h5><?php echo cbHtml($lang['headline']['fieldDelete']); ?></h5></div>
                <div class="col"><button type="button" class="close"><?php echo cbHtml($lang['closeModal']); ?></button></div>
            </div>
        </div>
        <div class="modal-body">
            <p><?php echo cbHtml($lang['field']['warning']); ?></p>
        </div>
        <div class="modal-footer">
            <div class="row">
                <div class="col"><button type="button" class="btn btn-ghost btn-white close" data-lightbox="lightboxDelete"><?php echo cbHtml($lang['button']['cancel']); ?></button></div>
                <div class="col"><button type="button" class="btn btn-red focus" data-submit="formSubmit"><?php echo cbHtml($lang['button']['delete']); ?></button></div>
            </div>
        </div>
        <form action="<?php echo $baseUrl .'?'. cbBuildQuery(['action' => 'delete', 'id' => $param['id']]); ?>" accept-charset="utf-8" class="x" enctype="multipart/form-data" id="formSubmit" method="post">
            <input type="hidden" name="id" value="<?php echo cbHtml($param['id']); ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token('delete', $field['id']); ?>">
            <input type="hidden" name="submitForm" value="1">
            <button type="submit" name="submitForm" value="1"></button>
        </form>
    </div>
    <div class="modal-blur"></div>
</div>
<?php } ?>
