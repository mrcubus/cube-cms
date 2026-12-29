<?php

/* Durchsuchbare Felder: Rollen, Workflows, API-Zugänge und Mandanten */

// Aufruf und Aufbau von $context: siehe cbSearchFields()
function cbSearchFieldsSettings(
    array $context
): array
{
    $lang = $context['lang'];

    $fields = cbSearchFieldsHistory($lang) + [
        'comment' => ['name' => $lang['label']['comment'], 'type' => 'text'],
        'id'      => ['name' => $lang['label']['id'], 'type' => 'integer'],
        'name'    => ['name' => $lang['label']['name'], 'type' => 'text']
    ];

    return $fields + match( $context['area'] ) {
        'settingsApi' => [
            'issuer' => ['name' => $lang['label']['apiIssuer'], 'type' => 'text']
        ],
        'settingsClient' => [
            'domain'   => ['name' => $lang['label']['domain'], 'type' => 'text'],
            'port'     => ['name' => $lang['label']['port'], 'type' => 'text'],
            'protocol' => ['name' => $lang['label']['protocol'], 'type' => 'text'],
            'status'   => ['name' => $lang['label']['status'], 'type' => 'select', 'options' => ['active' => $lang['active'], 'inactive' => $lang['inactive']]]
        ],
        default => []
    };
}

?>