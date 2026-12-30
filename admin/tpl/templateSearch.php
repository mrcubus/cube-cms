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
    echo '                    <div class="col">
                        <div class="buttons">'."\n";

    if( !empty($buttons) ) {
        echo cbButtons($buttons);
    }

    echo "                        </div>
                    </div>\n";
}

?>
                </div>
        </div>
<?php if( isset($errors) && !empty($errors) ) { ?>
                <ul class="page-error">
<?php

foreach( $errors as $error ) {
    echo '                    <li><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 9v4"/><path d="M10.363 3.591l-8.106 13.534a1.914 1.914 0 0 0 1.636 2.871h16.214a1.914 1.914 0 0 0 1.636 -2.87l-8.106 -13.536a1.914 1.914 0 0 0 -3.274 0z"/><path d="M12 16h.01"/></svg><span>'. cbHtml($error) ."</span></li>\n";
}

unset($error);

?>
                </ul>
<?php } ?>
                <div class="page-body">
                    <form accept-charset="utf-8" class="row" enctype="multipart/form-data" id="formSubmit" method="post"<?php echo cbPart('search', ['area' => $zone, 'container' => $param['container']]); ?>>
                        <div class="col">
                            <div class="card">
                                <div class="card-body">
<?php echo $search; ?>
                                </div>
                                <div class="card-footer">
                                    <div class="col">
                                        <div class="buttons">
                                            <button type="button" data-search-and class="btn btn-white btn-icon"><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/plus.svg'); ?><?php echo $lang['search']['add']; ?></button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <fieldset class="x">
                            <input type="hidden" name="id" value="<?php echo cbHtml($param['container']); ?>">
                            <input type="hidden" name="hash" value="<?php echo sha1( $param['container'] . $_SESSION['sessionId'] ); ?>">
                            <input type="hidden" name="submitForm" value="1">
                            <button type="submit" name="submitForm" value="1"></button>
                        </fieldset>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
