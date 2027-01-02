<?php

/* Versionsverlauf: sichern, ansehen, wiederherstellen, auch nach Änderungen an Feldern und Struktur */

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';

/* Hilfen */

$versionMode = fn(int $containerId, string $mode, string $default = 'keep', int $max = 10) => $pdo->exec("UPDATE `cube_content_container` SET `versionControl` = '$mode', `versionControlDefault` = '$default', `maxVersions` = '$max' WHERE `id` = $containerId");
$versions = fn(int $id) => array_map('intval', $pdo->query("SELECT `version` FROM `cube_post_version` WHERE `postId` = $id ORDER BY `version`")->fetchAll(PDO::FETCH_COLUMN));
$count = fn(int $id) => (int)$one("SELECT COUNT(*) FROM `cube_post_version` WHERE `postId` = $id");
$last = fn(int $id) => json_decode((string)$one("SELECT `data` FROM `cube_post_version` WHERE `postId` = $id ORDER BY `version` DESC LIMIT 1"), true);
$open = fn(int $id, string $extra = '') => $form($request("content/?action=edit&id=$id$extra")['html'], 'submitForm') ?? [];
$save = function(int $id, array $changes = [], array $extra = []) use ( $open, $set, $request ): array {
    $values = $open($id);
    foreach( $changes as $fieldId => $value ) {
        $set($values['content'][$id], $fieldId, $value);
    }
    return $request("content/?action=edit&id=$id", $extra + $values);
};
$titleOf = fn(int $id) => $one("SELECT `title` FROM `cube_posts` WHERE `id` = $id");
$put = fn(int $id, array $data) => $api('PUT', "?id=$id", ['data' => $data]);
$text = $field[1]['text'];
$paragraphs = fn() => array_map('intval', $pdo->query("SELECT `targetId` FROM `cube_relation` WHERE `postId` = $article AND `fieldname` = 'absatz' ORDER BY `order`")->fetchAll(PDO::FETCH_COLUMN));

/* 1. Sichern */

$response = $save($article, [$title => 'Titel A']);
tCheck('Versionen ausgeschaltet: nichts gesichert', $response['code'] === 302 && $titleOf($article) === 'Titel A' && $count($article) === 0, $brief($response));

$versionMode(1, 'forced');
$pdo->exec("UPDATE `cube_posts` SET `changed` = '2026-01-02 08:00:00', `changedBy` = $ugcId");
$response = $save($article, [$title => 'Titel B']);
$version = $last($article);
tCheck('Gesichert wird der bisherige Stand', $response['code'] === 302 && $versions($article) === [1] && $version['title'] === 'Titel A' && $version['fields'][$title]['content'] === 'Titel A', $brief($response));
tCheck('Version mit Feldname, Bezeichnung und Typ', array_intersect_key($version['fields'][$title], ['fieldname' => 1, 'label' => 1, 'type' => 1]) === ['fieldname' => 'title', 'label' => 'Title', 'type' => 'text'], $version['fields'][$title]);
tCheck('Version mit Absätzen und Verknüpfung', array_column($version['fields'][$field[1]['absatz']]['posts'], 'title') === ['Absatz eins', 'Absatz zwei'] && $version['fields'][$field[1]['verweis']]['targets'] === [['id' => $page, 'containerId' => 3, 'title' => 'Seite']], $version['fields']);
tCheck('Version mit lesbarem Wert der Auswahl', $version['fields'][$field[1]['template']]['text'] === 'Artikel', $version['fields'][$field[1]['template']]);
$row = $pdo->query("SELECT `changed`, `changedBy` FROM `cube_post_version` WHERE `postId` = $article")->fetch();
tCheck('Version mit Zeitpunkt und Person der Änderung', $row == ['changed' => '2026-01-02 08:00:00', 'changedBy' => $ugcId], $row);

$response = $save($article);
tCheck('Speichern ohne Änderung erzeugt keine Version', $response['code'] === 302 && $count($article) === 1, $brief($response));

// Ein einzeln geänderter Absatz fehlt nicht: Er steckt im nächsten gesicherten Stand
[$first, $second] = $paragraphs();
$put($first, [$field[2]['text'] => 'Absatz einzeln']);
tCheck('Absatz einzeln geändert: Container des Absatzes entscheidet', $count($first) === 0 && $count($article) === 1);
$save($article, [$title => 'Titel C']);
tCheck('Einzeln geänderter Absatz ist im nächsten Stand enthalten', $last($article)['fields'][$field[1]['absatz']]['posts'][0]['fields'][$field[2]['text']]['content'] === 'Absatz einzeln');

$response = $put($article, [$title => 'Titel D']);
tCheck('API sichert den bisherigen Stand', $response['code'] === 200 && $count($article) === 3 && $last($article)['title'] === 'Titel C', $brief($response));

$failing('Version nicht speicherbar', 'post_version', 'INSERT', fn() => $save($article, [$title => 'Darf nicht gespeichert werden']), 200, 'Es wurde nichts geändert');
$failing('Fehler beim Speichern', 'content', 'UPDATE', fn() => $save($article, [$title => 'Darf nicht gespeichert werden']), 200, 'Es wurde nichts geändert');
$failing('API: Version nicht speicherbar', 'post_version', 'INSERT', fn() => $put($article, [$title => 'Darf nicht gespeichert werden']), 500, '');

$pdo->exec("UPDATE `cube_content_container` SET `maxVersions` = '10' WHERE `id` = 1");
for( $i = 1; $i <= 9; $i++ ) {
    $put($article, [$title => "Titel $i"]);
}
tCheck('Älteste Versionen fallen heraus, Nummern laufen weiter', $versions($article) === range(3, 12), $versions($article));

// Optional: Häkchen im Formular, sonst Standard des Containers
$versionMode(1, 'optional', 'keep');
$pdo->exec("DELETE FROM `cube_post_version`");
$response = $request("content/?action=edit&id=$article");
tCheck('Optional: Häkchen steht in einem eigenen, zunächst verdeckten Tab', preg_match('/data-tab="([^"]+)"[^>]*><span>Versionierung</', $response['html'], $m) && preg_match('/_tab-'. $m[1] .' x">\s*<div class="card-field card-field-inline">\s*<div class="card-label"><label for="_newVersion">/', $response['html']) && !isset($form($response['html'], 'submitForm')['newVersion']), $brief($response));
$save($article, [$title => 'Ohne Häkchen']);
$put($article, [$title => 'API ohne Standard']);
tCheck('Optional: ohne Häkchen keine Version', $count($article) === 0);
$save($article, [$title => 'Mit Häkchen'], ['newVersion' => 1]);
tCheck('Optional: mit Häkchen gesichert', $count($article) === 1);
$versionMode(1, 'optional', 'new');
tCheck('Optional: Häkchen ist nach Standard gesetzt', isset(($form($request("content/?action=edit&id=$article")['html'], 'submitForm') ?? [])['newVersion']));
$put($article, [$title => 'API mit Standard']);
tCheck('Optional: API folgt dem Standard des Containers', $count($article) === 2);
$versionMode(1, 'forced');
tCheck('Immer sichern: kein zusätzlicher Tab', !$shows($request("content/?action=edit&id=$article"), '_newVersion'));

// Einchecken und Freigabe
$versionMode(3, 'forced');
$edit = function(string $newTitle) use ( $action, $save, $page, $field ): void {
    $action($page, 'checkout');
    $save($page, [$field[3]['title'] => $newTitle]);
};
$edit('Seite 2');
tCheck('Arbeitskopie speichern erzeugt keine Version', $count($page) === 0);
$action($page, 'checkin');
tCheck('Einreichen erzeugt keine Version', $count($page) === 0);
$failing('Freigabe: Version nicht speicherbar', 'post_version', 'INSERT', fn() => $action($page, 'approve'), 200, 'deshalb wurde auch die Freigabe nicht gespeichert');
$action($page, 'approve');
tCheck('Freigeben sichert den bisherigen Stand', $titleOf($page) === 'Seite 2' && $count($page) === 1 && $last($page)['title'] === 'Seite');
$pdo->exec("UPDATE `cube_workflow` SET `checkin` = 1 WHERE `id` = $workflow");
$edit('Seite 3');
$action($page, 'checkin');
tCheck('Einchecken sichert den bisherigen Stand', $titleOf($page) === 'Seite 3' && $count($page) === 2 && $last($page)['title'] === 'Seite 2');

// Nur der Status wird freigegeben
$pdo->exec("UPDATE `cube_workflow` SET `draftActive` = 2 WHERE `id` = $workflow");
tInsert($pdo, 'workflow_approval', ['workflowId' => $workflow, 'transition' => 'draftActive', 'processId' => $process]);
$save($article, [$field[1]['workflow'] => 'draft']);
$save($article, [$field[1]['workflow'] => 'active']);
$before = $count($article);
$response = $action($article, 'approve');
tCheck('Freigabe des Status sichert den bisherigen Stand', $response['code'] === 302 && $one("SELECT `workflow` FROM `cube_posts` WHERE `id` = $article") === 'active' && $count($article) === $before + 1 && $last($article)['workflow'] === 'draft', $brief($response));

/* 2. Ansehen */

$versionMode(1, 'forced');
$versionMode(3, 'disabled');
$pdo->exec("DELETE FROM `cube_post_version`");
$plain = fn(array $response, string $id = 'version') => preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_match('/<div class="approval-box" id="'. $id .'">(.*?)<\/div>\s*(<div class="page-body">|<\/div>)/s', $response['html'], $m) ? $m[1] : ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
$show = fn(int $id, int $version) => $request("content/?action=version&id=$id&version=$version");

foreach( ['id', 'action=edit&id', 'action=relation&id'] as $query ) {
    $response = $request("content/?$query=$article");
    tCheck("Ansehen: kein Reiter ohne Versionen ($query)", $response['code'] === 200 && !$shows($response, 'action=versions'), $brief($response));
}
tCheck('Ansehen: ohne Versionen zurück zum Beitrag', $request("content/?action=versions&id=$article")['code'] === 302);

// Container bekommt weitere Felder: Text (wird umbenannt), Auswahl, Datei, Zahl (wird gelöscht), verstecktes Feld
$addField = function(string $fieldname, string $type, array $settings = [], int $containerId = 1) use ( $pdo, $clientId, &$field ): int
{
    $field[$containerId][$fieldname] = tInsert($pdo, 'fields', $settings + ['clientId' => $clientId, 'containerId' => $containerId, 'type' => $type, 'fieldname' => $fieldname, 'label' => ucfirst($fieldname), 'view' => 1, 'edit' => 1]);
    $structure = json_decode($pdo->query("SELECT `structure` FROM `cube_content_container` WHERE `id` = $containerId")->fetchColumn(), true);
    $structure['fieldsets']['a']['rows'][0]['blocks'][0][] = $field[$containerId][$fieldname];
    $pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = ?')->execute([json_encode($structure), $containerId]);
    return $field[$containerId][$fieldname];
};
// Wie das Löschen im Backend (FieldService::delete): Inhalte, Feld und Platz in der Struktur
$dropField = function(string $fieldname, int $containerId = 1) use ( $pdo, &$field ): void
{
    $id = $field[$containerId][$fieldname];
    $pdo->exec("DELETE FROM `cube_content` WHERE `fieldId` = $id");
    $pdo->exec("DELETE FROM `cube_fields` WHERE `id` = $id");
    $structure = json_decode($pdo->query("SELECT `structure` FROM `cube_content_container` WHERE `id` = $containerId")->fetchColumn(), true);
    $structure['fieldsets']['a']['rows'][0]['blocks'][0] = array_values(array_diff($structure['fieldsets']['a']['rows'][0]['blocks'][0], [$id]));
    $pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = ?')->execute([json_encode($structure), $containerId]);
};
$addField('notiz', 'text');
$addField('farbe', 'select', ['mode' => 'select', 'selectItems' => "r = Rot\nb = Blau", 'emptyOption' => 1]);
$addField('menge', 'text');
$addField('ort', 'coordinates', ['showMap' => null]);
$addField('fein', 'text', ['rte' => 1]);
$addField('intern', 'text', ['view' => null]);
$addField('zusatz', 'text', [], 2);
[$first, $second] = $paragraphs();
$response = $save($article, [$title => 'Alt', $text => 'Alter Text', $field[1]['notiz'] => 'Alte Notiz', $field[1]['farbe'] => 'r', $field[1]['menge'] => 'Zwölf', $field[1]['fein'] => '<p>Sehr <strong>fein</strong></p>', $field[1]['intern'] => 'Geheim']);
tCheck('Ansehen: Ausgangsstand gespeichert', $response['code'] === 302 && $titleOf($article) === 'Alt', $brief($response));
$put($first, [$field[2]['text'] => 'Absatz alt', $field[2]['zusatz'] => 'Zusatz alt']);
$pdo->exec("UPDATE `cube_content` SET `lat` = 52.52, `lng` = 13.405, `zoom` = 9 WHERE `postId` = $article AND `fieldId` = {$field[1]['ort']}");
$pdo->exec("DELETE FROM `cube_post_version`");
$response = $save($article, [$title => 'Neu', $text => 'Neuer Text', $field[1]['notiz'] => 'Neue Notiz', $field[1]['farbe'] => 'b', $field[1]['menge'] => 'Dreizehn', $field[1]['fein'] => '<p>Grob</p>', $field[1]['intern'] => 'Neu geheim']);
$old = $versions($article)[0] ?? 0;

$versionMode(1, 'disabled');
tCheck('Ansehen: Reiter bleibt nach dem Ausschalten der Versionierung', $shows($request("content/?id=$article"), 'action=versions'));
$versionMode(1, 'forced');
$response = $request("content/?action=versions&id=$article");
tCheck('Ansehen: Liste mit Person und Titel', $shows($response, "action=version&id=$article&version=$old") && $shows($response, 'Admin Test') && $shows($response, 'Alt'), $brief($response));
$response = $show($article, $old);
$box = $plain($response);
tCheck('Ansehen: Unterschiede', $response['code'] === 200 && str_contains($box, 'Unterschiede: Titel · Text · Notiz · Farbe · Menge · Fein') && $shows($response, 'In dieser Version') && $shows($response, 'Rot') && $shows($response, 'Blau'), $box);
tCheck('Ansehen: verstecktes Feld bleibt verborgen', !$shows($response, 'eheim'));
tCheck('Ansehen: unbekannte Version führt zur Liste', $show($article, 9999)['code'] === 302 && $show($page, $old)['code'] === 302);

// Felder ändern: umbenennen, löschen, gleichnamig neu anlegen, neu anlegen
$pdo->exec("UPDATE `cube_fields` SET `fieldname` = 'bemerkung', `label` = 'Bemerkung' WHERE `id` = {$field[1]['notiz']}");
$pdo->exec("UPDATE `cube_content` SET `fieldname` = 'bemerkung' WHERE `fieldId` = {$field[1]['notiz']}");
$dropField('menge');
$dropField('fein');
$dropField('zusatz', 2);
$oldAmount = $field[1]['menge'];
$addField('menge', 'text');
$addField('spaeter', 'text');
$pdo->exec("UPDATE `cube_fields` SET `selectItems` = 'b = Blau' WHERE `id` = {$field[1]['farbe']}");
$response = $show($article, $old);
$box = $plain($response);
tCheck('Feld umbenannt: heutige Bezeichnung', str_contains($box, '· Bemerkung ·') && !str_contains($box, 'Notiz'), $box);
tCheck('Feld gelöscht: Wert bleibt lesbar', str_contains($box, 'Nicht mehr vorhandene Felder:') && str_contains($box, 'Menge: Zwölf') && str_contains($box, 'Fein: Sehr fein'), $box);
tCheck('Feld im Absatz gelöscht: Wert bleibt lesbar', str_contains($box, 'Absatz › Absatz eins › Zusatz: Zusatz alt'), $box);
tCheck('Gleichnamiges und neues Feld gelten nicht als Unterschied', preg_match('/Unterschiede: ([^:]*)/', $box, $m) && !str_contains(strtok($m[1], '.'), 'Spaeter') && !preg_match('/Farbe · Menge/', $m[1]), $box);

// Wer den Container nicht verwalten darf, sieht gelöschte Felder nicht
$reader = ['clientId' => $clientId, 'ugcId' => $ugcId, 'userId' => $userId, 'type' => 'user'];
if( !defined('C_TABLEPREFIX') ) { define('C_TABLEPREFIX', 'cube_'); define('C_BACKEND_PATH', $site .'admin/'); }
include_once $site .'admin/src/autoload.php';
include_once $site .'admin/function/function.cbPostVersion.php';
include_once $site .'admin/function/function.cbPostVersionView.php';
include $site .'admin/lang/de-DE/language.php';
$entry = cbPostVersionRead($pdo, $reader, $article, $old);
tCheck('Gelöschte Felder nur für Verwalter des Containers', array_column(cbPostVersionLost($lang, $pdo, $reader, $entry['post'], null, false), 'reason') === array_filter(array_column(cbPostVersionLost($lang, $pdo, $reader, $entry['post'], null, false), 'reason'), fn($reason) => $reason !== 'field') && in_array('field', array_column(cbPostVersionLost($lang, $pdo, $reader, $entry['post'], null, true), 'reason')));
tCheck('Andere Mandanten sehen nichts', cbPostVersionRead($pdo, ['clientId' => $clientId + 1] + $reader, $article, $old) === null);

/* 3. Wiederherstellen */

$restore = fn(int $id, int $version) => $request("content/?action=edit&id=$id&version=$version");
$value = fn(int $id, int $fieldId) => $one("SELECT `content` FROM `cube_content` WHERE `postId` = $id AND `fieldId` = $fieldId");
$put($article, [$field[1]['menge'] => 'Heutige Menge', $field[1]['spaeter'] => 'Erst später', $field[1]['ort'] => ['lat' => '1.5', 'lng' => '2.5', 'zoom' => '5']]);
$pdo->exec("UPDATE `cube_posts` SET `online` = '2026-06-01 12:00:00' WHERE `id` = $article");
$pdo->exec("UPDATE `cube_content` SET `content` = '2026-06-01 12:00:00' WHERE `postId` = $article AND `fieldId` = {$field[1]['onlinedate']}");

// Zweiten Absatz entfernen (wird dabei gelöscht), Reihenfolge und Verknüpfung ändern
$values = $open($article);
unset($values['content'][$article][$field[1]['absatz']][$second]);
$response = $request("content/?action=edit&id=$article", $values);
tCheck('Vorbereitung: Absatz entfernt', $response['code'] === 302 && $paragraphs() === [$first] && !$one("SELECT 1 FROM `cube_posts` WHERE `id` = $second"), $brief($response));

tCheck('Schaltfläche Wiederherstellen', $shows($show($article, $old), "action=edit&id=$article&version=$old"));
$before = $snapshot();
$response = $restore($article, $old);
$values = $form($response['html'], 'submitForm') ?? [];
$box = $plain($response, 'restore');
tCheck('Laden speichert nichts', $response['code'] === 200 && $snapshot() === $before && $shows($response, 'ist geladen, aber noch nicht gespeichert') && $shows($response, 'data-leave="1"'), $brief($response));
$loaded = $values['content'][$article] ?? [];
tCheck('Formular enthält die Werte der Version', $contains($values, $article, $title, 'Alt') && $contains($values, $article, $text, 'Alter Text') && $contains($values, $article, $field[1]['notiz'], 'Alte Notiz'), $loaded);
tCheck('Neue und gleichnamige Felder behalten den heutigen Wert', $contains($values, $article, $field[1]['menge'], 'Heutige Menge') && $contains($values, $article, $field[1]['spaeter'], 'Erst später'), $loaded);
tCheck('Status und Zeitraum bleiben, Hinweis darauf', $contains($values, $article, $field[1]['onlinedate'], '2026-06-01') && str_contains($box, 'wird nicht wiederhergestellt: Onlinedate: 01.01.2026 10:00'), $box);
tCheck('Hinweis auf entfernte Auswahl und gelöschte Felder', str_contains($box, 'Heute nicht mehr zulässige Werte: Farbe: Rot') && str_contains($box, 'Menge: Zwölf'), $box);
$response = $request("content/?action=edit&id=$article", $values);
$ids = $paragraphs();
tCheck('Wiederhergestellt', $response['code'] === 302 && $titleOf($article) === 'Alt' && $value($article, $field[1]['notiz']) === 'Alte Notiz' && $value($article, $field[1]['menge']) === 'Heutige Menge' && $one("SELECT `online` FROM `cube_posts` WHERE `id` = $article") === '2026-06-01 12:00:00', $brief($response));
tCheck('Gelöschter Absatz ist mit neuer ID wieder da', count($ids) === 2 && $ids[0] === $first && $ids[1] > $second && $titleOf($ids[1]) === 'Absatz zwei' && $value($ids[1], $field[2]['text']) === 'Text von Absatz zwei', $ids);
tCheck('Der ersetzte Stand ist selbst wieder eine Version', $last($article)['title'] === 'Neu');
tCheck('Verstecktes Feld wird mit wiederhergestellt', $value($article, $field[1]['intern']) === 'Geheim');

// Ergebnis stimmt mit der Version überein
$box = $plain($show($article, $old));
tCheck('Danach nur noch erklärbare Unterschiede', preg_match('/Unterschiede: (.*?) (Damals|Nicht mehr)/', $box, $m) && !array_diff(explode(' · ', $m[1]), ['Farbe', 'Absatz', 'Ort']), $box);

// Verknüpfter Beitrag gelöscht
$pdo->exec("DELETE FROM `cube_post_version`");
$put($article, [$title => 'Mit Seite']);
$old = $versions($article)[0];
$pdo->exec("UPDATE `cube_posts` SET `deleted` = 1 WHERE `id` = $page");
$put($article, [$title => 'Seite fehlt']);
$response = $restore($article, $old);
$box = $plain($response, 'restore');
tCheck('Verknüpfter Beitrag gelöscht: Titel steht im Hinweis', str_contains($box, 'Verknüpfte Beiträge, die es nicht mehr gibt: Verweis: Seite 3'), $box);
$response = $request("content/?action=edit&id=$article", $form($response['html'], 'submitForm') ?? []);
tCheck('Verknüpfter Beitrag gelöscht: Rest wird wiederhergestellt', $response['code'] === 302 && $titleOf($article) === 'Alt', $brief($response));
$pdo->exec("UPDATE `cube_posts` SET `deleted` = NULL WHERE `id` = $page");

// Absatzfeld zeigt nur noch Verknüpfungen an
$embed = $field[1]['absatz'];
$pdo->exec("UPDATE `cube_fields` SET `mode` = 'lookup' WHERE `id` = $embed");
$response = $restore($article, $old);
$box = $plain($response, 'restore');
tCheck('Absatzfeld umgestellt: Inhalt nur zum Lesen', $response['code'] === 200 && str_contains($box, 'Absatz: Absatz eins, Absatz zwei') && str_contains($box, 'Text: Text von Absatz zwei'), $box);
$response = $request("content/?action=edit&id=$article", $form($response['html'], 'submitForm') ?? []);
tCheck('Absatzfeld umgestellt: heutige Verknüpfungen bleiben', $response['code'] === 302 && $paragraphs() === $ids, $brief($response));
$pdo->exec("UPDATE `cube_fields` SET `mode` = 'embed' WHERE `id` = $embed");

// Regel verschärft: Meldung am Feld, nichts gespeichert
$pdo->exec("DELETE FROM `cube_post_version`");
$save($article, [$field[1]['notiz'] => '']);
$save($article, [$field[1]['notiz'] => 'Ausgefüllt']);
$pdo->exec("UPDATE `cube_fields` SET `notEmpty` = 1 WHERE `id` = {$field[1]['notiz']}");
$response = $restore($article, max($versions($article)));
tCheck('Pflichtfeld in der Version leer: Meldung im Formular', $response['code'] === 200 && preg_match('/class="page-error".*Bemerkung/s', $response['html']), $brief($response));
$before = $snapshot();
$response = $request("content/?action=edit&id=$article", $form($response['html'], 'submitForm') ?? []);
tCheck('Pflichtfeld in der Version leer: nicht gespeichert', $response['code'] === 200 && $snapshot() === $before, $brief($response));

// Adresse inzwischen vergeben
$pdo->exec("UPDATE `cube_fields` SET `notEmpty` = NULL WHERE `id` = {$field[1]['notiz']}");
$save($article, [$field[1]['url'] => 'andere-adresse']);
$create(1, 'Fremd', ['url' => 'artikel']);
$pdo->exec("UPDATE `cube_posts` SET `url` = 'artikel' WHERE `title` = 'Fremd'");
$response = $restore($article, max($versions($article)));
tCheck('Adresse inzwischen vergeben: Meldung im Formular', $response['code'] === 200 && preg_match('/class="page-error".*Url/s', $response['html']), $brief($response));

// Änderung durch andere, während die Version geladen ist
$pdo->exec("UPDATE `cube_posts` SET `url` = 'fremd' WHERE `title` = 'Fremd'");
$values = $form($restore($article, max($versions($article)))['html'], 'submitForm') ?? [];
$put($article, [$title => 'Dazwischen']);
$response = $request("content/?action=edit&id=$article", $values);
tCheck('Konfliktprüfung gilt auch beim Wiederherstellen', $response['code'] === 200 && $shows($response, 'id="conflict"') && $titleOf($article) === 'Dazwischen', $brief($response));

// Auschecken erforderlich
$versionMode(3, 'forced');
$edit('Seite 4');
$action($page, 'checkin');
$old = max($versions($page));
$response = $show($page, $old);
tCheck('Auschecken nötig: Hinweis statt Schaltfläche', $shows($response, 'müssen Sie den Beitrag zuerst auschecken') && !$shows($response, "action=edit&id=$page&version=") && $restore($page, $old)['code'] === 302);
$action($page, 'checkout');
$response = $request("content/?action=edit&id=$page", $form($restore($page, $old)['html'], 'submitForm') ?? []);
tCheck('Wiederherstellen in der Arbeitskopie: Beitrag bleibt unverändert', $response['code'] === 302 && $titleOf($page) === 'Seite 4' && str_contains((string)$one("SELECT `data` FROM `cube_post_checkout` WHERE `postId` = $page AND `status` = 'open'"), 'Seite 3'), $brief($response));
$action($page, 'checkin');
tCheck('Wiederherstellen in der Arbeitskopie: nach dem Einchecken übernommen', $titleOf($page) === 'Seite 3');

// Beitrag endgültig gelöscht: Versionen auch
$pdo->exec("DELETE FROM `cube_posts` WHERE `id` = $page");
tCheck('Mit dem Beitrag werden seine Versionen gelöscht', $count($page) === 0);

$log = tLog('/TESTFEHLER|(konnte|wurde) nicht (gespeichert|übernommen|angelegt|abgeschlossen)|Teilschritt/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', $log));
tDone();
