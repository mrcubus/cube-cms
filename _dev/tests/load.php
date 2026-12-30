<?php

/* Lasttest: Wie schnell sind Übersicht, Suche, API und Listen der Website mit vielen Beiträgen? */

// Aufruf: C:\xampp\php\php.exe _dev\tests\load.php [Anzahl]     Anzahl der Beiträge, ohne Angabe 100000 (etwa eine Minute)
//
// Läuft nicht mit run.php: Gemessen wird die Zeit, und die stimmt nur, wenn sonst nichts läuft. Angezeigt wird je Aufruf der bessere
// von zwei Versuchen. Über 3 Sekunden gilt als Fehler: Dann liest die Datenbank meist für jeden Beitrag einzeln nach.

$count = max(1000, (int)( $argv[1] ?? 100000 ));

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';

use Cube\Website\ListRepository;

const LIMIT_MS = 3000;

/* Container mit vielen Beiträgen, Aufbau wie "Seite" aus site_setup.php und dazu drei Felder */

$pdo->exec('SET unique_checks = 0, foreign_key_checks = 0');
$copy = fn(string $table, array $row, array $values) => tInsert($pdo, $table, array_filter($values + array_diff_key($row, ['id' => 0]), fn($value) => $value !== null));

$large = $copy('content_container', $pdo->query('SELECT * FROM `cube_content_container` WHERE `id` = 3')->fetch(), ['name' => 'Viele', 'checkout' => null]);
$fields = [];
foreach( $pdo->query('SELECT * FROM `cube_fields` WHERE `containerId` = 3 ORDER BY `id`')->fetchAll() as $row ) {
    $fields[$row['fieldname']] = $copy('fields', $row, ['containerId' => $large]);
}
foreach( ['preis' => 'integer', 'farbe' => 'text', 'datum' => 'date'] as $name => $type ) {
    $fields[$name] = tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => $large, 'type' => $type, 'fieldname' => $name, 'label' => ucfirst($name), 'view' => 1, 'edit' => 1]);
}
$pdo->prepare('UPDATE `cube_content_container` SET `structure` = ?, `overviewColumns` = ? WHERE `id` = ?')->execute([
    json_encode(['tabs' => ['a' => 'Inhalt'], 'fieldsets' => ['a' => ['rows' => [['headline' => null, 'blocks' => [array_values($fields)]]]]]]),
    json_encode(['id', 'title', 'workflow', "f_{$fields['preis']}", "f_{$fields['farbe']}"]),
    $large
]);

// Die Zahlen stehen durcheinander, damit Sortieren wirklich etwas zu tun hat
$word = "ELT(1 + (s.seq * 7919) % 12, 'Haus', 'Garten', 'Werkzeug', 'Farbe', 'Holz', 'Metall', 'Lampe', 'Tisch', 'Stuhl', 'Regal', 'Tür', 'Fenster')";
$first = 1000000;
$pdo->exec("INSERT INTO `cube_posts` (`id`, `clientId`, `containerId`, `depth`, `title`, `url`, `workflow`, `online`, `created`, `createdBy`, `changed`, `changedBy`)
    SELECT $first + s.seq, $clientId, $large, 1, CONCAT($word, ' ', (s.seq * 7919) % 100003), CONCAT('beitrag-', s.seq), IF(s.seq % 10 = 0, 'draft', 'active'), '2026-01-01',
        DATE_ADD('2020-01-01', INTERVAL s.seq MINUTE), $ugcId, DATE_ADD('2020-01-01', INTERVAL (s.seq * 7919) % 2000000 MINUTE), $ugcId
    FROM `seq_1_to_$count` AS s");

foreach( [
    'title'      => ['text', 'p.`title`'],
    'url'        => ['text', 'p.`url`'],
    'text'       => ['text', "CONCAT($word, ' ', REPEAT(CONCAT($word, ' und noch mehr Text '), 15), MD5(s.seq))"],
    'workflow'   => ['select', "CONCAT('[\"', p.`workflow`, '\"]')"],
    'onlinedate' => ['date', "'2026-01-01 00:00:00'"],
    'preis'      => ['integer', '(s.seq * 7919) % 5000'],
    'farbe'      => ['text', "ELT(1 + s.seq % 5, 'rot', 'gelb', 'blau', 'grau', 'weiß')"],
    'datum'      => ['date', "DATE_ADD('2020-01-01', INTERVAL s.seq % 2000 DAY)"]
] as $name => [$type, $value] ) {
    $pdo->exec("INSERT INTO `cube_content` (`clientId`, `containerId`, `postId`, `fieldId`, `fieldname`, `type`, `content`)
        SELECT $clientId, $large, p.`id`, {$fields[$name]}, '$name', '$type', $value FROM `seq_1_to_$count` AS s JOIN `cube_posts` AS p ON p.`id` = $first + s.seq");
}
$pdo->query('ANALYZE TABLE `cube_posts`, `cube_content`')->fetchAll();
echo "\n$count Beiträge angelegt\n\n";

/* Messen */

$measure = function(string $label, callable $run, callable $valid): void
{
    $time = INF;
    for( $i = 0; $i < 2; $i++ ) {
        $start = microtime(true);
        $result = $run();
        $time = min($time, ( microtime(true) - $start ) * 1000);
    }
    tCheck(sprintf('%5d ms  %s', $time, $label), $time < LIMIT_MS && $valid($result), $valid($result) ? 'zu langsam' : 'falsche Antwort');
};
$page = fn(string $label, string $path) => $measure($label, fn() => $request($path), fn(array $response) => $response['code'] === 200);

$list = "content/?container=$large";
$page('Dashboard', 'dashboard/');
$page('Übersicht', $list);
$page('Übersicht, letzte Seite', "$list&page=". (int)ceil($count / 25));
foreach( ['changed' => 'changed', 'Feld preis' => "f_{$fields['preis']}", 'Feld farbe' => "f_{$fields['farbe']}"] as $label => $sort ) {
    $page("Übersicht sortiert nach $label", "$list&sort=$sort&order=asc");
}
$request("$list&action=resetOverview");
$page('Übersicht, nur Entwürfe', "$list&filter=draft");

$search = $form($request("$list&action=search")['html'], 'search');
$set = array_key_first($search['search']);
foreach( [['title', 'like', 'Haus 1'], ['text', 'like', 'noch'], ['text', 'like', 'gibtsnicht'], ['preis', 'equal', '42'], ['preis', 'greater', '4000'], ['farbe', 'equal', 'rot']] as [$name, $operator, $value] ) {
    $request("$list&action=search", ['search' => [$set => [0 => ['condition' => 'include', 'field' => $name, 'operator' => $operator, 'value' => $value]]]] + $search);
    $page("Suche: $name $operator $value", "$list&action=searchResult");
}
$page('Suche im Kopf', 'search/?s=Haus');
$page('Allgemeine Suche', 'content/?action=searchGlobal&s=Haus');
$page('Beitrag lesen', 'content/?id='. ( $first + 500 ));
$page('Beitrag bearbeiten', 'content/?action=edit&id='. ( $first + 500 ));

foreach( ['', '&sort=preis', '&filter[preis]=42', '&filter[farbe]=rot&sort=datum'] as $query ) {
    $page("API: Liste $query", "api/v2/post.php?cid=$large&limit=25$query");
}

require_once T_ROOT .'admin/src/autoload.php';
$website = new ListRepository($pdo, 'cube_', $clientId);
foreach( [
    'neueste zuerst' => ['sort' => 'onlinedate', 'order' => 'desc'],
    'nach preis' => ['sort' => 'preis'],
    'Suche preis = 42' => ['sv' => [[['field' => 'preis', 'operator' => 'equal', 'value' => '42']]]],
    'Suche farbe = rot' => ['sv' => [[['field' => 'farbe', 'operator' => 'equal', 'value' => 'rot']]]]
] as $label => $options ) {
    $measure("Website: Liste $label", fn() => $website->find(['id' => 1, 'containers' => json_encode([(string)$large])], $options + ['max' => 10]), fn(array $result) => $result['total'] > 0);
}
$measure('Website: Beitrag zur Adresse', fn() => $pdo->query("SELECT `id` FROM `cube_posts` WHERE `clientId` = $clientId AND `url` = 'beitrag-". (int)( $count / 2 ) ."' AND `deleted` IS NULL")->fetchColumn(), fn($id) => $id > 0);

tCheck('Keine PHP-Meldungen', !tLog(), tLog());
tDone();
