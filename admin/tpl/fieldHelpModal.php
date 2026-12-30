<?php

/* Modal für Hilfetexte (Info-Icon neben dem Label, siehe cbHelpLabel) */

?>
<div class="modal modal-help x" id="fieldHelpModal" role="dialog" aria-modal="true" aria-labelledby="fieldHelpModalTitle"<?php echo cbPart('fieldHelp'); ?>>
    <div class="modal-content">
        <div class="modal-header">
            <div class="row">
                <div class="col"><h5 id="fieldHelpModalTitle"></h5></div>
                <div class="col"><button type="button" class="close focus"><?php echo cbHtml($lang['closeModal']); ?></button></div>
            </div>
        </div>
        <div class="modal-body">
            <div class="card-help-text"></div>
        </div>
    </div>
    <div class="modal-blur"></div>
</div>
