<div class="body">
<?php

cbNavMain($lang, $permission, $navMain);
cbNavSub($zone, $navSub['headline'], $navSub['items']);

?>
    <div class="page">
        <div class="sticky">
<?php cbToptabs($toptabs); ?>
                <div class="page-header">
                    <div class="col">
                        <h1><?php echo cbHtml($h1); ?></h1>
                    </div>
<?php include C_BACKEND_PATH .'tpl/part/buttons.php'; ?>
                </div>
        </div>
<?php include C_BACKEND_PATH .'tpl/part/errors.php'; ?>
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
