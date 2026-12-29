<?php

/* Text in HTML Zeichen umwandeln */

function cbHtml(
    $string,
    $autolink = false
)
{
    if( is_null($string) ) {
        return '';
    }

    $processed = (string) $string;

    // <br>-Tags vorab sichern
    $brLines = [];
    $processed = preg_replace_callback(
        '/<br\s*\/?>/i',
        function ($matches) use (&$brLines) {
            $brLines[] = $matches[0];
            return '__BR_PLACEHOLDER_' . (count($brLines) - 1) . '__';
        },
        $processed
    );

    if( $autolink === true )
    {
        // Nur Links in exakt dem Format sichern, das cbAutolink() erzeugt
        $links = [];
        $processed = preg_replace_callback(
            '/<a href="https?:\/\/[^"<>]*" target="_blank" rel="noopener noreferrer">[^<>]*<\/a>/',
            function ($matches) use (&$links) {
                $links[] = $matches[0];
                return '__LINK_PLACEHOLDER_' . (count($links) - 1) . '__';
            },
            $processed
        );

        $processed = htmlspecialchars(html_entity_decode($processed), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        foreach( $links as $index => $link ) {
            $processed = str_replace('__LINK_PLACEHOLDER_' . $index . '__', $link, $processed);
        }
    }
    else {
        $processed = htmlspecialchars($processed, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    // Die echten <br>-Tags wieder einsetzen
    foreach( $brLines as $index => $brTag ) {
        $processed = str_replace('__BR_PLACEHOLDER_' . $index . '__', $brTag, $processed);
    }

    return $processed;
}

?>