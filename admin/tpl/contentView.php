<div class="body">
<?php

cbNavMain($lang, $permission, $navMain);
cbNavSub($zone, $navSub['headline'], $navSub['items']);

?>
    <div class="page">
        <div class="sticky">
<?php cbToptabs($toptabs); ?>
        <div class="page-header">
            <div class="col flex-row">
                <h1><?php echo cbHtml($h1); ?></h1>
<?php include C_BACKEND_PATH .'tpl/contentStatus.php';

// Freigabe läuft / ausgecheckt
if( $checkout->request ) {
    echo '                <span class="badge badge-azure badge-approval">'. cbHtml($lang['approval']['badge']) ."</span>\n";
} elseif( $checkout->copy ) {
    echo '                <span class="badge badge-grey badge-checkout">'. cbHtml($lang['checkout']['badge']) ."</span>\n";
}

?>
                </div>
<?php include C_BACKEND_PATH .'tpl/part/buttons.php'; ?>
                </div>
    </div>

<?php include C_BACKEND_PATH .'tpl/part/errors.php'; ?>
<?php if( $canRestore ) { ?>
                <form action="<?php echo $baseUrl .'?'. cbBuildQuery(['id' => $post->id]); ?>" method="post" accept-charset="utf-8" enctype="multipart/form-data" class="x" id="formRecover">
                    <input type="hidden" name="id" value="<?php echo $post->id; ?>">
                    <input type="hidden" name="hash" value="<?php echo $csrf->token('recover', $post->id); ?>">
                    <input type="hidden" name="recover" value="1">
                    <button type="submit" name="recover" value="1"></button>
                </form>
<?php } ?>
<?php include C_BACKEND_PATH .'tpl/contentApproval.php'; ?>
<?php if( $area->structure['view'] !== null ) { ?>
                <div class="page-body">
                    <div class="row">
                        <div class="col">
                            <div class="card">
<?php

// Inhalt ausgeben
echo cbContentView(
    $lang,            # Sprachdatei
    $pdo,             # DB-Verbindung
    $permission,      # Zugriffsrechte
    $timeFormat,
    $post->id,        # Post-ID
    $zone,            # Zone
    $container,       # Container-Daten (Array)
    $area->structure['view'],  # Struktur-Array
    $area->fields['view'],     # Array aller Felder
    [$post->id => $content],   # Inhalte (Array)
    (string)$post->id,        # Pfad (für Formular-Felder)
    $param,                   # URL-Parameter
    $panel->changes ?? []     # Änderungen der Arbeitskopie
);

?>
                            </div>
                        </div>
                    </div>
                </div>
<?php } ?>
            </div>
        </div>
    </div>
</main>
<?php

if( $deleteAction )
{
    // Entspricht dem Knopf im Seitenkopf. Hat der Beitrag Unter-Beiträge, erklärt das Fenster nur, warum es nicht geht.
    $isFinal          = $deleteAction === 'deleteFinal';
    $lightboxId       = $isFinal ? 'lightboxDeleteFinal' : 'lightboxDelete';
    $lightboxButton   = $lang['button'][$deleteAction];
    $lightboxHeadline = $lang['headline'][ $zone . ucfirst($deleteAction) ];
    $lightboxWarning  = $deleteBlocked ? $lang['content']['error'][ $isFinal ? 47 : 46 ] : $lang['content'][ $isFinal ? 'warning2' : 'warning' ];

?>

<div class="modal x" id="<?php echo cbHtml($lightboxId); ?>">
    <div class="modal-content">
        <div class="modal-header">
            <div class="row">
                <div class="col"><h5><?php echo cbHtml($lightboxHeadline); ?></h5></div>
                <div class="col"><button type="button" class="close"><?php echo cbHtml($lang['closeModal']); ?></button></div>
            </div>
        </div>
        <div class="modal-body">
            <p><?php echo cbHtml($lightboxWarning); ?></p>
        </div>
        <div class="modal-footer">
            <div class="row">
                <div class="col"><button type="button" class="btn btn-ghost btn-white close" data-lightbox="<?php echo cbHtml($lightboxId); ?>"><?php echo cbHtml($lang['button']['cancel']); ?></button></div>
<?php if( !$deleteBlocked ) { ?>
                <div class="col"><button type="button" class="btn btn-red focus" data-submit="formSubmit"><?php echo cbHtml($lightboxButton); ?></button></div>
<?php } ?>
            </div>
        </div>
<?php if( !$deleteBlocked ) { ?>
        <form accept-charset="utf-8" action="<?php echo $baseUrl .'?'. cbBuildQuery(['action' => $deleteAction, 'id' => $post->id]); ?>" class="x" enctype="multipart/form-data" id="formSubmit" method="post">
            <input type="hidden" name="id" value="<?php echo $post->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token($deleteAction, $post->id); ?>">
            <input type="hidden" name="submitForm" value="1">
            <button type="submit" name="submitForm" value="1"></button>
        </form>
<?php } ?>
    </div>
    <div class="modal-blur"></div>
</div>
<?php } ?>