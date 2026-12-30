<?php

/* API für Beiträge: blättern, sortieren, filtern, Fehlermeldungen und Dateien */

// Anmeldung und Token prüft apis.php, das Ändern von Feldern site.php.

include __DIR__ .'/lib.php';

// Kleine Grenze für Dateien, damit sich zu große Aufrufe testen lassen
// Startmeldungen von PHP stünden sonst vor der Antwort, auf einem Server sind sie aus
$siteOptions = ['-d', 'display_startup_errors=0', '-d', 'upload_max_filesize=100K', '-d', 'post_max_size=200K'];
include __DIR__ .'/site_setup.php';

$pdo->exec('UPDATE `cube_content_container` SET `checkout` = NULL');

/* Beispieldaten: Container 5 = Waren, Container 6 = Bilder */

$fields = function(int $containerId, array $list) use ( $pdo, $clientId, &$field ): void
{
    foreach( $list as $name => [$type, $settings] ) {
        $field[$containerId][$name] = tInsert($pdo, 'fields', $settings + ['clientId' => $clientId, 'containerId' => $containerId, 'type' => $type, 'fieldname' => $name, 'label' => ucfirst($name), 'view' => 1, 'edit' => 1]);
    }
    $structure = ['tabs' => ['a' => 'Inhalt'], 'fieldsets' => ['a' => ['rows' => [['headline' => null, 'blocks' => [array_values($field[$containerId])]]]]]];
    $pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = ?')->execute([json_encode($structure), $containerId]);
};
foreach( [5 => ['content', 'Waren'], 6 => ['media', 'Bilder']] as $id => [$type, $name] ) {
    tInsert($pdo, 'content_container', ['id' => $id, 'clientId' => $clientId, 'type' => $type, 'name' => $name, 'cachedrop' => 'disabled', 'defaultWorkflow' => $workflow, 'createdBy' => $ugcId]);
}
$fields(5, [
    'title' => ['text', []], 'betrag' => ['float', []], 'stueck' => ['integer', []], 'termin' => ['date', ['time' => 1]], 'tag' => ['date', []], 'farbe' => ['select', ['mode' => 'select', 'selectItems' => "rot=Rot\nblau=Blau"]],
    'neu' => ['checkbox', []], 'seite' => ['relation', ['mode' => 'lookup', 'containers' => '["3"]']], 'geheim' => ['text', ['view' => null]], 'code' => ['password', []], 'workflow' => ['select', ['mode' => 'select']]
]);
$fields(6, ['title' => ['text', []], 'file' => ['upload', ['notEmpty' => 1, 'widthMax' => 500]], 'preview' => ['thumbnail', ['mode' => 'crop', 'width' => 20, 'height' => 20, 'filetype' => 'jpg', 'keepRatio' => 1, 'quality' => 80, 'upscale' => 1, 'edit' => null]], 'workflow' => ['select', ['mode' => 'select']]]);
$pdo->exec("UPDATE `cube_fields` SET `targetField` = {$field[6]['file']} WHERE `id` = {$field[6]['preview']}");

$json = fn(array $response): array => json_decode($response['html'], true) ?? ['KEIN JSON' => mb_substr($response['html'], 0, 300)];

// Über die API anlegen, damit die Werte so in der Datenbank stehen wie im Betrieb
$ids = [];
foreach( [
    'Neun'    => ['betrag' => '9', 'stueck' => '9', 'termin' => ['date' => '2026-05-01', 'time' => '09:30'], 'tag' => ['date' => '2026-05-01', 'time' => ''], 'farbe' => ['rot'], 'neu' => '1', 'seite' => [(string)$page], 'geheim' => 'verborgen'],
    'Zehn'    => ['betrag' => '10,5', 'stueck' => '10', 'termin' => ['date' => '2026-05-01', 'time' => '18:00'], 'tag' => ['date' => '2026-05-02', 'time' => ''], 'farbe' => ['blau']],
    'Hundert' => ['betrag' => '100', 'stueck' => '100', 'termin' => ['date' => '2026-06-01', 'time' => '00:00'], 'farbe' => ['rot'], 'workflow' => 'inactive'],
    'Minus'   => ['betrag' => '-20', 'stueck' => '-3'],
    '100% rein' => []
] as $name => $values ) {
    $data = [$field[5]['title'] => $name, $field[5]['workflow'] => $values['workflow'] ?? 'draft'];
    foreach( $values as $key => $value ) {
        $data[$field[5][$key]] = $value;
    }
    $response = $api('POST', '', ['cid' => 5, 'data' => ['new-1' => $data]]);
    $ids[$name] = $json($response)['id'] ?? 0;
    tCheck("Angelegt: $name", $response['code'] === 201 && $ids[$name] > 0, $brief($response));
}
$hidden = tInsert($pdo, 'posts', ['clientId' => $clientId, 'containerId' => 5, 'title' => 'Fremd privat', 'workflow' => 'private', 'createdBy' => null]);
tInsert($pdo, 'posts', ['clientId' => $clientId, 'containerId' => 5, 'title' => 'Gelöscht', 'workflow' => 'draft', 'deleted' => 1, 'createdBy' => $ugcId]);

/* 1. Blättern und sortieren */

$list = fn(array $query = [], int $cid = 5) => $request('api/v2/post.php?'. http_build_query(['cid' => $cid] + $query));
$titles = fn(array $query) => implode(',', array_column($json($list($query))['posts'] ?? [['title' => 'FEHLER: '. $list($query)['html']]], 'title'));

$all = $json($list());
tCheck('Liste: neueste zuerst, ohne Papierkorb und fremde private', array_column($all['posts'], 'id') === array_reverse(array_values($ids)), $all);
tCheck('Liste: Angaben je Beitrag', array_keys($all['posts'][0]) === ['id', 'title', 'url', 'workflow', 'status', 'online', 'offline', 'created', 'changed'], $all['posts'][0]);
tCheck('Liste: Angaben zum Blättern', $all['pagination'] === ['page' => 1, 'limit' => 100, 'total' => 5, 'pages' => 1], $all['pagination']);
$pages = array_map(fn(int $page) => $json($list(['limit' => 2, 'page' => $page, 'sort' => 'id'])), [1, 2, 3, 4]);
tCheck('Blättern: jeder Beitrag genau einmal', array_merge(...array_map(fn($page) => array_column($page['posts'], 'id'), $pages)) === array_values($ids), $pages);
tCheck('Blättern: hinter dem Ende leer', $pages[3]['posts'] === [] && $pages[3]['pagination'] === ['page' => 4, 'limit' => 2, 'total' => 5, 'pages' => 3], $pages[3]);
foreach( [
    'Titel' => [['sort' => 'title'], '100% rein,Hundert,Minus,Neun,Zehn'],
    'Kommazahl' => [['sort' => 'betrag', 'filter' => ['betrag' => ['empty' => '0']]], 'Minus,Neun,Zehn,Hundert'],
    'Ganzzahl absteigend' => [['sort' => 'stueck', 'order' => 'desc'], 'Hundert,Zehn,Neun,Minus,100% rein'],
    'Status' => [['sort' => 'workflow', 'order' => 'desc', 'limit' => 1], 'Hundert'],
    'Geltender Status' => [['sort' => 'status', 'limit' => 1], 'Neun']
] as $name => [$query, $expected] ) {
    tCheck("Sortierung: $name", $titles($query) === $expected, $titles($query));
}

/* 2. Filter */

foreach( [
    'Titel gleich' => [['title' => 'Neun'], 'Neun'],
    'Titel ungleich' => [['title' => ['not' => 'Neun']], 'Zehn,Hundert,Minus,100% rein'],
    'Titel enthält' => [['title' => ['like' => 'un']], 'Neun,Hundert'],
    '% ist kein Platzhalter' => [['title' => ['like' => '%']], '100% rein'],
    'Anführungszeichen' => [['title' => "' OR '1'='1"], ''],
    'Zahl größer' => [['betrag' => ['greater' => '9']], 'Zehn,Hundert'],
    'Zahl größer gleich' => [['betrag' => ['greaterEqual' => '9']], 'Neun,Zehn,Hundert'],
    'Zahl kleiner, ohne Wert fehlt' => [['betrag' => ['less' => '9']], 'Minus'],
    'Zahl kleiner gleich' => [['stueck' => ['lessEqual' => '9']], 'Neun,Minus'],
    'Zahl von bis' => [['betrag' => ['greaterEqual' => '9', 'less' => '100']], 'Neun,Zehn'],
    'Zahl in anderer Schreibweise' => [['betrag' => '10.50'], 'Zehn'],
    'Zahl in Liste' => [['stueck' => ['in' => '9, 100']], 'Neun,Hundert'],
    'Leer' => [['betrag' => ['empty' => '1']], '100% rein'],
    'Datum, ganzer Tag' => [['termin' => '2026-05-01'], 'Neun,Zehn'],
    'Datum mit Uhrzeit' => [['termin' => ['greater' => '2026-05-01T09:30']], 'Zehn,Hundert'],
    'Datum davor' => [['termin' => ['less' => '2026-06-01']], 'Neun,Zehn'],
    'Datum ohne Uhrzeit' => [['tag' => '2026-05-02'], 'Zehn'],
    'Datum ohne Uhrzeit ab' => [['tag' => ['greaterEqual' => '2026-05-02']], 'Zehn'],
    'Auswahl' => [['farbe' => 'rot'], 'Neun,Hundert'],
    'Auswahl ungleich' => [['farbe' => ['not' => 'rot']], 'Zehn,Minus,100% rein'],
    'Checkbox gesetzt' => [['neu' => ['empty' => '0']], 'Neun'],
    'Checkbox nicht gesetzt' => [['neu' => ['empty' => '1']], 'Zehn,Hundert,Minus,100% rein'],
    'Verknüpfung' => [['seite' => (string)$page], 'Neun'],
    'Verknüpfung in Liste' => [['seite' => ['in' => "999,$page"]], 'Neun'],
    'Verknüpfung leer' => [['seite' => ['empty' => '1']], 'Zehn,Hundert,Minus,100% rein'],
    'Status' => [['workflow' => 'inactive'], 'Hundert'],
    'Status in Liste' => [['workflow' => ['in' => 'inactive,active']], 'Hundert'],
    'Status ungleich' => [['workflow' => ['not' => 'draft']], 'Hundert'],
    'Geltender Status' => [['status' => 'draft'], 'Neun,Zehn,Minus,100% rein'],
    'ID ab' => [['id' => ['greater' => (string)$ids['Hundert']]], 'Minus,100% rein'],
    'Erstellt ab morgen' => [['created' => ['greaterEqual' => date('Y-m-d', time() + 86400 * 2)]], ''],
    'Fremder privater Beitrag' => [['id' => (string)$hidden], ''],
    'Mehrere Filter' => [['farbe' => 'rot', 'betrag' => ['less' => '50']], 'Neun']
] as $name => [$filter, $expected] ) {
    $is = $titles(['sort' => 'id', 'filter' => $filter]);
    tCheck("Filter: $name", $is === $expected, $is);
}
$response = $json($list(['filter' => ['farbe' => 'rot'], 'limit' => 1]));
tCheck('Filter: Anzahl gilt für alle Treffer', $response['pagination'] === ['page' => 1, 'limit' => 1, 'total' => 2, 'pages' => 2], $response);

/* 3. Fehlermeldungen */

$isError = fn(array $response, int $code, string $name, string $text = '') => $response['code'] === $code && ( $json($response)['status'] ?? null ) === 'error' && ( $json($response)['code'] ?? null ) === $name
    && preg_match('/^[\x20-\x7E]+$/D', $json($response)['message'] ?? '') && str_contains($json($response)['message'], $text);

foreach( [
    'limit 0' => [['limit' => '0'], '"limit"'], 'limit zu groß' => [['limit' => '101'], '"limit"'], 'limit als Liste' => [['limit' => ['1']], '"limit"'], 'page negativ' => [['page' => '-1'], '"page"'],
    'sort unbekannt' => [['sort' => 'gibtsnicht'], '"sort"'], 'sort nach Verknüpfung' => [['sort' => 'seite'], '"sort"'], 'sort nach verborgenem Feld' => [['sort' => 'geheim'], '"sort"'], 'order' => [['order' => 'seitwärts'], '"order"'],
    'filter als Text' => [['filter' => 'x'], '"filter"'], 'Feld unbekannt' => [['filter' => ['gibtsnicht' => 'x']], 'unknown field'], 'verborgenes Feld' => [['filter' => ['geheim' => ['like' => 'v']]], 'unknown field'],
    'Passwort' => [['filter' => ['code' => ['start' => 'a']]], 'unknown field'], 'Vergleich unbekannt' => [['filter' => ['title' => ['regex' => '.*']]], 'operator must be one of equal'], 'Vergleich passt nicht' => [['filter' => ['farbe' => ['greater' => 'a']]], 'operator'],
    'keine Zahl' => [['filter' => ['betrag' => 'abc']], 'number'], 'Zahl in Liste ungültig' => [['filter' => ['stueck' => ['in' => '1,x']]], 'number'], 'kein Datum' => [['filter' => ['termin' => '2026-02-31']], 'date'], 'keine ID' => [['filter' => ['seite' => 'x']], 'ID'],
    'Wert als Liste' => [['filter' => ['title' => ['equal' => ['x']]]], 'text'], 'empty ohne 0 und 1' => [['filter' => ['title' => ['empty' => 'ja']]], '1 or 0']
] as $name => [$query, $text] ) {
    $response = $list($query);
    tCheck("Fehler: $name", $isError($response, 400, 'invalid_request', $text), $brief($response));
}
foreach( [
    'Container unbekannt' => [$list([], 999), 404, 'not_found'], 'Beitrag unbekannt' => [$api('PUT', '?id=99999', ['data' => []]), 404, 'not_found'], 'Methode' => [$api('PATCH', '', []), 405, 'method_not_allowed'],
    'ohne cid' => [$api('POST', '', ['data' => ['new-1' => []]]), 400, 'invalid_request'], 'ohne data' => [$api('POST', '', ['cid' => 5]), 400, 'invalid_request'], 'data ohne Schlüssel' => [$api('POST', '', ['cid' => 5, 'data' => [$field[5]['title'] => 'x']]), 400, 'invalid_request'],
    'geänderter Stand' => [$api('PUT', "?id={$ids['Neun']}", ['data' => [$field[5]['title'] => 'x'], 'state' => 'alt']), 409, 'conflict'], 'Bearbeiten gesperrt' => [( function() use ( $pdo, $api, $ids ) {
        $pdo->exec('UPDATE `cube_content_container` SET `checkout` = 1 WHERE `id` = 5');
        $response = $api('PUT', "?id={$ids['Neun']}", ['data' => []]);
        $pdo->exec('UPDATE `cube_content_container` SET `checkout` = NULL WHERE `id` = 5');
        return $response;
    } )(), 403, 'forbidden']
] as $name => [$response, $code, $error] ) {
    tCheck("Fehler: $name", $isError($response, $code, $error), $brief($response));
}
$response = $api('POST', '', ['cid' => 5, 'data' => ['new-1' => [$field[5]['title'] => 'Falsch', $field[5]['betrag'] => 'abc']]]);
tCheck('Prüfung: Meldung mit der ID des Felds', $isError($response, 400, 'validation_failed') && array_keys($json($response)['errors']) === [$field[5]['betrag']], $response['html']);
$response = $api('PUT', "?id=$article", ['data' => [$field[1]['absatz'] => ['new-1' => [$field[2]['title'] => 'Ohne URL']]]]);
tCheck('Prüfung: Meldung in einem Absatz mit Pfad', $isError($response, 400, 'validation_failed') && isset($json($response)['errors']["{$field[1]['absatz']}.new-1.{$field[2]['url']}"]), $response['html']);

/* 4. Dateien */

$image = function(int $width, int $height): string {
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, imagecolorallocate($image, 200, 90, 20));
    ob_start();
    imagepng($image);
    return ob_get_clean();
};
// $files: ['files[21]' => [Inhalt, Name]]
$send = function(string $query, ?array $body, array $files, string $method = 'POST') use ( $url ): array
{
    $post = $body === null ? [] : ['json' => json_encode($body)];
    foreach( $files as $name => [$content, $filename] ) {
        $post[$name] = new CURLStringFile($content, $filename, 'x/y');
    }
    $curl = curl_init("{$url}admin/api/v2/post.php$query");
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_POSTFIELDS => $post, CURLOPT_CUSTOMREQUEST => $method]);
    $html = (string)curl_exec($curl);
    return ['code' => curl_getinfo($curl, CURLINFO_RESPONSE_CODE), 'html' => $html, 'location' => ''];
};
$fileField = $field[6]['file'];
$stored = function(int $id) use ( $pdo ): array {
    return $pdo->query("SELECT `fieldname`, `content`, `width`, `height` FROM `cube_content` WHERE `postId` = $id AND `type` IN('upload', 'thumbnail') ORDER BY `fieldId`")->fetchAll(PDO::FETCH_UNIQUE);
};
$exists = function(?string $path) use ( $site ): bool {
    clearstatcache();  # Dateien ändert der Testserver, nicht dieser Prozess
    return $path !== null && is_file($site .'media/'. $path);
};
$media = fn() => (int)$one('SELECT COUNT(*) FROM `cube_posts` WHERE `containerId` = 6');

$response = $send('', ['cid' => 6, 'data' => ['new-1' => [$field[6]['title'] => 'Bild', $field[6]['workflow'] => 'draft']]], ["files[$fileField]" => [$image(60, 40), 'Mein Bild.png']]);
$id = $json($response)['id'] ?? 0;
$first = $id ? $stored($id) : [];
tCheck('Datei: Medium angelegt', $response['code'] === 201 && $id > 0, $brief($response));
tCheck('Datei: gespeichert mit Maßen', $exists($first['file']['content'] ?? null) && [$first['file']['width'], $first['file']['height']] === [60, 40], $first);
tCheck('Datei: Vorschaubild erzeugt', $exists($first['preview']['content'] ?? null) && $first['preview']['width'] === 20, $first);
$found = $json($list(['filter' => ['width' => ['greater' => '50']]], 6));
tCheck('Datei: nach Breite filtern', array_column($found['posts'] ?? [], 'id') === [$id], $found);

$response = $api('PUT', "?id=$id", ['data' => [$field[6]['title'] => 'Neuer Titel']]);
tCheck('Ändern ohne Datei: Datei bleibt', $response['code'] === 200 && $stored($id) === $first, $brief($response));
$response = $send("?id=$id", null, ["files[$fileField]" => [$image(30, 50), 'neu.png']]);
$second = $stored($id);
tCheck('Nur Datei austauschen', $response['code'] === 200 && $exists($second['file']['content']) && $second['file']['width'] === 30, $brief($response));
tCheck('Alte Datei und altes Vorschaubild gelöscht', !$exists($first['file']['content']) && !$exists($first['preview']['content']));
tCheck('Übrige Felder bleiben', $one("SELECT `title` FROM `cube_posts` WHERE `id` = $id") === 'Neuer Titel');
$state = $json($request("api/v2/post.php?id=$id"))['state'];
$response = $send("?id=$id", ['state' => 'alt'], ["files[$fileField]" => [$image(10, 10), 'x.png']]);
tCheck('Datei mit veraltetem Stand: nichts gespeichert', $isError($response, 409, 'conflict') && $stored($id) === $second && $exists($second['file']['content']), $brief($response));
$response = $send("?id=$id", ['state' => $state, 'data' => [$field[6]['title'] => 'Mit Stand']], ["files[$fileField]" => [$image(12, 10), 'x.png']]);
tCheck('Datei mit aktuellem Stand', $response['code'] === 200 && $stored($id)['file']['width'] === 12, $brief($response));

$before = [$media(), $stored($id)];
$new = ['cid' => 6, 'data' => ['new-1' => [$field[6]['title'] => 'Falsch', $field[6]['workflow'] => 'draft']]];
foreach( [
    'ausführbare Datei' => ['', $new, ["files[$fileField]" => ['<?php echo 1;', 'shell.php']], 400, 'validation_failed'],
    'zu breit' => ['', $new, ["files[$fileField]" => [$image(501, 10), 'breit.png']], 400, 'validation_failed'],
    'Pflichtfeld ohne Datei' => ['', $new, [], 400, 'validation_failed'],
    'größer als eine Datei sein darf' => ['', $new, ["files[$fileField]" => [str_repeat('x', 150 * 1024), 'gross.txt']], 400, 'validation_failed'],
    'Aufruf zu groß' => ['', $new, ["files[$fileField]" => [str_repeat('x', 300 * 1024), 'riesig.txt']], 413, 'too_large'],
    'kein Upload-Feld' => ["?id=$id", null, ["files[{$field[6]['title']}]" => ['x', 'x.txt']], 400, 'invalid_request'],
    'unbekanntes Feld' => ["?id=$id", null, ['files[99999]' => ['x', 'x.txt']], 400, 'invalid_request'],
    'Vorschaubild' => ["?id=$id", null, ["files[{$field[6]['preview']}]" => ['x', 'x.txt']], 400, 'invalid_request'],
    'anderer Name' => ["?id=$id", null, ['datei' => ['x', 'x.txt']], 400, 'invalid_request'],
    'Name ohne Feld' => ["?id=$id", null, ['files' => ['x', 'x.txt']], 400, 'invalid_request'],
    'mehrere Dateien für ein Feld' => ["?id=$id", null, ["files[$fileField][0]" => ['x', 'x.txt'], "files[$fileField][1]" => ['y', 'y.txt']], 400, 'invalid_request'],
    'ungültiges JSON' => ["?id=$id", null, ['json' => ['{', 'x.txt']], 400, 'invalid_request']
] as $name => [$query, $body, $files, $code, $error] ) {
    $response = $send($query, $body, $files);
    tCheck("Datei abgelehnt: $name", $isError($response, $code, $error), $brief($response));
}
$response = $send("?id=$id", null, ["files[$fileField]" => [$image(10, 10), 'x.png']], 'PUT');
tCheck('Datei mit PUT: Hinweis auf POST', $isError($response, 415, 'unsupported_media_type', 'POST'), $brief($response));
tCheck('Nichts davon gespeichert', [$media(), $stored($id)] === $before, [$media(), $stored($id)]);

// Datei in einem Absatz
$pictureField = tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => 2, 'type' => 'upload', 'fieldname' => 'bild', 'label' => 'Bild', 'view' => 1, 'edit' => 1]);
$structure = json_decode($one('SELECT `structure` FROM `cube_content_container` WHERE `id` = 2'), true);
$structure['fieldsets']['a']['rows'][0]['blocks'][0][] = $pictureField;
$pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = 2')->execute([json_encode($structure)]);
$embed = $field[1]['absatz'];
$paragraph = ['new-1' => [$field[2]['title'] => 'Mit Bild', $field[2]['url'] => 'mit-bild', $field[2]['workflow'] => 'draft']];
$response = $send("?id=$article", ['data' => [$embed => $paragraph]], ["files[$embed][new-1][$pictureField]" => [$image(25, 15), 'absatz.png']]);
$saved = (int)$one("SELECT `id` FROM `cube_posts` WHERE `containerId` = 2 AND `title` = 'Mit Bild'");
tCheck('Alle Absätze ersetzt: neuer Absatz steht im Beitrag', array_keys($json($request("api/v2/post.php?id=$article"))['content'][$embed]['content'] ?? []) === [$saved]);
tCheck('Datei in neuem Absatz', $response['code'] === 200 && $saved && $exists($stored($saved)['bild']['content'] ?? null), $brief($response));
$api('PUT', "?id=$article", ['data' => [$embed => [$saved => [$field[2]['title'] => 'Mit Bild', $field[2]['url'] => 'mit-bild', $field[2]['workflow'] => 'draft'], 'new-2' => [$field[2]['title'] => 'Zweiter', $field[2]['url'] => 'zweiter', $field[2]['workflow'] => 'draft']]]]);
$old = $stored($saved)['bild']['content'] ?? null;
$response = $send("?id=$article", null, ["files[$embed][$saved][$pictureField]" => [$image(35, 15), 'absatz2.png']]);
tCheck('Datei in vorhandenem Absatz austauschen', $response['code'] === 200 && ( $stored($saved)['bild']['width'] ?? null ) === 35 && !$exists($old), $brief($response));
tCheck('Übrige Absätze und Texte bleiben', $pdo->query('SELECT `title` FROM `cube_posts` WHERE `containerId` = 2 ORDER BY `id`')->fetchAll(PDO::FETCH_COLUMN) === ['Mit Bild', 'Zweiter']);
$response = $send("?id=$article", null, ["files[$embed][new-9][$pictureField]" => [$image(35, 15), 'x.png']]);
tCheck('Datei zu unbekanntem Absatz abgelehnt', $isError($response, 400, 'invalid_request', 'paragraph'), $brief($response));

// Ohne neue Datei umbenennen und löschen
$response = $api('PUT', "?id=$saved", ['data' => [$pictureField => ['rename' => 'umbenannt']]]);
$renamed = $stored($saved)['bild']['content'];
tCheck('Datei umbenennen', $response['code'] === 200 && basename((string)$renamed) === 'umbenannt.png' && $exists($renamed), $brief($response));
$response = $api('PUT', "?id=$saved", ['data' => [$pictureField => ['delete' => '1']]]);
tCheck('Datei löschen', $response['code'] === 200 && $stored($saved)['bild']['content'] === null && !$exists($renamed), $brief($response));

$log = tLog('/Aufruf|POST Content-Length|\[API ERROR\]/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', $log));

tDone();
