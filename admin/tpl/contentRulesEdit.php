<div class="body">
<?php

// Hauptnavigation
cbNavMain(
    $lang,        # Sprachdatei
    $permission,  # Zugriffsrechte
    $navMain      # Navigationspunkte
);

// Subnavigation
cbNavSub($zone, $navSub['headline'], $navSub['items'], null, null);

?>
    <div class="page">
<?php cbToptabs($toptabs); ?>
        <div class="page-header">
            <div class="col flex-row">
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
<?php if( !empty($errors) ) { ?>
        <ul class="page-error">
<?php

foreach( $errors as $error ) {
    echo '            <li><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 9v4"/><path d="M10.363 3.591l-8.106 13.534a1.914 1.914 0 0 0 1.636 2.871h16.214a1.914 1.914 0 0 0 1.636 -2.87l-8.106 -13.536a1.914 1.914 0 0 0 -3.274 0z"/><path d="M12 16h.01"/></svg><span>'. cbHtml($error) ."</span></li>\n";
}

?>
        </ul>
<?php } ?>
        <div class="page-body">
            <form accept-charset="utf-8" action="<?php echo $formUrl; ?>" class="row" enctype="multipart/form-data" id="formSubmit" method="post">
                <div class="col">
                    <div class="card"<?php echo cbPart('rulesEdit', ['url' => C_BACKEND_URL .'rules.php?'. cbBuildQuery(['action' => 'ajax', 'container' => $container->id])]); ?>>
                        <div class="card-table">
                            <table>
                                <tr>
                                    <th class="start"><span><?php echo cbHtml($lang['table']['status']); ?></span></th>
                                    <th class="main-cell"><span><?php echo cbHtml($lang['table']['field']); ?></span></th>
                                    <th><span><?php echo cbHtml($lang['table']['rule']); ?></span></th>
                                    <th><span><?php echo cbHtml($lang['table']['ruleUseOn']); ?></span></th>
                                    <th class="end" colspan="2"><span><?php echo cbHtml($lang['table']['mode']); ?></span></th>
                                    <!-- <th></th> -->
                                </tr>
<?php foreach( $rows as $key => $row ) { include C_BACKEND_PATH .'tpl/contentRulesRow.php'; } ?>
                            </table>
                        </div>
                        <div class="card-footer">
                            <div class="col">
                                <div class="buttons">
                                    <button type="button" data-rule-add class="btn btn-white btn-icon"><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/plus.svg'); ?><?php echo cbHtml($lang['contentContainer']['rulesAdd']); ?></button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <fieldset class="x">
                    <input type="hidden" name="hash" value="<?php echo $csrf->token('edit', $container->id); ?>">
                    <input type="hidden" name="submitForm" value="1">
                    <button type="submit" name="submitForm" value="1"></button>
                </fieldset>
            </form>
        </div>
    </div>
</div>
