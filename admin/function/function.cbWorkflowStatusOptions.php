<?php

include_once C_BACKEND_PATH .'function/function.cbWorkflowTransitions.php';

/* Auswählbare Status eines Beitrags laut Workflow */

// $workflow: Ergebnis von cbWorkflowForContainer() (null = kein Workflow, dann nur der aktuelle Status)
// $current:  aktueller Status des Beitrags (null bei neuen Beiträgen bzw. Beiträgen ohne Status)
//
// Rückgabe: [Status => Bezeichnung]. Der aktuelle Status ist immer wählbar (= Status behalten).
// Übergänge „mit Freigabe“ sind wählbar und mit „(mit Freigabe)“ gekennzeichnet.
function cbWorkflowStatusOptions(
    array $lang,
    ?array $workflow,
    ?string $current
): array
{
    $options = [];
    $from = ( is_null($current) || $current === '' ) ? 'new' : $current;

    // Reihenfolge wie bisher: privat, Entwurf, aktiv, inaktiv
    foreach( ['private', 'draft', 'active', 'inactive'] as $status )
    {
        if( $status === $from ) {
            $options[$status] = $lang['workflow'][$status];
            continue;
        }

        foreach( cbWorkflowTransitions() as $transition => [$f, $t] )
        {
            if( $f === $from && $t === $status )
            {
                $mode = $workflow['transitions'][$transition] ?? 0;

                if( $mode == 1 ) {
                    $options[$status] = $lang['workflow'][$status];
                } elseif( $mode == 2 && !defined('C_API_REQUEST') ) {
                    // Über die API gibt es (noch) keine Freigaben: Übergänge „mit Freigabe“ sind dort nicht wählbar
                    $options[$status] = $lang['workflow'][$status] .' '. $lang['approval']['withApprovalSuffix'];
                }
            }
        }
    }

    return $options;
}

?>
