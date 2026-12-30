<div class="body">
<?php

cbNavMain($lang, $permission, $navMain);
cbNavSub($zone, $navSub['headline'], $navSub['items']);

?>
    <div class="page">
<?php cbToptabs($toptabs); ?>
        <div class="page-header">
            <div class="col flex-row">
                <h1><?php echo cbHtml($h1); ?></h1>
            </div>
<?php include C_BACKEND_PATH .'tpl/part/buttons.php'; ?>
        </div>
<?php include C_BACKEND_PATH .'tpl/part/errors.php'; ?>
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
