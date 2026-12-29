<?php

/* Beitragsbereich: Übersicht, Spalten, Suche, Export, Löschen, Papierkorb, Rechte, Medien */

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';

$pdo->exec("UPDATE `cube_content_container` SET `trash` = 'enabled', `export` = 'json', `itemsPerPage` = 10, `sort` = 'title', `order` = 'asc' WHERE `id` = 1");
$post = [];
foreach( range(1, 12) as $i ) {
    $post[$i] = $create(1, sprintf('Beitrag %02d', $i));
}
$pdo->exec("UPDATE `cube_posts` SET `workflow` = 'draft' WHERE `id` = {$post[2]}");

$list = 'content/?container=1';
$at = fn(string $action, int $containerId = 1) => "content/?action=$action&container=$containerId";
$goes = fn(array $response, string $query) => $response['code'] === 302 && str_ends_with($response['location'], $query);
$tabs = function(array $response): array {
    preg_match('~<div class="subnav">(.*?)</div>~s', $response['html'], $m);
    preg_match_all('~<li( class="active")?>.*?<span class="text">(.*?)</span></a></li>~s', $m[1] ?? '', $items, PREG_SET_ORDER);
    return array_map(fn($item) => ( $item[1] ? '*' : '' ) . html_entity_decode($item[2]), $items);
};
$titles = function(array $response) use ( $shows ): array {
    return array_values(array_filter(array_map(fn($i) => sprintf('Beitrag %02d', $i), range(1, 12)), fn($title) => $shows($response, $title)));
};
// Reihenfolge, in der Titel auf der Seite stehen
$before = fn(array $response, string $first, string $second) => ( $a = strpos($response['html'], $first) ) !== false && ( $b = strpos($response['html'], $second) ) !== false && $a < $b;
$deleted = fn(int $id) => $one("SELECT IFNULL(`deleted`, 0) FROM `cube_posts` WHERE `id` = $id");
$formWith = function(string $html, string $needle) use ( $forms ): array {
    preg_match_all('~<form\b.*?</form>~s', $html, $m);
    foreach( $m[0] as $part ) {
        if( str_contains($part, $needle) ) {
            return $forms($part)[0] ?? [];
        }
    }
    return [];
};

/* 1. Übersicht */

$response = $request($list);
tCheck('Übersicht: erste Seite nach Titel', $titles($response) === array_map(fn($i) => sprintf('Beitrag %02d', $i), range(1, 9)) && $shows($response, 'Artikel'), $titles($response));
tCheck('Übersicht: Reiter', $tabs($response) === ['*Übersicht', 'Suchen', 'Felder', 'Struktur', 'Beitragart bearbeiten'], $tabs($response));
$response = $request("$list&page=2");
tCheck('Übersicht: zweite Seite', $titles($response) === ['Beitrag 10', 'Beitrag 11', 'Beitrag 12'], $titles($response));
tCheck('Übersicht: Seite wird gemerkt', $titles($request($list)) === ['Beitrag 10', 'Beitrag 11', 'Beitrag 12']);
$response = $request("$list&page=1");
tCheck('Übersicht: Seite 1 leitet ohne Seitenangabe weiter', $goes($response, '?container=1') && count($titles($request($list))) === 9, $brief($response));
$response = $request("$list&page=99");
tCheck('Übersicht: Seite, die es nicht gibt', $response['code'] === 302 && count($titles($request($list))) === 9, $brief($response));
$response = $request("$list&sort=title&order=desc");
tCheck('Übersicht: Sortierung umgekehrt', $before($response, 'Beitrag 12', 'Beitrag 11') && !in_array('Beitrag 01', $titles($response)), $titles($response));
tCheck('Übersicht: Sortierung wird gemerkt', $before($request($list), 'Beitrag 12', 'Beitrag 11'));
$response = $request("$list&sort=clientId");
tCheck('Übersicht: unerlaubte Sortierung', $response['code'] === 302, $brief($response));
$response = $request($at('resetOverview'));
tCheck('Übersicht: Sortierung zurücksetzen', $goes($response, '?container=1') && $before($request($list), 'Beitrag 01', 'Beitrag 02'), $brief($response));
$response = $request("$list&items=25");
tCheck('Übersicht: Einträge pro Seite', count($titles($response)) === 12, $titles($response));
$request($at('resetOverview'));

/* 2. Spalten */

$columnForm = fn() => $formWith($request($list)['html'], 'id="formColumns"');
$columns = $columnForm();
$response = $request($at('columns'), ['columns' => ['title', 'id']] + $columns);
$saved = $columnForm()['columns'] ?? [];
tCheck('Spalten: Auswahl gespeichert', $goes($response, '?container=1') && $columns && !in_array('workflow', $saved) && in_array('title', $saved), $saved);
$response = $request($at('columns'), ['scope' => 'reset'] + $columns);
tCheck('Spalten: zurückgesetzt', ( $columnForm()['columns'] ?? [] ) === $columns['columns'], $columnForm()['columns'] ?? []);
$request($at('columns'), ['hash' => 'falsch', 'columns' => ['title']] + $columns);
tCheck('Spalten: ohne gültigen Hash nichts gespeichert', ( $columnForm()['columns'] ?? [] ) === $columns['columns']);
$response = $request($at('columns'), ['scope' => 'container', 'columns' => ['id', 'title', 'created'], 'returnAction' => 'searchResult'] + $columns);
tCheck('Spalten: Standard des Containers, zurück in den Bereich', $goes($response, '?action=searchResult&container=1') && str_contains((string)$one('SELECT `overviewColumns` FROM `cube_content_container` WHERE `id` = 1'), 'created'), $brief($response));

/* 3. Suche */

$response = $request($at('search'));
$search = $formWith($response['html'], 'id="formSubmit"');
tCheck('Suche: Maske', $response['code'] === 200 && isset($search['search']) && $tabs($response) === ['Übersicht', '*Suchen', 'Felder', 'Struktur', 'Beitragart bearbeiten'], $tabs($response));
$set = array_key_first($search['search'] ?? ['a' => []]);
$line = array_key_first($search['search'][$set] ?? ['a' => []]);
$find = function(string $operator, string $value) use ( $request, $at, $search, $set, $line, $field ): array {
    $search['search'] = [$set => [$line => ['condition' => 'include', 'field' => 'title', 'operator' => $operator, 'value' => $value]]];
    return $request($at('search'), $search);
};
tCheck('Suchergebnis ohne Suche', $request($at('searchResult'))['code'] === 302);
$response = $find('equal', '');
tCheck('Suche: leerer Wert wird gemeldet, Maske bleibt', $response['code'] === 200 && $shows($response, 'name="search['), $brief($response));
$response = $find('like', 'Beitrag 1');
$result = $request($at('searchResult'));
tCheck('Suche: Treffer', $goes($response, '?action=searchResult&container=1') && $titles($result) === ['Beitrag 10', 'Beitrag 11', 'Beitrag 12'], [$brief($response), $titles($result)]);
tCheck('Suche: Reiter der Ergebnisse', $tabs($result) === ['Übersicht', 'Suchen', '*Suchergebnisse', 'Felder', 'Struktur', 'Beitragart bearbeiten'], $tabs($result));
tCheck('Suche: Reiter auch beim Beitrag und beim Bearbeiten', $tabs($request("content/?id={$post[10]}")) === ['Übersicht', '*Inhalt', 'Suchen', 'Suchergebnisse', 'Felder', 'Struktur', 'Beitragart bearbeiten']
    && $tabs($request("content/?action=edit&id={$post[10]}")) === ['Übersicht', '*Inhalt', 'Suchen', 'Suchergebnisse', 'Felder', 'Struktur', 'Beitragart bearbeiten']
    && $tabs($request($at('new'))) === ['Übersicht', 'Suchen', 'Suchergebnisse', 'Felder', 'Struktur', 'Beitragart bearbeiten'], $tabs($request("content/?id={$post[10]}")));
tCheck('Suche: Maske zeigt die letzte Suche', $shows($request($at('search')), 'value="Beitrag 1"'));

/* 4. Export */

$json = fn(array $response) => json_decode($response['html'], true);
$export = $json($request("{$at('searchResult')}&export=json"));
tCheck('Export: nur die Treffer der Suche', array_column(array_column($export['posts'] ?? [], 'post'), 'title') === ['Beitrag 10', 'Beitrag 11', 'Beitrag 12'], array_keys($export ?? []));
$export = $json($request("$list&export=json"));
tCheck('Export: ganze Übersicht, nicht nur die Seite', count($export['posts'] ?? []) === 13, count($export['posts'] ?? []));
$export = $json($request("content/?action=export&type=json&id=$article"));
tCheck('Export: einzelner Beitrag mit Inhalt', ( $export['post']['title'] ?? null ) === 'Artikel' && ( $export['export']['container']['name'] ?? null ) === 'Artikel' && str_contains(json_encode($export['content']), 'Text von Absatz eins'), array_keys($export ?? []));
tCheck('Export: unbekanntes Format', $goes($request("content/?action=export&type=csv&id=$article"), "?id=$article") && $request("$list&export=csv")['code'] === 302);
tCheck('Export: im Container nicht erlaubt', $goes($request("content/?action=export&type=json&id=$page"), "?id=$page"));
$response = $request($at('resetSearch'));
tCheck('Suche zurücksetzen', $goes($response, '?action=search&container=1') && $request($at('searchResult'))['code'] === 302, $brief($response));

/* 5. Relationen */

$response = $request("content/?action=relation&id=$article");
tCheck('Relationen: Seite mit Reitern', $response['code'] === 200 && $shows($response, 'Seite') && count(preg_grep('/^\*Rela/', $tabs($response))) === 1, $tabs($response));
tCheck('Relationen: Beitrag ohne Relationen', $request("content/?action=relation&id={$post[1]}")['code'] === 302);

/* 6. Löschen, Papierkorb, Wiederherstellen */

$view = fn(int $id) => $request("content/?id=$id");
$confirm = fn(int $id, ?callable $person = null) => $formWith(( $person ?? $request )("content/?id=$id")['html'], 'id="formSubmit"');
$remove = fn(int $id, string $action, array $extra = []) => $request("content/?action=$action&id=$id", $extra + $confirm($id));

tCheck('Papierkorb leer', $goes($request($at('trash')), '?container=1'));
$response = $remove($post[1], 'delete', ['hash' => 'falsch']);
tCheck('Löschen: ohne gültigen Hash', $goes($response, "?id={$post[1]}") && $deleted($post[1]) == 0, $brief($response));
$response = $request("content/?action=delete&id={$post[1]}", $confirm($post[3]));
tCheck('Löschen: Bestätigung eines anderen Beitrags', $deleted($post[1]) == 0 && $deleted($post[3]) == 0, $brief($response));
$response = $request("content/?action=deleteFinal&id={$post[1]}", $confirm($post[1]));
tCheck('Endgültig löschen: nicht am Papierkorb vorbei', $deleted($post[1]) === $deleted($post[3]), $brief($response));

$pdo->exec("UPDATE `cube_posts` SET `parentId` = {$post[3]}, `depth` = 2 WHERE `id` = {$post[4]}");
$remove($post[3], 'delete');
tCheck('Löschen: nicht mit Unter-Beitrag', $deleted($post[3]) == 0);
$response = $remove($post[4], 'delete');
tCheck('Löschen: in den Papierkorb', $goes($response, '?container=1') && $deleted($post[4]) == 1, $brief($response));
$response = $remove($post[3], 'delete');
tCheck('Löschen: danach auch der übergeordnete Beitrag', $deleted($post[3]) == 1, $brief($response));
$trash = $request($at('trash'));
tCheck('Papierkorb: Liste und Reiter', array_values($titles($trash)) === ['Beitrag 03', 'Beitrag 04'] && $tabs($trash) === ['Übersicht', 'Suchen', '*Papierkorb', 'Felder', 'Struktur', 'Beitragart bearbeiten'], [$titles($trash), $tabs($trash)]);
$response = $view($post[4]);
tCheck('Papierkorb: Beitrag ansehen', $response['code'] === 200 && in_array('*Papierkorb', $tabs($response)) && !in_array('*Inhalt', $tabs($response)), $tabs($response));
tCheck('Papierkorb: kein Export', $goes($request("content/?action=export&type=json&id={$post[4]}"), "?id={$post[4]}") && $request("{$at('trash')}&export=json")['code'] === 302);

$recover = fn(int $id, array $extra = []) => $request("content/?id=$id", $extra + $formWith($view($id)['html'], 'id="formRecover"') + ['id' => (string)$id, 'recover' => 1]);
$response = $recover($post[4]);
tCheck('Wiederherstellen: nicht ohne den übergeordneten Beitrag', $deleted($post[4]) == 1, $brief($response));
$recover($post[3], ['hash' => 'falsch']);
tCheck('Wiederherstellen: ohne gültigen Hash', $deleted($post[3]) == 1);
$response = $recover($post[3]);
tCheck('Wiederherstellen', $goes($response, "?id={$post[3]}") && $deleted($post[3]) == 0, $brief($response));
$response = $recover($post[4]);
tCheck('Wiederherstellen: danach auch der Unter-Beitrag', $deleted($post[4]) == 0, $brief($response));

$remove($post[5], 'delete');
$remove($post[6], 'delete');
$response = $remove($post[5], 'deleteFinal');
tCheck('Endgültig löschen: Beitrag und Inhalte weg', $goes($response, '?action=trash&container=1') && $deleted($post[5]) === false && $one("SELECT COUNT(*) FROM `cube_content` WHERE `postId` = {$post[5]}") == 0, $brief($response));
$remove($article, 'delete');
$request("content/?action=deleteFinal&id=$article", $confirm($article));
tCheck('Endgültig löschen: Absätze gehen mit, verlinkte Seite bleibt', $deleted($article) === false && $one("SELECT COUNT(*) FROM `cube_posts` WHERE `containerId` = 2") == 0 && $deleted($page) == 0);

/* 7. Papierkorb leeren */

// Unter-Beitrag im Papierkorb, dessen Elternbeitrag aktiv ist, und umgekehrt
$remove($post[4], 'delete');
$pdo->exec("UPDATE `cube_posts` SET `deleted` = 1 WHERE `id` = {$post[8]}");
$pdo->exec("UPDATE `cube_posts` SET `parentId` = {$post[8]}, `depth` = 2 WHERE `id` = {$post[9]}");
$clear = $formWith($request($at('trash'))['html'], 'id="formClearTrash"');
$request($at('clear'), ['hash' => 'falsch'] + $clear);
tCheck('Papierkorb leeren: ohne gültigen Hash', $clear && $deleted($post[6]) == 1);
$response = $request($at('clear'), $clear);
tCheck('Papierkorb leeren', $goes($response, '?action=trash&container=1') && $deleted($post[4]) === false && $deleted($post[6]) === false, $brief($response));
tCheck('Papierkorb leeren: Elternbeitrag eines aktiven Beitrags bleibt', $deleted($post[8]) == 1 && $deleted($post[9]) == 0);
$request("{$at('trash')}&sort=title&order=asc");
tCheck('Papierkorb: Sortierung zurücksetzen', $goes($request($at('resetTrash')), '?action=trash&container=1'));

/* 8. Rechte: Person darf Artikel nur lesen und eigene löschen */

$role = tInsert($pdo, 'role', ['clientId' => $clientId, 'name' => 'Leser', 'contentView' => '["1","3"]', 'contentDeleteOwn' => '["1"]']);
$group = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => 'Leser', 'roleId' => $role]);
$readerId = tInsert($pdo, 'user', ['email' => 'ben@example.test', 'verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'firstname' => 'Ben', 'lastname' => 'Leser',
    'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1]);
$readerUgc = tInsert($pdo, 'user_group_client', ['userId' => $readerId, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
$reader = $browser($url);
$response = $signIn($reader, 'ben@example.test');
tCheck('Leser meldet sich an', $response['code'] === 302, $brief($response));
$pdo->exec("UPDATE `cube_posts` SET `createdBy` = $readerUgc WHERE `id` = {$post[11]}");
$pdo->exec("UPDATE `cube_posts` SET `workflow` = 'private' WHERE `id` = {$post[12]}");

$response = $reader($list);
tCheck('Leser: Übersicht ohne Verwaltung und fremde private Beiträge', in_array('Beitrag 10', $titles($response)) && !in_array('Beitrag 12', $titles($response)) && $tabs($response) === ['*Übersicht', 'Papierkorb'], [$titles($response), $tabs($response)]);
tCheck('Leser: Beitrag lesen', $shows($reader("content/?id={$post[10]}"), 'Text von Beitrag 10') && $tabs($reader("content/?id={$post[10]}")) === ['Übersicht', '*Inhalt', 'Papierkorb'], $tabs($reader("content/?id={$post[10]}")));
tCheck('Leser: privater Beitrag gesperrt', $reader("content/?id={$post[12]}")['code'] === 302);
tCheck('Leser: Anlegen und Bearbeiten gesperrt', $reader($at('new'))['code'] === 302 && $reader("content/?action=edit&id={$post[10]}")['code'] === 302);
tCheck('Leser: andere Beitragsart gesperrt', $reader('content/?container=2')['code'] === 302);
tCheck('Leser: Medien gesperrt', $reader('media/')['code'] === 302);
tCheck('Leser: Suchergebnisse gesperrt', $reader($at('searchResult'))['code'] === 302);
$reader("content/?action=delete&id={$post[10]}", $confirm($post[10], $reader));
$response = $reader("content/?action=delete&id={$post[11]}", $confirm($post[11], $reader));
tCheck('Leser: löscht nur eigene Beiträge', $deleted($post[10]) == 0 && $deleted($post[11]) == 1, $brief($response));
$response = $reader($at('clear'), $formWith($reader($at('trash'))['html'], 'id="formClearTrash"'));
tCheck('Leser: leert nur eigene Beiträge aus dem Papierkorb', $deleted($post[11]) === false && $deleted($post[8]) == 1, $brief($response));

/* 9. Ohne Papierkorb, Medien, allgemeine Suche, ungültige Aufrufe */

$pdo->exec("UPDATE `cube_content_container` SET `trash` = 'disabled' WHERE `id` = 1");
$response = $request("content/?action=deleteFinal&id={$post[10]}", $confirm($post[10]));
tCheck('Ohne Papierkorb: direkt endgültig gelöscht', $goes($response, '?container=1') && $deleted($post[10]) === false, $brief($response));

tInsert($pdo, 'content_container', ['id' => 4, 'clientId' => $clientId, 'type' => 'media', 'name' => 'Bilder', 'itemsPerPage' => 25, 'sort' => 'title', 'order' => 'asc', 'cachedrop' => 'disabled', 'defaultWorkflow' => $workflow, 'createdBy' => $ugcId]);
$mediaTitle = tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => 4, 'type' => 'text', 'fieldname' => 'title', 'label' => 'Titel', 'view' => 1, 'edit' => 1]);
$pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = 4')->execute([json_encode(['tabs' => ['a' => 'Inhalt'], 'fieldsets' => ['a' => ['rows' => [['headline' => null, 'blocks' => [[$mediaTitle]]]]]]])]);
$media = tInsert($pdo, 'posts', ['clientId' => $clientId, 'containerId' => 4, 'depth' => 1, 'title' => 'Bild eins', 'workflow' => 'active', 'online' => '2026-01-01 10:00:00', 'created' => '2026-01-01 10:00:00', 'createdBy' => $ugcId]);
tInsert($pdo, 'content', ['clientId' => $clientId, 'containerId' => 4, 'postId' => $media, 'fieldId' => $mediaTitle, 'fieldname' => 'title', 'type' => 'text', 'content' => 'Bild eins']);
$grid = $request('media/?container=4');
$rows = $request('media/?container=4&view=list');
tCheck('Medien: Kacheln und Liste', $shows($grid, 'Bild eins') && $shows($rows, 'Bild eins') && $grid['html'] !== $rows['html'] && $tabs($grid) === ['*Übersicht', 'Suchen', 'Felder', 'Struktur', 'Medien-Ordner bearbeiten'], $tabs($grid));
tCheck('Medien: Beitrag, Bearbeiten, Neu', $shows($request("media/?id=$media"), 'Bild eins') && $request("media/?action=edit&id=$media")['code'] === 200 && $request('media/?action=new&container=4')['code'] === 200);

tCheck('Startseite der Inhalte', $request('content/')['code'] === 200);
tCheck('Allgemeine Suche', $request('content/?action=searchGlobal')['code'] === 200 && $request('content/?action=searchGlobalReset')['code'] === 302);
tCheck('Unbekannte Aktion', str_ends_with($request('content/?action=gibtsnicht')['location'], 'dashboard/') && $request($at('structure'))['code'] === 302);
tCheck('Beitrag oder Container gibt es nicht', str_ends_with($request('content/?id=99999')['location'], 'dashboard/') && str_ends_with($request('content/?container=99999')['location'], 'dashboard/'));

/* 10. Papierkorb und Rechte über die Adresse, Datenbankfehler */

$pdo->exec("UPDATE `cube_content_container` SET `trash` = 'enabled' WHERE `id` = 1");
$notice = 'es wurde nichts geändert';
$data = $form($request("content/?action=edit&id={$post[7]}")['html'], 'content');
$formDelete = $confirm($post[7]);
$pdo->exec("UPDATE `cube_posts` SET `deleted` = 1 WHERE `id` = {$post[7]}");
$response = $request("content/?action=edit&id={$post[7]}", ['content' => [$post[7] => [$field[1]['title'] => 'Trotzdem']] + $data['content']] + $data);
tCheck('Papierkorb: Beitrag lässt sich nicht bearbeiten', $goes($response, "?id={$post[7]}") && $goes($request("content/?action=edit&id={$post[7]}"), "?id={$post[7]}") && $pdo->query("SELECT `title` FROM `cube_posts` WHERE `id` = {$post[7]}")->fetchColumn() !== 'Trotzdem', $brief($response));
$recover($post[7]);
tCheck('Suche: Maske nur mit Recht', $goes($reader($at('search')), '?container=1'));

$failing('Löschen', 'posts', 'UPDATE', fn() => $request("content/?action=delete&id={$post[7]}", $formDelete), 302, '');
$response = $request("content/?id={$post[7]}");
tCheck('Löschen: Hinweis nach einem Datenbankfehler, nur einmal', $shows($response, $notice) && !$shows($request("content/?id={$post[7]}"), $notice) && $deleted($post[7]) == 0);
$remove($post[7], 'delete');
$failing('Wiederherstellen', 'posts', 'UPDATE', fn() => $recover($post[7]), 302, '');
tCheck('Wiederherstellen: Hinweis', $shows($request("content/?id={$post[7]}"), $notice) && $deleted($post[7]) == 1);
$failing('Endgültig löschen', 'posts', 'DELETE', fn() => $request("content/?action=deleteFinal&id={$post[7]}", $confirm($post[7])), 302, '');
$failing('Papierkorb leeren', 'posts', 'DELETE', fn() => $request($at('clear'), $formWith($request($at('trash'))['html'], 'id="formClearTrash"')), 302, '');
tCheck('Papierkorb leeren: Hinweis', $shows($request($at('trash')), $notice) && $deleted($post[7]) == 1);

// Eingaben gelten nur für den Beitrag der Adresse
$title = fn(int $id) => $one("SELECT `title` FROM `cube_posts` WHERE `id` = $id");
$count = $one('SELECT COUNT(*) FROM `cube_posts`');
$data = $form($request($at('new'))['html'], 'content');
$response = $request($at('new'), ['content' => [$post[1] => [$field[1]['title'] => 'Untergeschoben']]] + $data);
tCheck('Neu: keine Eingaben zu einem vorhandenen Beitrag', $goes($response, '?action=new&container=1') && $one('SELECT COUNT(*) FROM `cube_posts`') == $count && $title($post[1]) === 'Beitrag 01', $brief($response));
$data = $form($request("content/?action=edit&id={$post[1]}")['html'], 'content');
$request("content/?action=edit&id={$post[1]}", ['content' => [$post[2] => [$field[1]['title'] => 'Untergeschoben']]] + $data);
tCheck('Bearbeiten: keine Eingaben zu einem anderen Beitrag', $title($post[2]) === 'Beitrag 02' && $title($post[1]) !== 'Untergeschoben', $title($post[1]));

$log = tLog('/TESTFEHLER/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
