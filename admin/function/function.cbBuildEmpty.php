<?php

include_once(__DIR__ .'/function.cbHtml.php');
include_once(__DIR__ .'/function.cbRenderSvg.php');

/* Hinweis statt einer leeren Liste */

function cbBuildEmpty(
    array $lang,    # Sprachdatei
    bool $isSearch  # Suche ohne Treffer (sonst: noch keine Einträge vorhanden)
): string
{
    $text = $isSearch
        ? '<h2>'. cbHtml($lang['noSearchResult']) .'</h2>
                            <p>'. cbHtml($lang['noSearchResult2']) .'</p>'
        : '<p>'. cbHtml($lang['emptyContainer']) .'</p>';

    return '                        <div class="page-empty">
                            <div class="page-empty-img">
                                '. trim(cbRenderSvg(C_BACKEND_PATH .'img/empty.svg')) .'
                            </div>
                            '. $text .'
                        </div>'."\n";
}

?>
