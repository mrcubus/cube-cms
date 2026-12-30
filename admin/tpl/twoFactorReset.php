
<div class="modal x" id="lightboxTwoFactor">
    <div class="modal-content">
        <div class="modal-header">
            <div class="row">
                <div class="col"><h5><?php echo cbHtml($lang['twoFactor']['reset']['headline']); ?></h5></div>
                <div class="col"><button type="button" class="close"><?php echo cbHtml($lang['closeModal']); ?></button></div>
            </div>
        </div>
        <div class="modal-body">
            <p><?php echo cbHtml($lang['twoFactor']['reset']['warning']); ?></p>
        </div>
        <div class="modal-footer">
            <div class="row">
                <div class="col"><button type="button" class="btn btn-ghost btn-white close" data-lightbox="lightboxTwoFactor"><?php echo cbHtml($lang['button']['cancel']); ?></button></div>
                <div class="col"><button type="button" class="btn btn-red focus" data-submit="formTwoFactorReset"><?php echo cbHtml($lang['twoFactor']['reset']['button']); ?></button></div>
            </div>
        </div>
        <form accept-charset="utf-8" action="<?php echo $twoFactorResetUrl; ?>" class="x" id="formTwoFactorReset" method="post">
            <input type="hidden" name="id" value="<?php echo cbHtml($id); ?>">
            <input type="hidden" name="hash" value="<?php echo cbHtml($twoFactorResetHash); ?>">
            <input type="hidden" name="twoFactorReset" value="1">
            <button type="submit"></button>
        </form>
    </div>
    <div class="modal-blur"></div>
</div>
