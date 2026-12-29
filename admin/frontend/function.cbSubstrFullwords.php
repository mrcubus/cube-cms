<?php

/* Text auf maximale Zeichenanzahl kürzen, ohne Wörter zu zerschneiden */

function cbSubstrFullwords(
    string $text,
    int $maxLength
)
{
    if( $maxLength <= 0 ) {
        return '';
    }

    // Text passt komplett, nichts zu kürzen
    if( mb_strlen($text, 'UTF-8') <= $maxLength ) {
        return $text;
    }

    // Auf maximale Länge (in Zeichen, nicht Bytes) kürzen
    $trimmedText = mb_substr($text, 0, $maxLength, 'UTF-8');

    // Direkt nach dem Schnitt folgt ein Leerzeichen: das letzte Wort ist vollständig
    if( preg_match('/^\s/u', mb_substr($text, $maxLength, 1, 'UTF-8')) ) {
        return rtrim($trimmedText);
    }

    // Bis zum letzten Whitespace (Leerzeichen, Tab, Zeilenumbruch) zurückgehen
    if( preg_match('/^(.*)\s\S*$/su', $trimmedText, $m) && $m[1] !== '' ) {
        return rtrim($m[1]);
    }

    // Kein Trennzeichen vorhanden: das Wort ist länger als die maximale Länge, harter Schnitt
    return $trimmedText;
}

?>