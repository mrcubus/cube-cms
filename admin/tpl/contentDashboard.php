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
            <div class="col">
                <div class="page-empty">
                    <div class="page-empty-img">
                        <?php echo trim(cbRenderSvg(C_BACKEND_PATH .'img/empty.svg')); ?>
                    </div>
                    <h2><?php echo cbHtml($lang[$zone]['headlineDashboard']); ?></h2>
                    <p><?php echo cbHtml($lang[$zone]['textDashboard']); ?></p>
                </div>
            </div>
        </div>
    </div>
</main>
