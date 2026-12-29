<?php

/**
 * Description:  Find URLs in text and replace it with links.
 * Return:       HTML-output of the text with replacede URLs.
 *
 * Credit:       Gemini <https://gemini.google.com/>, ChatGPT <https://chatgpt.com/>
 */

function cbAutolink( $optionArray )
{
    $text           = $optionArray['text'] ?? '';
    $removeScheme   = !empty($optionArray['removeScheme']);
    $removeWww      = !empty($optionArray['removeWww']);
    $removeQuery    = !empty($optionArray['removeQuery']);
    $removeFragment = !empty($optionArray['removeFragment']);
    $cut            = !empty($optionArray['cut']);

    $pattern = '/\b((https?:\/\/)|(www\.))' .
               '([\da-z\.-]+)\.([a-z\.]{2,})' .
               '(:\d{1,5})?' .
               '([\/\w\.\-]*)' .
               '(\?(?:&amp;|&(?!#?\w+;)|[\w\-.~%=+,\/:@!*])*)?' .
               '(#[\w\-]+)?\b/i';

    return preg_replace_callback($pattern, function ($matches) use (
        $removeScheme,
        $removeWww,
        $removeQuery,
        $removeFragment,
        $cut
    ) {
        // Der Text kann bereits maskiert sein (&amp;): für parse_url zurückwandeln
        $url = html_entity_decode($matches[0], ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Stand im Text ein Schema? Nur dann kann es angezeigt werden
        $hadScheme = (bool) preg_match('#^https?://#i', $url);
        if( !$hadScheme ) {
            $url = 'https://' . $url;
        }

        $parts = parse_url($url);
        if( !isset($parts['host']) ) {
            return $matches[0];
        }

        // Angezeigter Text
        $host = $parts['host'];
        if( $removeWww ) {
            $host = preg_replace('/^www\./i', '', $host);
        }

        $display = ( $hadScheme && !$removeScheme ) ? $parts['scheme'] .'://' : '';
        $display .= $host;

        if( !$cut )
        {
            $display .= $parts['path'] ?? '';

            if( !$removeQuery && isset($parts['query']) && $parts['query'] !== '' ) {
                $display .= '?'. $parts['query'];
            }

            if( !$removeFragment && isset($parts['fragment']) && $parts['fragment'] !== '' ) {
                $display .= '#'. $parts['fragment'];
            }
        }

        // Klickbare URL ist immer vollständig
        return '<a href="'. htmlspecialchars($url, ENT_QUOTES, 'UTF-8') .'" target="_blank" rel="noopener noreferrer">'. htmlspecialchars($display, ENT_QUOTES, 'UTF-8') .'</a>';
    }, $text);
}

?>