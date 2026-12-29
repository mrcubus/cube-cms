<?php

/* cbContentOverview(): Beiträge in Übersicht, Suche und Papierkorb, mit postoverview.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\postoverview.php neu
// schreibt postoverview.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Eine Zeile je Beitrag: ID, eingerückt nach Ebene, "+" = hat Unterbeiträge, dahinter Titel, Status und Pfad.
// Suche: eine Zeile je Vergleich, 'Feld Vergleich "Wert": Treffer | ausgeschlossen: Treffer'.

include __DIR__ .'/contentsetup.php';
include_once C_BACKEND_PATH .'function/function.cbContentOverview.php';

$lang['nameFormat'] = ['structure' => ['firstname', 'lastname'], 'divider' => ' '];
$_SESSION = [];

/* Daten: Container 10 Baum, 11 Suche, 12 Medien, 13 viele Unterbeiträge, 14 zwei Seiten */

foreach( [1 => ['Anna', []], 2 => ['Bernd', ['deleted' => 1]], 3 => ['Super', ['clientId' => null, 'type' => 'superadmin']], 4 => [null, []]] as $id => [$name, $values] ) {
    if( $name ) {
        tInsert($pdo, 'user', ['id' => $id + 200, 'email' => "$id@example.test", 'password' => 'x', 'firstname' => $name, 'lastname' => 'Muster']);
    }
    tInsert($pdo, 'user_group_client', $values + $ids + ['id' => $id, 'userId' => $id + 200, 'type' => 'user']);
}
foreach( [10 => 'content', 11 => 'content', 12 => 'media', 13 => 'content', 14 => 'content'] as $id => $type ) {
    tInsert($pdo, 'content_container', $ids + ['id' => $id, 'type' => $type, 'name' => "Container $id"]);
}
$post = fn(int $id, int $containerId, ?string $title, array $values = []) => tInsert($pdo, 'posts', $values + $ids + ['id' => $id, 'containerId' => $containerId, 'title' => $title, 'workflow' => 'active', 'online' => '2020-01-01 00:00:00', 'depth' => 1, 'createdBy' => 1, 'changedBy' => 1, 'created' => '2026-01-01 10:00:00', 'changed' => '2026-01-02 10:00:00']);
$content = fn(int $postId, string $name, string $type, ?string $value) => tInsert($pdo, 'content', $ids + ['postId' => $postId, 'fieldId' => 1, 'fieldname' => $name, 'type' => $type, 'content' => $value]);

// 200 > 201 > 202 > 203, 200 > 204, 210 ohne Kinder, 220 mit privatem und gelöschtem Kind
$post(200, 10, 'Berta');
$post(201, 10, 'Berta 1', ['parentId' => 200, 'depth' => 2]);
$post(202, 10, 'Berta 1.1', ['parentId' => 201, 'depth' => 3]);
$post(203, 10, 'Berta 1.1.1', ['parentId' => 202, 'depth' => 4]);
$post(204, 10, 'Berta 0', ['parentId' => 200, 'depth' => 2, 'createdBy' => 2, 'changedBy' => 3]);
$post(210, 10, 'Anton', ['workflow' => 'draft', 'createdBy' => 4, 'changedBy' => null]);
$post(220, 10, 'Cäsar', ['workflow' => 'inactive', 'createdBy' => 99]);
$post(221, 10, 'Fremd privat', ['parentId' => 220, 'depth' => 2, 'workflow' => 'private', 'createdBy' => 2]);
$post(222, 10, 'Gelöscht im Baum', ['parentId' => 220, 'depth' => 2, 'deleted' => 1]);
$post(223, 10, 'Unter Gelöschtem', ['parentId' => 222, 'depth' => 3]);
$post(230, 10, 'Eigen privat', ['workflow' => 'private']);
$post(231, 10, 'Ohne Status', ['workflow' => null, 'createdBy' => 2]);
$post(232, 10, null, ['online' => null]);
$post(233, 10, 'Geplant', ['online' => '2099-01-01 00:00:00']);
$post(234, 10, 'Abgelaufen', ['offline' => '2021-01-01 00:00:00']);
$post(235, 10, 'Befristet', ['offline' => '2099-01-01 00:00:00']);
$post(236, 10, 'Gelöscht', ['deleted' => 1]);
foreach( [200 => '10', 210 => '9', 220 => '100', 235 => null] as $id => $value ) {
    $content($id, 'preis', 'integer', $value);
    $content($id, 'farbe', 'text', $value);
}

// Suche: A alles ausgefüllt, B andere Werte, N ohne Angaben, L leere Texte und 0
$names = [];
foreach( [
    301 => ['A', '100% Alpha_1', ['templateId' => 1, 'online' => '2026-03-01 08:30:15', 'workflow' => 'active']],
    302 => ['B', '1000 Beta 21', ['templateId' => 2, 'online' => '2026-03-02 00:00:00', 'workflow' => 'draft']],
    303 => ['N', null, ['templateId' => null, 'online' => null, 'workflow' => 'private', 'created' => null, 'createdBy' => 1]],
    304 => ['L', '', ['templateId' => 0, 'online' => '2026-03-01 08:30:40', 'workflow' => 'inactive']]
] as $id => [$name, $title, $values] ) {
    $post($id, 11, $title, $values);
    $names[$id] = $name;
}
foreach( [
    'text' => ['text', ['100% Alpha_1', '1000 Beta 21', null, '']], 'zahl' => ['integer', ['9', '100', null, '0']], 'komma' => ['float', ['9.5', '100.25', null, '0']],
    'datum' => ['date', ['2026-03-01 08:30:15', '2026-03-02 00:00:00', null, '']], 'wahl' => ['select', ['["rot","1"]', '["blau",2]', null, '[]']], 'haken' => ['checkbox', ['1', '1', null, '0']]
] as $name => [$type, $list] ) {
    foreach( $list as $i => $value ) {
        $content(301 + $i, $name, $type, $value);
    }
}
foreach( [[301, 200], [301, 201], [302, 201]] as [$postId, $target] ) {
    tInsert($pdo, 'relation', ['fieldId' => 1, 'fieldname' => 'bezug', 'postId' => $postId, 'targetId' => $target, 'order' => 1]);
}

$post(401, 12, 'Bild', ['filesize' => 2048, 'width' => 800, 'height' => 600]);
$post(402, 12, 'Dokument', ['filesize' => 5000000]);
$content(401, 'preview', 'thumbnail', '1/bild.jpg');
$content(401, 'file', 'upload', '1/bild.png');
$content(402, 'file', 'upload', '1/text.pdf');
$content(402, 'preview', 'text', 'falscher Typ');

$post(500, 13, 'Viele Kinder');
foreach( range(1, 30) as $i ) {
    $post(500 + $i, 13, sprintf('Kind %02d', $i), ['parentId' => 500, 'depth' => 2]);
}

foreach( range(1, 12) as $i ) {
    $post(600 + $i, 14, sprintf('Eintrag %02d', $i));
}
$post(620, 14, 'Unter Eintrag 01', ['parentId' => 601, 'depth' => 2]);

/* Hilfen */

$cases = [];
$overview = function(int|array $containerId, array $options = []) use ( $pdo, $lang, $admin ): array
{
    return cbContentOverview(
        $lang,
        $pdo,
        ['ugcId' => $options['ugcId'] ?? 1] + $admin,
        ( $options['param'] ?? [] ) + ['action' => null, 'filter' => null],
        $containerId,
        $options['sort'] ?? 'title',
        $options['order'] ?? 'asc',
        $options['items'] ?? 100,
        $options['page'] ?? 1,
        $options['zone'] ?? 'content',
        $options['base'] ?? 'content',
        $options['parentId'] ?? null,
        $options['open'] ?? null
    );
};
$case = function(string $name, int|array $containerId, array $options = []) use ( &$cases, &$messages, $overview ): void
{
    $messages = [];
    file_put_contents(T_WORK .'php.log', '');

    try {
        $result = $overview($containerId, $options);
        $lines = ['Gesamt '. $result['total']];

        foreach( $result['items'] as $id => $item ) {
            $lines[] = $id . str_repeat('  ', $item['depth'] ?? 1) .( !empty($item['hasChildren']) ? '+ ' : '' ) . ( $item['title'] ?? '(ohne Titel)' ) .', '. $item['workflow'] .( empty($item['path']) ? '' : ", Pfad: {$item['path']}" ) . ( empty($options['full']) ? '' : "\n". json_encode($item, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) );
        }
    } catch( Throwable $e ) {
        $lines = [get_class($e) .': '. str_replace(T_DB, 'DB', $e->getMessage())];
    }
    $cases[$name] = tFieldHtml(implode("\n", $lines) ."\n");
};

/* 1. Übersicht als Baum */

$case('Alle Angaben', 10, ['full' => true, 'open' => [200 => 1]]);
$case('Leerer Container', 1000);
$case('Zugeklappt', 10);
$case('Aufgeklappt', 10, ['open' => [200 => 1, 201 => 1, 202 => 1, 220 => 1]]);
$case('Aufgeklappt, Zwischenebene zu', 10, ['open' => [200 => 1, 202 => 1]]);
$case('Aufgeklappt, anderer Container und gelöscht', 10, ['open' => [500 => 1, 222 => 1, 9999 => 1]]);
$case('Untergeordnete', 10, ['parentId' => 200]);
$case('Untergeordnete, aufgeklappt', 10, ['parentId' => 200, 'open' => [200 => 1, 201 => 1]]);
$case('Untergeordnete, keine', 10, ['parentId' => 210]);
$case('Untergeordnete, mehr als eine Seite', 13, ['parentId' => 500, 'items' => 1000]);
$case('Anderer Benutzer', 10, ['ugcId' => 2, 'open' => [220 => 1]]);
$case('Mehrere Container', [10, 13], ['open' => [500 => 1]]);
$case('Ein Container als Liste', [13]);
$case('Kein Container', []);
$case('Medien', 12, ['base' => 'media', 'zone' => 'media', 'full' => true]);

/* 2. Seiten und Sortierung */

foreach( [1, 2, 0] as $page ) {
    $case("Seite $page", 10, ['items' => 10, 'page' => $page]);
}
$case('Seite 1, aufgeklappt', 14, ['items' => 10, 'open' => [601 => 1]]);
$case('Seite 2, auf Seite 1 aufgeklappt', 14, ['items' => 10, 'page' => 2, 'open' => [601 => 1]]);
$case('Ungültige Anzahl', 10, ['items' => 7]);
foreach( ['title', 'id', 'workflow', 'online', 'preis', 'farbe', 'gibtesnicht', 'title`; DROP'] as $sort ) {
    foreach( ['asc', 'desc', 'x'] as $order ) {
        if( $order !== 'x' || $sort === 'title' ) {
            $case("Sortiert nach $sort, $order", 10, ['sort' => $sort, 'order' => $order]);
        }
    }
}
$case('Aufgeklappt, absteigend nach Feld', 10, ['sort' => 'preis', 'order' => 'desc', 'open' => [200 => 1]]);

// Gleiche Werte: Über alle Seiten kommt jeder Beitrag genau einmal
$pdo->exec("UPDATE `cube_posts` SET `online` = '2020-01-01 00:00:00' WHERE `containerId` = 13");
foreach( ['asc', 'desc'] as $order )
{
    $seen = [];
    foreach( [1, 2, 3] as $page ) {
        $seen = [...$seen, ...array_keys($overview(13, ['sort' => 'online', 'order' => $order, 'items' => 10, 'page' => $page, 'param' => ['filter' => 'active']])['items'])];
    }
    $cases["Gleiche Werte über drei Seiten, $order"] = implode(' ', $seen);
}

/* 3. Papierkorb und Filter */

$case('Papierkorb', 10, ['param' => ['action' => 'trash']]);
$case('Papierkorb, Filter', 10, ['param' => ['action' => 'trash', 'filter' => 'draft']]);
$case('Papierkorb im Auswahl-Dialog', 10, ['param' => ['action' => 'trash'], 'zone' => 'relation']);
foreach( ['draft', 'expired', 'unplanned', 'planned', 'inactive', 'active', 'gibtesnicht'] as $filter ) {
    $case("Filter $filter", 10, ['param' => ['filter' => $filter]]);
}
$case('Filter, Seite 2', 13, ['param' => ['filter' => 'active'], 'items' => 25, 'page' => 2]);

/* 4. Suche */

$search = function(array $lines, string $zone = 'content', int $key = 11): void {
    $_SESSION[$zone][$key]['search']['fields'] = $lines;
};
$line = fn(string $field, string $operator, mixed $value, string $type, string $condition = 'include') => ['condition' => $condition, 'field' => $field, 'operator' => $operator, 'value' => $value, 'type' => $type];
$found = ['param' => ['action' => 'searchResult'], 'sort' => 'id'];

$search([['a' => $line('title', 'like', 'alpha', 'text'), 'b' => $line('zahl', 'equal', '100', 'integer')], ['c' => $line('workflow', 'equal', 'draft', 'select')]]);
$case('Suche: Blöcke und Zeilen', 11, $found);
$search([]);
$case('Suche: leer', 11, $found);
$search([[], 'x', ['a' => 'x', 'b' => ['field' => 'title'], 'c' => $line('title', 'like', 'alpha', 'text')]]);
$case('Suche: unvollständige Zeilen', 11, $found);
$case('Suche: nicht aktiv', 11, ['sort' => 'id']);
$case('Suche mit Filter', 11, ['param' => ['action' => 'searchResult', 'filter' => 'active']] + $found);
$search([['a' => $line('title', 'like', 'Berta', 'text')]], key: 10);
$case('Suche: Pfad', 10, $found);
$search([['a' => $line('title', 'like', 'Kind', 'text')]], 'relation', 77);
$case('Suche im Auswahl-Dialog', [10, 13], ['param' => ['action' => 'searchResult', 'field' => 77], 'zone' => 'relation', 'items' => 10] + $found);

$day = fn(string $date, string $time = '') => ['date' => $date, 'time' => $time];
$days = [$day('2026-03-01'), $day('2026-03-01', '08:30'), $day('2026-03-01', '08:30:15'), $day(''), $day('unsinn')];
$operators = ['equal', 'like', 'start', 'end', 'greater', 'greaterEqual', 'empty', 'regex', 'in', 'gibtesnicht'];
$texts = ['equal' => ['100% Alpha_1', ''], 'like' => ['alpha', '100%', 'a_1', '\\'], 'start' => ['100', '%'], 'end' => ['21', '_1'], 'greater' => ['1000'], 'greaterEqual' => ['1000 Beta 21'], 'empty' => [''], 'regex' => ['^1.*[12]$', '('], 'in' => ['x, 1000 Beta 21,', ''], 'gibtesnicht' => ['x']];
$numbers = fn(string $value) => ['equal' => [$value], 'like' => ['0'], 'start' => ['1'], 'end' => ['0'], 'greater' => [$value], 'greaterEqual' => [$value], 'empty' => [''], 'regex' => ['^1'], 'in' => ["1, $value"]];
$fields = [
    'title' => ['text', $texts], 'text' => ['text', $texts], 'id' => ['integer', $numbers('302')], 'zahl' => ['integer', $numbers('9')], 'komma' => ['float', $numbers('9.5')],
    'online' => ['datetime', array_fill_keys($operators, $days)], 'datum' => ['datetime', array_fill_keys($operators, $days)], 'created' => ['datetime', ['empty' => [''], 'equal' => [$day('2026-01-01')]]],
    'createdBy' => ['lookup', ['equal' => ['1'], 'empty' => ['']]], 'workflow' => ['select', ['equal' => ['active', 'draft', 'private', 'unplanned'], 'empty' => [''], 'in' => ['draft, inactive']]],
    'datum ' => ['date', array_fill_keys($operators, $days)],
    'template' => ['select', ['equal' => ['0', '1', ''], 'empty' => [''], 'in' => ['1, 2'], 'greater' => ['1']]], 'wahl' => ['select', ['equal' => ['rot', '1', '2', 'o'], 'like' => ['bl'], 'in' => ['rot, blau'], 'empty' => ['']]],
    'haken' => ['boolean', ['booleanTrue' => [''], 'booleanFalse' => [''], 'empty' => ['']]], 'bezug' => ['relation', ['equal' => ['200', '201'], 'in' => ['200, 5'], 'empty' => ['']]],
    'gibtesnicht' => ['text', ['equal' => ['x'], 'empty' => [''], 'booleanFalse' => ['']]]
];
$results = function(string $field, string $type, array $list, int $containerId, string $zone) use ( &$cases, &$messages, $search, $line, $overview, $found, &$names ): void
{
    $lines = $messages = [];
    file_put_contents(T_WORK .'php.log', '');

    foreach( $list as $operator => $values )
    {
        foreach( $values as $value )
        {
            $hits = [];
            foreach( ['include', 'exclude'] as $condition ) {
                $search([['a' => $line($field, $operator, $value, $type, $condition)]], $zone, $containerId);
                try {
                    $hits[] = implode(' ', array_map(fn(int $id) => $names[$id], array_keys($overview($containerId, ['zone' => $zone] + $found)['items']))) ?: '-';
                } catch( Throwable $e ) {
                    $hits[] = 'Fehler '. $e->getCode();
                }
            }
            $lines[] = $operator .' "'. ( is_array($value) ? trim(implode(' ', $value)) : $value ) ."\": $hits[0] | ausgeschlossen: $hits[1]";
        }
    }
    $cases["Suchfeld $field, $type"] = tFieldHtml(implode("\n", $lines) ."\n");
};
// Leerzeichen am Ende: dasselbe Feld mit einem anderen Typ
foreach( $fields as $field => [$type, $list] ) {
    $results(trim($field), $type, $list, 11, 'content');
}
$names += [401 => 'Bild', 402 => 'Dokument'];
foreach( ['filesize' => '2', 'width' => '800'] as $field => $value ) {
    $results($field, 'integer', ['equal' => [$value], 'greater' => ['1'], 'empty' => ['']], 12, 'media');
}

/* 5. Datenbankfehler */

$_SESSION = [];
foreach( ['posts', 'content', 'user'] as $table ) {
    tBroken($table, fn() => $case("Tabelle $table fehlt", 12, ['base' => 'media']));
}

tCompareCases($cases);
