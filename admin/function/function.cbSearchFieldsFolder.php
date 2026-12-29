<?php

/* Durchsuchbare Felder: Beitragsarten, Medien-Ordner, Gruppen, Regel- und Template-Ordner */

// Aufruf und Aufbau von $context: siehe cbSearchFields()
function cbSearchFieldsFolder(
    array $context
): array
{
    $lang = $context['lang'];
    $onOff = ['enabled' => $lang['enabled'], 'disabled' => $lang['disabled']];

    $fields = cbSearchFieldsHistory($lang) + [
        'comment'      => ['name' => $lang['label']['comment'], 'type' => 'text'],
        'id'           => ['name' => $lang['label']['id'], 'type' => 'integer'],
        'itemsPerPage' => ['name' => $lang['label']['itemsPerPage'], 'type' => 'select', 'options' => ['10' => 10, '25' => 25, '50' => 50, '100' => 100]],
        'name'         => ['name' => $lang['label']['name'], 'type' => 'text'],
        'order'        => ['name' => $lang['label']['order'], 'type' => 'select', 'options' => ['asc' => $lang['asc'], 'desc' => $lang['desc']]],
        'sort'         => ['name' => $lang['label']['sortBy'], 'type' => 'select', 'options' => [
            'changed'   => $lang['sortBy']['changed'],
            'changedBy' => $lang['sortBy']['changedBy'],
            'created'   => $lang['sortBy']['created'],
            'createdBy' => $lang['sortBy']['createdBy'],
            'id'        => $lang['sortBy']['id'],
            'name'      => $lang['sortBy']['name']
        ]],
        'trash'        => ['name' => $lang['label']['trash'], 'type' => 'select', 'options' => $onOff],
        'visibility'   => ['name' => $lang['label']['visibility'], 'type' => 'select', 'options' => ['hidden' => $lang['hidden'], 'visible' => $lang['visible']]]
    ];

    // Gruppen und Regeln haben keine Versionen
    if( !in_array($context['area'], ['settingsGroup', 'settingsRule']) ) {
        $fields['versionControl'] = ['name' => $lang['label']['versionControl'], 'type' => 'select', 'options' => ['forced' => $lang['forced'], 'disabled' => $lang['disabled'], 'optional' => $lang['optional']]];
    }

    return $fields + match( $context['area'] ) {
        'settingsContent', 'settingsMedia' => cbSearchFieldsFolderContainer($context),
        'settingsGroup' => [
            'status' => ['name' => $lang['label']['status'], 'type' => 'select', 'options' => ['active' => $lang['active'], 'inactive' => $lang['inactive']]]
        ] + cbSearchFieldsFolderSelect($context, 'role', $lang['label']['role'], 'role', 'name'),
        'settingsTemplate' => [
            'caching' => ['name' => $lang['label']['caching'], 'type' => 'select', 'options' => $onOff]
        ],
        default => []
    };
}

// Nur Beitragsarten und Medien-Ordner
function cbSearchFieldsFolderContainer(
    array $context
): array
{
    $lang = $context['lang'];
    $cachedrop = $lang['content']['cachedrop'];

    return [
        'cachedrop' => ['name' => $lang['label']['cachedrop'], 'type' => 'select', 'options' => ['forced' => $cachedrop['forced'], 'never' => $cachedrop['never'], 'optional' => $cachedrop['optional']]]
    ]
    + cbSearchFieldsFolderSelect($context, 'defaultTemplate', $lang['label']['defaultTemplate'], 'template', 'label', ' AND `default` IS NOT NULL')
    + cbSearchFieldsFolderSelect($context, 'defaultWorkflow', $lang['label']['defaultWorkflow'], 'workflow', 'name');
}

// Auswahl aus den Einträgen des Mandanten. Gibt es keine, fehlt das Feld.
function cbSearchFieldsFolderSelect(
    array $context,
    string $field,
    string $name,
    string $table,      # Tabelle ohne Präfix
    string $column,     # Spalte mit der Beschriftung
    string $where = ''  # Weitere Bedingung
): array
{
    $options = cbSearchFieldsList(
        $context,
        "SELECT `id`, `$column` FROM `". C_TABLEPREFIX ."$table` WHERE `clientId` = ? AND `deleted` IS NULL$where",
        [$context['clientId']]
    );

    return $options ? [$field => ['name' => $name, 'type' => 'select', 'options' => $options]] : [];
}

?>