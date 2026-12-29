<div class="login">
    <div class="login-body">
        <img src="<?php echo C_BACKEND_URL; ?>img/logo.svg" alt="<?php echo cbHtml($lang['cmsName'] ); ?>">
        <div class="login-content">
<?php if( $state == 'form' ) { ?>
            <form action="<?php echo cbHtml($action); ?>" method="post" accept-charset="utf-8"<?php echo cbPart('submitOnce'); ?>>
<?php if( $error !== null ) { ?>
                <ul>
                    <li><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/alert-triangle.svg'); ?><span><?php echo cbHtml($error); ?></span></li>
                </ul>
<?php } ?>
                <div>
                    <label for="email"><?php echo cbHtml($lang['emailConfirm']['intro']); ?></label>
                    <input class="form-input" id="email" type="text" value="<?php echo cbHtml($email); ?>" readonly>
                </div>
                <div class="center">
                    <input type="hidden" name="submitForm" value="1">
                    <input type="hidden" name="emailConfirmToken" value="<?php echo cbHtml($token); ?>">
                    <button type="submit" class="btn btn-blue"><?php echo cbHtml($lang['emailConfirm']['button']); ?></button>
                </div>
            </form>
<?php } else { ?>
            <form action="<?php echo C_BACKEND_URL; ?>" method="get" accept-charset="utf-8">
<?php if( $state == 'done' ) { ?>
                <ul class="success">
                    <li><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/check.svg'); ?><span><?php echo cbHtml($lang['emailConfirm']['done']); ?></span></li>
                </ul>
<?php } else { ?>
                <ul>
                    <li><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/alert-triangle.svg'); ?><span><?php echo cbHtml( $state == 'taken' ? $lang['emailConfirm']['taken'] : $lang['emailConfirm']['invalid'] ); ?></span></li>
                </ul>
<?php } ?>
                <div class="center">
                    <button type="submit" class="btn btn-blue"><?php echo cbHtml($lang['passwordReset']['toLogin']); ?></button>
                </div>
            </form>
<?php } ?>
        </div>
    </div>
</div>
