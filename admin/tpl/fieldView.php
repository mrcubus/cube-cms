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
