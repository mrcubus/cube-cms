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
        <div class="row">
            <div class="col">
                <div class="page-empty">
                    <div class="page-empty-img">
                        <?php echo trim(cbRenderSvg(C_BACKEND_PATH .'img/empty.svg')); ?>
                    </div>
                    <h2><?php echo cbHtml($lang['settings']['headlineEmpty']); ?></h2>
                    <p><?php echo cbHtml($lang['settings']['textEmpty']); ?></p>
                </div>
            </div>
        </div>
    </div>
</div>
