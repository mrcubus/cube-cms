<?php

/* Gemeinsames von contentedit.php und contentview.php: Texte, Daten, ein Feld mit Vorgaben, Vergleich mit der .txt */

include __DIR__ .'/lib.php';
require T_ROOT .'admin/src/autoload.php';

define('C_TABLEPREFIX', 'cube_');

// Mit $fakeUploads eine Kopie, in der jede vorhandene Datei als hochgeladen gilt: is_uploaded_file() kennt nur Dateien
// aus einem Formular
if( $fakeUploads ?? false ) {
    foreach( ['function', 'img/icon', 'lang'] as $directory ) {
        tCopy(T_ROOT .'admin/'. $directory, T_WORK .'admin/'. $directory);
    }
    foreach( glob(T_WORK .'admin/function/*.php') as $file ) {
        file_put_contents($file, str_replace('is_uploaded_file(', 'is_file(', file_get_contents($file)));
    }
}
define('C_BACKEND_PATH', ( $fakeUploads ?? false ? T_WORK : T_ROOT ) .'admin/');
define('C_BACKEND_URL', 'http://backend.test/');
define('C_FRONTEND_URL', 'http://frontend.test/');
define('C_MEDIA_PATH', T_WORK .'media/');
define('C_MEDIA_URL', 'http://media.test/');
define('C_MEDIA_SALT', 'x');
date_default_timezone_set('Europe/Berlin');
ini_set('log_errors', '1');
ini_set('error_log', T_WORK .'php.log');
ini_set('display_errors', '1');

// Diese Funktionen stehen in include/ini.php (die Datei selbst braucht config.php und eine Anmeldung)
foreach( ['cbIsJsonArray', 'cbSortArrayAlphabetical'] as $function ) {
    preg_match('/^function '. $function .'\(.*?^}/ms', file_get_contents(T_ROOT .'admin/include/ini.php'), $code);
    eval($code[0]);
}

foreach( ['cbHtml', 'cbBuildQuery', 'cbRenderSvg', 'cbSortAlphabet', 'cbSortAlphabetAssoc', 'cbBuildNestedParentArray', 'cbContentPath', 'cbContentContainerRead', 'cbContentContainerFields', 'cbContentContainerStructure', 'cbAutolink', 'cbPart'] as $function ) {
    include_once C_BACKEND_PATH ."function/function.$function.php";
}

/* Texte: statt der Übersetzung steht der Schlüssel im HTML, das "&" zeigt, ob maskiert wird */

include C_BACKEND_PATH .'lang/de-DE/language.php';
$replaceTexts = function(array $texts, string $prefix = '') use ( &$replaceTexts ): array
{
    foreach( $texts as $key => $text )
    {
        if( is_array($text) ) {
            $texts[$key] = $replaceTexts($text, "$prefix$key.");
        }
        elseif( !in_array($prefix . $key, ['decPoint', 'thousandsSep', 'floatReplace', 'collator']) ) {
            preg_match_all('/%(?:\d\$)?[sd]/', (string)$text, $m);
            $texts[$key] = '['. trim("$prefix$key ". implode(' ', $m[0])) .'&]';
        }
    }
    return $texts;
};
$lang = $replaceTexts($lang);

/* Daten: 1 = bearbeiteter Beitrag, 2 = Absatz, 3 = Linkziel, 4 = Medien, 5 = Absatz im Absatz */

$pdo = tDatabase();
$ids = ['clientId' => 1];

tInsert($pdo, 'workflow', $ids + ['id' => 1, 'name' => 'Standard', 'newDraft' => 1, 'newActive' => 2, 'draftActive' => 2, 'draftInactive' => 1, 'activeInactive' => 1]);
tInsert($pdo, 'workflow', $ids + ['id' => 2, 'name' => 'Rolle', 'newPrivate' => 1]);
tInsert($pdo, 'approval_process', $ids + ['id' => 1, 'name' => 'Freigabe']);
foreach( ['newActive', 'draftActive'] as $transition ) {
    tInsert($pdo, 'workflow_approval', ['workflowId' => 1, 'transition' => $transition, 'processId' => 1]);
}
tInsert($pdo, 'role_workflow', ['roleId' => 7, 'containerId' => 1, 'workflowId' => 2]);

foreach( [1 => 'content', 2 => 'content', 3 => 'content', 4 => 'media', 5 => 'content'] as $id => $type ) {
    tInsert($pdo, 'content_container', $ids + ['id' => $id, 'type' => $type, 'name' => "Container $id", 'cachedrop' => 'optional', 'defaultWorkflow' => $id === 1 ? 1 : null]);
}
foreach( [
    [30, 3, 'Berta & Co', null, 'active', 1], [31, 3, 'Kind <b>', 30, 'draft', 1], [32, 3, 'Enkel', 31, 'inactive', 1], [33, 3, 'Anton', null, 'active', 1],
    [34, 3, 'Privat eigen', null, 'private', 1], [35, 3, 'Privat fremd', null, 'private', 2], [36, 3, null, null, null, 1], [37, 3, 'Verwaist', 99, 'active', 1],
    [40, 4, 'Medium', null, 'active', 1], [50, 1, 'Beitrag', null, 'draft', 1], [51, 1, 'Unterbeitrag', 50, 'active', 1], [52, 1, 'Anderer', null, 'active', 1],
] as [$id, $containerId, $title, $parentId, $workflow, $createdBy] ) {
    tInsert($pdo, 'posts', $ids + ['id' => $id, 'containerId' => $containerId, 'title' => $title, 'parentId' => $parentId, 'workflow' => $workflow, 'createdBy' => $createdBy]);
}
tInsert($pdo, 'posts', $ids + ['id' => 38, 'containerId' => 3, 'title' => 'Gelöscht', 'workflow' => 'active', 'createdBy' => 1, 'deleted' => '2026-01-01 10:00:00']);
tInsert($pdo, 'posts', ['clientId' => 2, 'id' => 39, 'containerId' => 3, 'title' => 'Anderer Mandant', 'workflow' => 'active', 'createdBy' => 1]);

foreach( [['Vorlage & A', 'code', '[1]', null], ['Vorlage B', 'code', '[1,3]', null], ['Nur für 3', 'code', '[3]', null], ['Gelöscht', 'code', '[1]', '2026-01-01 10:00:00']] as $i => [$label, $type, $selectable, $deleted] ) {
    tInsert($pdo, 'template', $ids + ['id' => $i + 1, 'type' => $type, 'label' => $label, 'filename' => "v$i", 'random' => 'r', 'selectable' => $selectable, 'deleted' => $deleted]);
}

// Felder der Absätze; die Felder des bearbeiteten Beitrags entstehen erst in den einzelnen Fällen
foreach( [
    [20, 2, 'text', 'titel', []], [21, 2, 'date', 'datum', ['time' => 1]], [22, 2, 'relation', 'unter', ['mode' => 'embed', 'containers' => '["5"]']], [23, 2, 'text', 'unsichtbar', ['edit' => null]], [24, 2, 'select', 'workflow', ['mode' => 'select']],
    [25, 5, 'integer', 'zahl', []], [26, 4, 'text', 'titel', []], [27, 4, 'text', 'autor', []],
    [90, 3, 'text', 'leer', []],
] as [$id, $containerId, $type, $name, $values] ) {
    tInsert($pdo, 'fields', $values + $ids + ['id' => $id, 'containerId' => $containerId, 'type' => $type, 'fieldname' => $name, 'label' => ucfirst($name), 'edit' => 1, 'view' => 1, 'height' => 1, 'width' => 100, 'widthUnit' => 'percent']);
}
$structures = [
    2 => ['tabs' => ['a' => 'Text', 'b' => 'Mehr'], 'fieldsets' => ['a' => ['rows' => [['headline' => null, 'blocks' => [[20, 21]]]]], 'b' => ['rows' => [['headline' => null, 'blocks' => [[22, 23, 24]]]]]]],
    5 => ['tabs' => ['a' => 'Zahl'], 'fieldsets' => ['a' => ['rows' => [['headline' => null, 'blocks' => [[25]]]]]]],
    4 => ['tabs' => ['a' => 'Bild', 'b' => 'Autor'], 'fieldsets' => ['a' => ['rows' => [['headline' => null, 'blocks' => [[26]]]]], 'b' => ['rows' => [['headline' => null, 'blocks' => [[27]]]]]]],
];
foreach( $structures as $containerId => $value ) {
    $pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = ?')->execute([json_encode($value), $containerId]);
}

mkdir(C_MEDIA_PATH .'1', 0777, true);
imagepng(imagecreatetruecolor(4, 3), C_MEDIA_PATH .'1/bild.png');
file_put_contents(C_MEDIA_PATH .'1/text.txt', 'Text');
tInsert($pdo, 'content', $ids + ['containerId' => 1, 'postId' => 50, 'fieldId' => 10, 'type' => 'upload', 'content' => '1/text.txt']);

$admin = ['clientId' => 1, 'ugcId' => 1, 'type' => 'admin'];
$user = ['type' => 'user', 'roleId' => 7, 'content' => ['view' => [3]], 'media' => ['view' => null], 'group' => ['view' => [4]]] + $admin;
$userAll = ['media' => ['view' => [4]]] + $user;

// Ein Feld mit den Vorgaben der Datenbank, "readonly" usw. sind also NULL
$base = ['id' => 10, 'fieldname' => 'feld', 'label' => 'Label & <b>'] + cbContentContainerFields($pdo, $admin, 3)['all'][90];

/* Hilfen */

// Symbole durch ihren Namen ersetzen, sonst stünde bei jeder Änderung an einem Symbol etwas anderes im Vergleich
$icons = [];
foreach( glob(C_BACKEND_PATH .'img/icon/*.svg') as $file ) {
    $icons[trim(str_replace("\r\n", "\n", file_get_contents($file)))] = '{Symbol '. basename($file, '.svg') .'}';
}

$messages = [];
set_error_handler(function(int $level, string $message) use ( &$messages ): bool {
    $messages[] = "PHP: $message";
    return true;
});

// Meldungen des letzten Aufrufs hinter das HTML hängen, Symbole durch ihre Namen ersetzen
function tFieldHtml(string $html): string
{
    global $messages, $icons;

    foreach( file(T_WORK .'php.log', FILE_IGNORE_NEW_LINES) as $line ) {
        $messages[] = str_replace(T_DB, 'DB', preg_replace('/^\[.*?\] /', '', $line));
    }
    $html = strtr(str_replace("\r\n", "\n", $html), $icons);
    $messages = str_replace(T_WORK, '', $messages);
    return rtrim($html . implode("\n", $messages));
}

// Tabelle für die Dauer von $run umbenennen, damit jede Abfrage darauf scheitert
function tBroken(string $table, callable $run): void
{
    global $pdo;

    $pdo->exec("RENAME TABLE `cube_$table` TO `cube_{$table}_weg`");
    $run();
    $pdo->exec("RENAME TABLE `cube_{$table}_weg` TO `cube_$table`");
}
