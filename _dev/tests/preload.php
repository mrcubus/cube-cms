<?php

/* Vorladen in Listen: richtige Werte, Anzahl der Abfragen, verschachtelte Listen, Vorschau, Datenbankfehler */

include __DIR__ .'/lib.php';

$site = tFrontend();

/* Beispieldaten: 120 Beiträge, 260 weitere für innere Listen, 11 Autoren */

$pdo = tDatabase();
tInsert($pdo, 'system', ['name' => 'schemaVersion', 'value' => '999']);
tInsert($pdo, 'client', ['id' => 1, 'name' => 'Test']);
tInsert($pdo, 'client', ['id' => 2, 'name' => 'Fremd']);
foreach( [1 => 'Beitrag', 2 => 'Innen', 3 => 'Autor'] as $id => $name ) {
    tInsert($pdo, 'content_container', ['id' => $id, 'clientId' => 1, 'type' => 'content', 'name' => $name]);
}
tInsert($pdo, 'template_container', ['id' => 1, 'clientId' => 1, 'name' => 'Vorlagen', 'caching' => 'enabled']);

$active = ['workflow' => 'active', 'online' => '2020-01-01'];
$field = fn(int $postId, string $name, string $content, array $data = []) => tInsert($pdo, 'content', $data + ['clientId' => 1, 'containerId' => 1, 'postId' => $postId, 'fieldname' => $name, 'type' => 'text', 'content' => $content]);
$relation = fn(int $postId, int $targetId, int $order, string $name = 'autor') => tInsert($pdo, 'relation', ['postId' => $postId, 'fieldname' => $name, 'targetId' => $targetId, 'order' => $order]);

$pdo->beginTransaction();

for( $id = 501; $id <= 511; $id++ )
{
    // 509 ist ein Entwurf, 510 gehört zu einem fremden Mandanten, 511 hat kein Feld "name"
    tInsert($pdo, 'posts', ['id' => $id, 'clientId' => $id === 510 ? 2 : 1, 'containerId' => 3, 'title' => "Autor $id", 'workflow' => $id === 509 ? 'draft' : 'active'] + $active);
    if( $id !== 511 ) {
        $field($id, 'name', "N$id");
    }
    $field($id, 'ort', '', ['type' => 'coordinates', 'content' => null, 'lat' => 48.5, 'lng' => $id / 100]);
    $field($id, 'bild', "1/a/$id.jpg", ['type' => 'upload', 'filesize' => $id, 'width' => 80, 'height' => 60]);
}
for( $id = 1; $id <= 120; $id++ )
{
    tInsert($pdo, 'posts', ['id' => $id, 'clientId' => 1, 'containerId' => 1, 'title' => "Beitrag $id"] + $active);
    if( $id % 10 !== 0 ) {
        $field($id, 'name', "A$id");   // Jeder zehnte Beitrag hat gar keine Felder
        $field($id, 'zwei', "Z$id");
        $field($id, 'autor', '', ['type' => 'relation', 'content' => null]);
    }
    $pdo->prepare('UPDATE cube_content SET content = NULL WHERE postId = ? AND type = "relation"')->execute([$id]);
}

// Ein Autor, mehrere in eigener Reihenfolge, keiner, Entwurf, fremder Mandant, ohne Namen, doppelt verknüpft, gleiche Reihenfolge
$relation(1, 501, 0);
$relation(2, 503, 1); $relation(2, 502, 2); $relation(2, 501, 3);
$relation(4, 509, 0); $relation(4, 504, 1);
$relation(5, 510, 0);
$relation(6, 511, 0);
$relation(7, 505, 0); $relation(7, 506, 1); $relation(7, 505, 2);
$relation(8, 508, 0); $relation(8, 507, 0);
$relation(9, 502, 0, 'lektor');
for( $id = 11; $id <= 120; $id++ ) {
    $relation($id, 501 + $id % 8, 0);
}
for( $id = 201; $id <= 460; $id++ ) {
    tInsert($pdo, 'posts', ['id' => $id, 'clientId' => 1, 'containerId' => 2, 'title' => "Innen $id"] + $active);
    $field($id, 'name', "I$id");
}

// Entwurf für die Vorschau
tInsert($pdo, 'posts', ['id' => 600, 'clientId' => 1, 'containerId' => 1, 'title' => 'Entwurf', 'workflow' => 'draft'] + $active);
$field(600, 'name', 'ENTWURF');
$field(600, 'autor', '', ['type' => 'relation']);
$relation(600, 501, 0);
$pdo->commit();

/* Templates */

$data = fn(string $field, string $options = '') => "<?php cbData(['field'=>'$field'$options]); ?>";
$loop = fn(string $code) => '<!-- CUBECMS: loop start -->'. $code .';<!-- CUBECMS: loop end -->';
$list = fn(string $template, string $options = '', string $query = 'q_aussen') => "<?php cbTemplate(['template'=>'$template','query'=>'$query'$options]); ?>";

// Werte der Verknüpfung als JSON: vorgeladen und zum Vergleich einzeln ("skip" schaltet das Vorladen ab)
$related = '<?php foreach( ["name", "ort", "bild", "gibtsnicht"] as $f ) { echo json_encode([cbData(["field" => "autor:$f", "tempvar" => "wert"] + $GLOBALS["einzeln"])]); } ?>';

// Zählt die Abfragen, die der Code auslöst. Die Ausgabe des Codes folgt danach.
$count = fn(string $code) => '<?php $q = fn() => (int) $pdo->query("SHOW SESSION STATUS LIKE \'Com_select\'")->fetchColumn(1); $before = $q(); ob_start(); ?>'
    . $code .'<?php $out = ob_get_clean(); echo $q() - $before, "|", $out; ?>';

$random = 'S=<?php echo bin2hex(random_bytes(4)); ?>;';
$break = fn(string $table, string $code) => $random ."<?php \$pdo->exec('CREATE TEMPORARY TABLE cube_$table (x INT)'); ?>$code<?php \$pdo->exec('DROP TEMPORARY TABLE cube_$table'); ?>";

$templates = [
    // Name => [Cachezeit in Minuten, Code]
    'l_id'      => [null, $loop($data('id'))],
    'l_felder'  => [null, $loop($data('id') .'='. $data('name') .','. $data('zwei'))],
    'l_raw'     => [null, $loop('<?php echo json_encode(cbRaw(["fields"=>["name"]])); ?>')],
    'l_autor'   => [null, $loop($data('id') .'=<?php echo json_encode(cbData(["field"=>"autor:name","tempvar"=>"t"])); ?>')],
    'l_werte'   => [null, '<?php global $pdo; ?>'. $loop($related)],
    'l_anzahl'  => [null, $loop('<?php echo count(cbState()->preload); ?>')],
    'l_innen'   => [null, $loop($data('name'))],
    'l_aussen'  => [null, $loop($data('name') .'('. $list('l_innen', ",'max'=>130,'skip'=>(\$postId_TEMP%2)*130", 'q_innen') .')'. $data('zwei') . $data('autor:name'))],
    'l_autoren' => [null, $loop($data('id') .'('. "<?php cbData(['field'=>'autor','template'=>'l_raw']); ?>" .')'. $data('name'))],
    'l_vorschau'=> [null, $loop('<?php echo json_encode([cbRaw(["fields"=>["name"]]), cbRaw(["id"=>600,"fields"=>["name"]])]); ?>')],

    'id'        => [null, $count($list('l_id'))],
    'felder'    => [null, $count($list('l_felder'))],
    'raw'       => [null, $count($list('l_raw'))],
    'autor'     => [null, $count($list('l_autor'))],
    'werte'     => [null, '<?php $einzeln = []; ?>'. $list('l_werte') .'#<?php $einzeln = ["skip" => 0]; ?>'. $list('l_werte')],
    'anzahl'    => [null, $list('l_anzahl', ",'repeat'=>3,'max'=>9") .'#'. $list('l_anzahl', ",'max'=>4") .'#<?php echo json_encode(cbState()->preload); ?>'],
    'aussen'    => [null, $count($list('l_aussen', ",'max'=>12"))],
    'autoren'   => [null, $list('l_autoren', ",'max'=>9")],
    'vorschau'  => [null, $list('l_vorschau', ",'max'=>2") . $data('name') . $data('autor:name')],
    'ok'        => [10, $random . $list('l_autor', ",'max'=>2")],
    'kaputt'    => [10, $break('content', '<?php $l = ["id"=>1,"random"=>"r","path"=>glob(C_TEMPLATE_PATH ."1/*_lautor.cube")[0]]; cbOutput()->loop->output([], [1, 2], $l, 2); ?>')],
    'kaputtraw' => [10, $break('posts', '<?php $l = ["id"=>1,"random"=>"r","path"=>glob(C_TEMPLATE_PATH ."1/*_lraw.cube")[0]]; cbOutput()->loop->output([], [1, 2], $l, 2); ?>')],
];
foreach( $templates as $name => [$cachetime, $code] ) {
    $random = str_replace('_', '', $name);
    $id = tInsert($pdo, 'template', ['clientId' => 1, 'containerId' => 1, 'type' => 'code', 'random' => $random, 'filename' => $name, 'cachetime' => $cachetime, 'available' => '[1]']);
    file_put_contents($site ."templates/1/{$id}_$random.cube", $code);
}
tInsert($pdo, 'template', ['clientId' => 1, 'containerId' => 1, 'type' => 'query', 'filename' => 'q_aussen', 'containers' => '[1]']);
tInsert($pdo, 'template', ['clientId' => 1, 'containerId' => 1, 'type' => 'query', 'filename' => 'q_innen', 'containers' => '[2]']);

/* Angemeldeter Benutzer für die Vorschau */

$session = str_repeat('a', 32);
file_put_contents(T_WORK .'tmp/sess_'. $session, 'sessionId|'. serialize('sid') .'previewKey|'. serialize('key'));
$cookie = 'Cookie: cube_session_'. substr(md5('http://127.0.0.1/admin/'), 0, 8) .'='. $session;

/* Abrufe */

$url = tServer($site, ['-d', 'display_errors=1', '-d', 'short_open_tag=0']);
$get = function(string $template, int $id = 1, bool $preview = false) use ( $url, $cookie ): string
{
    $query = ['client' => 1, 'id' => $id, 'template' => $template];
    if( $preview ) {
        $query['hash'] = hash_hmac('sha256', $id .'#1#sid', 'key');
    }
    return (string)file_get_contents($url .'index.php?'. http_build_query($query), false, stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 30, 'header' => $preview ? $cookie : '']]));
};
$name = fn(int $id, string $prefix = 'A') => $id % 10 === 0 ? '' : $prefix . $id;
$expect = fn(callable $row, int $max = 120) => implode('', array_map($row, range(1, $max)));

// Einfache Listen. Drei Abfragen braucht jede Liste selbst (Template, Anzahl, Treffer), dazu eine je 50 Beiträge.
$html = $get('id');
tCheck('Nur die ID: nichts vorgeladen', $html === '3|'. $expect(fn($id) => "$id;"), $html);
$html = $get('felder');
tCheck('Felder: richtige Werte je Beitrag', substr($html, 2) === $expect(fn($id) => "$id=". $name($id) .','. $name($id, 'Z') .';'), $html);
tCheck('Felder: eine Abfrage je 50 Beiträge', (int)$html === 6, $html);
$html = $get('raw');
tCheck('cbRaw: richtige Werte je Beitrag', substr($html, 2) === $expect(fn($id) => ( $id % 10 === 0 ? 'false' : json_encode(['name' => "A$id"]) ) .';'), $html);
tCheck('cbRaw: zwei Abfragen je 50 Beiträge', (int)$html === 9, $html);

// Verknüpfungen
$authors = [1 => 'N501', 2 => ['N503', 'N502', 'N501'], 3 => null, 4 => 'N504', 5 => 'N510', 6 => null, 7 => ['N505', 'N506'], 8 => ['N507', 'N508'], 9 => null, 10 => null];
$html = $get('autor');
$values = [];
foreach( explode(';', trim(substr($html, strpos($html, '|') + 1), ';')) as $row ) {
    [$id, $value] = explode('=', $row, 2);
    $values[(int)$id] = json_decode($value) ?: null;
}
$expected = $authors;
for( $id = 11; $id <= 120; $id++ ) {
    $expected[$id] = 'N'. ( 501 + $id % 8 );
}
tCheck('autor:name: richtige Werte in der Reihenfolge der Verknüpfung', $values === $expected, $html);
tCheck('autor:name: eine Abfrage je 50 Beiträge', (int)$html === 6, $html);
[$together, $single] = explode('#', $get('werte')) + ['', ''];
tCheck('Verknüpfte Texte, Koordinaten und Dateien wie einzeln geladen', $together === $single && substr_count($together, ';') === 120 && str_contains($together, '1\/a\/503.jpg') && str_contains($together, '48.5'), "$together || $single");

// Geltungsbereich
$html = $get('anzahl');
tCheck('Mit repeat nur die ausgegebenen Beiträge, nach der Liste keine mehr', $html === '3;3;3;#4;4;4;4;#null', $html);

// Verschachtelt: Die inneren Listen (zusammen 260 Beiträge) verdrängen die gemerkten Beiträge der äußeren
$html = $get('aussen');
$inner = [implode('', array_map(fn($id) => "I$id;", range(201, 330))), implode('', array_map(fn($id) => "I$id;", range(331, 460)))];
$text = fn($value) => is_array($value) ? '' : (string)$value;
$rows = explode(')', substr($html, strpos($html, '|') + 1));
$ok = count($rows) === 13;
for( $id = 1; $id <= 12 && $ok; $id++ ) {
    $ok = str_ends_with($rows[$id - 1], $name($id) .'('. $inner[$id % 2]) && str_starts_with($rows[$id], $name($id, 'Z') . ( is_array($expected[$id]) ? '' : $text($expected[$id]) ));
}
tCheck('Verschachtelte Listen: richtige Werte innen, außen und nach der inneren Liste', $ok, substr($html, 0, 60) .' … '. implode(' / ', array_map(fn($row) => substr($row, 0, 20), $rows)));
tCheck('Verschachtelte Listen: höchstens 8 Abfragen je äußerem Beitrag, das innere Template wird nur einmal gesucht', (int)$html <= 4 + 12 * 8, (int)$html);
$html = $get('autoren');
tCheck('Verknüpfte Beiträge mit Template: Entwurf und fremder Mandant bleiben verborgen', str_starts_with($html, '1({"name":"N501"};)A1;2({"name":"N503"};{"name":"N502"};{"name":"N501"};)A2;3()A3;4({"name":"N504"};)A4;5(false;)A5;'), $html);

// Vorschau
$html = $get('vorschau', 600, true);
tCheck('Vorschau eines Entwurfs: Liste, eigener Beitrag und Verknüpfung', $html === '[{"name":"A1"},{"name":"ENTWURF"}];[{"name":"A2"},{"name":"ENTWURF"}];ENTWURFN501', $html);
$html = $get('vorschau');
tCheck('Ohne Vorschau bleibt der Entwurf in der Liste verborgen', $html === '[{"name":"A1"},false];[{"name":"A2"},false];A1N501', $html);

// Nach einem Datenbankfehler darf die unvollständige Seite nicht in den Cache
$a = $get('ok');
$b = $get('ok');
tCheck('Seite mit Liste kommt aus dem Cache', $a === $b && str_contains($a, 'N501'), "$a || $b");
foreach( ['kaputt' => 'Verknüpfung', 'kaputtraw' => 'Sichtbarkeit'] as $template => $label ) {
    $a = $get($template);
    $b = $get($template);
    tCheck("Datenbankfehler beim Vorladen ($label): Seite nicht gecacht", $a !== $b && !str_contains($a, 'N50') && substr_count($a, ';') === 3 && substr_count($b, ';') === 3, "$a || $b");
}

$log = tLog('/PDO error (cbData|PostVisibility)/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', $log));
tDone();
