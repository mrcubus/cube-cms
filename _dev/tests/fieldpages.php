<?php

/* Felder, Struktur, Regel-Zuweisung und "Thumbnails neu erzeugen": HTML und Weiterleitungen, Zeichen für Zeichen mit fieldpages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\fieldpages.php neu
// schreibt fieldpages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Was gespeichert wird, prüfen fieldsave.php (Felder) und containersetup.php (alles andere).
include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';

/* Beispieldaten */

$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);
$time = ['created' => '2026-01-02 03:04:05', 'createdBy' => $ugcId];
$container = fn(string $name, array $data = []) => tInsert($pdo, 'content_container', $data + $time + ['clientId' => $clientId, 'type' => 'content', 'name' => $name, 'depth' => 1, 'itemsPerPage' => 25, 'sort' => 'title', 'visibility' => 'visible']);
$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'visible'");

$pdo->exec("UPDATE `cube_content_container` SET `icon` = 'photo.svg', `trash` = 'enabled' WHERE `id` = 1");
$pdo->exec("UPDATE `cube_content_container` SET `parentId` = 1, `depth` = 2 WHERE `id` = 2");
$hidden = $container('Ausgeblendet', ['visibility' => 'hidden']);
$trashed = $container('Gelöscht', ['deleted' => 1]);
$foreign = $container('Fremd', ['clientId' => $second]);
$media = $container('Bilder <b> & "mehr"', ['type' => 'media', 'icon' => 'gibtesnicht.svg']);
$container('Logos', ['type' => 'media', 'parentId' => $media, 'depth' => 2]);
$empty = $container('Leer');

$add = fn(int $containerId, string $type, string $fieldname, array $settings = []) => tInsert($pdo, 'fields', $settings + ['clientId' => $clientId, 'containerId' => $containerId, 'type' => $type, 'fieldname' => $fieldname, 'label' => ucfirst($fieldname), 'view' => 1, 'edit' => 1]);
[$title, $text] = [$field[1]['title'], $field[1]['text']];

// Je Feldtyp ein Feld mit allen Angaben und eines ohne
$common = ['comment' => "Kommentar <i>\nZeile 2", 'note' => 'Hinweis <b>', 'help' => '<p>Hilfe</p>', 'displayLabel' => 'col', 'readonly' => 1, 'hideEmpty' => 1, 'changed' => '2026-02-03 14:05:06', 'changedBy' => $ugcId] + $time;
$size = ['width' => 50, 'widthUnit' => 'percent', 'placeholder' => 'Platz "x"', 'prefix' => 'vor', 'suffix' => 'nach'];
$rules = ['notEmpty' => 1, 'unique' => 1];
$upload = $add(1, 'upload', 'datei', $common + $rules + ['filesizeMin' => 10, 'filesizeMinUnit' => 'kb', 'filesizeMax' => 2, 'filesizeMaxUnit' => 'mb', 'widthMin' => 100, 'widthMax' => 1000, 'heightMin' => 50, 'heightMax' => 500, 'filetypeAllowed' => 'jpg, png', 'filetypeForbidden' => 'gif, tif']);
$number = $add(1, 'integer', 'anzahl', $common + $size + $rules + ['mode' => 'percent', 'mask' => '000', 'valueMin' => 2, 'valueMax' => 9, 'regex' => '/^\d/']);
$action = ['buttonLabel' => 'Los <b>', 'url' => 'https://example.test/?a=1&b=2', 'method' => 'GET', 'headers' => ['X-Test: 1'], 'timeout' => 20, 'sourceFields' => [$title, $number], 'response' => 'multiple', 'mappings' => [
    ['key' => 'a.b', 'fieldId' => $text, 'condition' => 'equals', 'values' => ['x', 'y'], 'position' => 'after', 'separator' => "\n"],
    ['key' => 'c', 'fieldId' => $number, 'condition' => 'empty', 'values' => [], 'position' => 'replace', 'separator' => ''],
    ['key' => 'd', 'fieldId' => 999999, 'condition' => 'always', 'values' => [], 'position' => 'replace', 'separator' => ''],
]];
$fields = [
    'action'      => $common + ['action' => json_encode($action)],
    'checkbox'    => $common + ['default' => 1],
    'coordinates' => $common + $rules + ['showMap' => 1, 'width' => 80, 'widthUnit' => 'percent', 'height' => 300, 'mapType' => 'satellite', 'zoom' => 12],
    'date'        => $common + $rules + ['time' => 1],
    'float'       => $common + $size + $rules + ['mode' => 'percent', 'mask' => '0.000,00', 'decimalsView' => 2, 'decimalsEdit' => 3, 'valueMin' => -1.5, 'valueMax' => 9.5, 'regex' => '/^\d/'],
    'headline'    => $common,
    'index'       => $common + ['index' => "[$text,$number]"],
    'link'        => $common + ['mode' => 'select', 'emptyOption' => 1, 'selectAllOption' => 1, 'sortable' => 1, 'notEmpty' => 1, 'itemsMin' => 1, 'itemsMax' => 5, 'containers' => json_encode(['1', '3', (string)$hidden, (string)$media])],
    'note'        => $common,
    'password'    => $common + ['width' => 50, 'notEmpty' => 1, 'lengthMin' => 4, 'lengthMax' => 8, 'regex' => '/^\d/'],
    'search'      => $common + ['serpTitle' => $title, 'serpDescription' => $text, 'richSnippet' => 1],
    'select'      => $common + ['mode' => 'select', 'emptyOption' => 1, 'selectAllOption' => 1, 'selectItems' => "rot=Rot\nblau=Blau", 'notEmpty' => 1, 'itemsMin' => 1, 'itemsMax' => 2],
    'text'        => $common + $size + $rules + ['height' => 3, 'code' => 1, 'rte' => 1, 'mask' => '00/00', 'autolink' => 1, 'counter' => 1, 'counterMin' => 10, 'counterMax' => 20, 'lengthMin' => 5, 'lengthMax' => 30, 'regex' => '/^a/'],
    'thumbnail'   => $common + ['targetField' => $upload, 'width' => 200, 'height' => 100, 'filetype' => 'webp', 'mode' => 'crop', 'keepRatio' => 1, 'upscale' => 1, 'quality' => 80, 'background' => '#AABBCC', 'watermark' => 1, 'watermarkFile' => 'wasser.png', 'watermarkX' => 'left', 'watermarkY' => 'top', 'watermarkPadding' => 5, 'watermarkDimensionMax' => 40, 'watermarkDimensionMaxUnit' => 'px'],
];
$full = ['upload' => $upload, 'integer' => $number];
foreach( $fields as $type => $settings ) {
    $full[$type] = $add(1, $type, "voll$type", $settings + ['label' => "Voll <$type>"]);
}
$plain = [];
foreach( array_diff(array_keys($full), ['headline', 'note']) as $type ) {
    $plain[$type] = $add($empty, $type, "leer$type", ['view' => null, 'edit' => null, 'mode' => ['link' => 'lookup', 'select' => 'select', 'thumbnail' => 'scale'][$type] ?? null] + ( $type === 'thumbnail' ? ['width' => 100, 'filetype' => '0', 'watermarkDimensionMaxUnit' => 'percent'] : [] ));
}
$pdo->exec("UPDATE `cube_fields` SET `targetField` = {$plain['upload']} WHERE `id` = {$plain['thumbnail']}");
$toTrash = $add(1, 'link', 'insaus', ['containers' => json_encode([(string)$trashed])]);

// Systemfelder der Medien
$system = [];
foreach( ['title' => 'text', 'url' => 'text', 'file' => 'upload', 'preview' => 'thumbnail', 'template' => 'select', 'workflow' => 'select', 'parent' => 'select', 'created' => 'date', 'id' => 'integer'] as $fieldname => $type ) {
    $system[$fieldname] = $add($media, $type, $fieldname, $fieldname === 'preview' ? ['width' => 100, 'mode' => 'scale', 'filetype' => 'jpg', 'watermarkDimensionMaxUnit' => 'percent'] : ( $type === 'select' ? ['mode' => 'select'] : [] ));
}
$pdo->exec("UPDATE `cube_fields` SET `targetField` = {$system['file']} WHERE `id` = {$system['preview']}");

$structure = json_encode(['tabs' => ['a' => 'Inhalt <b>', 'b' => 'Mehr'], 'fieldsets' => [
    'a' => ['rows' => [
        ['headline' => 'Reihe "1"', 'blocks' => [[$title, $field[1]['url']], [$text, $toTrash]]],
        ['headline' => null, 'blocks' => [[$field[1]['absatz'], 999999]]],
    ]],
    'b' => ['rows' => [['headline' => null, 'blocks' => [[$full['select'], $full['checkbox']]]]]],
]]);
$pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = 1')->execute([$structure]);

// Regeln: für Container 1 verfügbar, eine davon ausgeschaltet und eine gelöscht, aber noch zugewiesen
$folder = tInsert($pdo, 'rule_container', $time + ['clientId' => $clientId, 'name' => 'Ordner', 'itemsPerPage' => 25, 'sort' => 'name']);
$rule = fn(string $name, array $data = []) => tInsert($pdo, 'rule', $data + $time + ['clientId' => $clientId, 'containerId' => $folder, 'name' => $name, 'function' => 'regel', 'status' => 'active', 'available' => "[1,$media]"]);
$ruleA = $rule('Regel <A>');
$ruleOff = $rule('Älter', ['status' => 'inactive']);
$ruleGone = $rule('Gelöschte', ['deleted' => 1]);
$rule('Nicht verfügbar', ['available' => '[2]']);
$assign = fn(int $order, int $fieldId, int $ruleId, array $data = []) => tInsert($pdo, 'content_container_rules', $data + ['clientId' => $clientId, 'containerId' => 1, 'order' => $order, 'status' => 'active', 'fieldId' => $fieldId, 'ruleId' => $ruleId, 'mode' => 'always', 'apply' => 'always']);

// Benutzer: Emil verwaltet Beitragsarten, sieht aber nur Container 1 und 3; Vera sieht sie nur; Mia verwaltet Medien-Ordner
$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$person = function(string $name, array $rights) use ( $pdo, $account, $clientId, $browser, $url, $signIn ): array {
    $role = tInsert($pdo, 'role', $rights + ['clientId' => $clientId, 'name' => "Rolle $name"]);
    $group = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => "Gruppe $name", 'roleId' => $role]);
    $user = tInsert($pdo, 'user', $account + ['email' => "$name@example.test", 'firstname' => ucfirst($name)]);
    $ugc = tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
    $request = $browser($url);
    tCheck("Anmeldung $name", $signIn($request, "$name@example.test")['code'] === 302);
    return [$request, $ugc];
};
[$emil, $emilUgc] = $person('emil', ['adminContentEdit' => 1, 'contentView' => '["1","3"]']);
[$vera] = $person('vera', ['contentView' => '["1","3"]']);
[$mia] = $person('mia', ['adminMediaEdit' => 1, 'mediaView' => json_encode([(string)$media]), 'mediaSearchGlobal' => 1]);
$super = $browser($url);
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$signIn($super, 'super@example.test');
$gone = tInsert($pdo, 'user_group_client', ['userId' => $userId, 'groupId' => $admin['groupId'], 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent', 'deleted' => 1]);
$pdo->exec("UPDATE `cube_fields` SET `createdBy` = $gone, `changedBy` = $emilUgc WHERE `id` = $number");

/* Seiten abrufen */

$get = function(string $name, callable $browse, string $path, ?array $post = null) use ( $case ): void {
    $response = $browse($path, $post);
    // Neue Zeile einer Regel-Zuweisung: zufälligen Schlüssel ersetzen
    if( preg_match('~name="rules\[([a-zA-Z0-9]+)\]\[status\]~', $response['html'], $m) && !ctype_digit($m[1]) ) {
        $response['html'] = str_replace([$m[1] .']', '-'. $m[1]], ['[zufall]]', '-[zufall]'], $response['html']);
    }
    $case($name, $response);
};

// Formular öffnen, Angaben ändern, abschicken
$send = function(string $name, callable $browse, string $path, array $values, array $other = []) use ( $form, $get ): void {
    $post = $form($browse($path)['html'], 'field') ?? [];
    $post['field'] = $values + ( $post['field'] ?? [] );
    $get($name, $browse, $path, $other + ['submitForm' => 1] + $post);
};

/* 1. Felder: Übersicht, lesen, neu, bearbeiten */

$get('Felder: Übersicht', $request, 'fields/?container=1');
$get('Felder: ohne Felder', $request, "fields/?container=". $container('Ohne Felder'));
$get('Felder: Unterseite ohne Regeln', $request, 'fields/?container=2');
foreach( $full as $type => $id ) {
    $get("$type: lesen, alle Angaben", $request, "fields/?id=$id");
    $get("$type: bearbeiten, alle Angaben", $request, "fields/?action=edit&id=$id");
    $get("$type: neu", $request, "fields/?action=new&container=1&type=$type");
}
foreach( $plain as $type => $id ) {
    $get("$type: lesen, ohne Angaben", $request, "fields/?id=$id");
}
$get('relation: lesen', $request, "fields/?id={$field[1]['absatz']}");
$get('relation: Gegenstück lesen', $request, "fields/?id={$field[2]['eltern']}");
$get('relation: bearbeiten', $request, "fields/?action=edit&id={$field[1]['absatz']}");
$get('relation: neu', $request, 'fields/?action=new&container=1&type=relation');
$get('link: Ziel im Papierkorb', $request, "fields/?id=$toTrash");
foreach( ['title', 'file', 'preview', 'template', 'workflow', 'parent', 'created', 'id'] as $fieldname ) {
    $get("Systemfeld $fieldname: lesen", $request, "fields/?id={$system[$fieldname]}");
    $get("Systemfeld $fieldname: bearbeiten", $request, "fields/?action=edit&id={$system[$fieldname]}");
}
$request("ajax/ajax.php?action=tab&area=fields&tab=2&id={$full['text']}");
$get('Zweiter Tab gemerkt', $request, "fields/?id={$full['text']}");
$get('Neu beginnt beim ersten Tab', $request, 'fields/?action=new&container=1&type=note');

/* 2. Eingabefehler: Eingaben bleiben */

$wrong = ['fieldname' => 'mit Leerzeichen', 'label' => '', 'comment' => '<Neu>', 'note' => 'Neuer "Hinweis"', 'help' => '<p>Neu</p>', 'width' => 'x', 'lengthMin' => '9', 'lengthMax' => '3', 'itemsMin' => 'a', 'regex' => '/(/', 'valueMin' => 'b', 'serpTitle' => '', 'serpDescription' => ''];
foreach( ['action', 'checkbox', 'coordinates', 'date', 'float', 'headline', 'index', 'integer', 'link', 'note', 'password', 'relation', 'search', 'select', 'text', 'thumbnail', 'upload'] as $type ) {
    $send("$type: neu, Fehler", $request, "fields/?action=new&container=1&type=$type", $wrong);
}
foreach( ['text' => $full['text'], 'link' => $full['link'], 'thumbnail' => $full['thumbnail'], 'action' => $full['action'], 'relation' => $field[1]['absatz'], 'Systemfeld title' => $system['title']] as $name => $id ) {
    $send("$name: bearbeiten, Fehler", $request, "fields/?action=edit&id=$id", ['label' => '', 'comment' => '<Neu>']);
}
$get('Neu ohne Angaben abgeschickt, falscher Hash', $request, 'fields/?action=new&container=1&type=text', ['submitForm' => 1]);
$send('Bearbeiten: falscher Hash', $request, "fields/?action=edit&id={$full['text']}", [], ['hash' => 'x']);
$send('Bearbeiten: andere ID', $request, "fields/?action=edit&id={$full['text']}", [], ['id' => (string)$full['note']]);

/* 3. Struktur */

$get('Struktur: lesen', $request, 'structure/?container=1');
$get('Struktur: bearbeiten', $request, 'structure/?action=edit&container=1');
$request('ajax/ajax.php?action=tab&area=structure&tab=b&id=1');
$get('Struktur: zweiter Tab gemerkt, lesen', $request, 'structure/?container=1');
$get('Struktur: zweiter Tab gemerkt, bearbeiten', $request, 'structure/?action=edit&container=1');
$request('ajax/ajax.php?action=tab&area=structure&tab=weg&id=1');
$get('Struktur: gemerkten Tab gibt es nicht mehr', $request, 'structure/?container=1');
$get('Struktur: Gegenstück eines Absatzes fehlt in der Auswahl', $request, 'structure/?action=edit&container=2');
$get('Struktur: noch keine, lesen', $request, "structure/?container=$empty");
$get('Struktur: noch keine, bearbeiten', $request, "structure/?action=edit&container=$empty");
$get('Struktur: Medien', $request, "structure/?container=$media");
$arrange = function(string $name, mixed $structure, array $other = []) use ( $request, $form, $get ): void {
    $post = $form($request('structure/?action=edit&container=1')['html'], 'structure') ?? [];
    $post['structure'] = ['serial' => is_string($structure) ? $structure : json_encode($structure)];
    $get($name, $request, 'structure/?action=edit&container=1', $other + ['submitForm' => 1] + $post);
};
$arrange('Struktur: ohne Tab', ['tabs' => [], 'fieldsets' => []]);
$arrange('Struktur: Tab ohne Felder, Eingaben bleiben', ['tabs' => ['neu1' => 'Neuer <Tab>'], 'fieldsets' => ['neu1' => ['rows' => [['headline' => 'Oben', 'blocks' => [[]]]]]]]);
$arrange('Struktur: nicht lesbar', 'kaputt');
$arrange('Struktur: falscher Hash', ['tabs' => []], ['hash' => 'x']);
$get('Struktur: andere Aktion', $request, 'structure/?action=new&container=1');

/* 4. Regel-Zuweisung */

$get('Regeln: noch keine zugewiesen', $request, 'rules/?container=1');
$get('Regeln: noch keine, bearbeiten', $request, 'rules/?action=edit&container=1');
$assign(1, $title, $ruleA);
$assign(2, $full['select'], $ruleOff, ['status' => 'inactive', 'mode' => 'api', 'apply' => 'hidden']);
$assign(3, $text, $ruleGone, ['mode' => 'backend', 'apply' => 'visible']);
$get('Regeln: lesen', $request, 'rules/?container=1');
$get('Regeln: bearbeiten', $request, 'rules/?action=edit&container=1');
$get('Regeln: neue Zeile', $request, 'rules.php?action=ajax&container=1');
$get('Regeln: keine verfügbar', $request, 'rules/?container=3');
$get('Regeln: Medien', $request, "rules/?container=$media");
$link = function(string $name, callable $change, array $other = []) use ( $request, $form, $get ): void {
    $post = $form($request('rules/?action=edit&container=1')['html'], 'submitForm') ?? [];
    $post['rules'] = $change($post['rules'] ?? []);
    $get($name, $request, 'rules/?action=edit&container=1', $other + ['submitForm' => 1] + $post);
};
$link('Regeln: ungültige Angaben', fn(array $rules) => ['x' => ['field' => '999999', 'rule' => '999999', 'mode' => 'x', 'apply' => 'y']] + $rules);
$link('Regeln: falscher Hash', fn(array $rules) => $rules, ['hash' => 'x']);
$get('Regeln: andere Aktion', $request, 'rules/?action=new&container=1');

/* 5. Tabs: Suche, Papierkorb */

$pdo->exec("UPDATE `cube_posts` SET `deleted` = 1 WHERE `id` = $article");
$request('content/?action=search&container=1', ['submitForm' => 1, 'search' => ['abcde1' => ['fghij1' => ['condition' => 'include', 'field' => 'title', 'operator' => 'in', 'value' => 'x']]]]);
$get('Tabs mit Suche und Papierkorb: Felder', $request, "fields/?id={$full['note']}");
$get('Tabs mit Suche und Papierkorb: Struktur', $request, 'structure/?container=1');
$get('Tabs mit Suche und Papierkorb: Regeln', $request, 'rules/?container=1');
$pdo->exec("UPDATE `cube_posts` SET `deleted` = NULL WHERE `id` = $article");

/* 6. Benutzer ohne Admin-Status, Superadmin */

$pages = ['Felder' => 'fields/?container=1', 'Feld' => "fields/?id=$number", 'Neu' => 'fields/?action=new&container=1&type=relation', 'Struktur' => 'structure/?container=1', 'Regeln' => 'rules/?container=1'];
foreach( $pages as $name => $path ) {
    $get("Emil: $name", $emil, $path);
}
$get('Emil: Link mit Containern, die er nicht sieht', $emil, "fields/?id={$full['link']}");
foreach( $pages + ['Thumbnails' => "rebuild/?id={$full['thumbnail']}"] as $name => $path ) {
    $get("Emil: $name, Container ohne Recht", $emil, str_replace(['container=1', "id=$number", "id={$full['thumbnail']}"], ['container=2', "id={$field[2]['title']}", "id={$plain['thumbnail']}"], $path));
    $get("Vera: $name", $vera, $path);
    $get("Superadmin: $name", $super, $path);
}
$get('Mia: Felder der Medien, Suche über alles', $mia, "fields/?container=$media");
$get('Mia: Struktur der Medien', $mia, "structure/?container=$media");
$get('Mia: Felder einer Beitragsart', $mia, 'fields/?container=1');

/* 7. Ungültige Aufrufe */

foreach( ['fields', 'structure', 'rules', 'rebuild'] as $area ) {
    $get("$area: ohne Angaben", $request, "$area/");
    $get("$area: unbekannter Container", $request, "$area/?container=999999");
    $get("$area: Container im Papierkorb", $request, "$area/?container=$trashed");
    $get("$area: ausgeblendeter Container", $request, "$area/?container=$hidden");
    $get("$area: fremder Container", $request, "$area/?container=$foreign");
    $get("$area: abgemeldet", $browser($url), "$area/?container=1");
}
$get('Felder: unbekannte ID', $request, 'fields/?id=999999');
$get('Felder: unbekannte Aktion', $request, 'fields/?action=gibtesnicht&container=1');
$get('Felder: unbekannter Typ', $request, 'fields/?action=new&container=1&type=quatsch');
$get('Felder: neu ohne Typ', $request, 'fields/?action=new&container=1');
$get('Felder: bearbeiten ohne ID', $request, 'fields/?action=edit&container=1');
$get('Felder: löschen ohne Formular', $request, "fields/?action=delete&id={$full['note']}");
$get('Felder: Thumbnail ohne Upload-Feld', $request, 'fields/?action=new&container=3&type=thumbnail');
$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'hidden' WHERE `id` = 2");
$get('Felder: Feld eines ausgeblendeten Containers', $request, "fields/?id={$field[2]['title']}");
$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'visible' WHERE `id` = 2");

/* 8. Thumbnails neu erzeugen */

$thumbnail = $full['thumbnail'];
$pdo->exec("UPDATE `cube_fields` SET `watermark` = NULL, `width` = 20, `height` = 10, `filetype` = 'jpg' WHERE `id` = $thumbnail");
$get('Thumbnails: kein Auftrag', $request, "rebuild/?id=$thumbnail");
tInsert($pdo, 'job', ['clientId' => $clientId, 'containerId' => 1, 'fieldId' => $thumbnail]);
$get('Thumbnails: nichts zu tun', $request, "rebuild/?id=$thumbnail");
tInsert($pdo, 'job', ['clientId' => $clientId, 'containerId' => 1, 'fieldId' => $thumbnail]);
$image = imagecreatetruecolor(60, 40);
@mkdir("{$site}media/$clientId", 0777, true);
imagepng($image, "{$site}media/$clientId/bild.png");
for( $i = 1; $i <= 12; $i++ ) {
    $post = $i === 1 ? $article : $create(1, "Bild $i");
    tInsert($pdo, 'content', ['clientId' => $clientId, 'containerId' => 1, 'postId' => $post, 'fieldId' => $upload, 'fieldname' => 'datei', 'type' => 'upload', 'content' => "$clientId/bild.png"]);
}
$get('Thumbnails: erster Aufruf', $request, "rebuild/?id=$thumbnail");
$get('Thumbnails: zweiter Aufruf', $request, "rebuild/?id=$thumbnail&counter=10");
$get('Thumbnails: fertig', $request, "rebuild/?id=$thumbnail&counter=20");
$get('Thumbnails: danach kein Auftrag mehr', $request, "rebuild/?id=$thumbnail");
$get('Thumbnails: unbekannte Aktion', $request, "rebuild/?action=quatsch&id=$thumbnail");
$get('Thumbnails: anderer Feldtyp', $request, "rebuild/?id={$full['text']}");

/* 9. Weitere Arten von Feldern: ohne Angaben bearbeiten, Systemfelder einer Beitragsart, Relationen mit jeder Eingabemaske */

foreach( $plain as $type => $id ) {
    $get("$type: bearbeiten, ohne Angaben", $request, "fields/?action=edit&id=$id");
}
$special = $container('Besonderes');
$specials = [];
foreach( ['cachedrop' => 'checkbox', 'changed' => 'date', 'changedBy' => 'text', 'created' => 'date', 'createdBy' => 'text', 'onlinedate' => 'date', 'parent' => 'link', 'template' => 'select', 'title' => 'text', 'url' => 'text', 'workflow' => 'select'] as $fieldname => $type ) {
    $specials[$fieldname] = $add($special, $type, $fieldname, in_array($type, ['link', 'select'], true) ? ['mode' => 'select', 'emptyOption' => 1] : []);
}
foreach( ['cachedrop', 'changedBy', 'parent', 'url'] as $fieldname ) {
    $get("Beitragsart, Systemfeld $fieldname: lesen", $request, "fields/?id={$specials[$fieldname]}");
    $get("Beitragsart, Systemfeld $fieldname: bearbeiten", $request, "fields/?action=edit&id={$specials[$fieldname]}");
}
foreach( ['select', 'radio', 'checkbox', 'lookup', 'embed'] as $mode )
{
    // Einmal zu einem anderen Container, einmal zum selben
    foreach( [2, $special] as $target )
    {
        $settings = ['mode' => $mode, 'emptyOption' => 1, 'selectAllOption' => 1, 'sortable' => 1, 'inherit' => 1];
        $id = $add($special, 'relation', "rel{$mode}$target", $settings + ['containers' => "[\"$target\"]", 'subfield' => $target === 2 ? $field[2]['title'] : $specials['title']]);
        $back = $add($target, 'relation', "gegen{$mode}$target", ['containers' => "[\"$special\"]", 'targetField' => $id, 'mode' => 'select']);
        $pdo->exec("UPDATE `cube_fields` SET `targetField` = $back WHERE `id` = $id");
        $name = "relation $mode ". ( $target === 2 ? 'zu anderem Container' : 'zum selben Container' );
        $get("$name: lesen", $request, "fields/?id=$id");
        $get("$name: bearbeiten", $request, "fields/?action=edit&id=$id");
    }
}
$mask = $add($special, 'relation', 'fern', ['mode' => 'select', 'containers' => '["2"]', 'subfield' => $field[2]['title']]);
$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'hidden' WHERE `id` = 2");
$get('relation: zusätzliches Feld in ausgeblendetem Container', $request, "fields/?id=$mask");
$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'visible' WHERE `id` = 2");

/* 10. Gemerkter Reiter: welche es gibt (* = aktiv) und welche Bereiche zu sehen sind (- = ausgeblendet) */

$tabs = function(string $html): string {
    preg_match_all('~<li>(?:<a href="javascript:;" data-area="fields" data-tab="(\d)"( class="a")?>|<span class="a">)<span>([^<]*)~', $html, $heads, PREG_SET_ORDER);
    preg_match_all('~<div class="[\w-]+ _tab-(\d)( x)?"~', $html, $areas, PREG_SET_ORDER);

    return implode(', ', array_map(fn($m) => trim("$m[1] $m[3]") . ( $m[1] === '' || $m[2] !== '' ? '*' : '' ), $heads))
        .' | '. implode(' ', array_map(fn($m) => $m[1] . ( isset($m[2]) ? '-' : '' ), $areas));
};
$groups = ['' => $full + ['relation' => $field[1]['absatz']], 'Medien: ' => $system, 'Beitragsart: ' => $specials];
foreach( $groups as $group => $list ) {
    foreach( $list as $name => $id )
    {
        $text = '';
        for( $tab = 1; $tab <= 5; $tab++ ) {
            $request("ajax/ajax.php?action=tab&area=fields&tab=$tab");
            $text .= "Reiter $tab gemerkt, lesen:      ". $tabs($request("fields/?id=$id")['html']) ."\n";
            $text .= "Reiter $tab gemerkt, bearbeiten: ". $tabs($request("fields/?action=edit&id=$id")['html']) ."\n";
        }
        $cases["Reiter $group$name"] = $text;
    }
}
$request('ajax/ajax.php?action=tab&area=fields&tab=1');

/* 11. Löschen */

$press = function(string $name, int $id, array $change = []) use ( $forms, $request, $get ): void {
    foreach( $forms($request("fields/?id=$id")['html']) as $post ) {
        if( isset($post['submitForm'], $post['hash']) ) {
            $get($name, $request, "fields/?action=delete&id=$id", $change + $post);
            return;
        }
    }
    tCheck("Formular für $name", false);
};
$press('Löschen: falscher Hash', $full['note'], ['hash' => 'x']);
$press('Löschen: andere ID', $full['note'], ['id' => (string)$full['text']]);
$press('Löschen', $full['note']);

$compare('fieldpages');
