<?php

/* Hinweise aus der letzten Aktion, z.B. "Einladung verschickt" */

// Erwartet: $notices, je Hinweis type (success oder error) und text

foreach( $notices as $notice )
{
    $success = $notice['type'] === 'success';

?>
        <ul class="page-error<?php echo $success ? ' page-success' : ''; ?>">
            <li><?php echo cbRenderSvg(C_BACKEND_PATH .'img/icon/'. ( $success ? 'check.svg' : 'alert-triangle.svg' )); ?><span><?php echo cbHtml($notice['text']); ?></span></li>
        </ul>
<?php } ?>
