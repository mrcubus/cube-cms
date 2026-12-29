<?php

/**
 * Erzeugt einen alphabetisch sortierten Query-String für die URL
 *
 * @param array $array Das Array mit den Parametern für den Query-String.
 * @return string|null Der erstellte Query-String oder null, wenn die Eingabe kein Array ist.
 */

function cbBuildQuery( array $array )
{
    ksort($array);
    return http_build_query($array);
}

?>