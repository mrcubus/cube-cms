<?php

/* Gemeinsames der Tests für die Website-Ausgabe: website.php (Seitenaufruf) und websitelists.php (Listen) */

include __DIR__ .'/lib.php';

$site = tFrontend();
$pdo = tDatabase();

tInsert($pdo, 'system', ['name' => 'schemaVersion', 'value' => '999']);
foreach( [1 => 'Test', 2 => 'Fremd'] as $id => $name ) {
    tInsert($pdo, 'client', ['id' => $id, 'name' => $name]);
}

// Code-Template mit Datei anlegen; $code = null: Datei fehlt
$template = function(int $id, string $filename, ?string $code, array $values = []) use ( $pdo, $site ): void
{
    $values += ['clientId' => 1, 'containerId' => 1, 'type' => 'code', 'random' => 'r', 'available' => '[1,3]'];
    tInsert($pdo, 'template', ['id' => $id, 'filename' => $filename] + $values);

    if( $code !== null ) {
        @mkdir($site ."templates/{$values['clientId']}", 0777, true);
        file_put_contents($site ."templates/{$values['clientId']}/{$id}_r.cube", $code);
    }
};

// Beitrag mit Feldern anlegen; title und url stehen in beiden Tabellen. $types: [Feldname => Feldtyp], sonst Text
$post = function(int $id, string $title, array $values = [], array $fields = [], array $types = []) use ( $pdo ): void
{
    $values += ['clientId' => 1, 'containerId' => 1, 'title' => $title, 'url' => "seite-$id", 'workflow' => 'active', 'online' => '2020-01-01'];
    tInsert($pdo, 'posts', ['id' => $id] + $values);

    foreach( ['title' => $values['title'], 'url' => $values['url']] + $fields as $fieldname => $content ) {
        tInsert($pdo, 'content', ['clientId' => $values['clientId'], 'containerId' => $values['containerId'], 'postId' => $id, 'fieldname' => $fieldname, 'type' => $types[$fieldname] ?? 'text', 'content' => $content]);
    }
};
