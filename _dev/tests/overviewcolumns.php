<?php

/* Spalten der Übersicht von Beiträgen und Medien: Auswahl, Werte, Speichern, mit overviewcolumns.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\overviewcolumns.php neu
// schreibt overviewcolumns.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.

include __DIR__ .'/contentsetup.php';

use Cube\Post\PostColumnRepository;
use Cube\Post\PostColumns;
use Cube\Post\PostColumnValues;

$_SESSION = ['dateFormat' => 'd.m.Y'];
$errors = function(): string {
    $log = (string)@file_get_contents(T_WORK .'php.log');
    file_put_contents(T_WORK .'php.log', '');
    return implode('', array_map(fn($line) => "\nProtokoll: ". preg_replace('/^\[[^\]]*\] /', '', str_replace(T_DB, 'DB', $line)), array_filter(explode("\n", trim(str_replace("\r", '', $log))))));
};

/* Aufrufe */

$viewFields = fn(int $containerId) => cbContentContainerFields($pdo, $admin, $containerId)['view'];
$zone = fn(int $containerId) => $containerId === 21 ? 'media' : 'content';

// Datenbankfehler landen wie in den Controllern im Protokoll. Rückgabe: [Spalten, angezeigte Schlüssel, Herkunft, hat der Container einen Standard?]
$columns = new PostColumnRepository($pdo, C_TABLEPREFIX, 1);
$attempt = function(Closure $action, mixed $default) {
    try {
        return $action();
    } catch( PDOException $e ) {
        error_log('PDO error: '. $e->getMessage());
        return $default;
    }
};
$read = function(int $containerId, bool $dialog = false, int $ugcId = 1) use ( $columns, $attempt, $lang, &$viewFields, $zone ): array {
    $fields = $viewFields($containerId);
    $isMedia = $zone($containerId) === 'media';
    $result = $dialog ? PostColumns::dialog($lang) : $attempt(fn() => $columns->load($lang, $isMedia, $containerId, $ugcId, $fields), null) ?? PostColumns::create($lang, $isMedia, $fields, null, null, null);
    return [$result->available, $result->selected, $result->source, $result->hasContainerDefault, $result->table()];
};
$values = fn(array $items, array $table) => $attempt(fn() => ( new PostColumnValues($pdo, C_TABLEPREFIX, 1, $lang, $_SESSION['dateFormat'], 'H:i') )->fill($items, $table), $items);
$save = function(int $containerId, string $scope, mixed $keys) use ( $columns, $attempt, $read ): bool {
    $selected = PostColumns::filter($keys, $read($containerId)[0]);
    return $attempt(function() use ( $columns, $containerId, $scope, $selected ): bool {
        match( true ) {
            $scope === 'user' && $selected      => $columns->saveOwn($containerId, 1, $selected),
            $scope === 'reset'                  => $columns->saveOwn($containerId, 1, []),
            $scope === 'container' && $selected => $columns->saveForAll($containerId, 1, $selected),
            $scope === 'containerReset'         => $columns->saveDefault($containerId, []),
            default                             => $done = false
        };
        return $done ?? true;
    }, false);
};
$remove = fn(int $containerId, int $fieldId) => $attempt(fn() => $columns->removeField($containerId, $fieldId), null);

/* Daten: Container 20 mit jedem Feldtyp, 21 Medien */

$structure = [];
$field = function(int $id, string $type, string $name, array $data = [], int $containerId = 20, bool $used = true) use ( $pdo, $ids, &$structure ): void {
    tInsert($pdo, 'fields', $data + $ids + ['id' => $id, 'containerId' => $containerId, 'type' => $type, 'fieldname' => $name, 'label' => ucfirst($name), 'edit' => 1, 'view' => 1, 'height' => 1, 'width' => 100, 'widthUnit' => 'percent']);
    if( $used ) {
        $structure[$containerId][] = $id;
    }
};
foreach( [20 => 'content', 21 => 'media'] as $id => $type ) {
    tInsert($pdo, 'content_container', $ids + ['id' => $id, 'type' => $type, 'name' => "Container $id"]);
}
$field(100, 'text', 'text', ['label' => 'Zeile & <b>']);
$field(101, 'checkbox', 'haken');
$field(102, 'date', 'tag');
$field(103, 'date', 'zeitpunkt', ['time' => 1]);
$field(104, 'integer', 'menge', ['prefix' => 'ca.', 'suffix' => 'Stück']);
$field(105, 'float', 'preis', ['suffix' => '€']);
$field(106, 'float', 'genau', ['decimalsView' => 4]);
$field(107, 'integer', 'anteil', ['mode' => 'percent']);
$field(108, 'float', 'anteil2', ['mode' => 'percent', 'decimalsView' => 3]);
$field(109, 'float', 'anteil0', ['mode' => 'percent', 'decimalsView' => 0]);
$field(110, 'select', 'farbe', ['mode' => 'checkbox', 'selectItems' => "rot=Rot & <b>\r\nblau = Blau\r\ngelb\r\n1=Eins=1"]);
$field(111, 'thumbnail', 'bild');
$field(112, 'upload', 'datei');
$field(113, 'text', 'editor', ['rte' => 1]);
$field(120, 'link', 'verweis');
$field(121, 'text', 'title');
$field(122, 'text', 'online');
$field(123, 'text', 'mit-strich');
$field(124, 'text', 'ohnelabel', ['label' => ' ']);
$field(125, 'text', 'gesperrt', ['view' => null]);
$field(126, 'text', 'unbenutzt', [], 20, false);
$field(130, 'thumbnail', 'preview', [], 21, false);
$field(131, 'text', 'autor', [], 21);
$field(132, 'thumbnail', 'preview2', [], 21);

foreach( $structure as $containerId => $fieldIds ) {
    // "comment" ist ein Zähler, keine Feld-ID
    $pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = ?')->execute([json_encode(['tabs' => ['a' => 'A'], 'fieldsets' => ['a' => ['rows' => [['headline' => null, 'blocks' => [array_slice($fieldIds, 0, 3) + ['comment' => 126], array_slice($fieldIds, 3)]]]]]]), $containerId]);
}

/* Hilfen */

$cases = [];
$store = function(int $containerId, ?string $container, ?string $own) use ( $pdo ): void {
    $pdo->exec('DELETE FROM `cube_overview_columns`');
    $pdo->prepare('UPDATE `cube_content_container` SET `overviewColumns` = ? WHERE `id` = ?')->execute([$container, $containerId]);
    if( $own !== null ) {
        tInsert($pdo, 'overview_columns', ['clientId' => 1, 'ugcId' => 1, 'area' => 'container', 'parentId' => $containerId, 'columns' => $own]);
    }
};
$stored = fn(int $containerId = 20) => 'Container: '. json_encode($pdo->query("SELECT `overviewColumns` FROM `cube_content_container` WHERE `id` = $containerId")->fetchColumn())
    .', Benutzer: '. json_encode($pdo->query("SELECT CONCAT(`ugcId`, ' ', `area`, ' ', `columns`) FROM `cube_overview_columns` WHERE `parentId` = $containerId ORDER BY `id`")->fetchAll(PDO::FETCH_COLUMN));
$json = fn(mixed $data) => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$selection = function(string $name, int $containerId, bool $dialog = false, int $ugcId = 1) use ( &$cases, $read, $errors ): void {
    $errors();
    [, $selected, $source, $hasDefault, $table] = $read($containerId, $dialog, $ugcId);
    $cases["Auswahl: $name"] = implode(' ', $selected) ."\nHerkunft: $source, Standard des Containers: ". ( $hasDefault ? 'ja' : 'nein' ) .( array_keys($table) === $selected ? '' : "\nTabelle: ". implode(' ', array_keys($table)) ) . $errors();
};

/* 1. Verfügbare Spalten */

foreach( [20 => 'Beiträge', 21 => 'Medien', 3 => 'Container ohne Struktur'] as $id => $name ) {
    $cases["Verfügbar: $name"] = $json($read($id)[0]);
}

/* 2. Auswahl */

$selection('Beiträge', 20);
$selection('Medien', 21);
$selection('Dialog', 20, true);
foreach( [
    'Container' => ['["title","f_104","changed"]', null],
    'Benutzer vor Container' => ['["title","changed"]', '["f_105","title","id"]'],
    'ohne Titel, mit ID' => [null, '["workflow","id","f_100"]'],
    'ohne Titel und ID' => [null, '["workflow","f_100"]'],
    'doppelt, unbekannt, gesperrt, kein Text' => [null, '["title","title","f_999","f_125","unsinn",5,null,["id"],"id"]'],
    'früher mit Feldnamen gespeichert' => [null, '["title","f_menge","f_gibtesnicht"]'],
    'nichts mehr davon da' => ['["title","online"]', '["f_999"]'],
    'kein gültiges JSON' => ['kaputt', '"title"'],
    'leer' => ['', '[]']
] as $name => [$container, $own] ) {
    $store(20, $container, $own);
    $selection($name, 20);
}
$store(20, '["title","online"]', '["title","id"]');
$selection('anderer Benutzer', 20, false, 2);
$selection('Dialog trotz Auswahl', 20, true);
foreach( ['content_container', 'overview_columns'] as $table ) {
    // Die Felder vorher lesen, denn cbContentContainerFields() braucht den Container
    $fields = $viewFields(20);
    $viewFieldsBefore = $viewFields;
    $viewFields = fn(int $containerId) => $fields;
    tBroken($table, fn() => $selection("Tabelle $table fehlt", 20));
    $viewFields = $viewFieldsBefore;
}

/* 3. Werte */

$texts = ['Text', ' ', null, '<p>Erster</p><p>Zweiter<br>Dritter</p><ul><li>A</li><li>B</li></ul>', "A &amp; B &lt;b&gt;\n\n  C&nbsp;D", str_repeat('Wort äöü ', 12), str_repeat('x', 80), "Kaputt \xE4 hier", '0', '<h2>Titel</h2>Text', '<img src="x">'];
$contents = [
    100 => $texts, 113 => $texts,
    101 => ['1', '0', null, 'ja'], 102 => ['2026-03-01 08:30:15', 'unsinn', ''], 103 => ['2026-03-01 08:30:15', '2026-03-01'],
    104 => ['1234567', '0', '-5', 'viele'], 105 => ['1234.5', '1.999', '0', '-0.001', 'x'], 106 => ['1.23456', '2'],
    107 => ['45', 'x'], 108 => ['45.678'], 109 => ['45.678'],
    110 => ['["rot","blau"]', '["gelb","weg"]', '["1"]', '[1]', '[null]', '[]', 'rot', '""'],
    111 => ['1/bild.jpg', ''], 112 => ['1/ordner/Datei äöü.pdf', 'ohne.pdf'], 124 => ['Text']
];
$items = $names = [];
$table = $read(20)[0];
foreach( range(0, 10) as $i ) {
    $items[700 + $i] = ['id' => 700 + $i, 'title' => "Eintrag $i"];
    tInsert($pdo, 'posts', $ids + ['id' => 700 + $i, 'containerId' => 20, 'title' => "Eintrag $i"]);
}
foreach( $contents as $fieldId => $list ) {
    foreach( $list as $i => $content ) {
        $name = $table["f_$fieldId"]['fieldname'];
        // Ungültige Zeichen nimmt die Datenbank nicht an
        tInsert($pdo, 'content', $ids + ['containerId' => 20, 'postId' => 700 + $i, 'fieldId' => $fieldId, 'fieldname' => $name, 'type' => $table["f_$fieldId"]['field']['type'], 'content' => $content === null ? null : mb_scrub($content)]);
    }
}
$errors();
$result = $values($items, $table);
foreach( $contents as $fieldId => $list ) {
    $lines = [];
    foreach( $list as $i => $content ) {
        $lines[] = json_encode($content === null ? null : mb_scrub($content), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) .' => '. json_encode($result[700 + $i]["f_$fieldId"], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    $cases['Werte: '. $table["f_$fieldId"]['fieldname'] .', '. $table["f_$fieldId"]['field']['type']] = implode("\n", $lines);
}
$cases['Werte: Meldungen'] = $errors();
$cases['Werte: Zeile ohne Inhalte, Spalten ohne Feld'] = $json($values([710 => $items[710], 799 => ['id' => 799]], array_intersect_key($table, ['title' => 1, 'f_104' => 1, 'f_101' => 1])));
$cases['Werte: keine Einträge'] = $json($values([], $table));
$cases['Werte: keine Felder'] = $json($values([700 => $items[700]], ['title' => $table['title']]));
$pdo->exec('UPDATE `cube_content` SET `clientId` = 2 WHERE `postId` = 701');
$cases['Werte: anderer Mandant'] = $json($values([701 => $items[701]], ['f_104' => $table['f_104']]));
tBroken('content', function() use ( &$cases, $json, $values, $items, $table, $errors ) {
    $errors();
    $cases['Werte: Tabelle content fehlt'] = $json($values([700 => $items[700]], ['f_104' => $table['f_104']])) . $errors();
});

/* 4. Speichern */

foreach( [
    'Benutzer' => ['user', ['f_104', 'id', 'f_104', 'unsinn']], 'Benutzer, nichts gewählt' => ['user', []], 'Benutzer, kein Array' => ['user', 'title'], 'zurücksetzen' => ['reset', null],
    'als Standard' => ['container', ['title', 'f_100']], 'als Standard, nichts gewählt' => ['container', ['unsinn']], 'Standard entfernen' => ['containerReset', null], 'unbekannt' => ['unsinn', ['title']]
] as $name => [$scope, $keys] ) {
    foreach( ['vorher leer' => [null, null], 'vorher gefüllt' => ['["title","online"]', '["title","id"]']] as $before => [$container, $own] ) {
        $store(20, $container, $own);
        $done = $save(20, $scope, $keys);
        $cases["Speichern: $name, $before"] = ( $done ? 'gespeichert' : 'nicht gespeichert' ) ."\n". $stored() . $errors();
    }
}
$store(20, '["title","online"]', '["title","id"]');
tInsert($pdo, 'overview_columns', ['clientId' => 1, 'ugcId' => 2, 'area' => 'container', 'parentId' => 20, 'columns' => '["title"]']);
tInsert($pdo, 'overview_columns', ['clientId' => 1, 'ugcId' => 1, 'area' => 'group', 'parentId' => 20, 'columns' => '["name"]']);
$save(20, 'reset', null);
$cases['Speichern: zurücksetzen lässt andere stehen'] = $stored();
$pdo->exec("UPDATE `cube_content_container` SET `clientId` = 2 WHERE `id` = 21");
$save(21, 'container', ['title', 'id']);
$cases['Speichern: Container eines anderen Mandanten'] = $stored(21);
$pdo->exec("UPDATE `cube_content_container` SET `clientId` = 1 WHERE `id` = 21");

// Lässt sich der Standard nicht speichern, soll die eigene Auswahl bleiben
$store(20, null, '["title","id"]');
$errors();
$pdo->exec("CREATE TRIGGER `t_columns` BEFORE UPDATE ON `cube_content_container` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'gesperrt'");
$done = $save(20, 'container', ['title', 'f_100']);
$pdo->exec('DROP TRIGGER `t_columns`');
$cases['Speichern: Fehler beim Standard'] = ( $done ? 'gespeichert' : 'nicht gespeichert' ) ."\n". $stored() . $errors();

/* 5. Gelöschtes Feld entfernen */

foreach( ['enthalten' => ['["title","f_104","id"]', '["f_104","title"]'], 'nicht enthalten' => ['["title"]', '["title","f_1040"]'], 'nichts gespeichert' => [null, null], 'kein gültiges JSON' => ['kaputt', '5']] as $name => [$container, $own] ) {
    $store(20, $container, $own);
    $remove(20, 104);
    $cases["Feld gelöscht: $name"] = $stored() . $errors();
}
tBroken('overview_columns', function() use ( &$cases, $remove, $errors ) {
    $remove(20, 104);
    $cases['Feld gelöscht: Tabelle overview_columns fehlt'] = ltrim($errors());
});

tCompareCases($cases);
