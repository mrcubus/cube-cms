<?php

/* Durchsuchbare Felder: Benutzer und Superadmins */

// Aufruf und Aufbau von $context: siehe cbSearchFields()
function cbSearchFieldsUser(
    array $context
): array
{
    include_once C_BACKEND_PATH .'function/function.cbLanguages.php';

    $lang = $context['lang'];
    $isUser = $context['area'] == 'user';
    $status = ['active' => $lang['status']['active'], 'inactive' => $lang['status']['inactive']];

    $fields = cbSearchFieldsHistory($lang, cbSearchFieldsPersons($context, $isUser ? ['superadmin', 'admin', 'user'] : ['superadmin'])) + [
        'city'         => ['name' => $lang['label']['city'], 'type' => 'text'],
        'dateFormat'   => ['name' => $lang['label']['dateFormat'], 'type' => 'select', 'options' => $lang['dateFormat']],
        'department'   => ['name' => $lang['label']['department'], 'type' => 'text'],
        'email'        => ['name' => $lang['label']['email'], 'type' => 'text'],
        'emailPending' => ['name' => $lang['label'][$isUser ? 'emailPending' : 'emailPending2'], 'type' => 'boolean'],
        'firstname'    => ['name' => $lang['label']['firstname'], 'type' => 'text'],
        'hnr'          => ['name' => $lang['label']['hnr'], 'type' => 'text'],
        'id'           => ['name' => $lang['label']['id'], 'type' => $isUser ? 'text' : 'integer'],
        'language'     => ['name' => $lang['label']['language'], 'type' => 'select', 'options' => cbLanguages($context['pdo']) ?? []],
        'lastname'     => ['name' => $lang['label']['lastname'], 'type' => 'text'],
        'organization' => ['name' => $lang['label']['organization'], 'type' => 'text'],
        'phone'        => ['name' => $lang['label']['phone'], 'type' => 'text'],
        'position'     => ['name' => $lang['label']['position'], 'type' => 'text'],
        'postalCode'   => ['name' => $lang['label']['postalCode'], 'type' => 'text'],
        'status'       => ['name' => $lang['label']['status'], 'type' => 'select', 'options' => $status],
        'street'       => ['name' => $lang['label']['street'], 'type' => 'text'],
        'timeFormat'   => ['name' => $lang['label']['timeFormat'], 'type' => 'select', 'options' => $lang['timeFormat']],
        'verified'     => ['name' => $lang['label']['emailVerified'], 'type' => 'boolean']
    ];

    if( $isUser )
    {
        $fields['status']['options']['unconfirmed'] = $lang['status']['unconfirmed'];

        $fields += [
            'lastAction' => ['name' => $lang['label']['lastAction'], 'type' => 'datetime'],
            'lastLogin'  => ['name' => $lang['label']['lastLogin'], 'type' => 'datetime'],
            'type'       => ['name' => $lang['label']['type'], 'type' => 'select', 'options' => ['admin' => $lang['user']['type']['admin'], 'user' => $lang['user']['type']['user']]]
        ];
    }

    return $fields;
}

?>