<?php

/* Kleine Aufrufe des JavaScripts (ajax/ajax.php): Antworten aller Aktionen, Zeichen für Zeichen mit ajaxpages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\ajaxpages.php neu
// schreibt ajaxpages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Wer in welchem Bereich aufklappen darf, prüft toggle.php.
include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';

/* Beispieldaten */

$time = ['created' => '2026-01-02 03:04:05', 'createdBy' => $ugcId];
$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'visible'");
$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);

// Container mit zwei Tabs, einem Beitrag und zwei Unterbeiträgen: [Container, Beitrag, erster Unterbeitrag, zweiter Unterbeitrag]
$fill = function(string $type, string $name, array $data = []) use ( $pdo, $clientId, $workflow, $time ): array {
    $data += ['clientId' => $clientId];
    $id = tInsert($pdo, 'content_container', $data + $time + ['type' => $type, 'name' => $name, 'depth' => 1, 'itemsPerPage' => 25, 'sort' => 'title', 'order' => 'asc', 'visibility' => 'visible', 'defaultWorkflow' => $workflow]);
    $field = [];
    foreach( ['title' => ['Titel', 'text', 1], 'zahl' => ['Zahl', 'integer', 1], 'ärger' => ['Ärger <b>', 'text', 1], 'haken' => ['Haken', 'checkbox', 1], 'intern' => ['Intern', 'text', null]] as $fieldname => [$label, $fieldType, $view] ) {
        $field[] = tInsert($pdo, 'fields', ['clientId' => $data['clientId'], 'containerId' => $id, 'type' => $fieldType, 'fieldname' => $fieldname, 'label' => $label, 'view' => $view, 'edit' => 1]);
    }
    $structure = ['tabs' => ['a' => 'Eins', 'b' => 'Zwei'], 'fieldsets' => ['a' => ['rows' => [['headline' => null, 'blocks' => [[$field[0]]]]]], 'b' => ['rows' => [['headline' => null, 'blocks' => [[$field[1], $field[2]]]]]]]];
    $pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = ?')->execute([json_encode($structure), $id]);
    $post = ['clientId' => $data['clientId'], 'containerId' => $id, 'workflow' => 'active', 'online' => '2026-01-01 10:00:00'] + $time;
    $top = tInsert($pdo, 'posts', $post + ['title' => 'Oben', 'depth' => 1]);
    $first = tInsert($pdo, 'posts', $post + ['title' => 'Unten <1>', 'depth' => 2, 'parentId' => $top]);
    $last = tInsert($pdo, 'posts', $post + ['title' => 'Unten 2', 'depth' => 2, 'parentId' => $top]);
    tInsert($pdo, 'posts', $post + ['title' => 'Ganz unten', 'depth' => 3, 'parentId' => $first]);
    return [$id, $top, $first, $last];
};
$open = $fill('content', 'Offen');
$closed = $fill('content', 'Ohne Recht');
$hidden = $fill('content', 'Ausgeblendet', ['visibility' => 'hidden']);
$trashed = $fill('content', 'Gelöscht', ['deleted' => 1]);
$foreign = $fill('content', 'Fremd', ['clientId' => $second]);
$media = $fill('media', 'Bilder');
$folder = tInsert($pdo, 'rule_container', ['clientId' => $clientId, 'name' => 'Ordner', 'depth' => 1, 'visibility' => 'visible']);
tInsert($pdo, 'rule_container', ['clientId' => $clientId, 'name' => 'Unterordner', 'depth' => 2, 'visibility' => 'visible', 'parentId' => $folder]);

// Personen: Anna legt an, Ben bearbeitet, Cora liest nur, Dora legt an, ohne den Container zu sehen, Emil verwaltet Felder, Finn verwaltet nur Regeln
$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$people = ['Admin' => $request];
$ids = json_encode([(string)$open[0], (string)$hidden[0], (string)$trashed[0]]);
foreach( [
    'Anna' => ['contentView' => $ids, 'contentNew' => $ids],
    'Ben'  => ['contentView' => $ids, 'contentEdit' => $ids],
    'Cora' => ['contentView' => $ids],
    'Dora' => ['contentNew' => $ids],
    'Emil' => ['contentView' => $ids, 'adminContentEdit' => 1],
    'Finn' => ['contentView' => $ids, 'adminRuleEdit' => 1]
] as $name => $rights ) {
    $role = tInsert($pdo, 'role', $rights + ['clientId' => $clientId, 'name' => "Rolle $name"]);
    $group = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => "Gruppe $name", 'roleId' => $role]);
    $user = tInsert($pdo, 'user', $account + ['email' => strtolower($name) .'@example.test', 'firstname' => $name]);
    tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
    $people[$name] = $browser($url);
    tCheck("Anmeldung $name", $signIn($people[$name], strtolower($name) .'@example.test')['code'] === 302);
}
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$people['Superadmin'] = $browser($url);
tCheck('Anmeldung Superadmin', $signIn($people['Superadmin'], 'super@example.test')['code'] === 302);
$people['Nicht angemeldet'] = $browser($url);

/* Aufrufe */

$ajax = fn(callable $browse, array $query) => $browse('ajax/ajax.php?'. http_build_query($query));
$get = function(string $name, callable $browse, array $query) use ( $ajax, $case ): void {
    $response = $ajax($browse, $query);
    // Neue Absätze haben zufällige Kennungen: durchnummerieren
    $response['html'] = preg_replace('~new-[0-9a-f]{10}~', 'new-[zufall]', $response['html']);
    preg_match_all('~(?<=data-tab=")[0-9a-f]{32}(?=")|(?<=\b_)[0-9a-f]{8}\b~', $response['html'], $m);
    foreach( array_values(array_unique($m[0])) as $i => $random ) {
        $response['html'] = str_replace($random, "[kennung$i]", $response['html']);
    }
    $case($name, $response);
};
// Hält fest, was eine Seite danach zeigt
$note = fn(string $name, mixed $value) => $case($name, ['code' => 0, 'location' => '', 'html' => json_encode($value, JSON_UNESCAPED_UNICODE)]);

/* 1. Tabs: Der angeklickte Tab ist auf der Seite danach aktiv */

$active = fn(callable $browse, string $path) => preg_match('~<li><button [^>]*data-tab="[^"]*" class="a"><span>([^<]*)~', $browse($path)['html'], $m) ? $m[1] : null;
$tabs = function(string $path) use ( $request ): array {
    preg_match_all('~data-area="([^"]*)" data-container="([^"]*)" data-post="([^"]*)" data-tab="([^"]*)"~', $request($path)['html'], $m, PREG_SET_ORDER);
    return array_map(fn($match) => array_combine(['area', 'container', 'post', 'tab'], array_slice($match, 1)), $m);
};
foreach( ['content' => $open, 'media' => $media] as $area => $target )
{
    $path = "$area/?id={$target[1]}";
    $note("Tab in $area: vorher", $active($request, $path));
    $get("Tab in $area", $request, ['action' => 'tab'] + $tabs($path)[1]);
    $note("Tab in $area: danach", [$active($request, $path), $active($request, "$area/?id={$target[2]}")]);
}
$form = $tabs("content/?action=new&container={$open[0]}")[1];
$note('Tab in der Maske eines neuen Beitrags: Angaben', array_diff_key($form, ['tab' => 1, 'container' => 1]));
$get('Tab in der Maske eines neuen Beitrags', $request, ['action' => 'tab'] + $form);
$get('Tab in einem neuen Absatz', $request, ['action' => 'tab', 'post' => 'new-0123456789'] + $form);
$get('Tab eines Beitrags ohne Container', $request, ['action' => 'tab', 'area' => 'content', 'post' => $open[1], 'tab' => 'x']);

foreach( ['settingsRule' => "settingsRule/?id=$folder", 'profile' => 'profile/', 'fields' => "fields/?id={$field[1]['title']}"] as $area => $path ) {
    $note("Tab in $area: vorher", $active($request, $path));
    $get("Tab in $area", $request, ['action' => 'tab', 'area' => $area, 'tab' => $area === 'fields' ? 3 : 2]);
    $note("Tab in $area: danach", $active($request, $path));
}
$get('Tab der Struktur ohne Container', $request, ['action' => 'tab', 'area' => 'structure', 'tab' => 'b']);
$get('Tab in unbekanntem Bereich', $request, ['action' => 'tab', 'area' => 'permission', 'tab' => 'b']);
$get('Tab ohne Bereich', $request, ['action' => 'tab', 'tab' => 'b']);
$get('Tab ohne Tab', $request, ['action' => 'tab', 'area' => 'profile']);
$get('Tab mit unerlaubten Zeichen', $request, ['action' => 'tab', 'area' => 'profile', 'tab' => '<b>']);
$get('Tab mit zu langem Namen', $request, ['action' => 'tab', 'area' => 'profile', 'tab' => str_repeat('a', 65)]);

/* 2. Navigation links auf- und zuklappen */

$pdo->exec("UPDATE `cube_content_container` SET `parentId` = {$open[0]}, `depth` = 2 WHERE `id` = 2");
$nav = fn() => preg_match('~data-item="'. $open[0] .'"[^>]*data-state="(\w+)~', $request('content/?container=3')['html'], $m) ? $m[1] : null;
$note('Navigation: vorher', $nav());
foreach( ['open', 'close'] as $set ) {
    $get("Navigation: $set", $request, ['action' => 'subnav', 'area' => 'content', 'id' => $open[0], 'set' => $set]);
    $note("Navigation: nach $set", $nav());
}
$get('Navigation: unbekannter Bereich', $request, ['action' => 'subnav', 'area' => 'permission', 'id' => 1, 'set' => 'open']);
$get('Navigation: unbekannter Zustand', $request, ['action' => 'subnav', 'area' => 'content', 'id' => 1, 'set' => 'x']);
$get('Navigation: ohne ID', $request, ['action' => 'subnav', 'area' => 'content', 'set' => 'open']);

/* 3. Absätze auf- und zuklappen */

$embeds = function() use ( $request, $article ): array {
    preg_match_all('~class="open-close( close)?" data-toggle="(\w+)"~', $request("content/?action=edit&id=$article")['html'], $m);
    return array_combine($m[2], array_map(fn($class) => $class === '' ? 'zu' : 'offen', $m[1]));
};
$hash1 = array_key_first($embeds());
$note('Absätze: vorher', array_values($embeds()));
$get('Absatz zuklappen', $request, ['action' => 'embed', 'hash' => $hash1, 'set' => 1]);
$note('Absätze: nach dem Zuklappen', array_values($embeds()));
$get('Absatz aufklappen', $request, ['action' => 'embed', 'hash' => $hash1, 'set' => 0]);
$note('Absätze: nach dem Aufklappen', array_values($embeds()));
$get('Absatz ohne Kennung', $request, ['action' => 'embed', 'set' => 1]);
$get('Absatz ohne Zustand', $request, ['action' => 'embed', 'hash' => $hash1]);

/* 4. Übersicht aufklappen */

$toggle = fn(array $target, string $area = 'content', string $set = 'open') => ['action' => 'toggleItem', 'area' => $area, 'id' => $target[1], 'set' => $set, 'container' => $target[0], 'group' => 1];
$rows = fn(string $path) => substr_count($request($path)['html'], '<tr data-area=');
$note('Beiträge: vorher', $rows("content/?container={$open[0]}"));
$get('Beiträge aufklappen', $request, $toggle($open));
$note('Beiträge: nach dem Aufklappen', $rows("content/?container={$open[0]}"));
$get('Zweite Ebene aufklappen', $request, ['id' => $open[2]] + $toggle($open));
$get('Erste Ebene bei offener zweiter Ebene', $request, $toggle($open));
$note('Beiträge: beide Ebenen offen', $rows("content/?container={$open[0]}"));
$get('Beiträge zuklappen', $request, $toggle($open, set: 'close'));
$note('Beiträge: nach dem Zuklappen', $rows("content/?container={$open[0]}"));
$get('Beitrag ohne Unterbeiträge aufklappen', $request, ['id' => $open[3]] + $toggle($open));
$get('Medien aufklappen', $request, $toggle($media, 'media'));
$get('Im Auswahl-Dialog aufklappen', $request, ['lightbox' => 1] + $toggle($open));
$get('Im Auswahl-Dialog Medien aufklappen', $request, ['lightbox' => 1] + $toggle($media, 'media'));
$get('Regel-Ordner aufklappen', $request, ['container' => 1, 'id' => $folder] + $toggle($open, 'settingsRule'));
$get('Ausgeblendeten Container aufklappen (Auswahl-Dialog)', $request, ['lightbox' => 1] + $toggle($hidden));
foreach( ['Cora' => $open, 'Dora' => $open, 'Superadmin' => $open, 'Nicht angemeldet' => $open] as $name => $target ) {
    $get("Beiträge aufklappen: $name", $people[$name], $toggle($target));
}
foreach( ['ohne Recht' => $closed, 'im Papierkorb' => $trashed, 'fremd' => $foreign] as $label => $target ) {
    $get("Beiträge aufklappen: Container $label", $people['Cora'], $toggle($target));
}
$get('Regel-Ordner aufklappen ohne Recht', $people['Cora'], ['id' => $folder] + $toggle($open, 'settingsRule'));
foreach( ['container', 'id', 'set', 'area'] as $missing ) {
    $get("Aufklappen ohne $missing", $request, array_diff_key($toggle($open), [$missing => 1]));
}
$get('Zuklappen ohne ID', $request, array_diff_key($toggle($open, set: 'close'), ['id' => 1]));
$get('Aufklappen mit ID 0', $request, ['id' => 0] + $toggle($open));
$get('Aufklappen in unbekanntem Bereich', $request, $toggle($open, 'user'));

/* 5. Neuer Absatz */

$embed = fn(array $target) => ['action' => 'addRelation', 'container' => $target[0], 'path' => '|77'];
$get('Neuer Absatz', $request, $embed($open));
$get('Neuer Absatz in einem Absatz', $request, ['path' => '|77|new-0123456789|88'] + $embed($open));
$get('Neuer Absatz: Medien', $request, $embed($media));
foreach( array_slice($people, 1) as $name => $browse ) {
    $get("Neuer Absatz: $name", $browse, $embed($open));
}
foreach( ['ohne Recht' => $closed, 'ausgeblendet' => $hidden, 'im Papierkorb' => $trashed, 'fremd' => $foreign] as $label => $target ) {
    $get("Neuer Absatz: Container $label", $people['Anna'], $embed($target));
}
$get('Neuer Absatz: Container fremd, Admin', $request, $embed($foreign));
$get('Neuer Absatz ohne Container', $request, ['action' => 'addRelation', 'path' => '|77']);
$get('Neuer Absatz ohne Pfad', $request, ['action' => 'addRelation', 'container' => $open[0]]);

/* 6. Felder des Ziel-Containers in der Maske einer Relation */

$subfields = fn(array $target) => ['action' => 'relationSubfield', 'container' => $target[0]];
foreach( $people as $name => $browse ) {
    $get("Felder einer Relation: $name", $browse, $subfields($open));
}
foreach( ['ohne Recht' => $closed, 'ausgeblendet' => $hidden, 'im Papierkorb' => $trashed, 'fremd' => $foreign] as $label => $target ) {
    $get("Felder einer Relation: Container $label", $people['Emil'], $subfields($target));
}
$get('Felder einer Relation ohne Container', $request, ['action' => 'relationSubfield']);

// Dieselben Felder stehen in der Maske, wenn sie sich öffnet
$relation = tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => 1, 'type' => 'relation', 'mode' => 'lookup', 'fieldname' => 'ziel', 'label' => 'Ziel', 'containers' => json_encode([(string)$open[0]])]);
$html = $request("fields/?action=edit&id=$relation")['html'];
$note('Felder einer Relation: in der Maske', preg_match('~id="_subfield">(.*?)</select>~s', $html, $m) ? preg_replace('/\s+/', ' ', strip_tags($m[1])) : null);

/* 7. Unbekannte Aktionen */

$get('Ohne Aktion', $request, []);
$get('Unbekannte Aktion', $request, ['action' => 'quatsch']);

$compare('ajaxpages');
