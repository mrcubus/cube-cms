<?php

include_once C_BACKEND_PATH .'function/function.cbWorkflowTransitions.php';

/* Name des Übergangs von Status <from> nach <to> (null, wenn es keinen gibt) */
function cbWorkflowTransitionName(
    ?string $from,      # bisheriger Status (null/leer = neuer Beitrag)
    string $to          # gewünschter Status
): ?string
{
    $from = ( is_null($from) || $from === '' ) ? 'new' : $from;

    foreach( cbWorkflowTransitions() as $name => [$f, $t] ) {
        if( $f === $from && $t === $to ) {
            return $name;
        }
    }

    return null;
}

?>
