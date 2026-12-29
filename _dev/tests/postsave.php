<?php

/* cbPostSave(): Was in den Tabellen posts, content und relation steht, mit postsave.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\postsave.php neu
// schreibt postsave.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
// Dass Fehler nichts halb Gespeichertes hinterlassen, prüft save.php, ebenso Dateien und Vorschaubilder.

include __DIR__ .'/contentsetup.php';

define('C_CACHE_PATH', T_WORK .'cache/');

foreach( ['cbPostSave', 'cbCleanString', 'cbBuildFlatParentArray', 'cbSortNestedParentArray'] as $function ) {
    include_once C_BACKEND_PATH ."function/function.$function.php";
}

// Vor jedem Fall liegt für die Beiträge 50 bis 52 etwas im Cache. Rückgabe: Beiträge, deren Cache danach fehlt
function cacheCheck(bool $fill): array {
    $missing = [];
    foreach( [50, 51, 52] as $id ) {
        $dir = C_CACHE_PATH ."1/$id/abc/def";
        if( $fill && !is_dir($dir) ) {
            mkdir($dir, 0777, true);
        }
        if( $fill ) {
            file_put_contents("$dir/x.cache", '');
        }
        clearstatcache();
        if( !is_dir(C_CACHE_PATH ."1/$id") ) {
            $missing[] = "Cache gelöscht: $id";
        }
    }
    return $missing;
}

// Abfragen zählen und auf Wunsch eine davon scheitern lassen
class TestStatement extends PDOStatement
{
    public static int $count = 0;
    public static int $failAt = 0;
    public static ?string $failed = null;

    protected function __construct() {}

    public function execute(?array $params = null): bool
    {
        if( ++self::$count === self::$failAt ) {
            self::$failed = $this->queryString;
            throw new PDOException('TESTFEHLER');
        }
        return parent::execute($params);
    }
}
$pdo->setAttribute(PDO::ATTR_STATEMENT_CLASS, ['TestStatement']);

/* Mandanten und Benutzer: Hier gelten die Fremdschlüssel wie im Betrieb */

foreach( [1, 2] as $id ) {
    tInsert($pdo, 'client', ['id' => $id, 'name' => "Mandant $id"]);
    tInsert($pdo, 'user', ['id' => $id, 'email' => "$id@example.org", 'password' => '']);
    tInsert($pdo, 'user_group_client', ['id' => $id, 'clientId' => 1, 'userId' => $id]);
}

/* Felder */

// 1 steht nicht in der Struktur. Die ID ist mit Absicht so klein: Die Struktur enthält auch Zahlen, die keine Felder sind.
foreach( [
    [1, 1, 'text', 'erstes', []], [201, 1, 'text', 'title', []], [202, 1, 'text', 'url', []], [203, 1, 'checkbox', 'cachedrop', []], [204, 1, 'select', 'workflow', ['mode' => 'select']],
    [205, 1, 'date', 'onlinedate', ['time' => 1]], [206, 1, 'date', 'offlinedate', ['time' => 1]], [207, 1, 'link', 'parent', ['mode' => 'select', 'containers' => '["1"]']],
    [208, 1, 'select', 'template', ['mode' => 'select']], [209, 1, 'integer', 'zahl', []], [210, 1, 'coordinates', 'ort', []], [211, 1, 'index', 'verzeichnis', ['index' => '["201","209","210"]']],
    [212, 1, 'relation', 'absatz', ['mode' => 'embed', 'containers' => '["2"]', 'targetField' => 229, 'inherit' => 1]], [213, 1, 'link', 'links', ['mode' => 'lookup', 'containers' => '["3"]', 'sortable' => 1]],
    [214, 1, 'relation', 'bezug', ['mode' => 'lookup', 'containers' => '["3"]', 'targetField' => 230]], [216, 1, 'text', 'fest', ['readonly' => 1]], [217, 1, 'text', 'aussen', []],
    [218, 1, 'password', 'geheim', []], [219, 1, 'float', 'preis', []], [220, 1, 'text', 'notiz', ['comment' => str_repeat('Hinweis ', 9)]], [221, 1, 'index', 'leer', []],
    [222, 1, 'relation', 'lose', ['mode' => 'embed', 'containers' => '["2"]', 'targetField' => 231]],
    [228, 2, 'date', 'onlinedate', ['time' => 1]], [229, 2, 'relation', 'eltern', ['mode' => 'lookup', 'containers' => '["1"]', 'targetField' => 212, 'edit' => null]],
    [230, 3, 'relation', 'zurueck', ['mode' => 'lookup', 'containers' => '["1"]', 'targetField' => 214]], [231, 2, 'relation', 'eltern2', ['mode' => 'lookup', 'containers' => '["1"]', 'targetField' => 222, 'edit' => null]],
] as [$id, $containerId, $type, $name, $values] ) {
    tInsert($pdo, 'fields', $values + $ids + ['id' => $id, 'containerId' => $containerId, 'type' => $type, 'fieldname' => $name, 'label' => ucfirst($name), 'edit' => 1, 'view' => 1]);
}
$types = $pdo->query('SELECT `id`, `type`, `fieldname`, `mode` FROM `cube_fields`')->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
$allFields = cbContentContainerFields($pdo, $admin, 1);
$container = cbContentContainerRead($pdo, $admin, 1);

// Beitrag 50 mit Inhalt, darunter 51 und darunter 53; Absätze 60 und 61
$content = fn(int $post, int $containerId, array $fields) => array_map(fn($id) => tInsert($pdo, 'content', ( is_array($fields[$id]) ? $fields[$id] : ['content' => $fields[$id]] ) + $ids + ['containerId' => $containerId, 'postId' => $post, 'fieldId' => $id, 'fieldname' => $types[$id]['fieldname'], 'type' => $types[$id]['type']]), array_keys($fields));
$pdo->exec('DELETE FROM `cube_content`');
$pdo->exec("UPDATE `cube_posts` SET `depth` = 1, `url` = CONCAT('seite-', `id`)");
$pdo->exec('UPDATE `cube_posts` SET `depth` = 2 WHERE `id` = 51');
tInsert($pdo, 'posts', $ids + ['id' => 53, 'containerId' => 1, 'title' => 'Enkel', 'parentId' => 51, 'depth' => 3, 'workflow' => 'active']);
tInsert($pdo, 'posts', $ids + ['id' => 54, 'containerId' => 1, 'title' => 'Im Papierkorb', 'url' => 'weg', 'deleted' => 1, 'workflow' => 'active']);
foreach( [60 => 'Absatz A', 61 => 'Absatz B'] as $i => $title ) {
    tInsert($pdo, 'posts', $ids + ['id' => $i, 'containerId' => 2, 'title' => null, 'workflow' => 'draft']);
    $content($i, 2, [20 => $title, 24 => '["draft"]', 228 => null, 229 => null]);
    tInsert($pdo, 'relation', ['fieldId' => 212, 'fieldname' => 'absatz', 'postId' => 50, 'targetId' => $i, 'order' => $i - 59]);
    tInsert($pdo, 'relation', ['fieldId' => 229, 'fieldname' => 'eltern', 'postId' => $i, 'targetId' => 50, 'order' => 1]);
}
$content(50, 1, [201 => 'Beitrag', 202 => 'seite-50', 203 => null, 204 => '["draft"]', 205 => null, 206 => null, 207 => null, 208 => null, 209 => '7', 210 => ['lat' => 48.5, 'lng' => 9.25], 211 => 'Beitrag 7 48.5 9.25', 212 => null, 213 => null, 214 => null, 216 => 'bleibt', 217 => 'bleibt', 218 => 'alt', 219 => '7.5', 220 => 'Notiz', 1 => 'bleibt']);
$content(30, 3, [230 => null]);
tInsert($pdo, 'relation', ['fieldId' => 213, 'fieldname' => 'links', 'postId' => 50, 'targetId' => 33, 'order' => 1]);
tInsert($pdo, 'relation', ['fieldId' => 214, 'fieldname' => 'bezug', 'postId' => 50, 'targetId' => 30, 'order' => 1]);
tInsert($pdo, 'relation', ['fieldId' => 230, 'fieldname' => 'zurueck', 'postId' => 30, 'targetId' => 50, 'order' => 1]);
$ruleId = tInsert($pdo, 'rule', $ids + ['name' => 'Regel', 'function' => 'regel', 'status' => 'active']);

/* Hilfen */

// Ausgangszustand der drei Tabellen
$start = [];
foreach( ['posts', 'content', 'relation'] as $table ) {
    $start[$table] = $pdo->query("SELECT * FROM `cube_$table` ORDER BY `id`")->fetchAll(PDO::FETCH_ASSOC);
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach( $start as $table => $rows ) {
    $pdo->exec("CREATE TABLE `start_$table` AS SELECT * FROM `cube_$table`");
}
$restore = function() use ( $pdo, $start ): void
{
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    $pdo->beginTransaction();
    foreach( $start as $table => $rows ) {
        $pdo->exec("DELETE FROM `cube_$table`");
        $pdo->exec("INSERT INTO `cube_$table` SELECT * FROM `start_$table`");
    }
    $pdo->commit();
    $pdo->exec('ALTER TABLE `cube_posts` AUTO_INCREMENT = 1000');
};

// Zeilen so aufschreiben, dass sie bei jedem Lauf gleich sind: Zeitpunkte und zufällige Adressen ersetzen
$rows = function() use ( $pdo ): array
{
    $lines = [];
    foreach( ['posts' => 'id', 'content' => 'postId, fieldId, id', 'relation' => 'fieldId, postId, order, targetId, id'] as $table => $order )
    {
        $count = [];
        foreach( $pdo->query("SELECT * FROM `cube_$table` ORDER BY `". str_replace(', ', '`, `', $order) .'`')->fetchAll(PDO::FETCH_ASSOC) as $row )
        {
            $key = match($table) { 'posts' => "posts $row[id]", 'content' => "content $row[postId]/$row[fieldId]", 'relation' => "relation $row[fieldId]: $row[postId] -> $row[targetId]" };
            $count[$key] = ( $count[$key] ?? 0 ) + 1;
            unset($row['id'], $row['clientId']);
            foreach( $row as $column => $value ) {
                if( in_array($column, ['created', 'changed']) && $value ) {
                    $row[$column] = 'JETZT';
                } elseif( is_string($value) ) {
                    $row[$column] = preg_replace('/\b[0-9a-f]{40}\b/', 'ZUFALL', $value);
                }
            }
            $lines[$key . ( $count[$key] > 1 ? " (noch einmal: $count[$key])" : '' )] = json_encode(array_filter($row, fn($value) => !is_null($value)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
    return $lines;
};

// Werte in die Form bringen, die cbValidatePost() liefert
$complete = function(array $posts) use ( &$complete, $types ): array
{
    foreach( $posts as &$fields ) {
        foreach( $fields as $fieldId => &$value ) {
            $value = ['type' => $types[$fieldId]['type'], 'fieldname' => $types[$fieldId]['fieldname'], 'content' => $types[$fieldId]['mode'] == 'embed' && $value ? $complete($value) : $value];
        }
    }
    return $posts;
};

$cases = [];
$visible = [201, 202, 203, 204, 205, 206, 207, 208, 209, 210, 212, 213, 214, 216, 218, 219, 220, 211, 221];
$run = function(array $post, array $options) use ( $pdo, $admin, $lang, $allFields, $container, $visible, $complete ): mixed
{
    $GLOBALS['messages'] = [];
    cacheCheck(true);
    file_put_contents(T_WORK .'php.log', '');
    $structure = ['tabs' => ['a' => 'A', 'b' => 'B'], 'fieldsets' => []];
    foreach( array_chunk($options['fields'] ?? $visible, 8) as $i => $chunk ) {
        $structure['fieldsets'][$i ? 'b' : 'a']['rows'][] = ['headline' => null, 'blocks' => array_chunk($chunk, 3)];
    }
    if( $options['fields'] ?? true ) {
        $pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = 1')->execute([json_encode($structure)]);
        $structure = cbContentContainerStructure($lang, $pdo, $admin, 1, $allFields)['edit'];
    }
    $id = key($post);
    $param = is_numeric($id) ? ['action' => 'edit', 'id' => $id] : ['action' => 'new'];
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    TestStatement::$count = 0;
    TestStatement::$failAt = $options['failAt'] ?? 0;
    try {
        return cbPostSave($pdo, $admin, $lang, $param, $complete($post), null, $structure, $options['all'] ?? $allFields, ( $options['container'] ?? [] ) + $container, 'content');
    } finally {
        TestStatement::$failAt = 0;
    }
};
$case = function(string $name, array $post, array $options = []) use ( &$cases, $pdo, $restore, $rows, $run, $ids, $ruleId ): void
{
    $restore();
    $pdo->exec('DELETE FROM `cube_content_container_rules`');
    foreach( $options['rules'] ?? [] as $fieldId ) {
        tInsert($pdo, 'content_container_rules', $ids + ['containerId' => 1, 'fieldId' => $fieldId, 'ruleId' => $ruleId, 'status' => 'active', 'mode' => 'always', 'apply' => 'always', 'order' => 1]);
    }
    foreach( (array)( $options['sql'] ?? [] ) as $sql ) {
        $pdo->exec($sql);
    }
    $before = $rows();
    $result = $run($post, $options);
    $after = $rows();

    $lines = ['Rückgabe: '. json_encode($result), ...cacheCheck(false)];
    foreach( $before + $after as $key => $row )
    {
        $old = $before[$key] ?? null;
        $new = $after[$key] ?? null;
        if( $old === $new ) {
            continue;
        }
        if( !is_null($old) ) {
            $lines[] = "- $key $old";
        }
        if( !is_null($new) ) {
            $lines[] = "+ $key $new";
        }
    }
    $cases[$name] = tFieldHtml(implode("\n", $lines) ."\n");
};

$target = fn(int ...$list) => array_fill_keys($list, ['containerId' => 3, 'title' => 'x']);
$full = [
    201 => 'Titel', 202 => 'neue-seite', 203 => 1, 204 => '["active"]', 205 => ['date' => '2026-05-01', 'time' => '08:00:00'], 206 => ['date' => '2026-06-01', 'time' => null], 207 => $target(52), 208 => '["2"]',
    209 => '9', 210 => ['lat' => 1.5, 'lng' => 2.5, 'zoom' => 4], 213 => $target(33, 30), 214 => $target(31, 30), 218 => 'geheim', 219 => '3,5', 220 => 'Neu',
];
$same = [
    201 => 'Beitrag', 202 => 'seite-50', 203 => null, 204 => '["draft"]', 205 => ['date' => null, 'time' => null], 206 => ['date' => null, 'time' => null], 207 => null, 208 => null,
    209 => '7', 210 => ['lat' => '48.5', 'lng' => '9.25', 'zoom' => null], 212 => [60 => [20 => 'Absatz A', 21 => null, 24 => '["draft"]'], 61 => [20 => 'Absatz B', 21 => null, 24 => '["draft"]']],
    213 => $target(33), 214 => $target(30), 218 => 'alt', 219 => '7.5', 220 => 'Notiz',
];
$new = fn(array $fields = []) => ['new-1' => $fields];
$edit = fn(array $fields = []) => [50 => $fields + $same];

/* 1. Neue Beiträge */

$case('Neu mit allem', $new($full + [212 => ['new-2' => [20 => 'Erster', 21 => null, 24 => '["draft"]'], 'new-3' => [20 => 'Zweiter', 21 => null, 24 => null]]]));
$case('Neu, nur Titel', $new([201 => 'Titel']));
$case('Neu, nichts ausgefüllt', $new());
$case('Neu ohne Adressfeld in der Struktur', $new([201 => 'Titel']), ['fields' => [201]]);
$case('Neu ohne Adressfeld im Container', $new([201 => 'Titel']), ['fields' => [201], 'all' => ['edit' => array_diff_key($allFields['edit'], [202 => 1]), 'all' => array_diff_key($allFields['all'], [202 => 1])]]);
$case('Neu mit leerer Adresse', $new([201 => 'Titel', 202 => '']), ['fields' => [201, 202]]);
$case('Neu mit Schrägstrich in der Adresse', $new([202 => 'a/b']), ['fields' => [202]]);
$case('Neu unter einem Beitrag der zweiten Ebene', $new([201 => 'Titel', 202 => 'x', 207 => $target(51)]), ['fields' => [201, 202, 207]]);
$case('Neu ohne übergeordneten Beitrag', $new([202 => 'x', 207 => null]), ['fields' => [202, 207]]);
$case('Neu unter einem Beitrag, den es nicht gibt', $new([202 => 'x', 207 => $target(999)]), ['fields' => [202, 207]]);
$case('Neu unter einem fremden Beitrag', $new([202 => 'x', 207 => $target(39)]), ['fields' => [202, 207]]);
$case('Neu ohne Status', $new([202 => 'x', 204 => null]), ['fields' => [202, 204]]);
$case('Neu mit unbekanntem Template', $new([202 => 'x', 208 => '["999"]']), ['fields' => [202, 208]]);
$case('Neu, Vererbung ausgeschaltet', $new([201 => 'Titel', 202 => 'x', 204 => '["active"]', 222 => ['new-2' => [20 => 'Erster', 24 => '["draft"]']]]), ['fields' => [201, 202, 204, 222]]);
$case('Neu, Container leert den Cache immer', $new([201 => 'Titel', 202 => 'x']), ['fields' => [201, 202], 'container' => ['cachedrop' => 'forced']]);

/* 2. Vorhandene Beiträge */

$case('Nichts geändert', $edit());
$case('Alles geändert', [50 => $full + [212 => [61 => [20 => 'Absatz B', 21 => null, 24 => '["draft"]'], 'new-1' => [20 => 'Dritter', 21 => null, 24 => '["draft"]']]]]);
$case('Alles geleert', [50 => array_fill_keys(array_keys($same), null)]);
$case('Nur der Titel geändert', $edit([201 => 'Anders']));
$case('Nur ein Absatz geändert', $edit([212 => [60 => [20 => 'Anders', 24 => '["draft"]'], 61 => [20 => 'Absatz B', 24 => '["draft"]']]]));
$case('Adresse geändert', $edit([202 => 'andere/seite']));
$case('Adresse geleert', $edit([202 => '']));
$case('Adresse gehört einem anderen Beitrag', $edit([202 => 'seite-52']));
$case('Adresse gehört einem Beitrag im Papierkorb', $edit([202 => 'weg']));
$case('Status geändert, Absätze erben', $edit([204 => '["active"]', 205 => ['date' => '2026-05-01', 'time' => null]]));
$case('Status geleert', $edit([204 => null]));
$case('Template gewählt', $edit([208 => '["1"]']));
$case('Unter einen anderen Beitrag verschoben', $edit([207 => $target(52)]));
$case('Unter einen Beitrag, den es nicht gibt', $edit([207 => $target(999)]));
$case('Auf die oberste Ebene verschoben', [51 => [201 => 'Unterbeitrag', 207 => null]], ['fields' => [201, 207]]);
$case('Übergeordneter Beitrag bleibt', [51 => [201 => 'Unterbeitrag', 207 => $target(50)]], ['fields' => [201, 207]]);
$case('Verknüpfungen sortiert', $edit([213 => $target(30, 33)]));
$case('Nur ein Teil der Felder', [50 => [209 => '8']], ['fields' => [209]]);
$case('Index ohne Felder', [50 => []], ['fields' => [221]]);
$case('Beitrag ohne Zeilen in der Content-Tabelle', [52 => [201 => 'Neuer Titel', 202 => 'neue-adresse', 204 => '["inactive"]', 205 => ['date' => '2026-05-01', 'time' => null]]], ['fields' => [201, 202, 204, 205]]);
$case('Beitrag ohne Zeilen, übergeordneter Beitrag gewählt', [52 => [201 => 'Neuer Titel', 207 => $target(50)]], ['fields' => [201, 207]]);
$case('Zeile fehlt nur beim Titel', $edit([201 => 'Neuer Titel']), ['sql' => 'DELETE FROM `cube_content` WHERE `postId` = 50 AND `fieldId` = 201']);
$case('Feld mit langem Kommentar', $edit([220 => 'Anders']), ['fields' => [220]]);
$case('Beitrag, den es nicht gibt', [998 => [201 => 'Titel']], ['fields' => [201]]);

/* 3. Cache */

foreach( ['forced', 'optional', 'disabled'] as $mode ) {
    foreach( ['mit' => 1, 'ohne' => null] as $label => $value ) {
        $case("Cache $mode, $label Häkchen", $edit([203 => $value]), ['fields' => [203], 'container' => ['cachedrop' => $mode]]);
    }
}
$case('Cache nach einem Fehler', $edit([203 => 1, 207 => $target(999), 208 => '["999"]']), ['container' => ['cachedrop' => 'forced']]);

/* 4. Auswahl der Felder und Regeln */

$case('Leere Struktur, neu', $new([201 => 'Titel']), ['fields' => []]);
$case('Leere Struktur, bearbeiten', $edit([201 => 'Titel']), ['fields' => []]);
$case('Nur lesbares Feld geschickt', [50 => [216 => 'geändert', 209 => '7']], ['fields' => [216, 209]]);
$case('Nur ein lesbares Feld in der Struktur', [50 => [216 => 'geändert']], ['fields' => [216]]);
$case('Regel auf nur lesbarem Feld, gelaufen', [50 => [216 => 'aus der Regel', 209 => '7']], ['fields' => [216, 209], 'rules' => [216]]);
$case('Regel auf nur lesbarem Feld, nicht gelaufen', [50 => [209 => '7']], ['fields' => [216, 209], 'rules' => [216]]);
$case('Regel auf ausgeblendetem Feld, gelaufen', [50 => [217 => 'aus der Regel', 209 => '7']], ['fields' => [209], 'rules' => [217]]);
$case('Regel auf ausgeblendetem Feld, nicht gelaufen', [50 => [209 => '7']], ['fields' => [209], 'rules' => [217]]);
$case('Regel auf ausgeblendetem Feld, neu', $new([217 => 'aus der Regel', 201 => 'Titel', 202 => 'x']), ['fields' => [201, 202], 'rules' => [217]]);
$case('Zwei Regeln auf demselben Feld', [50 => [217 => 'aus der Regel', 209 => '7']], ['fields' => [209], 'rules' => [217, 217]]);
$case('Ausgeblendetes Feld ohne Regel geschickt', [50 => [217 => 'geändert', 209 => '7']], ['fields' => [209]]);
$case('Regel auf einem Feld, das es nicht gibt', [50 => [209 => '7']], ['fields' => [209], 'rules' => [230]]);

/* 5. Jede Abfrage scheitert einmal: Die Meldung nennt die Stelle, gespeichert wird nichts */

$pdo->exec('DELETE FROM `cube_content_container_rules`');
foreach( ['Neu' => $new([212 => ['new-2' => [20 => 'Erster', 24 => null]]] + $full), 'Bearbeiten' => $edit([212 => [61 => [20 => 'B']]] + $full), 'Ohne Absätze' => $edit([201 => 'Anders', 212 => null])] as $label => $post )
{
    $lines = [];
    $restore();
    $before = $rows();
    for( $i = 1; $i < 400; $i++ )
    {
        TestStatement::$failed = null;
        $failed = false;
        $result = $run($post, ['failAt' => $i]);
        if( is_null(TestStatement::$failed) ) {
            break;
        }
        $log = trim(preg_replace('/^\[.*?\] /m', '', file_get_contents(T_WORK .'php.log')));
        $sql = preg_replace(['/\s+/', '/\?(, ?\?)+/', '/^(.{90}).*$/'], [' ', '?', '$1'], trim(TestStatement::$failed));
        $unchanged = $rows() === $before;
        $lines["$sql => ". strtok($log, "\n") . ( $result === false && $unchanged ? '' : ' TROTZDEM GESPEICHERT' )] = true;
        if( !$unchanged ) {
            $restore();
        }
    }
    ksort($lines);
    $messages = [];
    file_put_contents(T_WORK .'php.log', '');
    $cases["Fehler: $label"] = tFieldHtml(implode("\n", array_keys($lines)));
}

tCompareCases($cases);
