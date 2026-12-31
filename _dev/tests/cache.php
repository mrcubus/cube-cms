<?php

/* Cache im Frontend: Inhalte werden nie als PHP ausgeführt, "cachetime = never" bleibt dynamisch */

include __DIR__ .'/lib.php';

$site = tFrontend();

/* Beispieldaten */

$pdo = tDatabase();
tInsert($pdo, 'system', ['name' => 'schemaVersion', 'value' => '999']);
tInsert($pdo, 'client', ['id' => 1, 'name' => 'Test']);
tInsert($pdo, 'content_container', ['id' => 1, 'clientId' => 1, 'type' => 'content', 'name' => 'Seite']);
tInsert($pdo, 'template_container', ['id' => 1, 'clientId' => 1, 'name' => 'Vorlagen', 'caching' => 'enabled']);

$php = '<p>x</p><?php echo "PWNED".(6*7); ?>|<?= "PWNED2" ?>|<?xml version="1.0"?>'."\nEnde ä";
$placeholder = '<!--CUBECMS:dyn:'. str_repeat('0', 32) .'-->';
foreach( [1 => 'Seite', 2 => 'Zwei', 3 => 'Drei'] as $id => $name ) {
    tInsert($pdo, 'posts', ['id' => $id, 'clientId' => 1, 'containerId' => 1, 'title' => $name, 'workflow' => 'active', 'online' => '2020-01-01']);
    tInsert($pdo, 'content', ['clientId' => 1, 'containerId' => 1, 'postId' => $id, 'fieldname' => 'name', 'type' => 'text', 'content' => $name]);
}
foreach( [['php', 'text', $php], ['forge', 'text', $placeholder], ['rel', 'relation', null]] as [$name, $type, $value] ) {
    tInsert($pdo, 'content', ['clientId' => 1, 'containerId' => 1, 'postId' => 1, 'fieldname' => $name, 'type' => $type, 'content' => $value]);
}
tInsert($pdo, 'relation', ['postId' => 1, 'fieldname' => 'rel', 'targetId' => 2, 'order' => 1]);
tInsert($pdo, 'relation', ['postId' => 1, 'fieldname' => 'rel', 'targetId' => 3, 'order' => 2]);

/* Templates: Ein Buchstabe mit Zufallswert zeigt, ob ein Teil neu erzeugt wurde oder aus dem Cache kommt */

$random = '<?php echo bin2hex(random_bytes(4)); ?>';
$page = "S=$random;";
$raw = '<?php cbData(["field"=>"php","htmlentities"=>false]); ?>';
$loop = fn(string $code) => "<!-- CUBECMS: loop start -->$code<!-- CUBECMS: loop end -->";
$never = fn(string $template) => '<?php cbTemplate(["template"=>"'. $template .'","cachetime"=>"never"]); ?>';

$templates = [
    // Name => [Cachezeit in Minuten, Code]
    'php'     => [10, $page .'E='. $raw],
    'never'   => [10, $page . $never('dyn')],
    'nested'  => [10, $page .'<?php cbTemplate(["template"=>"inner","cachetime"=>5]); ?>'],
    'rel'     => [10, $page .'<?php cbData(["field"=>"rel","template"=>"item","cachetime"=>"never"]); ?>'],
    'loop'    => [10, $page .'<?php cbData(["field"=>"rel","template"=>"item2"]); ?>'],
    'loopin'  => [10, $page .'<?php cbData(["field"=>"rel","template"=>"item2","cachetime"=>5]); ?>'],
    'nevnev'  => [10, $page . $never('dyn2')],
    'forge'   => [10, $page .'<?php cbData(["field"=>"forge","htmlentities"=>false]); ?>'],
    'xml'     => [10, '<?php echo "<?xml version=\"1.0\"?>\n<a/>"; ?>'],
    'query'   => [10, $page .'<?php cbTemplate(["template"=>"item","query"=>"q","cachetime"=>"never"]); ?>'],
    'plain'   => [null, $page . $never('dyn') .'E='. $raw],
    'plainin' => [null, $page .'<?php cbTemplate(["template"=>"inner","cachetime"=>5]); ?>'],
    'inner'   => [null, "I=$random;". $never('dyn') .'E='. $raw],
    'dyn'     => [null, "D=$random;"],
    'dyn2'    => [null, "O=$random;". $never('dyn')],
    'dynname' => [null, '<?php cbData(["field"=>"name"]); ?>/<?php cbList(["hits"=>true]); ?>'],
    'item'    => [null, $loop("L=<?php cbData([\"field\"=>\"name\"]); ?>:$random;")],
    'item2'   => [null, $loop('[<?php cbData(["field"=>"name"]); ?>='. $never('dynname') .']')],
];
foreach( $templates as $name => [$cachetime, $code] ) {
    $id = tInsert($pdo, 'template', ['clientId' => 1, 'containerId' => 1, 'type' => 'code', 'random' => 'r', 'filename' => $name, 'cachetime' => $cachetime, 'available' => '[1]']);
    file_put_contents($site ."templates/1/{$id}_r.cube", $code);
}
tInsert($pdo, 'template', ['clientId' => 1, 'containerId' => 1, 'type' => 'query', 'filename' => 'q', 'containers' => '[1]']);

/* Abrufe */

$url = tServer($site, ['-d', 'display_errors=1', '-d', 'short_open_tag=0']);
$headers = [];
$get = function(string $template, string $query = '') use ( $url, &$headers ): string
{
    [$body, $headers] = tGet("{$url}index.php?client=1&id=1&template=$template$query");
    return $body;
};
$twice = fn(string $template, string $query = '') => [$get($template, $query), $get($template, $query)];
$value = fn(string $html, string $letter) => preg_match("/$letter=([0-9a-f]{8});/", $html, $m) ? $m[1] : null;
$same = fn(string $a, string $b, string $letter) => $value($a, $letter) !== null && $value($a, $letter) === $value($b, $letter);
$new = fn(string $a, string $b, string $letter) => $value($a, $letter) !== null && $value($b, $letter) !== null && $value($a, $letter) !== $value($b, $letter);
$uncacheable = '&search='. str_repeat('a', 201);

[$a, $b] = $twice('php');
tCheck('PHP im Inhalt: beim ersten Aufruf nicht ausgeführt', str_contains($a, $php), $a);
tCheck('PHP im Inhalt: aus dem Cache nicht ausgeführt', str_contains($b, $php), $b);
tCheck('Zweiter Aufruf kommt aus dem Cache', $same($a, $b, 'S') && $a === $b, "$a || $b");
// Browserkennung und Herkunft sind personenbezogen
tGet("{$url}index.php?client=1&id=1&template=php&skip=5", ['header' => "User-Agent: Testbrowser-4711\r\nReferer: https://herkunft.example/\r\n"]);
$rows = $pdo->query('SELECT * FROM `cube_cache`')->fetchAll();
tCheck('Keine Angaben über Besucher in der Datenbank', preg_grep('/skip=5/', array_column($rows, 'url')) && !preg_match('/Testbrowser|herkunft/', json_encode($rows)), $rows);

// Ältere Versionen haben sie gespeichert: Migration 021 entfernt sie, die Einträge bleiben
$pdo->exec("ALTER TABLE `cube_cache` ADD `agent` varchar(255) DEFAULT NULL AFTER `type`, ADD `referrer` varchar(255) DEFAULT NULL AFTER `agent`");
$pdo->exec("UPDATE `cube_cache` SET `agent` = 'Testbrowser-4711', `referrer` = 'https://herkunft.example/'");
$pdo->exec(str_replace('{PREFIX}', 'cube_', preg_replace('/^--.*$/m', '', file_get_contents($site .'admin/migrations/021_cache_visitor_data.sql'))));
tCheck('Migration 021 entfernt alte Angaben, Einträge bleiben', $rows && $pdo->query('SELECT * FROM `cube_cache`')->fetchAll() === $rows, $rows);

$a = $get('php', $uncacheable);
tCheck('PHP im Inhalt: ohne Cache nicht ausgeführt', str_contains($a, $php), $a);

[$a, $b] = $twice('never');
tCheck('never: Seite aus dem Cache, Teil dynamisch', $same($a, $b, 'S') && $new($a, $b, 'D'), "$a || $b");
[$a, $b] = $twice('never', $uncacheable);
tCheck('never in nicht cachebarer Seite: ausgeführt, nichts gecacht', $new($a, $b, 'S') && $new($a, $b, 'D'), "$a || $b");

$a = $get('nested');
[$b, $c] = $twice('nested');
tCheck('never verschachtelt: beide äußeren Teile aus dem Cache', $same($a, $c, 'S') && $same($a, $c, 'I'), "$a || $c");
tCheck('never verschachtelt: innerster Teil dynamisch', $new($b, $c, 'D'), "$b || $c");
tCheck('PHP im Inhalt eines inneren Caches nicht ausgeführt', str_contains($a, $php) && str_contains($c, $php), $c);

[$a, $b] = $twice('rel');
tCheck('never bei einer Relation', preg_match('/L=Zwei:\w+;L=Drei:\w+;/', $a) && preg_match('/L=Zwei:\w+;L=Drei:\w+;/', $b) && $a !== $b && $same($a, $b, 'S'), "$a || $b");
[$a, $b] = $twice('query');
tCheck('never mit einer Abfrage', substr_count($b, 'L=') === 3 && $a !== $b && $same($a, $b, 'S'), "$a || $b");

foreach( ['loop', 'loopin'] as $template ) {
    foreach( $twice($template) as $i => $html ) {
        tCheck("never in einer Schleife ($template), Aufruf ". ( $i + 1 ) .': richtiger Beitrag und Trefferzahl', str_contains($html, '[Zwei=Zwei/2][Drei=Drei/2]'), $html);
    }
}

[$a, $b] = $twice('nevnev');
tCheck('never in never', $value($b, 'O') && $new($a, $b, 'D') && !str_contains($b, '<?php'), $b);
[$a, $b] = $twice('forge');
tCheck('Platzhalter im Inhalt bleibt Text', str_contains($a, $placeholder) && str_contains($b, $placeholder), "$a || $b");
[$a, $b] = $twice('xml');
tCheck('XML-Kopf bleibt unverändert', $a === "<?xml version=\"1.0\"?>\n<a/>" && $a === $b, "$a || $b");
[$a, $b] = $twice('plain');
tCheck('Seite ohne Cache', $new($a, $b, 'S') && $value($b, 'D') && str_contains($b, $php), "$a || $b");
[$a, $b] = $twice('plainin');
tCheck('Innerer Cache in ungecachter Seite', $new($a, $b, 'S') && $same($a, $b, 'I') && $new($a, $b, 'D'), "$a || $b");

foreach( ['never' => false, 'nested' => false, 'rel' => false, 'loopin' => false, 'php' => true, 'forge' => true] as $template => $public ) {
    foreach( ['erzeugt', 'aus dem Cache'] as $state ) {
        $get($template, '&page=7');
        $header = implode("\n", $headers);
        $cacheControl = preg_match('/^Cache-Control: (.*)$/mi', $header, $m) ? trim($m[1]) : '';
        $expires = (bool)preg_match('/^Expires:/mi', $header);
        tCheck( $public ? "Browser darf die Seite aufheben ($template, $state)" : "Browser darf die Seite mit never nicht aufheben ($template, $state)",
            $public ? ( preg_match('/^public, max-age=(5\d\d|600)$/', $cacheControl) && $expires ) : ( $cacheControl === 'private, no-store' && !$expires ), $header);
    }
}

$files = iterator_to_array(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($site .'cache', FilesystemIterator::SKIP_DOTS)));
foreach( $files as $file ) {
    file_put_contents($file, '<?php echo "ALTDATEI"; ?>');
    touch($file, time() + 600);
}
[$a, $b] = $twice('php');
$c = $get('nested');
tCheck('Fremde oder alte Cachedateien werden verworfen und ersetzt', count($files) > 10 && !str_contains($a . $c, 'ALTDATEI') && $same($a, $b, 'S'), count($files) ." Dateien, $a || $c");

/* Cache leeren: Beitrag und Template, nie etwas von einem anderen Mandanten */

require_once T_ROOT .'admin/src/autoload.php';

$root = $site .'cache/';
tInsert($pdo, 'client', ['id' => 2, 'name' => 'Fremd']);
$names = array_flip(array_keys($templates));
$add = function(int $clientId, ?int $postId, string $template, string $letter) use ( $pdo, $root, $names ): string
{
    $path = $clientId .'/'. ( $postId ?? 'noid' ) ."/{$letter}aa/bbb";
    $filename = str_repeat($letter, 26) .'.cache';
    mkdir($root . $path, 0777, true);
    file_put_contents("$root$path/$filename", '');
    tInsert($pdo, 'cache', ['clientId' => $clientId, 'postId' => $postId, 'templateId' => $names[$template] + 1, 'path' => $path, 'filename' => $filename, 'expires' => '2099-01-01', 'type' => 1]);
    return "$path/$filename";
};
$fill = function() use ( $pdo, $root, $add ): array
{
    $pdo->exec('DELETE FROM `cube_cache`');
    foreach( array_reverse(iterator_to_array(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST))) as $file ) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
    return ['1php' => $add(1, 1, 'php', 'a'), '1xml' => $add(1, 1, 'xml', 'b'), '2php' => $add(1, 2, 'php', 'c'), 'ohne' => $add(1, null, 'php', 'd'), 'fremd' => $add(2, 1, 'php', 'e')];
};
// Was übrig ist: Datei und Eintrag müssen immer zusammen da sein oder fehlen
$left = function(array $files) use ( $pdo, $root ): string
{
    clearstatcache();
    $rows = $pdo->query("SELECT CONCAT(`path`, '/', `filename`) FROM `cube_cache`")->fetchAll(PDO::FETCH_COLUMN);
    return implode(' ', array_keys(array_filter($files, fn($file) => is_file($root . $file) || in_array($file, $rows)))) .'|'. implode(' ', array_keys(array_filter($files, fn($file) => is_file($root . $file) !== in_array($file, $rows))));
};
$cleaner = new Cube\Cache\CacheCleaner($pdo, 'cube_', $root, 1);

$files = $fill();
$cleaner->post(1);
tCheck('Beitrag geleert: nur seine Dateien und Einträge', $left($files) === '2php ohne fremd|' && !is_dir($root .'1/1'), $left($files));

$files = $fill();
$cleaner->template($names['php'] + 1);
tCheck('Template geleert: nur seine Dateien und Einträge', $left($files) === '1xml fremd|' && !is_dir($root .'1/2') && is_dir($root .'1'), $left($files));

$files = $fill();
$cleaner->post(0);
$cleaner->post(-1);
( new Cube\Cache\CacheCleaner($pdo, 'cube_', $root, 0) )->post(1);
tCheck('Ungültige IDs löschen nichts', $left($files) === '1php 1xml 2php ohne fremd|', $left($files));

// Pfade aus der Datenbank, die nicht aus dem Cache stammen können
file_put_contents($site .'cache/2/wichtig.cache', '');
foreach( [['2/1/eaa/bbb', str_repeat('e', 26) .'.cache'], ['1/../2', 'wichtig.cache'], ['1/1/aaa/bbb', '../../../../2/wichtig.cache']] as [$path, $filename] ) {
    ( new Cube\Cache\CacheFiles($root) )->delete(1, $path, $filename);
}
tCheck('Fremde Pfade werden nicht gelöscht', $left($files) === '1php 1xml 2php ohne fremd|' && is_file($site .'cache/2/wichtig.cache'), $left($files));

$pdo->exec('RENAME TABLE `cube_cache` TO `cube_weg`');
ini_set('error_log', T_WORK .'cleaner.log');
$cleaner->template($names['php'] + 1);
$pdo->exec('RENAME TABLE `cube_weg` TO `cube_cache`');
tCheck('Einträge nicht lesbar: Dateien bleiben, Fehler protokolliert', $left($files) === '1php 1xml 2php ohne fremd|' && str_contains((string)@file_get_contents(T_WORK .'cleaner.log'), 'CacheCleaner template'), $left($files));

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', $log));
tDone();
