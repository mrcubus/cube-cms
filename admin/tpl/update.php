<div class="login">
    <div class="login-body">
        <img src="<?php echo C_BACKEND_URL; ?>img/logo.svg" alt="<?php echo cbHtml($lang['cmsName']); ?>">
        <div class="login-content">
            <form action="<?php echo C_BACKEND_URL; ?>update/" method="post" accept-charset="utf-8">
                <label><strong><?php echo cbHtml($lang['update']['title']); ?></strong></label>
<?php if( $result !== null ) { ?>
                <ul<?php echo $result['error'] ? '' : ' class="success"'; ?>>
                    <li><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/' . ( $result['error'] ? 'alert-triangle' : 'check' ) . '.svg'); ?><span><?php echo cbHtml($result['message']); ?></span></li>
                </ul>
<?php } ?>
<?php if( !$migrations ) { ?>
                <div><?php echo cbHtml($lang['update']['upToDate']); ?></div>
                <div class="center">
                    <a class="btn btn-blue" href="<?php echo C_BACKEND_URL . ( $isSignedIn ? 'dashboard/' : '' ); ?>"><?php echo cbHtml($isSignedIn ? $lang['update']['button']['dashboard'] : $lang['button']['login']); ?></a>
                </div>
<?php } else { ?>
                <div><?php echo cbHtml(sprintf($lang['update']['required'], $schema['db'], $schema['code'])); ?></div>
                <div>
                    <?php echo cbHtml($lang['update']['pending']); ?>

                    <ul class="password-criteria">
<?php foreach( $migrations as $version => $title ) { ?>
                        <li><?php echo cbHtml($version .' – '. $title); ?></li>
<?php } ?>
                    </ul>
                </div>
<?php if( $runHash !== null ) { ?>
                <div><strong><?php echo cbHtml($lang['update']['backup']); ?></strong></div>
                <div class="center">
                    <input type="hidden" name="action" value="run">
                    <input type="hidden" name="hash" value="<?php echo cbHtml($runHash); ?>">
                    <button type="submit" class="btn btn-blue"><?php echo cbHtml($lang['update']['button']['run']); ?></button>
                </div>
<?php } elseif( $isSignedIn ) { ?>
                <div><?php echo cbHtml($lang['update']['noPermission']); ?></div>
<?php } else { ?>
                <div><?php echo cbHtml($lang['update']['loginRequired']); ?></div>
                <div class="center">
                    <a class="btn btn-blue" href="<?php echo C_BACKEND_URL; ?>"><?php echo cbHtml($lang['button']['login']); ?></a>
                </div>
<?php } ?>
<?php } ?>
            </form>
<?php if( $isSignedIn && $migrations ) { ?>
            <!-- Abmelden, z. B. um sich als Superadmin anzumelden (das Dashboard ist im Wartungsmodus nicht erreichbar) -->
            <form action="<?php echo C_BACKEND_URL; ?>" method="post" accept-charset="utf-8">
                <div class="center">
                    <input type="hidden" name="action" value="logout">
                    <input type="hidden" name="hash" value="<?php echo cbHtml($logoutHash); ?>">
                    <button type="submit" class="btn btn-grey"><?php echo cbHtml($lang['button']['logout']); ?></button>
                </div>
            </form>
<?php } ?>
        </div>
    </div>
</div>
