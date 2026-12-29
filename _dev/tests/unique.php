<?php

/* Feld-Einstellung „Muss einzigartig sein“ für Datum, Kommazahl, Ganzzahl, Koordinaten, Upload und Text */

include __DIR__ .'/lib.php';
$siteOptions = ['-d', 'upload_max_filesize=1M', '-d', 'post_max_size=8M'];  # Optionen des Webservers
include __DIR__ .'/site_setup.php';

$pdo->exec('UPDATE `cube_content_container` SET `checkout` = NULL');

$add = function(int $containerId, string $fieldname, string $type, array $settings = []) use ( $pdo, $clientId, $one ): int {
    $id = tInsert($pdo, 'fields', $settings + ['clientId' => $clientId, 'containerId' => $containerId, 'type' => $type, 'fieldname' => $fieldname, 'label' => "Feld $fieldname", 'view' => 1, 'edit' => 1, 'unique' => 1]);
    $structure = json_decode($one("SELECT `structure` FROM `cube_content_container` WHERE `id` = $containerId"), true);
    $structure['fieldsets']['a']['rows'][0]['blocks'][0][] = $id;
    $pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = ?')->execute([json_encode($structure), $containerId]);
    return $id;
};
$f = [];
foreach( ['tag' => ['date'], 'termin' => ['date', ['time' => 1]], 'preis' => ['float'], 'nummer' => ['integer'], 'ort' => ['coordinates'], 'code' => ['text'],
    'nummer2' => ['integer'], 'tag2' => ['date'], 'mehrfach' => ['integer', ['unique' => null]]] as $fieldname => $settings ) {
    $f[$fieldname] = $add(3, $fieldname, ...$settings);
}

// Beitrag anlegen oder bearbeiten
$number = 0;
$submit = function(?int $id, array $values) use ( $request, $form, $f, $field, &$number ): array {
    $path = $id ? "content/?action=edit&id=$id" : 'content/?action=new&container=3';
    $post = $form($request($path)['html'], 'submitForm');
    $key = key($post['content']);
    if( !$id ) {
        $number++;
        $post['content'][$key] = [$field[3]['title'] => "Beitrag $number", $field[3]['url'] => "beitrag-$number", $field[3]['workflow'] => 'draft', $f['code'] => "code-$number"] + $post['content'][$key];
    }
    foreach( $values as $fieldname => $value ) {
        $post['content'][$key][$f[$fieldname]] = $value;
    }
    return $request($path, $post);
};
$newId = fn(array $response) => preg_match('/[?&]id=(\d+)$/', $response['location'], $m) ? (int)$m[1] : 0;
$saved = fn(array $response) => $response['code'] === 302;
$refused = fn(array $response, string $fieldname) => $response['code'] === 200 && $shows($response, "Feld $fieldname") && $shows($response, 'name="submitForm"');

/* 1. Je Feldtyp: doppelt wird abgelehnt, anders wird gespeichert */

$cases = [
    // Feld => [erster Wert, gleicher Wert (evtl. andere Schreibweise), anderer Wert]
    'tag'    => [['date' => '2026-05-01'], ['date' => '2026-05-01'], ['date' => '2026-05-02']],
    'termin' => [['date' => '2026-05-01', 'time' => '10:30'], ['date' => '2026-05-01', 'time' => '10:30'], ['date' => '2026-05-01', 'time' => '10:31']],
    'preis'  => ['3,75', '3.75', '3,76'],
    'nummer' => ['42', '42', '43'],
    'ort'    => [['lat' => '48.137154', 'lng' => '11.576124', 'zoom' => '7'], ['lat' => '48,137154', 'lng' => '11,576124', 'zoom' => '9'], ['lat' => '48.137154', 'lng' => '11.577124', 'zoom' => '7']],
    'code'   => ['abc', 'abc', 'abd'],
];
foreach( $cases as $fieldname => [$first, $same, $other] )
{
    $id = $newId($response = $submit(null, [$fieldname => $first]));
    tCheck("$fieldname: erster Wert gespeichert", $id > 0, $brief($response));

    $before = $snapshot();
    $response = $submit(null, [$fieldname => $same]);
    tCheck("$fieldname: gleicher Wert abgelehnt", $refused($response, $fieldname) && $snapshot() === $before, $brief($response));

    $second = $newId($response = $submit(null, [$fieldname => $other]));
    tCheck("$fieldname: anderer Wert gespeichert", $second > 0, $brief($response));

    tCheck("$fieldname: eigener Wert ist beim Bearbeiten erlaubt", $saved($response = $submit($id, [])), $brief($response));

    $before = $snapshot();
    $response = $submit($second, [$fieldname => $same]);
    tCheck("$fieldname: beim Bearbeiten auf vorhandenen Wert abgelehnt", $refused($response, $fieldname) && $snapshot() === $before, $brief($response));

    // Private Beiträge zählen nicht mit (gilt für Text schon immer)
    $pdo->exec("UPDATE `cube_posts` SET `workflow` = 'private' WHERE `id` = $id");
    tCheck("$fieldname: Wert eines privaten Beitrags ist frei", $saved($response = $submit(null, [$fieldname => $same])), $brief($response));
}

/* 2. Leere Werte und andere Felder */

tCheck('Leere Felder dürfen mehrfach vorkommen', $saved($submit(null, [])) && $saved($response = $submit(null, [])), $brief($response));
tCheck('0 zählt als Wert', $saved($submit(null, ['nummer' => '0', 'preis' => '0'])) && $refused($submit(null, ['nummer' => '0']), 'nummer') && $refused($submit(null, ['preis' => '0']), 'preis'));
tCheck('Gleicher Wert in einem anderen Feld', $saved($submit(null, ['nummer' => '77', 'tag' => ['date' => '2027-01-01']])) && $saved($response = $submit(null, ['nummer2' => '77', 'tag2' => ['date' => '2027-01-01']])), $brief($response));
tCheck('Ohne die Einstellung sind gleiche Werte erlaubt', $saved($submit(null, ['mehrfach' => '5'])) && $saved($submit(null, ['mehrfach' => '5'])));

/* 3. Zwei Absätze im selben Formular */

$f2 = [
    'zahl' => $add(2, 'zahl', 'integer'),
    'komma' => $add(2, 'komma', 'float'),
    'datum' => $add(2, 'datum', 'date'),
    'punkt' => $add(2, 'punkt', 'coordinates'),
];
$paragraphs = function(string $fieldname, mixed $one, mixed $two) use ( $request, $form, $article, $field, $f2 ): array {
    $post = $form($request("content/?action=edit&id=$article")['html'], 'submitForm');
    $embeds = &$post['content'][$article][$field[1]['absatz']];
    foreach( [$one, $two] as $i => $value ) {
        $embeds[array_keys($embeds)[$i]][$f2[$fieldname]] = $value;
    }
    unset($embeds);
    return $request("content/?action=edit&id=$article", $post);
};
foreach( ['zahl' => ['1', '2'], 'komma' => ['1,5', '2,5'], 'datum' => [['date' => '2026-01-01'], ['date' => '2026-01-02']], 'punkt' => [['lat' => '1.5', 'lng' => '2.5', 'zoom' => '7'], ['lat' => '1.5', 'lng' => '3.5', 'zoom' => '7']]] as $fieldname => [$one1, $two] )
{
    $before = $snapshot();
    $response = $paragraphs($fieldname, $one1, $one1);
    tCheck("Absätze: gleicher Wert abgelehnt ($fieldname)", $refused($response, $fieldname) && $snapshot() === $before, $brief($response));
    tCheck("Absätze: verschiedene Werte gespeichert ($fieldname)", $saved($response = $paragraphs($fieldname, $one1, $two)), $brief($response));
}

/* 4. Upload: gleiche Datei */

$file = $add(3, 'datei', 'upload');
$upload = function(?int $id, string $content) use ( $url, $request, $form, $file, $field, $f, &$number ): array {
    $path = $id ? "content/?action=edit&id=$id" : 'content/?action=new&container=3';
    $post = $form($request($path)['html'], 'submitForm');
    $key = key($post['content']);
    if( !$id ) {
        $number++;
        $post['content'][$key] = [$field[3]['title'] => "Datei $number", $field[3]['url'] => "datei-$number", $field[3]['workflow'] => 'draft', $f['code'] => "code-$number"] + $post['content'][$key];
    }
    $parts = [];
    foreach( explode('&', http_build_query($post)) as $pair ) {
        [$name, $value] = explode('=', $pair, 2);
        $parts[urldecode($name)] = urldecode($value);
    }
    file_put_contents(T_WORK .'upload.txt', $content);
    $parts["content[$key][$file][file]"] = new CURLStringFile(file_get_contents(T_WORK .'upload.txt'), 'upload.txt', 'text/plain');
    // Anfrage mit der Anmeldung des Browsers vorbereiten, dann als Formular mit Datei schicken
    $curl = $request($path, [], null, 'GET', true);
    curl_setopt($curl, CURLOPT_POSTFIELDS, $parts);
    $response = (string)curl_exec($curl);
    $size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    preg_match('/^Location: (.*)$/mi', substr($response, 0, $size), $m);
    return ['code' => curl_getinfo($curl, CURLINFO_RESPONSE_CODE), 'html' => substr($response, $size), 'location' => trim($m[1] ?? '')];
};
$id = $newId($response = $upload(null, 'Inhalt der ersten Datei'));
tCheck('Upload: gespeichert', $id > 0 && $one("SELECT `hash` FROM `cube_content` WHERE `postId` = $id AND `fieldId` = $file") === hash('sha256', 'Inhalt der ersten Datei'), $brief($response));
$response = $upload(null, 'Inhalt der ersten Datei');
tCheck('Upload: gleiche Datei abgelehnt', $refused($response, 'datei'), $brief($response));
tCheck('Upload: andere Datei gespeichert', $saved($response = $upload(null, 'Inhalt der zweiten Datei')), $brief($response));
tCheck('Upload: gleiche Datei beim eigenen Beitrag erneut hochladen', $saved($response = $upload($id, 'Inhalt der ersten Datei')), $brief($response));

/* 5. Upload: größer, als der Server erlaubt */

$stored = $one("SELECT `content` FROM `cube_content` WHERE `postId` = $id AND `fieldId` = $file");
$response = $upload($id, str_repeat('x', 1024 * 1024 + 1));
tCheck('Zu große Datei: Meldung mit der Grenze', $response['location'] === '' && str_contains($response['html'], 'Feld datei darf maximal 1 MB groß sein.'), $brief($response));
tCheck('Zu große Datei: Maske zeigt weiterhin die bisherige', str_contains($response['html'], basename($stored)), $stored);
tCheck('Zu große Datei: nichts geändert', $one("SELECT `content` FROM `cube_content` WHERE `postId` = $id AND `fieldId` = $file") === $stored && is_file($site .'media/'. $stored), $stored);
tCheck('Zu große Datei: neuer Beitrag abgelehnt', $refused($response = $upload(null, str_repeat('y', 1024 * 1024 + 1)), 'datei'), $brief($response));

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
