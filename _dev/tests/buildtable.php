<?php

/* cbBuildTable(): Kopf, Zeilen und Zellen der Übersichts-Tabellen, mit buildtable.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\buildtable.php neu
// schreibt buildtable.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.

include __DIR__ .'/contentsetup.php';
include_once C_BACKEND_PATH .'function/function.cbBuildTable.php';

$_SESSION = ['dateFormat' => 'd.m.Y', 'content' => ['overviewTree' => [30 => 1, 31 => 0]]];
$lang['decPoint'] = ',';
$lang['thousandsSep'] = '.';

/* Hilfen */

$cases = [];
$case = function(string $name, array $structure, array $items, array $options = []) use ( &$cases, &$messages, $lang, $admin ): void
{
    $messages = [];
    file_put_contents(T_WORK .'php.log', '');
    $html = cbBuildTable(
        $lang,
        $admin,
        'H:i',
        $structure,
        $items,
        $options['sort'] ?? 'title',
        $options['order'] ?? 'asc',
        'http://backend.test/liste/',
        ( $options['param'] ?? [] ) + ['action' => null, 'container' => 5, 'order' => null, 'lightbox' => null],
        $options['zone'] ?? 'content',
        $options['parent'] ?? null,
        $options['mode'] ?? null,
        $options['lightbox'] ?? null
    );
    $html = preg_replace('/<svg class="img".*?<\/svg>/s', '{Bild}', $html);
    $cases[$name] = tFieldHtml($html);
};
$column = fn(array $values = []) => $values + ['name' => 'Spalte & <b>'];
$title = ['title' => $column(['class' => 'main-cell', 'link' => true])];

// Nur die Zeilen, ohne Kopf
$rows = fn(string $name, array $structure, array $items, array $options = []) => $case($name, $structure, $items, $options + ['mode' => 'ajax']);

/* 1. Keine Einträge */

$case('Leer', $title, []);
$case('Leer, Suche', $title, [], ['param' => ['action' => 'searchResult']]);
$case('Leer, nachgeladen', $title, [], ['mode' => 'ajax']);

/* 2. Kopf der Tabelle */

$item = [['id' => 7, 'title' => 'Eintrag & <b>']];
$sortable = ['title' => $column(['class' => 'main-cell', 'link' => true, 'sortable' => true]), 'filter' => $column(['filterable' => true]), 'fest' => $column(['class' => 'id', 'sortable' => false])];
$values = [['id' => 7, 'title' => 'A', 'filter' => 'B', 'fest' => 'C']];

$case('Kopf ohne Sortierung', $title, $item);
foreach( ['asc', 'desc'] as $order ) {
    foreach( [null, 'asc', 'desc'] as $chosen ) {
        $case("Kopf: Reihenfolge $order, in der Adresse ". ( $chosen ?? 'keine' ), $sortable, $values, ['order' => $order, 'param' => ['order' => $chosen, 'sort' => $chosen ? 'title' : null, 'search' => 'x "y"']]);
    }
}
$case('Kopf: sortiert nach nicht sortierbarer Spalte', $sortable, $values, ['sort' => 'fest']);
$case('Kopf mit Eltern-Element', $title, $item, ['parent' => '5"']);
$case('Kopf der Mandanten', ['name' => $column(['class' => 'main-cell', 'link' => true])], [['id' => 1, 'name' => 'Aktiv'], ['id' => 2, 'name' => 'Anderer']], ['zone' => 'settingsClient']);
$case('Keine Spalten', [], $item);

/* 3. Zeilen */

$rows('Zeile', $title, $item);
$rows('Zeile ohne Container', $title, $item, ['param' => ['container' => null]]);
$rows('Zeile mit Eltern-Element', $title, [['id' => 7, 'title' => 'A', 'parentId' => 3], ['id' => 8, 'title' => 'B', 'parentId' => null]]);
$rows('Zeile im Auswahl-Dialog', $title, $item, ['param' => ['lightbox' => 1], 'lightbox' => '1']);
$rows('Auswahl-Dialog nur in der Adresse', $title, $item, ['param' => ['lightbox' => '1']]);
$rows('Zeile ohne verlinkte Spalte', ['id' => $column()], [['id' => 7], ['id' => 8]]);

/* 4. Verlinkte Spalte */

$rows('Titel fehlt', $title, [['id' => 7, 'title' => null], ['id' => 8], ['id' => 9, 'title' => '']]);
$rows('Pfad', $title, [['id' => 7, 'title' => 'A', 'path' => 'Eins & Zwei', 'depth' => 2], ['id' => 8, 'title' => 'B', 'path' => '']]);
$rows('Ebenen', $title, [['id' => 30, 'title' => 'offen', 'depth' => 1, 'hasChildren' => 1], ['id' => 31, 'title' => 'zu', 'depth' => 2, 'hasChildren' => 1], ['id' => 32, 'title' => 'nie geöffnet', 'depth' => 3, 'hasChildren' => 1], ['id' => 33, 'title' => 'ohne Kinder', 'depth' => 3, 'hasChildren' => 0], ['id' => 34, 'title' => 'Ebene 0', 'depth' => 0]]);
$rows('Ebenen, andere Spalte verlinkt', ['title' => $column(['class' => 'x', 'link' => true])], [['id' => 30, 'title' => 'A', 'depth' => 2, 'hasChildren' => 1]]);
$rows('Verlinkt ohne Klasse', ['title' => $column(['link' => true])], $item);
foreach( ['user', 'settingsSuperadmin'] as $zone ) {
    $rows("Benutzer: $zone", ['name' => $column(['class' => 'main-cell', 'link' => true])], [['id' => 7, 'ugcId' => 70, 'name' => 'Eva & Co'], ['id' => 8, 'ugcId' => 80, 'name' => null], ['id' => 9, 'ugcId' => 90, 'name' => 'Mit Pfad', 'path' => 'Gruppe']], ['zone' => $zone]);
}
$rows('Aktiver Mandant', ['id' => $column(), 'name' => $column(['class' => 'main-cell', 'link' => true])], [['id' => 1, 'name' => 'Aktiv'], ['id' => 2, 'name' => 'Anderer']], ['zone' => 'settingsClient']);

/* 5. Einfache Spalte */

$rows('Text', ['text' => $column(), 'neben' => $column(['secondary' => true])], [['id' => 7, 'text' => 'A & <b>', 'neben' => 'B "x"'], ['id' => 8, 'text' => null, 'neben' => null]]);
$rows('Wert fehlt', ['text' => $column(), 'neben' => $column(['secondary' => true])], [['id' => 7]]);
$rows('Unbekannter Typ', ['text' => $column(['type' => 'gibtesnicht'])], [['id' => 7, 'text' => 'A']]);

/* 6. Spalten mit Typ */

$typed = fn(string $name, array $field, array $list) => $rows($name, ['wert' => $column($field)], [...array_map(fn($i, $value) => ['id' => $i + 1, 'wert' => $value], array_keys($list), $list), ['id' => 99]]);
$typed('Datum', ['type' => 'date'], ['2026-03-04 05:06:07', '2026-03-04', null, '', '0000-00-00 00:00:00']);
$typed('Dateigröße', ['type' => 'filesize'], [0, 1, 1023, 1024, 1025, '2048', 1048576, 1048577, 5000000000, null, '']);
$typed('Abmessungen', ['type' => 'dimensions'], [0, 800, '12345', null, '']);
$typed('Häkchen', ['type' => 'boolean'], [1, '1', 0, '0', null, '']);
$typed('Vorschaubild', ['type' => 'image'], ['1/a & b.jpg', null, '']);
foreach( [[], ['decimals' => 0], ['decimals' => 1], ['decimals' => 3]] as $field ) {
    $typed('Prozent '. json_encode($field), $field + ['type' => 'percent'], [0, 45, '45.04', 45.25, -189, -0.04, 1234.56, 99.96, 'abc & <b>', null, '']);
}

/* 7. Kennzeichnungen */

$list = fn(string $key, array $list) => array_map(fn($i, $value) => ['id' => $i + 1, 'ugcId' => $i + 11, $key => $value], array_keys($list), $list);
$rows('Sichtbarkeit', ['visibility' => $column()], $list('visibility', ['hidden', 'visible']), ['zone' => 'settingsField']);
foreach( ['settingsApi', 'settingsSuperadmin', 'settingsClient', 'settingsGroup', 'rule', 'user', 'content'] as $zone ) {
    $rows("Status: $zone", ['status' => $column()], $list('status', ['active', 'inactive', 'pending', null, '']), ['zone' => $zone]);
}
foreach( ['template', 'content'] as $zone ) {
    $rows("Template-Typ: $zone", ['type' => $column()], $list('type', ['code', 'query', null]), ['zone' => $zone]);
}
foreach( ['user', 'content'] as $zone ) {
    $rows("Benutzertyp: $zone", ['type' => $column()], $list('type', ['superadmin', 'admin', 'user', 'x', null]), ['zone' => $zone]);
}
foreach( ['content', 'media', 'template'] as $zone ) {
    $rows("Workflow: $zone", ['workflow' => $column()], $list('workflow', ['active', 'inactive', 'draft', 'planned', 'expired', 'unplanned', 'private', 'x', null]), ['zone' => $zone]);
}

tCompareCases($cases);
