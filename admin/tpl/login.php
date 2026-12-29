<div class="login">
    <div class="login-body">
        <img src="<?php echo C_BACKEND_URL; ?>img/logo.svg" alt="<?php echo cbHtml($lang['cmsName'] ); ?>">
        <div class="login-content">
            <form action="<?php echo C_BACKEND_URL; ?>" method="post" accept-charset="utf-8">
<?php if( $message !== null ) { ?>
                <ul>
                    <li><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/alert-triangle.svg'); ?><span><?php echo cbHtml($message); ?></span></li>
                </ul>
<?php } ?>
                <div>
                    <label for="email"><?php echo cbHtml($lang['label']['email']); ?></label>
                    <input class="form-input" id="email" name="email" type="text" value="<?php echo cbHtml($email); ?>">
                </div>
<?php if( $asksClient ) { ?>
                <div>
                    <label for="client"><?php echo cbHtml($lang['label']['clientId']); ?></label>
                    <input class="form-input" id="client" name="clientId" type="text" value="<?php echo cbHtml($clientId); ?>">
                </div>
<?php } ?>
                <div>
                    <label for="password"><?php echo cbHtml($lang['label']['password']); ?></label>
                    <input class="form-input password" id="password" name="password" type="password" value="">
                </div>
                <div class="center">
                    <input type="hidden" name="submitForm" value="1">
                    <input type="hidden" name="loginToken" value="<?php echo cbHtml($token); ?>">
                    <button type="submit" class="btn btn-blue"><?php echo cbHtml($lang['button']['login']); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
