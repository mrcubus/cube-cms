<?php

/* Knöpfe neben der Überschrift */

// Erwartet: $buttons, optional $script (z.B. Tastenkürzel)

if( empty($buttons) ) {
    return;
}

?>
            <div class="col">
                <div class="buttons">
<?php cbButtons($buttons); echo $script ?? ''; ?>
                </div>
            </div>
