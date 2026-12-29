<?php

/* Formatiert einen mit Pipes getrennten String in eckige Klammern zur Nutzung in Formularen */

function cbContentPath( mixed $string ): string
{
    $string = '['. implode('][', explode('|', trim($string, '|') ) ) .']';

    return $string;
}

?>