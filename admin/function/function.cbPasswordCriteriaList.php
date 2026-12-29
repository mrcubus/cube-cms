<?php

/* Liste der Passwort-Kriterien ausgeben */

// Wird unter dem Feld für das neue Passwort angezeigt und per JavaScript (js/cb/passwordCriteria.js)
// beim Eintippen markiert. Die Regeln entsprechen cbPasswordRules().
function cbPasswordCriteriaList(
    array $lang,        # Sprachdatei
    string $id,         # ID der Liste (für aria-describedby)
    string $password,   # ID des Passwortfelds
    string $repeat,     # ID der Wiederholung
    string $indent = '' # Einrückung im HTML-Quelltext
): string
{
    $html = $indent . '<ul class="password-criteria" id="' . cbHtml($id) . '"' . cbPart('passwordCriteria', ['password' => $password, 'repeat' => $repeat]) . '>' . "\n";

    foreach( $lang['passwordCriteria'] as $rule => $text ) {
        $html .= $indent . '    <li data-rule="' . cbHtml($rule) . '">' . cbHtml($text) . '</li>' . "\n";
    }

    $html .= $indent . '</ul>' . "\n";

    return $html;
}

?>
