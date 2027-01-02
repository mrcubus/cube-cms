<?php

/* Index-Felder: cbPostSave() füllt sie aus den Feldern, die in der Index-Einstellung stehen */

include __DIR__ .'/lib.php';
require T_ROOT .'admin/src/autoload.php';

define('C_TABLEPREFIX', 'cube_');
define('C_BACKEND_PATH', T_ROOT .'admin/');
define('C_MEDIA_PATH', T_WORK .'media/');
define('C_MEDIA_SALT', 'x');
define('C_CACHE_PATH', T_WORK .'cache/');
ini_set('log_errors', '1');
ini_set('error_log', T_WORK .'php.log');
ini_set('display_errors', '0');

$pdo = tDatabase();

$fields = [
    1 => ['title', 'text', null],
    2 => ['url', 'text', null],
    3 => ['farbe', 'text', null],
    4 => ['anzahl', 'integer', null],
    5 => ['ort', 'coordinates', null],
    6 => ['idx', 'index', '["3","4","5"]'],
    7 => ['idx2', 'index', '["3"]'],
    8 => ['idxleer', 'index', null],
    9 => ['extra', 'text', null],
];
foreach( $fields as $id => [$name, $type, $index] ) {
    tInsert($pdo, 'fields', ['id' => $id, 'clientId' => 1, 'containerId' => 1, 'fieldname' => $name, 'type' => $type, 'index' => $index, 'edit' => 1, 'view' => 1]);
}

foreach( ['cbPostSave', 'cbContentContainerFields', 'cbCleanString'] as $function ) {
    include_once C_BACKEND_PATH ."function/function.$function.php";
}

$permission = ['clientId' => 1, 'ugcId' => 1, 'type' => 'admin'];
$allFields = cbContentContainerFields($pdo, $permission, 1);

$save = function(?int $id, array $values, array $order) use ( $pdo, $permission, $allFields, $fields )
{
    $content = [];
    foreach( $values as $fieldId => $value ) {
        $content[$id ?? 'new-1'][$fieldId] = ['content' => $value, 'type' => $fields[$fieldId][1], 'fieldname' => $fields[$fieldId][0]];
    }
    $structure = ['fieldsets' => [['rows' => [['blocks' => [$order]]]]]];
    $result = cbPostSave($pdo, $permission, [], ['action' => $id ? 'edit' : 'new', 'id' => $id], $content, [], $structure, $allFields, ['id' => 1, 'cachedrop' => 'disabled'], 'content');
    if( !is_numeric($result) ) {
        tCheck('Speichern', false, implode(' | ', tLog()));
        tDone();
    }
    return (int)$result;
};
$check = function(string $label, int $postId, int $fieldId, ?string $expected) use ( $pdo )
{
    $rows = $pdo->query("SELECT `content` FROM `cube_content` WHERE `postId` = $postId AND `fieldId` = $fieldId")->fetchAll(PDO::FETCH_COLUMN);
    tCheck($label, $rows === [$expected], ['ist' => $rows, 'soll' => $expected]);
};

$order = [1, 2, 3, 4, 5, 6, 7];
$values = [1 => 'T', 2 => 't-1', 3 => 'rot', 4 => '42', 5 => ['lat' => '48.5', 'lng' => '9.25', 'zoom' => '5']];

$id = $save(null, $values, $order);
$check('Neuer Beitrag: Text, Zahl, Koordinaten', $id, 6, 'rot 42 48.5 9.25');
$check('Neuer Beitrag: zweites Index-Feld', $id, 7, 'rot');

$values[3] = 'blau';
$save($id, $values, $order);
$check('Geändert', $id, 6, 'blau 42 48.5 9.25');
$check('Geändert: zweites Index-Feld', $id, 7, 'blau');

$save($id, $values, $order);
$check('Unverändert gespeichert', $id, 6, 'blau 42 48.5 9.25');

$empty = [3 => '', 4 => '', 5 => ['lat' => '', 'lng' => '', 'zoom' => '']] + $values;
$save($id, $empty, $order);
$check('Alle Felder geleert', $id, 6, null);

$empty[3] = 'grün & <b>fett</b>';
$save($id, $empty, $order);
$check('Wieder gefüllt', $id, 6, 'grün & <b>fett</b>');

$second = $save(null, [2 => 't-2', 3 => 'x'] + $empty, [...$order, 9]);
$check('Zweiter Beitrag', $second, 7, 'x');
$check('Erster Beitrag bleibt unberührt', $id, 7, 'grün & <b>fett</b>');

$third = $save(null, [2 => 't-3', 3 => 'x'] + $empty, [1, 2, 3, 8, 6]);
$check('Index ohne Einstellung bleibt leer', $third, 8, null);
$check('Index danach wird trotzdem gefüllt', $third, 6, 'x');

tCheck('Keine PHP-Meldungen', !tLog(), implode(' | ', tLog()));
tDone();
