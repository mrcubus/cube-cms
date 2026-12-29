<?php

/* Koordinaten: genau speichern, Änderungen erkennen, Altdaten umstellen (Migration 018) */

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';

$pdo->exec('UPDATE `cube_content_container` SET `checkout` = NULL');
$place = tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => 3, 'type' => 'coordinates', 'fieldname' => 'ort', 'label' => 'Ort', 'view' => 1, 'edit' => 1]);
$structure = json_decode($one('SELECT `structure` FROM `cube_content_container` WHERE `id` = 3'), true);
$structure['fieldsets']['a']['rows'][0]['blocks'][0][] = $place;
$pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = 3')->execute([json_encode($structure)]);

/* 1. Formular und API */

$stored = fn() => $pdo->query("SELECT `lat`, `lng` FROM `cube_content` WHERE `postId` = $page AND `fieldId` = $place")->fetch(PDO::FETCH_NUM) ?: [];
$path = "content/?action=edit&id=$page";
$save = function(string $lat, string $lng) use ( $request, $form, $path, $page, $place ): array {
    $values = $form($request($path)['html'], 'submitForm');
    $values['content'][$page][$place] = ['lat' => $lat, 'lng' => $lng, 'zoom' => ''];
    return $request($path, $values);
};
$inForm = fn() => array_slice(array_values($form($request($path)['html'], 'submitForm')['content'][$page][$place] ?? []), 0, 2);

foreach( [['48.137154', '11.576124'], ['-33.8567844', '151.2152967'], ['48,137154', '-122,419416'], ['0', '-0.0000012'], ['90', '180']] as [$lat, $lng] )
{
    $response = $save($lat, $lng);
    $expected = [(float)str_replace(',', '.', $lat), (float)str_replace(',', '.', $lng)];
    tCheck("Formular $lat / $lng: genau gespeichert", $response['code'] === 302 && $stored() == $expected, [$response['code'], $stored()]);
    tCheck("Formular $lat / $lng: genau in der Maske", array_map('floatval', $inForm()) === $expected, $inForm());
}

$save('48.137154', '11.576124');
$response = $request("content/?id=$page");
tCheck('Lesen-Ansicht zeigt alle Stellen', $shows($response, '48,137154°') && $shows($response, '11,576124°'), $brief($response));

$read = fn() => json_decode($request("api/v2/post.php?id=$page")['html'], true)['content'][$place] ?? [];
tCheck('API liefert alle Stellen', [$read()['lat'] ?? null, $read()['lng'] ?? null] === [48.137154, 11.576124], $read());
$response = $api('PUT', "?id=$page", ['data' => [$title => 'Nur der Titel', $place => ['lat' => '48.137155', 'lng' => '11.576124']]]);
tCheck('API speichert alle Stellen', $response['code'] === 200 && $stored() == [48.137155, 11.576124], [$brief($response), $stored()]);
$response = $api('PUT', "?id=$page", ['data' => [$field[3]['text'] => 'Nur der Text']]);
tCheck('API ohne Koordinaten: bleiben genau erhalten', $response['code'] === 200 && $stored() == [48.137155, 11.576124], [$brief($response), $stored()]);

/* 2. Kleine Verschiebungen gelten in Arbeitskopie und Versionen als Änderung */

define('C_BACKEND_PATH', $site .'admin/');
include C_BACKEND_PATH .'function/function.cbPostChanges.php';
$compare = fn(mixed $lat, mixed $lng) => cbPostChangesValue(['type' => 'coordinates', 'showMap' => null], ['lat' => $lat, 'lng' => $lng]);
tCheck('Vergleich: ein Meter ist eine Änderung', $compare('48.137154', '11.576124') !== $compare('48.137164', '11.576124'));
tCheck('Vergleich: zehn Meter bei großer Länge sind eine Änderung', $compare('1', '151.2152') !== $compare('1', '151.2153'));
tCheck('Vergleich: Text und Zahl sind gleich', $compare('48.137154', '-122.4194160') === $compare(48.137154, -122.419416));

/* 3. Altdaten: vorher FLOAT, die Anzeige kannte nur sechs Stellen */

$sql = str_replace('{PREFIX}', 'cube_', preg_replace('/^\s*--.*$/m', '', file_get_contents($site .'admin/migrations/018_content_coordinates_double.sql')));
$types = fn() => array_column($pdo->query("SHOW COLUMNS FROM `cube_content` WHERE `Field` IN ('lat', 'lng')")->fetchAll(), 'Type', 'Field');
tCheck('Neuinstallation: Spalten sind DOUBLE', $types() === ['lat' => 'double', 'lng' => 'double'], $types());

$pdo->exec('ALTER TABLE `cube_content` MODIFY `lat` float DEFAULT NULL, MODIFY `lng` float DEFAULT NULL');
$pdo->exec("UPDATE `cube_content` SET `lat` = 48.137154, `lng` = -122.419416 WHERE `postId` = $page AND `fieldId` = $place");
$empty = (int)$one('SELECT COUNT(*) FROM `cube_content` WHERE `lat` IS NULL AND `lng` IS NULL');
$round = tInsert($pdo, 'content', ['clientId' => $clientId, 'containerId' => 1, 'postId' => $article, 'fieldId' => $place, 'fieldname' => 'ort', 'type' => 'coordinates', 'lat' => 48.1372, 'lng' => 0]);

// Zweimal: Nach einem Abbruch läuft eine Migration noch einmal
foreach( [1, 2] as $run ) {
    foreach( array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql))) as $statement ) {
        $pdo->exec($statement);
    }
}
tCheck('Migration: Spalten sind DOUBLE', $types() === ['lat' => 'double', 'lng' => 'double'], $types());
tCheck('Migration: auf einen Meter genau zurückgeholt', $stored() == [48.13715, -122.41942], $stored());
tCheck('Migration: glatte Werte bleiben glatt', $pdo->query("SELECT `lat`, `lng` FROM `cube_content` WHERE `id` = $round")->fetch(PDO::FETCH_NUM) == [48.1372, 0]);
tCheck('Migration: leere Felder bleiben leer', (int)$one('SELECT COUNT(*) FROM `cube_content` WHERE `lat` IS NULL AND `lng` IS NULL') === $empty);

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();