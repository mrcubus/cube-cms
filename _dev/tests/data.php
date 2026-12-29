<?php

/* cbData() und cbRaw() im Frontend: Sichtbarkeit, Vorschau, Rohdaten, Zwischenspeicher, Verhalten bei Fehlern */

include __DIR__ .'/lib.php';

$site = tFrontend();

/* Beispieldaten */

$pdo = tDatabase();
tInsert($pdo, 'system', ['name' => 'schemaVersion', 'value' => '999']);
tInsert($pdo, 'client', ['id' => 1, 'name' => 'Test']);
tInsert($pdo, 'client', ['id' => 2, 'name' => 'Fremd']);
tInsert($pdo, 'content_container', ['id' => 1, 'clientId' => 1, 'type' => 'content', 'name' => 'Seite']);
tInsert($pdo, 'template_container', ['id' => 1, 'clientId' => 1, 'name' => 'Vorlagen', 'caching' => 'enabled']);

$active = ['workflow' => 'active', 'online' => '2020-01-01'];
$posts = [
    1 => ['Seite', $active],
    2 => ['Entwurf', ['workflow' => 'draft'] + $active],
    3 => ['Geplant', ['online' => '2099-01-01'] + $active],
    4 => ['Abgelaufen', ['offline' => '2021-01-01'] + $active],
    5 => ['Geloescht', ['deleted' => 1] + $active],
    6 => ['Fremd', ['clientId' => 2] + $active],
    7 => ['Aktiv', $active],
    8 => ['Entwurf2', ['workflow' => 'draft'] + $active],
];
foreach( $posts as $id => [$name, $data] ) {
    tInsert($pdo, 'posts', $data + ['id' => $id, 'clientId' => 1, 'containerId' => 1, 'title' => $name]);
    tInsert($pdo, 'content', ['clientId' => $data['clientId'] ?? 1, 'containerId' => 1, 'postId' => $id, 'fieldname' => 'name', 'type' => 'text', 'content' => $name]);
}
$fields = [
    ['fieldname' => 'secret', 'type' => 'password', 'content' => 'GEHEIM'],
    ['fieldname' => 'place', 'type' => 'coordinates', 'lat' => 48.5, 'lng' => 11.25],
    ['fieldname' => 'noplace', 'type' => 'coordinates'],
    ['fieldname' => 'image', 'type' => 'upload', 'content' => '1/a/bild.jpg', 'filesize' => 1234, 'width' => 80, 'height' => 60],
    ['fieldname' => 'noimage', 'type' => 'upload'],
];
foreach( $fields as $field ) {
    tInsert($pdo, 'content', $field + ['clientId' => 1, 'containerId' => 1, 'postId' => 1]);
}

/* Templates */

$raw = fn(string $options) => "<?php echo json_encode(cbRaw([$options])); ?>";
$random = 'S=<?php echo bin2hex(random_bytes(4)); ?>;';

// Verdeckt die Tabelle nur für diese Verbindung: Abfragen auf ihre Spalten schlagen fehl
$break = fn(string $table, string $code) => $random ."<?php \$pdo->exec('CREATE TEMPORARY TABLE cube_$table (x INT)'); ?>$code<?php \$pdo->exec('DROP TEMPORARY TABLE cube_$table'); ?>";

// Zählt die Abfragen auf Inhalte, die der Code auslöst. Die Ausgabe des Codes folgt danach.
$count = fn(string $code) => '<?php $q = fn() => (int) $pdo->query("SHOW SESSION STATUS LIKE \'Com_select\'")->fetchColumn(1); $before = $q(); ob_start(); ?>'
    . $code .'<?php $out = ob_get_clean(); echo $q() - $before, "|", $out; ?>';
$name = '<?php cbData(["field"=>"name"]); ?>';

$templates = [
    // Name => [Cachezeit in Minuten, Code]
    'data'       => [null, '[<?php cbData(["field"=>"name"]); ?>]'],
    'dataid'     => [null, '[<?php cbData(["id"=>$_GET["other"],"field"=>"name","ifempty"=>"LEER"]); ?>]'],
    'dataidid'   => [null, '[<?php cbData(["id"=>$_GET["other"],"field"=>"id"]); ?>]'],
    'tempvar'    => [null, '<?php cbData(["id"=>7,"field"=>"name","tempvar"=>"t"]); cbData(["id"=>$_GET["other"],"field"=>"name","tempvar"=>"t"]); echo json_encode($tempvar["t"]); ?>'],
    'raw'        => [null, $raw('"fields"=>["name"]')],
    'rawid'      => [null, $raw('"id"=>$_GET["other"],"fields"=>["name"]')],
    'rawall'     => [null, $raw('')],
    'rawjson'    => [null, '<?php echo cbRaw(["format"=>"json"]); ?>'],
    'rawsecret'  => [null, $raw('"fields"=>["secret"]')],
    'rawfields'  => [null, $raw('"fields"=>["name","place","image"]')],
    'rawdetails' => [null, $raw('"fields"=>["name","place","noplace","image","noimage"],"details"=>true')],
    'case'       => [null, '<?php cbData(["field"=>"NAME"]); ?>|'. $raw('"fields"=>["NAME"]')],
    'missing'    => [null, '[<?php cbData(["field"=>"gibtsnicht","ifempty"=>"LEER"]); ?>][<?php cbData(["field"=>"serp","ifempty"=>"LEER"]); ?>]'. $raw('"fields"=>["gibtsnicht","serp"]')],
    'once'       => [null, $count($name . $name .'<?php cbData(["field"=>"secret"]); cbData(["field"=>"gibtsnicht"]); ?>')],
    'oncemixed'  => [null, $count($name . $raw('"fields"=>["name"]') . $raw('"fields"=>["place"],"details"=>true'))],
    'onceloop'   => [null, $count('<?php cbTemplate(["template"=>"items","query"=>"q"]); ?>')],
    'items'      => [null, '<!-- CUBECMS: loop start -->'. $name .','. $name .','. $name .';<!-- CUBECMS: loop end -->'],
    'ok'         => [10, $random . $raw('"fields"=>["name"]')],
    'broken'     => [10, $break('content', $raw('"fields"=>["name"]'))],
    'brokenid'   => [10, $break('posts', $raw('"id"=>7,"fields"=>["name"]'))],
];
foreach( $templates as $name => [$cachetime, $code] ) {
    $id = tInsert($pdo, 'template', ['clientId' => 1, 'containerId' => 1, 'type' => 'code', 'random' => 'r', 'filename' => $name, 'cachetime' => $cachetime, 'available' => '[1]']);
    file_put_contents($site ."templates/1/{$id}_r.cube", $code);
}

tInsert($pdo, 'template', ['clientId' => 1, 'containerId' => 1, 'type' => 'query', 'filename' => 'q', 'containers' => '[1]']);
tInsert($pdo, 'content', ['clientId' => 1, 'containerId' => 1, 'postId' => 1, 'fieldname' => 'serp', 'type' => 'search', 'content' => 'SERP']);

/* Angemeldeter Benutzer für die Vorschau */

$session = str_repeat('a', 32);
file_put_contents(T_WORK .'tmp/sess_'. $session, 'sessionId|'. serialize('sid') .'previewKey|'. serialize('key'));
$cookie = 'Cookie: cube_session_'. substr(md5('http://127.0.0.1/admin/'), 0, 8) .'='. $session;

/* Abrufe */

$url = tServer($site, ['-d', 'display_errors=1', '-d', 'short_open_tag=0']);
$get = function(string $template, array $query = [], int $id = 1, bool $preview = false) use ( $url, $cookie ): string
{
    $query += ['client' => 1, 'id' => $id, 'template' => $template];
    if( $preview ) {
        $query['hash'] = hash_hmac('sha256', $id .'#1#sid', 'key');
    }
    return (string)file_get_contents($url .'index.php?'. http_build_query($query), false, stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 30, 'header' => $preview ? $cookie : '']]));
};
$json = fn(string $body) => json_decode($body, true);

// Feste ID: nur sichtbare Beiträge des Mandanten
$html = $get('dataid', ['other' => 7]);
tCheck('cbData mit id: aktiver Beitrag', $html === '[Aktiv]', $html);
$html = $get('rawid', ['other' => 7]);
tCheck('cbRaw mit id: aktiver Beitrag', $json($html) === ['name' => 'Aktiv'], $html);

foreach( [2 => 'Entwurf', 3 => 'geplant', 4 => 'abgelaufen', 5 => 'gelöscht', 6 => 'fremder Mandant'] as $id => $label ) {
    $html = $get('dataid', ['other' => $id]);
    tCheck("cbData mit id gibt nichts aus: $label", $html === '[]', $html);
    $html = $get('dataidid', ['other' => $id]);
    tCheck("cbData mit id, Feld id: $label", $html === '[]', $html);
    $html = $get('rawid', ['other' => $id]);
    tCheck("cbRaw mit id liefert false: $label", $html === 'false', $html);
}
$html = $get('tempvar', ['other' => 2]);
tCheck('cbData mit id eines Entwurfs: tempvar wird geleert', $html === 'null', $html);

// Vorschau
$html = $get('raw', [], 2);
tCheck('Entwurf ohne Vorschau nicht abrufbar', str_contains($html, "doesn't exist"), $html);
$html = $get('data', [], 2, true);
tCheck('Vorschau eines Entwurfs: cbData', $html === '[Entwurf]', $html);
$html = $get('raw', [], 2, true);
tCheck('Vorschau eines Entwurfs: cbRaw', $json($html) === ['name' => 'Entwurf'], $html);
$html = $get('dataid', ['other' => 2], 2, true);
tCheck('Vorschau: cbData mit der eigenen id', $html === '[Entwurf]', $html);
$html = $get('rawid', ['other' => 2], 2, true);
tCheck('Vorschau: cbRaw mit der eigenen id', $json($html) === ['name' => 'Entwurf'], $html);
$html = $get('dataid', ['other' => 8], 2, true) . $get('rawid', ['other' => 8], 2, true);
tCheck('Vorschau zeigt keine anderen Entwürfe', $html === '[]false', $html);

// Passwortfelder
$html = $get('rawall');
$data = $json($html);
tCheck('cbRaw ohne fields: alle Felder außer Passwörtern', !str_contains($html, 'GEHEIM') && !array_key_exists('secret', $data) && $data['name'] === 'Seite' && $data['id'] === 1, $html);
$html = $get('rawjson');
tCheck('cbRaw als JSON: keine Passwörter', !str_contains($html, 'GEHEIM') && $json($html) === $data, $html);
$html = $get('rawsecret');
tCheck('cbRaw: ausdrücklich genanntes Passwortfeld', $json($html) === ['secret' => 'GEHEIM'], $html);

// Koordinaten und Dateien
$html = $get('rawfields');
$data = $json($html);
tCheck('cbRaw ohne details: Rückgabe wie bisher', $data['name'] === 'Seite' && $data['place'] === null && $data['image'] === '1/a/bild.jpg', $html);
$html = $get('rawdetails');
$data = $json($html);
tCheck('cbRaw mit details: Koordinaten', ( $data['place'] ?? null ) == ['lat' => 48.5, 'lng' => 11.25], $html);
tCheck('cbRaw mit details: Datei', ( $data['image'] ?? null ) == ['filesize' => 1234, 'height' => 60, 'path' => '1/a/bild.jpg', 'width' => 80], $html);
tCheck('cbRaw mit details: leere Felder null, Text unverändert', $data['noplace'] === null && $data['noimage'] === null && $data['name'] === 'Seite', $html);

// Zwischenspeicher: Die Felder eines Beitrags werden pro Aufruf nur einmal gelesen
$html = $get('case');
tCheck('Groß- und Kleinschreibung im Feldnamen ist egal', $html === 'Seite|{"name":"Seite"}', $html);
$html = $get('missing');
tCheck('Fehlendes und nicht ausgebbares Feld', $html === '[LEER][LEER]false', $html);
$html = $get('once');
tCheck('Vier Felder mit cbData: eine Abfrage', $html === '1|SeiteSeiteGEHEIM', $html);
$html = $get('oncemixed');
tCheck('cbData und cbRaw teilen sich die Felder (dazu eine Prüfung der Sichtbarkeit)', str_starts_with($html, '2|Seite{"name":"Seite"}{"place":{'), $html);
$html = $get('onceloop');
tCheck('Liste: richtige Werte je Beitrag', preg_match('/^\d+\|(Seite,Seite,Seite;Aktiv,Aktiv,Aktiv;|Aktiv,Aktiv,Aktiv;Seite,Seite,Seite;)$/', trim($html)), $html);
tCheck('Liste: eine Abfrage je Beitrag', (int) $html <= 5, $html);

// Nach einem Datenbankfehler darf die unvollständige Seite nicht in den Cache
$a = $get('ok');
$b = $get('ok');
tCheck('Seite mit cbRaw kommt aus dem Cache', $a === $b && str_contains($a, 'Seite'), "$a || $b");
foreach( ['broken' => 'Felder', 'brokenid' => 'Beitrag prüfen'] as $template => $label ) {
    $a = $get($template);
    $b = $get($template);
    tCheck("Datenbankfehler in cbRaw ($label): Seite nicht gecacht", str_ends_with($a, ';false') && str_ends_with($b, ';false') && $a !== $b, "$a || $b");
}

$log = tLog('/PDO error (cbRaw|PostVisibility)/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', $log));
tDone();
