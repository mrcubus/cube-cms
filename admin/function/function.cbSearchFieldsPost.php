<?php

use Cube\Field\FieldLabel;

/* Durchsuchbare Felder: Beiträge und Medien */

// Aufruf und Aufbau von $context: siehe cbSearchFields()
function cbSearchFieldsPost(
    array $context
): array
{
    $lang = $context['lang'];

    // Diese Angaben hat jeder Beitrag, eigene Felder mit demselben Namen ersetzen sie nicht
    $fields = cbSearchFieldsHistory($lang, ['type' => 'lookup']) + [
        'id' => ['name' => $lang['label']['id'], 'type' => 'integer']
    ];

    try {
        foreach( cbSearchFieldsPostRows($context) as $row ) {
            $name = $row['fieldname'];
            $field = cbSearchFieldsPostField($context, $row);

            // Dasselbe Auswahlfeld in mehreren Containern: Werte aus allen anbieten
            if( isset($fields[$name]['options'], $field['options']) ) {
                $fields[$name]['options'] += $field['options'];
            }

            $fields += [$name => $field];
        }
    } catch( PDOException $e ) {
        error_log('PDO error cbSearchFieldsPost: '. $e->getMessage());
    }

    // Spalten von Medien-Einträgen (direkt in cube_posts, Auswertung in Post\PostCriteria)
    if( $context['area'] == 'media' ) {
        $fields += [
            'filesize' => ['name' => $lang['label']['filesizeKb'], 'type' => 'integer'],
            'width'    => ['name' => $lang['label']['widthPx'], 'type' => 'integer'],
            'height'   => ['name' => $lang['label']['heightPx'], 'type' => 'integer']
        ];
    }

    return $fields;
}

// Felder, die in der Struktur der Container vorkommen. Ein Name kann in mehreren Containern vorkommen.
function cbSearchFieldsPostRows(
    array $context
): array
{
    $containerIds = array_values((array)$context['containerId']);

    if( !$containerIds ) {
        return [];
    }

    $list = fn(array $values) => implode(', ', array_fill(0, count($values), '?'));

    $stmt = $context['pdo']->prepare("SELECT `structure` FROM `". C_TABLEPREFIX ."content_container` WHERE `clientId` = ? AND `deleted` IS NULL AND `visibility` = 'visible' AND `id` IN(". $list($containerIds) .")");
    $stmt->execute([$context['clientId'], ...$containerIds]);

    $fieldIds = [];

    foreach( $stmt->fetchAll(PDO::FETCH_COLUMN) as $structure )
    {
        // Neue Container haben noch keine Struktur
        foreach( json_decode((string)$structure, true)['fieldsets'] ?? [] as $fieldset ) {
            foreach( $fieldset['rows'] ?? [] as $row ) {
                foreach( $row['blocks'] ?? [] as $block ) {
                    array_push($fieldIds, ...array_values($block ?: []));
                }
            }
        }
    }

    if( !$fieldIds ) {
        return [];
    }

    $stmt = $context['pdo']->prepare("SELECT `id`, `type`, `fieldname`, `label`, `time`, `selectItems` FROM `". C_TABLEPREFIX ."fields` WHERE `clientId` = ? AND `id` IN(". $list($fieldIds) .") AND `type` IN('select', 'checkbox', 'date', 'float', 'integer', 'index', 'coordinates', 'link', 'relation', 'text', 'thumbnail', 'upload') ORDER BY `id`");
    $stmt->execute([$context['clientId'], ...$fieldIds]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function cbSearchFieldsPostField(
    array $context,
    array $row       # Zeile aus der Tabelle fields
): array
{
    $field = [
        'name' => FieldLabel::of($row['fieldname'], $row['label']),
        'id' => $row['id'],
        'type' => match( true ) {
            $row['type'] == 'checkbox' => 'boolean',
            $row['type'] == 'date' && $row['time'] !== null => 'datetime',
            default => $row['type']
        },
        'fieldname' => $row['fieldname']
    ];

    if( $row['fieldname'] == 'workflow' )
    {
        $status = $context['lang']['status'];

        foreach( ['active', 'inactive', 'private', 'draft', 'planned', 'expired', 'unplanned'] as $key ) {
            $field['options'][$key] = $status[$key];
        }
    }
    elseif( $row['fieldname'] == 'template' ) {
        $field['options'] = cbSearchFieldsPostTemplates($context);
    }
    elseif( $row['type'] == 'select' )
    {
        $field['options'] = [];

        // Je Zeile ein Eintrag: Wert=Beschriftung
        foreach( explode("\n", (string)$row['selectItems']) as $line )
        {
            [$key, $label] = array_map('trim', explode('=', $line, 2)) + [1 => ''];

            if( $key !== '' ) {
                $field['options'][$key] = $label !== '' ? $label : $key;
            }
        }
    }

    return $field;
}

// Templates, die in einem der Container zur Auswahl stehen, mit einem leeren ersten Eintrag
function cbSearchFieldsPostTemplates(
    array $context
): array
{
    $containerIds = array_values((array)$context['containerId']);

    $templates = cbSearchFieldsList(
        $context,
        "SELECT `id`, CONCAT(`filename`, ' (', COALESCE(`label`, ''), ')') FROM `". C_TABLEPREFIX ."template` WHERE `deleted` IS NULL AND `clientId` = ? AND ( ". implode(' OR ', array_fill(0, count($containerIds), 'JSON_CONTAINS(`selectable`, ?)')) ." )",
        [$context['clientId'], ...$containerIds]
    );

    return [0 => $context['lang']['content']['emptyOption']] + cbSortAlphabet($templates);
}

?>