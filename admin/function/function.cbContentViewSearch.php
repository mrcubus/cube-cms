<?php

/* Lesen-Ansicht: Suchmaschinen-Vorschau */

include_once(__DIR__ .'/function.cbContentSearchUrl.php');

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentView()
function cbContentViewSearch(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt des Feldes
): string
{
    $text = $context['lang']['field']['search'];
    $title = $context['content'][$field['serpTitle']]['content'] ?? null;
    $description = $context['content'][$field['serpDescription']]['content'] ?? null;

    $data = '                                                <div class="card-serp" id="_field-18">
                                                    <div class="card-serp-header">
                                                        <div class="card-serp-favicon">
                                                            '. cbRenderSvg(C_BACKEND_PATH . 'img/icon/world.svg') .'
                                                        </div>
                                                        <div class="card-serp-website">
                                                            <div class="card-serp-name">'. cbHtml($text['websiteName']) .'</div>
                                                            <div class="card-serp-url">'. cbHtml(cbContentSearchUrl($context['pdo'], (int)$context['permission']['clientId'])) .' '. cbHtml($text['loremIpsum']) .'</div>
                                                        </div>
                                                    </div>
                                                    <div class="card-serp-body">
                                                        <div class="card-serp-title">'. cbHtml($title) .'</div>
                                                        <div class="card-serp-text">'. cbHtml($description) ."</div>\n";

    // Sterne: vier von fünf
    if( $field['richSnippet'] == 1 )
    {
        $star = fn(string $color) => '                                                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="'. $color .'"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M8.243 7.34l-6.38 .925l-.113 .023a1 1 0 0 0 -.44 1.684l4.622 4.499l-1.09 6.355l-.013 .11a1 1 0 0 0 1.464 .944l5.706 -3l5.693 3l.1 .046a1 1 0 0 0 1.352 -1.1l-1.091 -6.355l4.624 -4.5l.078 -.085a1 1 0 0 0 -.633 -1.62l-6.38 -.926l-2.852 -5.78a1 1 0 0 0 -1.794 0l-2.853 5.78z"/></svg>'."\n";

        $data .= '                                                        <div class="card-serp-rich">
                                                            <span class="card-serp-before">2,1/5</span>
                                                            <span class="card-serp-stars">'."\n". str_repeat($star('#fbbc04'), 4) . $star('#DDD') .'                                                            </span>
                                                            <span class="card-serp-after">'. cbHtml($text['ratings']) .': 4,1 &middot; 352 '. cbHtml($text['reviews']) .' &middot; '. cbHtml($text['price']) .'</span>
                                                        </div>'."\n";
    }

    return $data ."                                                    </div>
                                                </div>\n";
}

?>
