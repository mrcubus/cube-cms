<?php

/* Regeln: Prüfen, ob eine zugewiesene Regel angewendet werden soll */

// Herkunft der aktuellen Änderung: 'api' (API-Endpoints definieren C_API_REQUEST) oder 'backend'
function cbRequestSource(): string
{
    return ( defined('C_API_REQUEST') && C_API_REQUEST === true ) ? 'api' : 'backend';
}

// Prüft Modus und "Anwenden auf" einer Regel-Zuweisung (content_container_rules)
//
//   mode:  always  = bei jeder Änderung
//          api     = nur bei Änderungen über die API
//          backend = nur bei Änderungen eines Benutzers im Backend
//
//   apply: always  = egal, ob das Feld ein- oder ausgeblendet ist (älter auch "all")
//          visible = nur, wenn das Feld eingeblendet ist
//          hidden  = nur, wenn das Feld ausgeblendet ist
//
// Unbekannte oder leere Werte werden wie "always" behandelt (bisheriges Verhalten).
function cbRuleApplies( array $rule, bool $fieldVisible ): bool
{
    $mode = $rule['mode'] ?? 'always';

    if( in_array( $mode, ['api', 'backend'], true ) && $mode !== cbRequestSource() ) {
        return false;
    }

    $apply = $rule['apply'] ?? 'always';

    if( $apply === 'visible' && !$fieldVisible ) {
        return false;
    }

    if( $apply === 'hidden' && $fieldVisible ) {
        return false;
    }

    return true;
}

?>
