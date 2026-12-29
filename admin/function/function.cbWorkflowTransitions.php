<?php

/* Übergänge eines Workflows (Spalte in cube_workflow => [von, nach]) */

// Werte der Spalten: NULL = nicht erlaubt, 1 = direkt, 2 = mit Freigabe (Prozess in workflow_approval).
// 'checkin' ist kein Statuswechsel, sondern die Übernahme einer Arbeitskopie (siehe post_checkout).
function cbWorkflowTransitions(): array
{
    return [
        'newPrivate'      => ['new', 'private'],
        'newDraft'        => ['new', 'draft'],
        'newActive'       => ['new', 'active'],
        'newInactive'     => ['new', 'inactive'],
        'privateDraft'    => ['private', 'draft'],
        'privateActive'   => ['private', 'active'],
        'privateInactive' => ['private', 'inactive'],
        'draftActive'     => ['draft', 'active'],
        'draftInactive'   => ['draft', 'inactive'],
        'activeDraft'     => ['active', 'draft'],
        'activeInactive'  => ['active', 'inactive'],
        'inactiveDraft'   => ['inactive', 'draft'],
        'inactiveActive'  => ['inactive', 'active'],
        'checkin'         => [null, null]
    ];
}

?>
