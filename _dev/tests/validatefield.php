<?php

/* cbValidateField(): Ergebnis der Prüfung je Feldtyp, mit validatefield.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\validatefield.php neu
// schreibt validatefield.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.

include __DIR__ .'/lib.php';
require T_ROOT .'admin/src/autoload.php';

define('C_TABLEPREFIX', 'cube_');
define('C_BACKEND_PATH', T_WORK .'admin/');
define('C_MEDIA_PATH', T_WORK .'media/');
define('C_RULE_PATH', T_WORK .'rules/');
date_default_timezone_set('Europe/Berlin');
ini_set('log_errors', '1');
ini_set('error_log', T_WORK .'php.log');
ini_set('display_errors', '1');

// Kopie, in der jede vorhandene Datei als hochgeladen gilt: is_uploaded_file() kennt nur Dateien aus einem Formular
tCopy(T_ROOT .'admin/function', C_BACKEND_PATH .'function');
foreach( glob(C_BACKEND_PATH .'function/*.php') as $file ) {
    $code = file_get_contents($file);
    if( str_contains($code, 'is_uploaded_file(') ) {
        file_put_contents($file, str_replace('is_uploaded_file(', 'is_file(', $code));
    }
}
foreach( ['cbBuildNestedParentArray', 'cbBuildFlatParentArray', 'cbCleanString', 'cbContentContainerFields', 'cbContentContainerRead', 'cbContentContainerStructure', 'cbValidateDate', 'cbValidateField', 'cbValidatePost', 'cbSortAlphabet', 'cbSortAlphabetAssoc', 'cbSortNestedParentArray'] as $function ) {
    if( is_file(C_BACKEND_PATH ."function/function.$function.php") ) {
        include_once C_BACKEND_PATH ."function/function.$function.php";
    }
}

/* Texte: statt der Übersetzung steht der Schlüssel mit den eingesetzten Werten im Ergebnis */

include T_ROOT .'admin/lang/de-DE/language.php';
foreach( $lang['content']['error'] as $key => $text ) {
    preg_match_all('/%(?:\d\$)?[sd]/', $text, $m);
    $lang['content']['error'][$key] = trim("Text $key: ". implode(' | ', $m[0]), ': ');
}

/* Daten: Container 1 = bearbeiteter Beitrag 50, 2 = Absatz, 3 = Linkziele, 5 = Absatz im Absatz */

$pdo = tDatabase();
$ids = ['clientId' => 1];

tInsert($pdo, 'workflow', $ids + ['id' => 1, 'name' => 'Standard', 'newDraft' => 1, 'newActive' => 2, 'draftActive' => 2, 'draftInactive' => 1]);
tInsert($pdo, 'workflow', $ids + ['id' => 2, 'name' => 'Rolle', 'newPrivate' => 1]);
tInsert($pdo, 'approval_process', $ids + ['id' => 1, 'name' => 'Freigabe']);
foreach( ['newActive', 'draftActive'] as $transition ) {
    tInsert($pdo, 'workflow_approval', ['workflowId' => 1, 'transition' => $transition, 'processId' => 1]);
}
tInsert($pdo, 'role_workflow', ['roleId' => 7, 'containerId' => 1, 'workflowId' => 2]);

foreach( [1, 2, 3, 5] as $id ) {
    tInsert($pdo, 'content_container', $ids + ['id' => $id, 'type' => 'content', 'name' => "Container $id", 'cachedrop' => 'optional', 'defaultWorkflow' => $id === 1 ? 1 : null]);
}
foreach( [
    [30, 3, 'Berta', null, 'active', 1, null], [31, 3, 'Kind', 30, 'draft', 1, null], [33, 3, 'Anton', null, 'active', 1, null], [38, 3, 'Gelöscht', null, 'active', 1, 1],
    [50, 1, 'Beitrag', null, 'draft', 1, null], [51, 1, 'Unterbeitrag', 50, 'active', 1, null], [52, 1, 'Anderer', null, 'active', 1, null], [53, 1, 'Privat eigen', null, 'private', 1, null], [54, 1, 'Privat fremd', null, 'private', 2, null],
] as [$id, $containerId, $title, $parentId, $workflow, $createdBy, $deleted] ) {
    tInsert($pdo, 'posts', $ids + ['id' => $id, 'containerId' => $containerId, 'title' => $title, 'parentId' => $parentId, 'workflow' => $workflow, 'createdBy' => $createdBy, 'deleted' => $deleted, 'url' => "url-$id"]);
}
foreach( [['Vorlage', 'code', '[1]', null], ['Nur für 3', 'code', '[3]', null], ['Gelöscht', 'code', '[1]', 1]] as $i => [$label, $type, $selectable, $deleted] ) {
    tInsert($pdo, 'template', $ids + ['id' => $i + 1, 'type' => $type, 'label' => $label, 'filename' => "v$i", 'random' => 'r', 'selectable' => $selectable, 'deleted' => $deleted]);
}
foreach( [
    [20, 2, 'text', 'titel', ['notEmpty' => 1, 'unique' => 1]], [21, 2, 'text', 'url', []], [22, 2, 'relation', 'unter', ['mode' => 'embed', 'containers' => '["5"]']],
    [23, 2, 'integer', 'nummer', ['unique' => 1]], [24, 2, 'upload', 'datei', ['filetypeAllowed' => 'txt']],
    [25, 5, 'integer', 'zahl', ['valueMax' => 5]], [90, 3, 'text', 'leer', []],
] as [$id, $containerId, $type, $name, $values] ) {
    tInsert($pdo, 'fields', $values + $ids + ['id' => $id, 'containerId' => $containerId, 'type' => $type, 'fieldname' => $name, 'label' => ucfirst($name), 'edit' => 1, 'view' => 1]);
}
foreach( [2 => [[20, 21], [22, 23, 24]], 5 => [[25]]] as $containerId => $blocks ) {
    $pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = ?')->execute([json_encode(['tabs' => ['a' => 'Text'], 'fieldsets' => ['a' => ['rows' => [['headline' => null, 'blocks' => $blocks]]]]]), $containerId]);
}

// Vorhandene Dateien und Werte. Feld 10 ist das geprüfte Feld; 50 = eigener Beitrag, 52 = anderer, 53 = privat
mkdir(C_MEDIA_PATH .'1', 0777, true);
mkdir(T_WORK .'upload');
imagepng(imagecreatetruecolor(4, 3), T_WORK .'upload/bild');
file_put_contents(T_WORK .'upload/text', str_repeat('x', 3000));
file_put_contents(T_WORK .'upload/doppelt', 'schon da');
file_put_contents(C_MEDIA_PATH .'1/text.txt', 'Text');
file_put_contents(C_MEDIA_PATH .'1/vorhanden.txt', 'Text');
file_put_contents(C_MEDIA_PATH .'1/10.txt', 'Text');
file_put_contents(C_MEDIA_PATH .'1/1e1.txt', 'Text');
$upload = fn(string $name, string $file) => ['name' => $name, 'full_path' => $name, 'type' => 'x/y', 'tmp_name' => T_WORK ."upload/$file", 'error' => 0, 'size' => filesize(T_WORK ."upload/$file")];

foreach( [50 => '1/text.txt', 52 => 'belegt', 53 => 'privat'] as $postId => $content ) {
    tInsert($pdo, 'content', $ids + ['containerId' => 1, 'postId' => $postId, 'fieldId' => 10, 'type' => 'text', 'content' => $content]);
}
foreach( ['7', '7.5', '2026-05-01', '2026-05-01 10:30'] as $content ) {
    tInsert($pdo, 'content', $ids + ['containerId' => 1, 'postId' => 52, 'fieldId' => 10, 'content' => $content]);
}
tInsert($pdo, 'content', $ids + ['containerId' => 1, 'postId' => 50, 'fieldId' => 12, 'type' => 'upload', 'content' => '1/fehlt.txt']);
tInsert($pdo, 'content', $ids + ['containerId' => 1, 'postId' => 50, 'fieldId' => 14, 'type' => 'upload', 'content' => '1/10.txt']);
tInsert($pdo, 'content', $ids + ['containerId' => 1, 'postId' => 50, 'fieldId' => 13, 'type' => 'upload', 'content' => '1/日本.txt']);
tInsert($pdo, 'content', $ids + ['containerId' => 1, 'postId' => 52, 'fieldId' => 10, 'type' => 'coordinates', 'lat' => 48.5, 'lng' => 9.25]);
tInsert($pdo, 'content', $ids + ['containerId' => 1, 'postId' => 52, 'fieldId' => 10, 'type' => 'upload', 'content' => '1/a.txt', 'hash' => hash('sha256', 'schon da')]);

$admin = ['clientId' => 1, 'ugcId' => 1, 'type' => 'admin'];
$user = ['type' => 'user', 'roleId' => 7] + $admin;

// Ein Feld mit den Vorgaben der Datenbank, "readonly" usw. sind also NULL
$base = ['id' => 10, 'fieldname' => 'feld', 'label' => 'Label'] + cbContentContainerFields($pdo, $admin, 3)['all'][90];

/* Hilfen */

$messages = [];
set_error_handler(function(int $level, string $message) use ( &$messages ): bool {
    $messages[] = "PHP: $message";
    return true;
});
$json = fn(mixed $value) => str_replace([T_WORK, T_DB], ['', 'DB'], json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION));

$cases = [];

// Ein Fall je Wert: Zurückgegeben werden Ergebnis, Änderungen an den gemeinsamen Arrays und alle Meldungen
$case = function(string $name, array $settings, array $values, array $options = []) use ( &$cases, &$messages, $lang, $pdo, $admin, $base, $json ): void
{
    $lines = [];

    foreach( $values as $value )
    {
        $messages = [];
        file_put_contents(T_WORK .'php.log', '');
        $urls = $before['urls'] = $options['urls'] ?? [];
        $unique = $before['unique'] = $options['unique'] ?? [];
        $postId = $options['postId'] ?? '50';

        try {
            $result = $json(cbValidateField($lang, $pdo, $options['permission'] ?? $admin, ['action' => is_numeric($postId) ? 'edit' : 'new'] + ( $options['param'] ?? [] ), $settings + $base, $value, $options['files'] ?? null, ['id' => 1, 'type' => 'content'], $postId, $urls, $unique));
        } catch (Throwable $e) {
            $result = get_class($e) .': '. preg_replace('/, called in .*/', '', $e->getMessage());
        }

        // Je nach PHP-Version anders formuliert
        $result = str_replace('Cannot access offset of type array on array', 'Illegal offset type', $result);

        // Die Grenze des Servers steht in der php.ini
        $result = preg_replace('/("errorCode":61,[^|]*\| )[^"]+/', '$1Grenze', $result);

        $lines[] = $json($value) .' => '. $result;
        if( $urls !== $before['urls'] || $unique !== $before['unique'] ) {
            $lines[] = '    danach: '. $json([$urls, $unique]);
        }
        foreach( [...$messages, ...array_map(fn($line) => preg_replace('/^\[.*?\] /', '', $line), file(T_WORK .'php.log', FILE_IGNORE_NEW_LINES))] as $message ) {
            $lines[] = '    '. str_replace([T_WORK, T_DB], ['', 'DB'], $message);
        }
    }
    if( isset($cases[$name]) ) {
        throw new RuntimeException("Fall doppelt: $name");
    }
    $cases[$name] = implode("\n", $lines);
};
$new = ['postId' => 'new-1'];

/* 1. Checkbox, Koordinaten, Datum */

$case('Checkbox', ['type' => 'checkbox'], [null, '', 0, 1, '1', 'on', []]);

$at = fn($lat, $lng, $zoom = null) => ['lat' => $lat, 'lng' => $lng, 'zoom' => $zoom];
$coordinates = [null, [], $at(null, null), $at('48.5', '9.25', '12'), $at('48,5', '9,25'), $at('-,5', '-1,5'), $at('5', null), $at(null, '5'), $at('abc', '5'), $at('a.b', '5'), $at('1.2.3', '5'), $at('5', 'x1x'), $at('91', '5'), $at('-91', '5'), $at('5', '181'), $at('5', '-181'), $at('0', '0'), $at('', ''), $at('90', '180', '1')];
$case('Koordinaten', ['type' => 'coordinates'], $coordinates);
$case('Koordinaten, Pflicht und einzigartig', ['type' => 'coordinates', 'notEmpty' => 1, 'unique' => 1], $coordinates);
$case('Koordinaten, im selben Formular', ['type' => 'coordinates', 'unique' => 1], [$at('1.5', '2.5')], ['unique' => [10 => ['new-2' => $at('1.5', '2.5')]]]);
$case('Koordinaten, Karte', ['type' => 'coordinates', 'showMap' => 1], [null, $at('1', '2', '0'), $at('1', '2', '1'), $at('1', '2', '22'), $at('1', '2', '23'), $at('1', '2', 'x')]);

$day = fn($date, $time = null) => ['date' => $date, 'time' => $time];
$dates = [null, [], $day(''), $day('2026-05-01'), $day('01.05.2026'), $day('2026-13-01'), $day('morgen'), $day('2026-05-01', '10:30'), $day('2026-05-01', '25:00'), $day('', '10:30'), $day('2026-06-01', '')];
foreach( ['Datum' => null, 'Datum mit Uhrzeit' => 1] as $name => $time ) {
    $case($name, ['type' => 'date', 'time' => $time], $dates);
    $case("$name, Pflicht und einzigartig", ['type' => 'date', 'time' => $time, 'notEmpty' => 1, 'unique' => 1], $dates);
}
$case('Datum, im selben Formular', ['type' => 'date', 'unique' => 1], [$day('02.05.2026')], ['unique' => [10 => ['new-2' => $day('2026-05-02')]]]);

/* 2. Zahlen */

$numbers = [null, '', ' ', '0', 0, '7', '7.5', '7,5', '-7', '-,5', ',5', '-7,25', '1.234,5', '1e3', 'abc', '12a', '100', 7.5];
foreach( ['float' => 'Kommazahl', 'integer' => 'Ganzzahl'] as $type => $name ) {
    $case($name, ['type' => $type], $numbers);
    $case("$name, Pflicht", ['type' => $type, 'notEmpty' => 1], $numbers);
    $case("$name, von 1 bis 50", ['type' => $type, 'valueMin' => 1, 'valueMax' => 50], $numbers);
    $case("$name, Muster", ['type' => $type, 'regex' => '/^7/'], $numbers);
    $case("$name, einzigartig", ['type' => $type, 'unique' => 1], $numbers);
    $case("$name, im selben Formular", ['type' => $type, 'unique' => 1], ['8', '9'], ['unique' => [10 => ['50' => '9', 'new-2' => '8']]]);
}

/* 3. Link und Relation */

$links = [null, '', '30', '30,33', '33,30', ['30'], ['33', '30', '31'], [], '99', '38', '30,99', '50'];
foreach( ['link', 'relation'] as $type ) {
    foreach( ['select', 'radio', 'checkbox', 'lookup'] as $mode ) {
        $case("$type $mode", ['type' => $type, 'mode' => $mode, 'containers' => '["3"]'], $links);
    }
}
$link = ['type' => 'link', 'mode' => 'checkbox', 'containers' => '["3"]'];
$case('Link, Pflicht', ['notEmpty' => 1] + $link, $links);
$case('Relation, Pflicht', ['type' => 'relation', 'notEmpty' => 1] + $link, $links);
$case('Link, zwei Container', ['containers' => '["3","1"]'] + $link, ['30,50']);
$case('Link, ein bis ein', ['itemsMin' => 1, 'itemsMax' => 1] + $link, $links);
$case('Link, zwei bis zwei', ['itemsMin' => 2, 'itemsMax' => 2] + $link, $links);
$parent = ['type' => 'relation', 'mode' => 'select', 'fieldname' => 'parent', 'containers' => '["1"]'];
$case('Übergeordneter Beitrag', $parent, [null, '', '50', '51', '52', '53', '54', '99', ['52']]);
$case('Übergeordneter Beitrag, neu', $parent, ['50', '51', '54'], $new);
$case('Übergeordneter Beitrag, Container leer', ['containers' => '["5"]'] + $parent, [null, '50']);
// Neue Verknüpfungen nur zu Beiträgen, die der Benutzer sehen darf. 90 ist ein Beitrag mit vorhandenen Verknüpfungen
$reader = ['content' => ['view' => ['3']], 'media' => ['view' => null]] + $user;
tInsert($pdo, 'content_container', $ids + ['id' => 6, 'type' => 'media', 'name' => 'Medien']);
tInsert($pdo, 'content_container', ['clientId' => 2, 'id' => 7, 'type' => 'content', 'name' => 'Fremd']);
foreach( [[60, 6, 1, 'active', 1], [61, 3, 1, 'private', 2], [62, 3, 1, 'private', 1], [63, 3, 2, 'active', 1], [64, 7, 2, 'active', 1], [90, 1, 1, 'draft', 1]] as [$id, $containerId, $client, $workflow, $createdBy] ) {
    tInsert($pdo, 'posts', ['id' => $id, 'clientId' => $client, 'containerId' => $containerId, 'title' => "Ziel $id", 'workflow' => $workflow, 'createdBy' => $createdBy]);
}
foreach( [60, 61, 63, 54] as $order => $id ) {
    tInsert($pdo, 'relation', ['fieldId' => 10, 'fieldname' => 'feld', 'postId' => 90, 'targetId' => $id, 'order' => $order]);
}
$targets = ['30', '60', '61', '62', '63', '64', '60,30,61'];
foreach( ['link', 'relation'] as $type ) {
    $rights = ['type' => $type, 'mode' => 'lookup', 'containers' => '["3","6","7"]'];
    $case("$type Rechte, Admin", $rights, $targets);
    $case("$type Rechte, Benutzer", $rights, $targets, ['permission' => $reader]);
    $case("$type Rechte, Benutzer mit Medien", $rights, $targets, ['permission' => ['media' => ['view' => [6]]] + $reader]);
    $case("$type Rechte, neuer Beitrag", $rights, $targets, ['permission' => $reader] + $new);
    $case("$type Rechte, schon verknüpft", $rights, $targets, ['permission' => $reader, 'postId' => '90']);
    $case("$type Rechte, von einer Regel gesetzt", ['ruleTargets' => ['60', '64']] + $rights, $targets, ['permission' => $reader]);
    $case("$type Rechte, Arbeitskopie einer anderen Person", $rights, $targets, ['permission' => ['linkPermission' => ['ugcId' => 2] + $reader] + $admin]);
}
$case('Übergeordneter Beitrag, ohne Recht', $parent, ['52', '53', '54'], ['permission' => $reader]);
$case('Übergeordneter Beitrag, schon verknüpft', $parent, ['52', '54'], ['permission' => $reader, 'postId' => '90']);
$case('Link als Absatz', ['type' => 'link', 'mode' => 'embed', 'containers' => '["2"]'], [null, ['new-1' => []]]);

/* 4. Passwort und Text */

$texts = [null, '', ' ', 'abc', 'abcdef', 'äöü', 'belegt', 'privat', '1/text.txt', '0'];
foreach( ['password' => 'Passwort', 'text' => 'Text'] as $type => $name ) {
    $case($name, ['type' => $type], $texts);
    $case("$name, Pflicht", ['type' => $type, 'notEmpty' => 1], $texts);
    $case("$name, 4 bis 5 Zeichen", ['type' => $type, 'lengthMin' => 4, 'lengthMax' => 5], [...$texts, 'abcd']);
    $case("$name, Muster", ['type' => $type, 'regex' => '/^a/'], $texts);
    $case("$name, einzigartig", ['type' => $type, 'unique' => 1], $texts);
}
$case('Text, einzigartig, neu', ['type' => 'text', 'unique' => 1], $texts, $new);
$case('Text, im selben Formular', ['type' => 'text', 'unique' => 1], ['abc', 'def'], ['unique' => [10 => ['new-2' => 'abc'], 11 => ['new-2' => 'def']]]);
$url = ['type' => 'text', 'fieldname' => 'url'];
$urls = [null, '', 'url-52', 'URL 52', 'url-50', 'Über uns/Team', '/a//b/', '???'];
$case('URL', $url, $urls);
$case('URL, neu', $url, $urls, $new);
$case('URL, Pflicht und einzigartig', ['notEmpty' => 1, 'unique' => 1] + $url, $urls);
$case('URL, im selben Formular', $url, ['doppelt', 'Doppelt', 'anders'], ['urls' => ['new-2' => 'doppelt']]);

/* 5. Auswahl */

$select = ['type' => 'select', 'mode' => 'select', 'selectItems' => "a=Erstes\nb = Zweites\nc=Drittes"];
$items = [null, '', 'a', ' b ', 'x', ['a'], ['a', 'b'], ['a', 'b', 'c'], ['a', 'x'], ['x', 'a'], [], ['']];
foreach( ['select', 'radio', 'checkbox'] as $mode ) {
    $case("Auswahl $mode", ['mode' => $mode] + $select, $items);
    $case("Auswahl $mode, Pflicht", ['mode' => $mode, 'notEmpty' => 1] + $select, $items);
    $case("Auswahl $mode, leere Option", ['mode' => $mode, 'emptyOption' => 1, 'notEmpty' => 1] + $select, $items);
}
$case('Auswahl, ein bis ein', ['mode' => 'checkbox', 'itemsMin' => 1, 'itemsMax' => 1] + $select, $items);
$case('Auswahl, zwei bis zwei', ['mode' => 'checkbox', 'itemsMin' => 2, 'itemsMax' => 2] + $select, $items);
$case('Auswahl, Option ohne Wert', ['selectItems' => "a\nb=B"] + $select, ['a', 'b']);
$case('Vorlage', ['fieldname' => 'template'] + $select, [null, '', '1', '2', '3']);

$status = ['fieldname' => 'workflow'] + $select;
$states = [null, '', 'private', 'draft', 'active', 'inactive', 'x'];
$case('Status', $status, $states);
$case('Status, neu', $status, $states, $new);
$case('Status, Workflow der Rolle', $status, $states, ['permission' => $user]);
$case('Status, neu, Workflow der Rolle', $status, $states, ['permission' => $user] + $new);
$case('Status, freigegeben', $status, $states, ['permission' => $user, 'param' => ['approvedStatus' => 'active']]);
$case('Status, freigegeben unbekannt', $status, ['active', 'x'], ['permission' => $user, 'param' => ['approvedStatus' => 'x']]);

/* 6. Upload */

$file = ['type' => 'upload'];
$inputs = [null, [], ['delete' => 1], ['delete' => '0', 'rebuild' => 'on', 'newPath' => 1], ['delete' => 'on', 'rebuild' => 1, 'newPath' => 'on'], ['rename' => ''], ['rename' => str_repeat('a', 201)], ['rename' => 'neu'], ['rename' => 'vorhanden'], ['rename' => 'Vorhanden'], ['rename' => 'text'], ['rename' => 'TEXT'], ['rename' => '???'], ['rename' => ' '], ['rename' => '-_/'], ['rename' => '0'], ['rename' => '?neu?'], ['focus' => '0/100'], ['focus' => '101/5'], ['focus' => 'x']];
foreach( ['Upload' => [], 'Upload, Pflicht' => ['notEmpty' => 1]] as $name => $settings ) {
    $case($name, $settings + $file, $inputs);
    $case("$name, neu", $settings + $file, $inputs, $new);
    $case("$name, ohne bisherige Datei", ['id' => 11] + $settings + $file, $inputs);
    $case("$name, mit Datei", $settings + $file, $inputs, ['files' => $upload('text.txt', 'text')]);
}
$case('Upload, mit Vorschaubild', $file, [null], ['files' => ['pdfPreview' => ['tmp_name' => 'x']] + $upload('a.pdf', 'text')] + $new);
$case('Upload, leer abgeschickt', $file, [null], ['files' => ['name' => '', 'full_path' => '', 'type' => '', 'tmp_name' => '', 'error' => 4, 'size' => 0]] + $new);
$case('Upload, nicht hochgeladen', $file, [null], ['files' => ['tmp_name' => 'weg'] + $upload('a.txt', 'text')] + $new);
foreach( [
    'einzigartig' => ['unique' => 1], 'mind. 5 KB' => ['filesizeMin' => 5, 'filesizeMinUnit' => 'kb'], 'mind. 1 MB' => ['filesizeMin' => 1, 'filesizeMinUnit' => 'mb'], 'mind. 5000 Byte' => ['filesizeMin' => 5000, 'filesizeMinUnit' => 'byte'],
    'max. 2 KB' => ['filesizeMax' => 2, 'filesizeMaxUnit' => 'kb'], 'max. 1 MB' => ['filesizeMax' => 1, 'filesizeMaxUnit' => 'mb'], 'max. 2000 Byte' => ['filesizeMax' => 2000, 'filesizeMaxUnit' => 'byte'],
    'mind. 5 breit' => ['widthMin' => 5], 'max. 3 breit' => ['widthMax' => 3], 'mind. 4 hoch' => ['heightMin' => 4], 'max. 2 hoch' => ['heightMax' => 2],
    'nur TXT und PNG' => ['filetypeAllowed' => 'txt, png'], 'nur PDF' => ['filetypeAllowed' => 'pdf'], 'kein TXT' => ['filetypeForbidden' => 'txt'], 'mehrere Fehler' => ['unique' => 1, 'filesizeMax' => 1, 'filesizeMaxUnit' => 'byte', 'widthMin' => 5, 'filetypeAllowed' => 'pdf'],
] as $name => $settings ) {
    foreach( [['text.txt', 'text'], ['bild.png', 'bild'], ['doppelt.txt', 'doppelt'], ['böse.php', 'text'], ['ohne', 'text'], [str_repeat('n', 201) .'.txt', 'text']] as [$filename, $source] ) {
        $case("Upload, $name: ". ( strlen($filename) > 200 ? 'langer Name' : $filename ), $settings + $file, [null], ['files' => $upload($filename, $source)] + $new);
    }
}
foreach( [1 => 'zu groß für den Server', 2 => 'zu groß für das Formular', 3 => 'unvollständig', 6 => 'kein Ordner', 7 => 'nicht schreibbar', 8 => 'abgebrochen'] as $code => $name ) {
    foreach( ['' => [], ', Pflicht' => ['notEmpty' => 1]] as $suffix => $settings ) {
        $failed = ['files' => ['name' => 'a.txt', 'full_path' => 'a.txt', 'type' => '', 'tmp_name' => '', 'error' => $code, 'size' => 0]];
        $case("Upload fehlgeschlagen, $name$suffix", $settings + $file, [null, ['rename' => 'neu']], $failed);
        $case("Upload fehlgeschlagen, $name$suffix, neu", $settings + $file, [null], $failed + $new);
    }
}
$case('Upload, Liste von Dateien', $file, [null], ['files' => array_map(fn($value) => [$value], $upload('a.txt', 'text'))] + $new);
$case('Upload, Angaben mit falschem Typ', $file, ['x', ['rename' => ['a']], ['rename' => 5], ['focus' => ['1/1']], ['focus' => 5], ['focus' => "1/1\n"], ['delete' => ['1']], ['delete' => '1'], ['delete' => 'ja'], ['rebuild' => true]]);
$case('Upload, Name wie eine andere Zahl', ['id' => 14] + $file, [['rename' => '10'], ['rename' => '1e1'], ['rename' => '010']]);
$case('Upload, Endung in Großbuchstaben', ['filetypeAllowed' => 'txt'] + $file, [null], ['files' => $upload('A.TXT', 'text')] + $new);
$case('Upload, Endung verboten und erlaubt', ['filetypeAllowed' => 'txt', 'filetypeForbidden' => 'txt'] + $file, [null], ['files' => $upload('a.txt', 'text')] + $new);
$case('Upload, langer Name mit Umlauten', $file, [null], ['files' => $upload(str_repeat('ü', 101) .'.txt', 'text')] + $new);
$case('Upload, Name mit 200 Zeichen', $file, [null], ['files' => $upload(str_repeat('n', 200) .'.txt', 'text')] + $new);
$case('Upload, umbenennen ohne Datei auf dem Server', ['id' => 12] + $file, [['rename' => 'vorhanden'], ['rename' => 'neu']]);
$case('Upload, alter Name nur aus Sonderzeichen', ['id' => 13] + $file, [['rename' => '日本'], ['rename' => '日']]);
$case('Upload, im selben Formular', ['unique' => 1] + $file, [null], ['files' => $upload('a.txt', 'text'), 'unique' => [10 => ['new-2' => $upload('b.txt', 'text')]]] + $new);

/* 7. Absätze: Werte der Absätze gelten für die ganze Seite als vergeben */

$embed = ['type' => 'relation', 'mode' => 'embed', 'containers' => '["2"]'];
$block = fn($title, $url = '', $number = '', array $more = []) => $more + [20 => $title, 21 => $url, 23 => $number];
$case('Absätze', $embed, [null, [], ['new-1' => $block('A', 'a', '1')], ['new-1' => $block('')], ['new-1' => $block('A', 'a', '1'), 'new-2' => $block('B', 'b', '2')], ['new-1' => $block('A', 'a', '1'), 'new-2' => $block('A', 'a', '1')], ['60' => $block('A'), 'new-2' => $block('A')]]);
$case('Absätze, Pflicht', ['notEmpty' => 1] + $embed, [null, [], ['new-1' => $block('A')]]);
$case('Absätze, vorherige Werte', $embed, [['new-1' => $block('A', 'a', '1')]], ['urls' => ['x' => 'a'], 'unique' => [20 => ['x' => 'A'], 23 => ['x' => '1']]]);
$case('Absätze im Absatz', $embed, [['new-1' => $block('A', '', '', [22 => ['new-5' => [25 => '3']]])], ['new-1' => $block('A', '', '', [22 => ['new-5' => [25 => '9'], 'new-6' => [25 => '1']]])]]);
$sent = [];
foreach( $upload('a.php', 'text') as $key => $value ) {
    $sent[$key] = ['new-1' => [24 => ['file' => $value]]];
}
$case('Absätze, mit Datei', $embed, [['new-1' => $block('A')], ['new-2' => $block('B')]], ['files' => $sent]);

/* 8. Felder ohne Prüfung */

foreach( ['action', 'headline', 'index', 'note', 'search', 'unbekannt'] as $type ) {
    $case("Ohne Prüfung: $type", ['type' => $type, 'notEmpty' => 1], [null, 'x']);
}

/* 9. Datenbankfehler: Die Prüfung läuft weiter, der Fehler steht im Protokoll */

foreach( ['posts', 'template', 'content', 'content_container'] as $table )
{
    $pdo->exec("RENAME TABLE `cube_$table` TO `cube_{$table}_weg`");
    if( $table === 'posts' ) {
        $case('Datenbankfehler Beiträge: Link', $link, ['30']);
        $case('Datenbankfehler Beiträge: übergeordnet', $parent, ['52']);
        $case('Datenbankfehler Beiträge: Status', $status, ['draft']);
        $case('Datenbankfehler Beiträge: URL', $url, ['url-52']);
        $case('Datenbankfehler Beiträge: Text', ['type' => 'text', 'unique' => 1], ['belegt']);
    }
    if( $table === 'template' ) {
        $case('Datenbankfehler Vorlagen', ['fieldname' => 'template'] + $select, ['1']);
    }
    if( $table === 'content' ) {
        $case('Datenbankfehler Inhalte: Upload', $file, [['rename' => 'neu']]);
        $case('Datenbankfehler Inhalte: Zahl', ['type' => 'integer', 'unique' => 1], ['7']);
    }
    if( $table === 'content_container' ) {
        $case('Datenbankfehler Container: Absätze', $embed, [['new-1' => $block('A')]]);
    }
    $pdo->exec("RENAME TABLE `cube_{$table}_weg` TO `cube_$table`");
}

/* Vergleich mit validatefield.txt */

restore_error_handler();
$path = __DIR__ .'/validatefield.txt';

if( ( $argv[1] ?? '' ) === 'neu' ) {
    $text = '';
    foreach( $cases as $name => $result ) {
        $text .= "=== $name\n$result\n\n";
    }
    file_put_contents($path, $text);
    echo count($cases) ." Fälle nach validatefield.txt geschrieben\n";
    tDone();
}

$expected = [];
foreach( array_slice(preg_split('/^=== /m', str_replace("\r\n", "\n", (string)@file_get_contents($path))), 1) as $part ) {
    [$name, $result] = explode("\n", $part, 2);
    $expected[$name] = rtrim($result);
}
foreach( $cases as $name => $result )
{
    $info = 'fehlt in validatefield.txt';
    if( isset($expected[$name]) ) {
        // Erste abweichende Zeile zeigen
        $is = explode("\n", rtrim($result));
        $should = explode("\n", $expected[$name]);
        for( $i = 0; ( $is[$i] ?? null ) === ( $should[$i] ?? null ) && isset($is[$i]); $i++ );
        $info = 'ist: '. mb_substr(trim($is[$i] ?? '(fehlt)'), 0, 180) .' | soll: '. mb_substr(trim($should[$i] ?? '(fehlt)'), 0, 180);
    }
    tCheck($name, rtrim($result) === ( $expected[$name] ?? null ), $info);
}
tCheck('Alle Fälle aus validatefield.txt geprüft', !array_diff_key($expected, $cases), array_keys(array_diff_key($expected, $cases)));

tDone();
