<?php

/* Erzeugt einen alphabetisch sortierten Query-String für die URL */

function cbPagination(
    $lang,          # Sprachdatei
    $array )
{
    if( is_array($array) )
    {
        ksort($array);

        return http_build_query($array);
    }
    else
    {
        return;
    }
}

?>