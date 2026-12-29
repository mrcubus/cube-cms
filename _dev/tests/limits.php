<?php

/* Grenzwerte der Zahlenfelder: genau speichern, beim Beitrag genau prüfen, Altdaten umstellen (Migration 019) */

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';

$pdo->exec('UPDATE `cube_content_container` SET `checkout` = NULL');
$add = fn(string $type, string $name) => tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => 3, 'type' => $type, 'fieldname' => $name, 'label' => $name, 'view' => 1, 'edit' => 1, 'width' => 100, 'widthUnit' => 'percent']);
$price = $add('float', 'preis');
$number = $add('integer', 'nummer');
$structure = json_decode($one('SELECT `structure` FROM `cube_content_container` WHERE `id` = 3'), true);
array_push($structure['fieldsets']['a']['rows'][0]['blocks'][0], $price, $number);
$pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = 3')->execute([json_encode($structure)]);

$stored = fn(int $id) => $pdo->query("SELECT `valueMin`, `valueMax` FROM `cube_fields` WHERE `id` = $id")->fetch(PDO::FETCH_NUM);

/* 1. Feld-Formular: gespeicherter Wert, Formular nach dem Speichern, Lesen-Ansicht */

foreach( [
    [$price, '-1234567.89', '1234567.89'],
    [$price, '0.0000012', '16777217.5'],
    [$price, '-0.1', '0.3'],
    [$number, '16777217', '123456789'],
    [$number, '1', '9999999999999']
] as [$id, $min, $max] )
{
    $path = "fields/?action=edit&id=$id";
    $values = $form($request($path)['html'], 'field');
    $values['field'] = ['valueMin' => $min, 'valueMax' => $max] + $values['field'];
    $response = $request($path, $values);
    tCheck("Grenzen $min bis $max: genau gespeichert", $response['code'] === 302 && $stored($id) == [(float)$min, (float)$max], [$response['code'], $stored($id)]);

    // Ein zweites Speichern ohne Änderung darf nichts verschieben
    $values = $form($request($path)['html'], 'field');
    tCheck("Grenzen $min bis $max: genau im Formular", (float)$values['field']['valueMin'] === (float)$min && (float)$values['field']['valueMax'] === (float)$max, [$values['field']['valueMin'], $values['field']['valueMax']]);
    $response = $request($path, $values);
    tCheck("Grenzen $min bis $max: nach erneutem Speichern gleich", $response['code'] === 302 && $stored($id) == [(float)$min, (float)$max], [$response['code'], $stored($id)]);
}
$response = $request("fields/?id=$number");
tCheck('Lesen-Ansicht zeigt die ganze Zahl', $shows($response, '<p>9999999999999</p>'), $brief($response));

/* 2. Beitrag: Der Grenzwert selbst ist erlaubt, der nächste Wert nicht */

$pdo->exec("UPDATE `cube_fields` SET `valueMin` = 0.1, `valueMax` = 1234567.89 WHERE `id` = $price");
$pdo->exec("UPDATE `cube_fields` SET `valueMin` = 16777217, `valueMax` = 123456789 WHERE `id` = $number");
$value = fn(int $id) => $one("SELECT `content` FROM `cube_content` WHERE `postId` = $page AND `fieldId` = $id");

foreach( [
    [$price, '0.1', '0.09', $number, '20000000'],
    [$price, '1234567.89', '1234567.9', $number, '20000000'],
    [$number, '16777217', '16777216', $price, '5'],
    [$number, '123456789', '123456790', $price, '5']
] as [$id, $good, $bad, $otherId, $otherValue] )
{
    $response = $api('PUT', "?id=$page", ['data' => [$title => 'Startseite', $id => $good, $otherId => $otherValue]]);
    tCheck("Beitrag: $good ist erlaubt", $response['code'] === 200 && $value($id) === $good, [$brief($response), $value($id)]);
    $response = $api('PUT', "?id=$page", ['data' => [$title => 'Startseite', $id => $bad, $otherId => $otherValue]]);
    tCheck("Beitrag: $bad wird abgelehnt", $response['code'] >= 400 && $value($id) === $good, [$brief($response), $value($id)]);
}

/* 3. Altdaten: vorher FLOAT */

$types = fn() => array_column($pdo->query("SHOW COLUMNS FROM `cube_fields` WHERE `Field` IN ('valueMin', 'valueMax')")->fetchAll(), 'Type', 'Field');
tCheck('Neuinstallation: Spalten sind DOUBLE', $types() === ['valueMin' => 'double', 'valueMax' => 'double'], $types());

$pdo->exec('ALTER TABLE `cube_fields` MODIFY `valueMin` float DEFAULT NULL, MODIFY `valueMax` float DEFAULT NULL');
$old = [];
foreach( [
    ['-1.5', '9.5'], ['0', '0.1'], ['-99.99', '99999.99'], [null, '1234567'], ['16777215', null], ['0.0000012', '1000000000'], ['-12345678', '0.3'], ['-123456789', '16777217.5']
] as $i => [$min, $max] ) {
    $old[$add('float', "alt$i")] = [$min, $max];
}
foreach( $old as $id => $limits ) {
    $pdo->prepare('UPDATE `cube_fields` SET `valueMin` = ?, `valueMax` = ? WHERE `id` = ?')->execute([...$limits, $id]);
}
$empty = fn() => $pdo->query('SELECT SUM(`valueMin` IS NULL), SUM(`valueMax` IS NULL) FROM `cube_fields`')->fetch(PDO::FETCH_NUM);
$before = $empty();

// Zweimal: Nach einem Abbruch läuft eine Migration noch einmal
$sql = str_replace('{PREFIX}', 'cube_', preg_replace('/^\s*--.*$/m', '', file_get_contents($site .'admin/migrations/019_field_limits_double.sql')));
foreach( [1, 2] as $run ) {
    foreach( array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql))) as $statement ) {
        $pdo->exec($statement);
    }
}
tCheck('Migration: Spalten sind DOUBLE', $types() === ['valueMin' => 'double', 'valueMax' => 'double'], $types());
foreach( $old as $id => $limits ) {
    $expected = array_map(fn(?string $limit) => is_null($limit) ? null : (float)$limit, $limits);
    $actual = array_map(fn(mixed $limit) => is_null($limit) ? null : (float)$limit, $stored($id));
    // Mehr als sieben Stellen hatte FLOAT bei diesen Größen nicht
    $expected = str_replace(['x-123456789', 'x16777217.5'], ['x-123456800', 'x16777220'], array_map(fn(?float $limit) => 'x'. $limit, $expected));
    tCheck('Migration: '. json_encode($limits) .' zurückgeholt', array_map(fn(?float $limit) => 'x'. $limit, $actual) === $expected, $actual);
}
tCheck('Migration: leere Grenzen bleiben leer', $empty() === $before, $empty());

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();