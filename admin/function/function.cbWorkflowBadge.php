<?php

/* Badge für den Status eines Beitrags (wie in den Übersichten) */

// $status: Wert aus cbWorkflowCaseSql(), Unbekanntes gilt als privat
function cbWorkflowBadge(
    array $lang,    # Sprachdatei
    string $status  # active, inactive, draft, planned, expired, unplanned, private
): string
{
    $classes = [
        'active'    => 'green badge-online',
        'inactive'  => 'lightgrey badge-inactive',
        'draft'     => 'lightbrown badge-draft',
        'planned'   => 'azure badge-planned',
        'expired'   => 'grey badge-expired',
        'unplanned' => 'fuchsia badge-offline',
        'private'   => 'black badge-private'
    ];

    $status = isset($classes[$status]) ? $status : 'private';

    return '<span class="badge badge-'. $classes[$status] .'">'. cbHtml($lang['status'][$status] ?? $status) .'</span>';
}

?>
