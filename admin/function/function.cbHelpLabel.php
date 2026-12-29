<?php

/* Label mit Info-Icon für einen Hilfetext ausgeben */

// Der Hilfetext steht in einem <template> neben dem Icon und wird beim Klick in das Hilfe-Modal kopiert.
// Die Seite muss dafür einmal 'tpl/fieldHelpModal.php' einbinden.
//
// Rückgabe: HTML (ohne Hilfetext nur das Label)
function cbHelpLabel(
    array $lang,
    string $labelHtml,  # Label als HTML
    string $title,      # Überschrift des Modals (Text)
    string $helpHtml    # Hilfetext als sicheres HTML
): string
{
    if( $helpHtml === '' ) {
        return $labelHtml;
    }

    return '<div class="card-label-help">'. $labelHtml
        .'<button type="button" class="card-help-button _fieldHelp" data-title="'. cbHtml($title) .'" title="'. cbHtml($lang['content']['helpShow']) .'" aria-label="'. cbHtml($lang['content']['helpShow'] .': '. $title) .'" aria-haspopup="dialog">'. cbRenderSvg(C_BACKEND_PATH .'img/icon/info-circle.svg') .'</button>'
        .'<template class="_fieldHelpContent">'. $helpHtml .'</template>'
        .'</div>';
}

?>