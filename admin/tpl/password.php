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
                    <label for="email"><?php echo cbHtml($lang['label']['email']); ?></label>
                    <input class="form-input" id="email" type="text" value="<?php echo cbHtml($email); ?>" autocomplete="username" readonly>
                </div>
                <div>
                    <label for="password"><?php echo cbHtml($lang['label']['passwordNew']); ?></label>
                    <input class="form-input password" id="password" name="password" type="password" value="" autocomplete="new-password" aria-describedby="passwordCriteria" autofocus>
<?php echo cbPasswordCriteriaList($lang, 'passwordCriteria', 'password', 'passwordRepeat', '                    '); ?>
                </div>
                <div>
                    <label for="passwordRepeat"><?php echo cbHtml($lang['label']['passwordNewRepeat']); ?></label>
                    <input class="form-input password" id="passwordRepeat" name="passwordRepeat" type="password" value="" autocomplete="new-password">
                </div>
                <div class="center">
                    <input type="hidden" name="submitForm" value="1">
                    <input type="hidden" name="passwordToken" value="<?php echo cbHtml($token); ?>">
                    <button type="submit" class="btn btn-blue"><?php echo cbHtml( $type == 'invite' ? $lang['invite']['button'] : $lang['passwordReset']['button'] ); ?></button>
                </div>
            </form>
<?php } else { ?>
            <form action="<?php echo C_BACKEND_URL; ?>" method="get" accept-charset="utf-8">
<?php if( $state == 'done' ) { ?>
                <ul class="success">
                    <li><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/check.svg'); ?><span><?php

if( $type == 'invite' ) {
    echo cbHtml( $canSignIn ? $lang['invite']['done'] : $lang['invite']['doneInactive'] );
} else {
    echo cbHtml($lang['passwordReset']['done']);
}

?></span></li>
                </ul>
<?php } else { ?>
                <ul>
                    <li><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/alert-triangle.svg'); ?><span><?php echo cbHtml($lang['passwordReset']['invalid']); ?></span></li>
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
