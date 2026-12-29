<?php

/* cbValidatePost(): Prüfung eines ganzen Beitrags samt Regeln, mit validatepost.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\validatepost.php neu
// schreibt validatepost.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
// Was die einzelnen Feldtypen ablehnen, prüft validatefield.php. Hier geht es um die Auswahl der Felder, Regeln,
// Passwörter, Dateien und das Sammeln der Meldungen.

$fakeUploads = true;
include __DIR__ .'/contentsetup.php';

define('C_RULE_PATH', T_WORK .'rules/');
file_put_contents(T_WORK .'datei', str_repeat('Datei ', 5));  # Gilt als hochgeladen

foreach( ['cbValidateField', 'cbValidatePost', 'cbCleanString', 'cbBuildFlatParentArray', 'cbSortNestedParentArray', 'cbValidateDate'] as $function ) {
    if( is_file(C_BACKEND_PATH ."function/function.$function.php") ) {
        include_once C_BACKEND_PATH ."function/function.$function.php";
    }
}

/* Felder des Beitrags in Container 1 */

foreach( [
    [101, 'text', 'title', ['notEmpty' => 1]], [102, 'text', 'url', []], [103, 'checkbox', 'haken', []], [104, 'coordinates', 'ort', ['unique' => 1]],
    [105, 'date', 'tag', []], [106, 'float', 'preis', []], [107, 'integer', 'zahl', ['valueMax' => 9]], [108, 'select', 'wahl', ['mode' => 'select', 'selectItems' => "a=A\nb=B"]],
    [109, 'link', 'links', ['mode' => 'lookup', 'containers' => '["3"]']], [110, 'relation', 'bezug', ['mode' => 'lookup', 'containers' => '["3"]']],
    [111, 'relation', 'absatz', ['mode' => 'embed', 'containers' => '["2"]', 'inherit' => 1]], [112, 'password', 'geheim', ['lengthMin' => 4]],
    [113, 'upload', 'datei', []], [114, 'index', 'verzeichnis', ['index' => '["101","106"]']], [115, 'note', 'hinweis', []], [116, 'thumbnail', 'bild', ['targetField' => 113]],
    [117, 'text', 'fest', ['readonly' => 1]], [118, 'checkbox', 'festhaken', ['readonly' => 1]], [119, 'text', 'versteckt', []], [120, 'text', 'gesperrt', ['edit' => null]],
    [121, 'relation', 'festabsatz', ['mode' => 'embed', 'containers' => '["2"]', 'readonly' => 1]], [122, 'index', 'leer', []], [123, 'password', 'festgeheim', ['readonly' => 1]],
] as [$id, $type, $name, $values] ) {
    tInsert($pdo, 'fields', $values + $ids + ['id' => $id, 'containerId' => 1, 'type' => $type, 'fieldname' => $name, 'label' => ucfirst($name), 'edit' => 1, 'view' => 1]);
}
$pdo->exec("UPDATE `cube_fields` SET `notEmpty` = 1 WHERE `id` = 20");
$pdo->exec("UPDATE `cube_fields` SET `valueMax` = 5 WHERE `id` = 25");
tInsert($pdo, 'content', $ids + ['containerId' => 1, 'postId' => 50, 'fieldId' => 112, 'type' => 'password', 'content' => 'alt']);

/* Regeln */

mkdir(C_RULE_PATH .'1', 0777, true);
$ruleIds = [];
foreach( [
    'regelGross' => 'return strtoupper((string)$value);',
    'regelEins' => 'return 1;',
    'regelFest' => 'return "aus der Regel";',
    'regelLeer' => 'return null;',
    'regelZiel' => 'return "33";',
    'regelDazu' => 'return $value ."!";',
    'regelTitel' => '$fields = current($postArray); return "Titel ist ". ( $fields[101] ?? "leer" ) ." in ". $container["id"] ." bei ". key($postArray);',
    'regelPasswort' => 'return $value === null ? null : $value ."-neu";',
    'regelAnders' => null, 'regelWeg' => false, 'cbData' => 'return "darf nicht laufen";',
] as $name => $code ) {
    $ruleIds[$name] = tInsert($pdo, 'rule', $ids + ['name' => $name, 'function' => $name, 'status' => 'active']);
    if( $code !== false ) {
        // regelAnders: Die Datei gibt es, die Funktion darin heißt aber anders
        file_put_contents(C_RULE_PATH ."1/$name.cube", '<?php function '. ( $code === null ? 'andererName' : ( $name === 'cbData' ? 'cbDataTest' : $name ) ) .'($pdo, $value, $container, $postArray) { '. ( $code ?? 'return "x";' ) .' }');
    }
}

/* Hilfen */

$allFields = cbContentContainerFields($pdo, $admin, 1);
$allFields['edit'] = array_diff_key($allFields['edit'], [120 => 1]);
$container = ['id' => 1, 'type' => 'content'];

// Zwei Reiter, damit auch die zweite Reihe und der zweite Block an der Reihe sind
$structure = function(array $ids): array {
    $rows = array_map(fn($part) => ['headline' => null, 'blocks' => [$part]], array_chunk($ids, 2, true));
    return ['tabs' => ['a' => 'A', 'b' => 'B'], 'fieldsets' => ['a' => ['rows' => array_slice($rows, 0, 1)], 'b' => ['rows' => array_slice($rows, 1)]]];
};

// Schlüssel der Meldungen: sha1("Beitrag-Feld")
$keys = [];
foreach( ['50', 'new-1', 'new-2', 'new-3', 'new-5', 'DUMMY'] as $post ) {
    foreach( [...range(20, 28), ...range(101, 123)] as $field ) {
        $keys[sha1("$post-$field")] = "$post/$field";
    }
}

$cases = [];
$case = function(string $name, array $visible, array $post, array $options = []) use ( &$cases, &$messages, $lang, $pdo, $admin, $allFields, $container, $structure, $keys, $ruleIds, $ids ): void
{
    $pdo->exec('DELETE FROM `cube_content_container_rules`');
    foreach( $options['rules'] ?? [] as $i => $rule ) {
        [$fieldId, $function] = $rule;
        tInsert($pdo, 'content_container_rules', ( $rule[2] ?? [] ) + $ids + ['containerId' => 1, 'fieldId' => $fieldId, 'ruleId' => $ruleIds[$function], 'status' => 'active', 'mode' => 'always', 'apply' => 'always', 'order' => $i + 1]);
    }
    file_put_contents(T_WORK .'php.log', '');
    $messages = [];
    $urls = $options['urls'] ?? [];
    $unique = $options['unique'] ?? [];
    try {
        $result = cbValidatePost($lang, $pdo, $options['permission'] ?? $admin, ['action' => is_numeric(key($post)) ? 'edit' : 'new'], $post, $options['files'] ?? [], $visible ? $structure($visible) : [], $structure([...$visible, ...( $options['hidden'] ?? [] )]), $allFields, $container, $urls, $unique);
    } catch (Throwable $e) {
        $result = ['Fehler' => get_class($e) .': '. str_replace(T_DB, 'DB', preg_replace('/, called in .*/', '', $e->getMessage()))];
    }
    $lines = [];
    foreach( ['data', 'error', 'files', 'Fehler'] as $part ) {
        if( !array_key_exists($part, $result) ) {
            continue;
        }
        $lines[] = "$part:". ( is_array($result[$part]) && $result[$part] ? '' : ' '. json_encode($result[$part]) );
        foreach( is_array($result[$part]) ? $result[$part] : [] as $key => $value )
        {
            // Je Feld eine Zeile
            foreach( $part === 'data' && is_array($value) ? $value : [null => $value] as $field => $item ) {
                $lines[] = '    '. $key . ( $field === '' ? '' : "/$field" ) .' '. json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }
    }
    $lines[] = 'Adressen und Werte im Formular: '. json_encode([$urls, $unique], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $cases[$name] = tFieldHtml(strtr(str_replace(T_WORK, '', implode("\n", $lines)), $keys) ."\n");
};
$good = [
    101 => 'Titel', 102 => 'Meine Seite', 103 => '1', 104 => ['lat' => '48.5', 'lng' => '9.25', 'zoom' => ''], 105 => ['date' => '2026-05-01'], 106 => '7,5', 107 => '7', 108 => 'a',
    109 => '30', 110 => '30,33', 111 => ['new-1' => [20 => 'Absatz', 21 => ['date' => '2026-05-01']]], 112 => ['new' => 'geheim'], 113 => ['rename' => ''],
];
$all = range(101, 118);

/* 1. Alle Feldtypen */

$case('Neu mit allem', $all, ['new-1' => $good]);
$case('Bearbeiten mit allem', $all, ['50' => $good]);
$case('Neu, nichts ausgefüllt', $all, ['new-1' => []]);
$case('Bearbeiten, nichts geschickt', $all, ['50' => []]);
$case('Jedes Feld falsch', $all, ['new-1' => [
    101 => '', 103 => 'x', 104 => ['lat' => 'abc', 'lng' => ''], 105 => ['date' => 'morgen'], 106 => 'abc', 107 => '12', 108 => 'x', 109 => '99', 110 => 'abc', 111 => ['new-2' => [20 => '']], 112 => ['new' => 'abc'],
]]);
$case('Ganz leer', $all, []);
$case('Struktur leer', [], ['new-1' => $good]);
$case('Nur ein Teil der Felder in der Struktur', [101, 107], ['new-1' => $good]);
$case('Kommentar in der Struktur', [101, 'comment' => 'Text', 107], ['new-1' => $good]);
$case('Doppelt in der Struktur', [101, 101], ['new-1' => $good]);
$case('Feld der Struktur ist nicht bearbeitbar', [101, 120], ['new-1' => [101 => 'A', 120 => 'B']]);
$case('Nur lesbare Felder', [117, 118, 121, 123], ['50' => [117 => 'eingeschleust', 118 => '1', 121 => ['new-1' => [20 => 'X']], 123 => ['new' => 'xyz']]]);
$case('Index zuerst', [114, 122, 101], ['new-1' => $good]);
$case('Vorhandene Adressen und Werte', [101, 102, 104, 107], ['new-1' => $good], ['urls' => ['new-2' => 'meine-seite'], 'unique' => [104 => ['new-2' => ['lat' => '48.5', 'lng' => '9.25', 'zoom' => null]]]]);

/* 2. Absätze */

$case('Zwei Absätze mit Fehlern', [101, 111], ['new-1' => [101 => '', 111 => ['new-2' => [20 => ''], 'new-3' => [20 => '', 21 => ['date' => 'x']]]]]);
$case('Erster Absatz mit Fehler, zweiter richtig', [111], ['new-1' => [111 => ['new-2' => [20 => ''], 'new-3' => [20 => 'A']]]]);
$case('Absatz im Absatz mit Fehler', [111], ['new-1' => [111 => ['new-2' => [20 => 'A', 22 => ['new-5' => [25 => '9']]]]]]);

// Die Absätze bekommen ein Adressfeld: Verglichen wird die bereinigte Adresse
tInsert($pdo, 'fields', $ids + ['id' => 28, 'containerId' => 2, 'type' => 'text', 'fieldname' => 'url', 'label' => 'Adresse', 'edit' => 1, 'view' => 1]);
$pdo->exec("UPDATE `cube_content_container` SET `structure` = REPLACE(`structure`, '[20,21]', '[20,21,28]') WHERE `id` = 2");
$case('Zwei Absätze mit gleicher Adresse', [111], ['new-1' => [111 => ['new-2' => [20 => 'A', 28 => 'Über uns'], 'new-3' => [20 => 'B', 28 => 'über  uns']]]]);

/* 3. Passwort */

foreach( [
    'unverändert' => ['new' => ''], 'unverändert eingegeben' => ['new' => 'alt'], 'neu' => ['new' => 'neues'], 'zu kurz' => ['new' => 'ab'], 'löschen' => ['new' => '', 'delete' => '1'], 'als Text' => 'neues', 'als Text unverändert' => 'alt',
] as $name => $value ) {
    $case("Passwort $name", [112], ['50' => [112 => $value]]);
    $case("Passwort $name, mit Regel", [112], ['50' => [112 => $value]], ['rules' => [[112, 'regelPasswort']]]);
}
$case('Passwort nicht geschickt', [101, 112], ['50' => [101 => 'A']]);

/* 4. Dateien */

$file = function(string $post, int $field, array $files): array {
    $sent = [];
    foreach( ['name' => 'a.pdf', 'full_path' => 'a.pdf', 'type' => 'x/y', 'tmp_name' => T_WORK .'datei', 'error' => 0, 'size' => 5] as $key => $value ) {
        $sent[$key] = [$post => [$field => array_fill_keys($files, $value)]];
    }
    return $sent;
};
$case('Datei', [113], ['new-1' => [101 => 'A']], ['files' => $file('new-1', 113, ['file'])]);
$case('Datei mit Vorschaubild', [113], ['new-1' => [101 => 'A']], ['files' => $file('new-1', 113, ['file', 'pdfPreview'])]);
$case('Nur eine Datei geschickt', [113, 101], [], ['files' => $file('new-1', 113, ['file'])]);
$embedded = [];
foreach( $file('new-2', 23, ['file']) as $key => $value ) {
    $embedded[$key] = ['new-1' => [111 => $value]];
}
$case('Datei in einem Absatz', [111], ['new-1' => [111 => ['new-2' => [20 => 'A']]]], ['files' => $embedded]);
$case('Datei vor einem Feld ohne Datei', [113, 101], ['new-1' => [101 => 'A']], ['files' => $file('new-1', 113, ['file'])]);

/* 5. Regeln */

$post = ['new-1' => [101 => 'Titel', 107 => '3', 119 => 'eingeschleust']];
foreach( ['always', 'backend', 'api'] as $mode ) {
    foreach( ['always', 'visible', 'hidden', 'all'] as $apply ) {
        $setting = ['mode' => $mode, 'apply' => $apply];
        $case("Regel $mode/$apply: eingeblendet", [101], $post, ['rules' => [[101, 'regelGross', $setting]]]);
        $case("Regel $mode/$apply: ausgeblendet", [101], ['new-1' => [101 => 'Titel']], ['rules' => [[119, 'regelFest', $setting]], 'hidden' => [119]]);
        $case("Regel $mode/$apply: nur lesbar", [101, 117], $post, ['rules' => [[117, 'regelFest', $setting]]]);
    }
}
$case('Regel: ausgeblendetes Feld mitgeschickt', [101], $post, ['rules' => [[119, 'regelGross']], 'hidden' => [119]]);
$case('Regel: Feld ohne Recht zum Bearbeiten', [101], $post, ['rules' => [[120, 'regelFest']], 'hidden' => [120]]);
$case('Regel: Feld nicht in der Struktur', [101], $post, ['rules' => [[119, 'regelFest']]]);
$case('Regel: Feld eingeblendet, aber nicht mitgeschickt', [101, 107], ['new-1' => [101 => 'A']], ['rules' => [[107, 'regelEins']]]);
$case('Regel: Häkchen nur lesbar', [118], ['new-1' => [101 => 'A']], ['rules' => [[118, 'regelEins']]]);
$case('Regel: Häkchen ausgeblendet', [101], $post, ['rules' => [[103, 'regelEins']], 'hidden' => [103]]);
$case('Regel: mehrere nacheinander', [101], $post, ['rules' => [[101, 'regelDazu', ['order' => 10]], [101, 'regelGross', ['order' => 9]], [101, 'regelDazu', ['order' => 2]]]]);
$case('Regel: sieht frühere Änderungen', [101], $post, ['rules' => [[101, 'regelGross'], [119, 'regelTitel']], 'hidden' => [119]]);
$case('Regel: Ergebnis ist ungültig', [101], $post, ['rules' => [[101, 'regelLeer']]]);
$case('Regel: mehrere Meldungen', [101, 107], $post, ['rules' => [[101, 'regelLeer'], [107, 'regelFest']]]);
$case('Regel: Zuweisung ausgeschaltet', [101], $post, ['rules' => [[101, 'regelGross', ['status' => 'inactive']]]]);
$case('Regel: Datei fehlt', [101], $post, ['rules' => [[101, 'regelWeg'], [119, 'regelWeg']], 'hidden' => [119]]);
$case('Regel: Funktion fehlt', [101], $post, ['rules' => [[101, 'regelAnders']]]);
$case('Regel: Name des CMS', [101], $post, ['rules' => [[101, 'cbData']]]);
$reader = ['content' => ['view' => [1]]] + $user;
foreach( [109 => 'Link', 110 => 'Relation'] as $id => $type ) {
    $case("Regel: $type ohne Leserecht gesetzt", [$id], ['new-1' => [$id => '']], ['rules' => [[$id, 'regelZiel']], 'permission' => $reader]);
    $case("Regel: $type vom Benutzer ohne Leserecht", [$id], ['new-1' => [$id => '33']], ['rules' => [[$id, 'regelZiel']], 'permission' => $reader]);
}
$pdo->exec("UPDATE `cube_rule` SET `status` = 'inactive' WHERE `function` = 'regelGross'");
$case('Regel: Regel ausgeschaltet', [101], $post, ['rules' => [[101, 'regelGross']]]);
$pdo->exec("UPDATE `cube_rule` SET `status` = 'active', `deleted` = 1 WHERE `function` = 'regelGross'");
$case('Regel: Regel im Papierkorb', [101], $post, ['rules' => [[101, 'regelGross']]]);

/* 6. Datenbankfehler */

foreach( ['rule', 'fields', 'content', 'posts'] as $table ) {
    tBroken($table, fn() => $case("Datenbankfehler: $table", [101, 102, 111, 112], ['50' => $good]));
}

tCompareCases($cases);
