<div class="login">
    <div class="login-body">
        <img src="<?php echo C_BACKEND_URL; ?>img/logo.svg" alt="<?php echo cbHtml($lang['cmsName'] ); ?>">
        <div class="login-content">
            <form action="<?php echo C_BACKEND_URL; ?>" method="post" accept-charset="utf-8" autocomplete="off">
<?php if( $message !== null ) { ?>
                <ul>
                    <li><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/alert-triangle.svg'); ?><span><?php echo cbHtml($message); ?></span></li>
                </ul>
<?php } ?>
                <div>
                    <label for="code"><?php echo cbHtml($lang['twoFactor']['code']); ?></label>
                    <input class="form-input" id="code" name="code" type="text" value="" maxlength="20" autocomplete="one-time-code" autocapitalize="none" spellcheck="false" aria-describedby="codeHint" autofocus>
                    <small class="form-hint" id="codeHint"><?php echo cbHtml($lang['twoFactor']['codeHint']); ?></small>
                </div>
                <div class="center">
                    <input type="hidden" name="loginToken" value="<?php echo cbHtml($token); ?>">
                    <button type="submit" name="submitCode" value="1" class="btn btn-blue"><?php echo cbHtml($lang['button']['login']); ?></button>
                </div>
                <div class="center">
                    <button type="submit" name="cancelCode" value="1" class="btn btn-white btn-ghost"><?php echo cbHtml($lang['button']['cancel']); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
