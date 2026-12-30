<header>
    <div class="wrap">
        <button type="button" class="menu" aria-expanded="false" aria-label="<?php echo cbHtml($lang['header']['menu']); ?>"><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/menu-2.svg'); ?></button>
        <div class="logo">
            <a href="<?php echo C_BACKEND_URL; ?>dashboard/"><img src="<?php echo C_BACKEND_URL; ?>img/logo.svg" alt="<?php echo cbHtml($lang['cmsName'] ); ?>"></a>
        </div>
        <nav class="search">
<?php if( empty($permission['twoFactorSetup']) ) { ?>
            <form action="<?php echo C_BACKEND_URL; ?>search/" method="get">
                <input id="globalSearch"<?php echo cbPart('focusKey', ['key' => '/']); ?> name="s" type="search" aria-label="<?php echo cbHtml($lang['globalSearch']['headline']); ?>" placeholder="<?php echo cbHtml($lang['globalSearch']['placeholder']); ?>" value="<?php echo cbHtml($globalSearchTerm ?? ''); ?>" maxlength="200" required>
                <button type="submit" aria-label="<?php echo cbHtml($lang['globalSearch']['headline']); ?>"><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/search.svg'); ?></button>
            </form>
<?php } ?>
        </nav>
        <div class="meta">
<?php if( !empty($permission['clients']) && empty($permission['twoFactorSetup']) ) { ?>
            <div class="clients">
<?php if( count($permission['clients']) > 1 || empty($permission['clientId']) ) { ?>
                <button type="button" class="btn btn-white btn-icon-right"><?php echo cbHtml($permission['clients'][$permission['clientId'] ?? ''] ?? $lang['mdash']); ?><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/selector.svg'); ?></button>
                <ul class="dropdown x">
<?php

foreach( $permission['clients'] as $key => $value )
{
    if( $permission['clientId'] != $key ) {
        echo '                    <li><a href="'. C_BACKEND_URL .'changeClient/?id='. cbHtml($key) .'">'. cbHtml($value);
    } else {
        echo '                    <li><a href="'. C_BACKEND_URL .'changeClient/?id='. cbHtml($key) .'">'. cbHtml($value) .' <span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><rect x="4" y="4" width="16" height="16" fill="#FFF"/><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M18.333 2c1.96 0 3.56 1.537 3.662 3.472l.005 .195v12.666c0 1.96 -1.537 3.56 -3.472 3.662l-.195 .005h-12.666a3.667 3.667 0 0 1 -3.662 -3.472l-.005 -.195v-12.666c0 -1.96 1.537 -3.56 3.472 -3.662l.195 -.005h12.666zm-2.626 7.293a1 1 0 0 0 -1.414 0l-3.293 3.292l-1.293 -1.292l-.094 -.083a1 1 0 0 0 -1.32 1.497l2 2l.094 .083a1 1 0 0 0 1.32 -.083l4 -4l.083 -.094a1 1 0 0 0 -.083 -1.32z"/></svg></span>';
    }

    echo "</a></li>\n";
}

unset($key );
unset($value );

?>
                </ul>
<?php } else { ?>
                <span class="btn btn-white"><?php echo cbHtml($permission['clients'][key($permission['clients'])]); ?></span>
<?php } ?>
            </div>
<?php } ?>
            <div class="icons">
                <?php // Hat noch keine Funktion, deshalb kein Knopf ?><span aria-hidden="true"><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/help.svg'); ?></span>
            </div>
        </div>
    </div>
</header>

<?php
// __pre($permission);?>