<?php

/* Durchsuchbare Felder: Templates, Abfragen und Regeln */

// Aufruf und Aufbau von $context: siehe cbSearchFields()
function cbSearchFieldsTemplate(
    array $context
): array
{
    $lang = $context['lang'];

    $fields = cbSearchFieldsHistory($lang, cbSearchFieldsPersons($context, ['admin', 'user'])) + [
        'comment' => ['name' => $lang['label']['comment'], 'type' => 'text']
    ];

    if( $context['area'] == 'rule' ) {
        return $fields + [
            'function' => ['name' => $lang['label']['filename'], 'type' => 'text'],
            'name'     => ['name' => $lang['label']['name'], 'type' => 'text']
        ];
    }

    $containers = cbSearchFieldsTemplateContainers($context);

    return $fields + [
        'cachetime'         => ['name' => $lang['label']['cachetime2'], 'type' => 'text'],
        'code'              => ['name' => $lang['label']['code'], 'type' => 'text'],
        'contentContainers' => ['name' => $lang['search']['templateContentContainers'], 'type' => 'select', 'options' => $containers['content']],
        'filename'          => ['name' => $lang['label']['filename'], 'type' => 'text'],
        'id'                => ['name' => $lang['label']['id'], 'type' => 'integer'],
        'label'             => ['name' => $lang['label']['label'], 'type' => 'text'],
        'mediaContainers'   => ['name' => $lang['search']['templateMediaContainers'], 'type' => 'select', 'options' => $containers['media']],
        'type'              => ['name' => $lang['label']['type'], 'type' => 'select', 'options' => cbSortAlphabet(['code' => $lang['template']['type']['code'], 'query' => $lang['template']['type']['query']])]
    ];
}

// Beitragsarten und Medien-Ordner des Mandanten, sortiert und eingerückt wie im Baum: ['content' => [...], 'media' => [...]]
function cbSearchFieldsTemplateContainers(
    array $context
): array
{
    include_once C_BACKEND_PATH .'function/function.cbBuildNestedParentArray.php';

    $containers = ['content' => [], 'media' => []];

    try {
        foreach( ( new Cube\Template\TemplateRepository($context['pdo'], C_TABLEPREFIX, (int)$context['clientId']) )->containers() as $row ) {
            $containers[$row['type'] == 'content' ? 'content' : 'media'][$row['id']] = $row;
        }
    } catch( PDOException $e ) {
        error_log('PDO error cbSearchFieldsTemplate: '. $e->getMessage());
    }

    return array_map(function(array $rows) use ( $context ): array {
        $tree = cbBuildNestedParentArray($rows, $context['lang'], null);
        cbSortNestedParentArray($tree, 'title', 'asc');

        return cbBuildFlatParentArray($tree);
    }, $containers);
}

?>