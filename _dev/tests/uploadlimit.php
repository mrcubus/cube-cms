<?php

/* Formulare, die größer sind, als der Server erlaubt: Meldung statt leerer Maske, nichts gespeichert */

// Die Prüfung im Browser vor dem Absenden (custom.js) braucht einen echten Browser und wird hier nicht geprüft, nur die
// Angaben, die sie im Formular vorfindet.

include __DIR__ .'/lib.php';
$siteOptions = ['-d', 'upload_max_filesize=1M', '-d', 'post_max_size=2M', '-d', 'max_input_vars=200', '-d', 'display_startup_errors=0'];  # Die Meldung von PHP stünde sonst vor der Seite
include __DIR__ .'/site_setup.php';

use Cube\Http\UploadLimit;

$pdo->exec('UPDATE `cube_content_container` SET `checkout` = NULL');
$file = tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => 3, 'type' => 'thumbnail', 'fieldname' => 'bild', 'label' => 'Bild', 'targetField' => $field[3]['text'], 'width' => 10, 'height' => 10, 'filetype' => 'jpg']);

$lost = 'Die Eingaben sind nicht vollständig angekommen, es wurde nichts gespeichert. Das Formular darf mit allen Dateien höchstens 2 MB groß sein.';
$tables = fn() => [$snapshot(), $pdo->query('SELECT * FROM `cube_fields`')->fetchAll()];
$large = ['x' => str_repeat('x', 2 * 1024 * 1024)];
$many = ['x' => array_fill(0, 200, '1')];

/* 1. Masken */

foreach( [
    'Beitrag bearbeiten' => "content/?action=edit&id=$page", 'Beitrag anlegen' => 'content/?action=new&container=3',
    'Feld bearbeiten' => "fields/?action=edit&id=$file&container=3", 'Feld anlegen' => 'fields/?action=new&container=3&type=text',
] as $name => $path )
{
    $response = $request($path);
    $post = $form($response['html'], 'submitForm');
    tCheck("$name: Maske öffnet ohne Meldung", $post !== null && !$shows($response, $lost), $brief($response));

    preg_match('~<form [^>]*id="formSubmit"[^>]*>~', $response['html'], $m);
    preg_match_all('~data-upload-(\w+)="([^"]*)"~', $m[0] ?? '', $m);
    $data = array_combine($m[1], array_map(fn($value) => html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $m[2]));
    $text = json_decode($data['text'] ?? '', true);
    tCheck("$name: Angaben für den Browser", ( $data['file'] ?? '' ) === '1048576' && ( $data['total'] ?? '' ) === '2097152'
        && $text === ['file' => 'Die Datei „{name}“ ist zu groß. Eine Datei darf höchstens 1 MB groß sein.', 'total' => 'Die ausgewählten Dateien sind zusammen zu groß. Das Formular darf mit allen Dateien höchstens 2 MB groß sein.'], $data);

    foreach( ['zu groß' => $large, 'zu viele Felder' => $many] as $case => $extra ) {
        $before = $tables();
        $response = $request($path, $extra + (array)$post);
        tCheck("$name, $case: Meldung", $response['code'] === 200 && $shows($response, $lost), $brief($response));
        tCheck("$name, $case: nichts geändert", $tables() === $before);
        tCheck("$name, $case: Maske lässt sich erneut abschicken", ( $form($response['html'], 'submitForm')['hash'] ?? null ) === ( $post['hash'] ?? '' ));
    }
}

$response = $request("content/?action=edit&id=$page", $form($request("content/?action=edit&id=$page")['html'], 'submitForm'));
tCheck('Kleines Formular wird gespeichert', $response['code'] === 302, $brief($response));

/* 2. Größen als Text */

require T_ROOT .'admin/src/autoload.php';
$lang = ['decPoint' => ',', 'thousandsSep' => '.', 'byte' => 'Byte', 'kb' => 'KB', 'mb' => 'MB'];
foreach( [40 * 1024 ** 2 => '40 MB', 2 * 1024 ** 3 => '2.048 MB', 1536 * 1024 => '1.536 KB', 1024 => '1 KB', 1500 => '1.500 Byte'] as $bytes => $text ) {
    tCheck("Größe $bytes", UploadLimit::text($bytes, $lang) === $text, UploadLimit::text($bytes, $lang));
}
foreach( [['40M', '40M', 40 * 1024 ** 2, 40 * 1024 ** 2], ['2g', '512k', 512 * 1024, 512 * 1024], ['100', '0', 100, 0], ['0', '3M', 3 * 1024 ** 2, 3 * 1024 ** 2], ['0', '0', 0, 0]] as [$perFile, $total, $expectedFile, $expectedTotal] )
{
    $code = 'require '. var_export(T_ROOT .'admin/src/autoload.php', true) .'; echo Cube\Http\UploadLimit::file(), " ", Cube\Http\UploadLimit::total();';
    $output = shell_exec(escapeshellarg(PHP_BINARY) ." -d upload_max_filesize=$perFile -d post_max_size=$total -r ". ( DIRECTORY_SEPARATOR === '\\' ? '"'. str_replace('"', '\\"', $code) .'"' : escapeshellarg($code) ));
    tCheck("php.ini: Datei $perFile, Formular $total", $output === "$expectedFile $expectedTotal", $output);
}

$log = tLog('/POST Content-Length of|Input variables exceeded/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();