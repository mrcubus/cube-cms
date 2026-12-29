<?php

/* Element mit einem JavaScript-Baustein aus js/cb verbinden */

// Gibt die Attribute für das Element zurück, mit Leerzeichen davor: '<ul'. cbPart('checkAll') .'>'
// Die Angaben kommen im Baustein als zweiter Parameter an, siehe js/cb/start.js.
function cbPart(
    string $name,        # Name der Datei ohne .js
    array $options = []  # Angaben aus PHP
): string
{
    return ' data-cb="'. cbHtml($name) .'"'. ( $options ? ' data-cb-options="'. cbHtml(json_encode($options, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) .'"' : '' );
}

?>