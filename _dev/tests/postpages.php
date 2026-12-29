<?php

/* Beiträge und Medien-Einträge: HTML und Weiterleitungen aller Seiten, Zeichen für Zeichen mit postpages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\postpages.php neu
// schreibt postpages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Was gespeichert wird, prüfen content.php, site.php und versions.php, die Eingabefelder je Feldtyp contentedit.php.
include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';

/* Beispieldaten */

$time = ['created' => '2026-01-02 03:04:05', 'createdBy' => $ugcId];
$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'visible'");
$pdo->exec("UPDATE `cube_content_container` SET `trash` = 'enabled', `export` = 'json', `itemsPerPage` = 10, `sort` = 'title', `order` = 'asc', `icon` = 'photo.svg', `versionControl` = 'optional', `versionControlDefault` = 'new', `maxVersions` = '10' WHERE `id` = 1");
$pdo->exec("UPDATE `cube_content_container` SET `parentId` = 1, `depth` = 2 WHERE `id` = 2");
$pdo->exec("UPDATE `cube_fields` SET `selectItems` = NULL, `notEmpty` = 1 WHERE `fieldname` = 'title' AND `containerId` = 1");

$container = fn(string $name, array $data = []) => tInsert($pdo, 'content_container', $data + $time + ['clientId' => $clientId, 'type' => 'content', 'name' => $name, 'depth' => 1, 'itemsPerPage' => 25, 'sort' => 'title', 'order' => 'asc', 'visibility' => 'visible']);
$hidden = $container('Ausgeblendet', ['visibility' => 'hidden']);
$empty = $container('Leer <b>');
$noWorkflow = $container('Ohne Workflow', ['trash' => 'enabled']);
$media = $container('Bilder', ['type' => 'media', 'defaultWorkflow' => $workflow, 'trash' => 'enabled', 'export' => 'json']);
$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);
$foreign = $container('Fremd', ['clientId' => $second]);

$add = fn(int $containerId, string $type, string $fieldname, array $settings = []) => tInsert($pdo, 'fields', $settings + ['clientId' => $clientId, 'containerId' => $containerId, 'type' => $type, 'fieldname' => $fieldname, 'label' => ucfirst($fieldname), 'view' => 1, 'edit' => 1]);
$arrange = fn(int $containerId, array $tabs) => $pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = ?')->execute([json_encode(['tabs' => array_combine(array_keys($tabs), array_map(fn($key) => "Tab $key", array_keys($tabs))), 'fieldsets' => array_map(fn($ids) => ['rows' => [['headline' => null, 'blocks' => [$ids]]]], $tabs)]), $containerId]);
$mediaTitle = $add($media, 'text', 'title');
$mediaFile = $add($media, 'upload', 'file');
$arrange($media, ['a' => [$mediaTitle, $mediaFile]]);
$plainTitle = $add($noWorkflow, 'text', 'title');
$arrange($noWorkflow, ['a' => [$plainTitle]]);
$arrange(1, ['a' => array_values(array_diff_key($field[1], ['workflow' => 0])), 'b' => [$field[1]['workflow']]]);

// Beiträge in jedem Status
$post = [];
foreach( range(1, 12) as $i ) {
    $post[$i] = $create(1, sprintf('Beitrag %02d', $i));
}
$state = fn(int $id, string $set) => $pdo->exec("UPDATE `cube_posts` SET $set WHERE `id` = $id");
$state($post[2], "`workflow` = 'draft'");
$state($post[3], "`workflow` = 'inactive', `title` = NULL");
$state($post[4], "`workflow` = 'private'");
$state($post[5], "`online` = '2099-01-01 10:00:00'");
$state($post[6], "`online` = NULL");
$state($post[7], "`offline` = '2026-01-02 10:00:00'");
$state($post[8], "`parentId` = {$post[1]}, `depth` = 2, `changed` = '2026-02-03 04:05:06', `changedBy` = $ugcId");
$state($post[9], "`deleted` = 1");
$state($post[10], "`deleted` = 1, `parentId` = {$post[9]}, `depth` = 2");
$foreignPost = tInsert($pdo, 'posts', ['clientId' => $second, 'containerId' => $foreign, 'depth' => 1, 'title' => 'Fremd', 'workflow' => 'active'] + $time);
$hiddenPost = tInsert($pdo, 'posts', ['clientId' => $clientId, 'containerId' => $hidden, 'depth' => 1, 'title' => 'Versteckt', 'workflow' => 'active'] + $time);
$plainPost = tInsert($pdo, 'posts', ['clientId' => $clientId, 'containerId' => $noWorkflow, 'depth' => 1, 'title' => 'Ohne Workflow', 'workflow' => 'active'] + $time);
$images = [];
foreach( ['Bild eins', 'Bild <zwei>'] as $i => $title ) {
    $images[$i] = tInsert($pdo, 'posts', ['clientId' => $clientId, 'containerId' => $media, 'depth' => 1, 'title' => $title, 'workflow' => 'active', 'online' => '2026-01-01 10:00:00'] + $time);
    tInsert($pdo, 'content', ['clientId' => $clientId, 'containerId' => $media, 'postId' => $images[$i], 'fieldId' => $mediaTitle, 'fieldname' => 'title', 'type' => 'text', 'content' => $title]);
}

// Personen: Rita darf alles in Artikeln und Seiten, Leo nur lesen und eigene löschen, Nina legt nur an, Udo hat nur Medien
$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$person = function(string $name, array $rights) use ( $pdo, $account, $clientId, $browser, $url, $signIn ): array {
    $role = tInsert($pdo, 'role', $rights + ['clientId' => $clientId, 'name' => "Rolle $name"]);
    $group = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => "Gruppe $name", 'roleId' => $role]);
    $user = tInsert($pdo, 'user', $account + ['email' => "$name@example.test", 'firstname' => ucfirst($name)]);
    $ugc = tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
    $request = $browser($url);
    tCheck("Anmeldung $name", $signIn($request, "$name@example.test")['code'] === 302);
    return [$request, $ugc, $user];
};
$both = json_encode(['1', '3']);
[$rita, $ritaUgc, $ritaId] = $person('rita', ['contentView' => $both, 'contentNew' => $both, 'contentEdit' => $both, 'contentDelete' => $both, 'contentSearchLocal' => $both, 'contentSearchGlobal' => 1]);
[$leo, $leoUgc] = $person('leo', ['contentView' => $both, 'contentDeleteOwn' => '["1"]']);
[$nina] = $person('nina', ['contentView' => '["1"]', 'contentNew' => '["1"]', 'adminContentEdit' => 1]);
[$udo] = $person('udo', ['mediaView' => json_encode([(string)$media]), 'mediaEdit' => json_encode([(string)$media])]);
$super = $browser($url);
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$signIn($super, 'super@example.test');
$state($post[11], "`createdBy` = $leoUgc");

/* Seiten abrufen */

$get = function(string $name, callable $browse, string $path, ?array $post = null) use ( $case ): void {
    $response = $browse($path, $post);
    // Zufälliges, Prüfsummen und der heutige Tag ändern sich bei jedem Lauf
    $response['html'] = preg_replace([
        '~new-[0-9a-f]{10}~', '~(name="state(?:Accept)?" value=")[^"]*"~', '~(preview|hash=)[0-9a-f]{64}~', '~'. date('d\.m\.Y') .',? \d\d:\d\d~', '~"created": "[^"]*"~'
    ], ['new-[zufall]', '$1[stand]"', '$1[hash]', '[jetzt]', '"created": "[jetzt]"'], $response['html']);

    // Neue Beiträge haben zufällige Kennungen: durchnummerieren
    if( str_contains($path, 'action=new') ) {
        preg_match_all('~(?<=data-tab=")[0-9a-f]{32}(?=")|(?<=\b_)[0-9a-f]{8}\b~', $response['html'], $m);
        foreach( array_values(array_unique($m[0])) as $i => $random ) {
            $response['html'] = str_replace($random, "[kennung$i]", $response['html']);
        }
    }
    $case($name, $response);
};
$list = 'content/?container=1';
$at = fn(string $action, int $containerId = 1) => "content/?action=$action&container=$containerId";
$view = fn(int $id) => "content/?id=$id";
$edit = fn(int $id) => "content/?action=edit&id=$id";

/* 1. Übersicht */

$get('Startseite der Beiträge', $request, 'content/');
$get('Startseite der Medien', $request, 'media/');
$get('Übersicht', $request, $list);
foreach( ['active', 'inactive', 'planned', 'unplanned', 'expired', 'draft', 'quatsch'] as $filter ) {
    $get("Übersicht: Filter $filter", $request, "$list&filter=$filter");
}
$get('Übersicht: Einträge pro Seite', $request, "$list&items=25");
$get('Übersicht: Sortierung', $request, "$list&sort=title&order=desc");
$get('Übersicht: gemerkte Sortierung', $request, $list);
$get('Übersicht: ungültige Sortierung', $request, "$list&sort=clientId");
$get('Übersicht: zurücksetzen', $request, $at('resetOverview'));
$pdo->exec("UPDATE `cube_posts` SET `parentId` = NULL WHERE `id` = {$post[8]}");
$get('Übersicht: Seite 2 aus der Seitenzahl', $request, "$list&page=2&filter=active");
$get('Übersicht: Seite 1', $request, "$list&page=1&sort=id&order=desc");
$request($at('resetOverview'));
$pdo->exec("UPDATE `cube_posts` SET `parentId` = {$post[1]} WHERE `id` = {$post[8]}");
$request("ajax/ajax.php?action=tree&area=content&id={$post[1]}&container=1");
$get('Übersicht: ohne Beiträge und Struktur', $request, "content/?container=$empty");
$get('Übersicht: ohne Workflow', $request, "content/?container=$noWorkflow");
$get('Übersicht: ausgeblendeter Container', $request, "content/?container=$hidden");
$get('Übersicht: fremder Container', $request, "content/?container=$foreign");
$get('Übersicht: unbekannter Container', $request, 'content/?container=999999');
$get('Übersicht: Export nicht erlaubt', $request, 'content/?container=2&export=json');
$get('Übersicht: Spalten ohne Formular', $request, $at('columns'));

/* 2. Suche */

$get('Suche: Maske', $request, $at('search'));
$get('Suchergebnisse ohne Suche', $request, $at('searchResult'));
$find = fn(string $value) => ['submitForm' => 1, 'search' => ['abcde1' => ['fghij1' => ['condition' => 'include', 'field' => 'title', 'operator' => 'like', 'value' => $value]]]];
$get('Suche: leer', $request, $at('search'), $find(''));
$get('Suche: ohne Felder', $request, $at('search'), ['submitForm' => 1]);
$get('Suche: abgeschickt', $request, $at('search'), $find('Beitrag 1'));
$get('Suchergebnisse', $request, $at('searchResult'));
$get('Suchergebnisse: Filter ohne Treffer', $request, "{$at('searchResult')}&filter=draft");
$get('Suchergebnisse: Sortierung', $request, "{$at('searchResult')}&sort=id&order=desc");
$get('Suche: letzte Suche in der Maske', $request, $at('search'));
$get('Suche: Reiter am Beitrag', $request, $view($post[1]));
$get('Suche: zurücksetzen', $request, $at('resetSearch'));
$get('Allgemeine Suche', $request, 'content/?action=searchGlobal&s=Beitrag');
$get('Allgemeine Suche: Medien', $request, 'media/?action=searchGlobal&s=Bild');
$get('Allgemeine Suche: zurücksetzen', $request, 'content/?action=searchGlobalReset');

/* 3. Beitrag lesen */

foreach( [1 => 'aktiv', 2 => 'Entwurf', 3 => 'inaktiv ohne Titel', 4 => 'privat', 5 => 'geplant', 6 => 'ungeplant', 7 => 'abgelaufen', 9 => 'im Papierkorb', 10 => 'im Papierkorb, Elternbeitrag auch'] as $i => $name ) {
    $get("Lesen: $name", $request, $view($post[$i]));
}
$get('Lesen: Absätze und Verknüpfungen', $request, $view($article));
$request("ajax/ajax.php?action=tab&area=content&container=1&post={$post[1]}&tab=b");
$get('Lesen: zweiter Tab', $request, $view($post[1]));
$get('Lesen: Container ohne Workflow', $request, $view($plainPost));
$get('Lesen: unbekannter Beitrag', $request, $view(999999));
$get('Lesen: fremder Beitrag', $request, $view($foreignPost));
$get('Lesen: ausgeblendeter Container', $request, $view($hiddenPost));
$get('Relationen', $request, "content/?action=relation&id=$article");
$get('Relationen: keine', $request, "content/?action=relation&id={$post[1]}");
$get('Export: ein Beitrag', $request, "content/?action=export&type=json&id={$post[1]}");
$get('Export: Beitrag im Papierkorb', $request, "content/?action=export&type=json&id={$post[9]}");
$get('Papierkorb', $request, $at('trash'));
$get('Papierkorb: Sortierung', $request, "{$at('trash')}&sort=title&order=asc");
$get('Papierkorb: zurücksetzen', $request, $at('resetTrash'));
$get('Papierkorb: leer', $request, $at('trash', 2));
$get('Papierkorb leeren ohne Formular', $request, $at('clear'));

/* 4. Neu und Bearbeiten */

$get('Neu', $request, $at('new'));
$get('Neu: ohne Struktur', $request, $at('new', $empty));
$get('Neu: ohne Workflow', $request, $at('new', $noWorkflow));
$get('Bearbeiten', $request, $edit($post[1]));
$get('Bearbeiten: Absätze', $request, $edit($article));
$get('Bearbeiten: ohne Workflow', $request, $edit($plainPost));
$get('Bearbeiten: im Papierkorb', $request, $edit($post[9]));
$get('Bearbeiten: erst auschecken', $request, $edit($page));

// Formular öffnen, Angaben ändern, abschicken
$send = function(string $name, callable $browse, string $path, array $values, array $other = []) use ( $form, $get, $set ): void {
    $data = $form($browse($path)['html'], 'content') ?? [];
    foreach( $data['content'] ?? [] as $key => $fields ) {
        foreach( $values as $fieldId => $value ) {
            $set($data['content'][$key], $fieldId, $value);
        }
    }
    $get($name, $browse, $path, $other + $data);
};
$wrong = [$field[1]['title'] => 'Titel <neu>', $field[1]['url'] => ''];
$send('Neu: Eingabefehler', $request, $at('new'), $wrong);
$send('Neu: falscher Hash', $request, $at('new'), $wrong, ['hash' => 'x']);
$send('Neu: anderer Container', $request, $at('new'), $wrong, ['id' => '2']);
$send('Bearbeiten: Eingabefehler', $request, $edit($post[1]), $wrong);
$send('Bearbeiten: falscher Hash', $request, $edit($post[1]), $wrong, ['hash' => 'x']);
$send('Bearbeiten: andere ID', $request, $edit($post[1]), $wrong, ['id' => (string)$post[2]]);
$data = $form($request($edit($post[12]))['html'], 'content');
$pdo->exec("UPDATE `cube_content` SET `content` = 'Fremde Änderung' WHERE `postId` = {$post[12]} AND `fieldname` = 'text'");
$pdo->exec("UPDATE `cube_posts` SET `changed` = '2026-03-04 05:06:07', `changedBy` = $ritaUgc WHERE `id` = {$post[12]}");
$get('Bearbeiten: inzwischen geändert', $request, $edit($post[12]), $data);
$pdo->exec("UPDATE `cube_posts` SET `changed` = '2026-03-04 05:06:08', `changedBy` = $ugcId WHERE `id` = {$post[12]}");
$get('Bearbeiten: inzwischen selbst geändert', $request, $edit($post[12]), $data);

/* 5. Versionen */

$get('Versionen: keine', $request, "content/?action=versions&id={$post[1]}");
$send('Bearbeiten: gespeichert, bisheriger Stand gesichert', $request, $edit($post[1]), [$field[1]['title'] => 'Beitrag 01 neu', $field[1]['text'] => 'Anderer Text'], ['newVersion' => 1]);
$pdo->exec("UPDATE `cube_post_version` SET `changed` = '2026-04-05 06:07:08'");
$get('Versionen: Liste', $request, "content/?action=versions&id={$post[1]}");
$get('Versionen: eine Version', $request, "content/?action=version&version=1&id={$post[1]}");
$get('Versionen: unbekannte Version', $request, "content/?action=version&version=99&id={$post[1]}");
$get('Versionen: wiederherstellen', $request, "{$edit($post[1])}&version=1");
$get('Versionen: unbekannte wiederherstellen', $request, "{$edit($post[1])}&version=99");
$get('Versionen: Reiter am Beitrag', $request, $view($post[1]));
$get('Versionen: Leo, ohne Wiederherstellen', $leo, "content/?action=version&version=1&id={$post[1]}");

/* 6. Auschecken und Freigabe (Container 3) */

$get('Auschecken: Beitrag', $request, $view($page));
$action($page, 'checkout');
$get('Auschecken: eigene Kopie, noch leer', $request, $view($page));
$get('Auschecken: fremde Kopie', $rita, $view($page));
$get('Auschecken: fremde Kopie bearbeiten', $rita, $edit($page));
$get('Auschecken: Kopie bearbeiten', $request, $edit($page));
$send('Auschecken: Kopie, Eingabefehler', $request, $edit($page), [$field[3]['url'] => '']);
$send('Auschecken: Kopie speichern', $request, $edit($page), [$field[3]['title'] => 'Seite neu', $field[3]['text'] => 'Neuer Text']);
$get('Auschecken: Kopie mit Änderungen', $request, $view($page));
$get('Auschecken: geänderte Kopie bearbeiten', $request, $edit($page));
$pdo->exec("UPDATE `cube_posts` SET `changed` = '2026-05-06 07:08:09', `changedBy` = $ritaUgc, `url` = 'seite-anders' WHERE `id` = $page");
$get('Auschecken: Beitrag inzwischen geändert', $request, $view($page));
$case('Auschecken: Einchecken abgelehnt', ['html' => preg_replace(['~(name="stateAccept" value=")[^"]*"~', '~'. date('d\.m\.Y') .',? \d\d:\d\d~'], ['$1[stand]"', '[jetzt]'], ( $answer = $action($page, 'checkin') )['html'])] + $answer);
$pdo->exec("UPDATE `cube_posts` SET `url` = 'seite', `changed` = NULL, `changedBy` = NULL WHERE `id` = $page");
$get('Freigabe: unbekannte Aktion', $request, $view($page), ['approvalAction' => 'quatsch'] + ( $form($request($view($page))['html'], 'approvalAction') ?? [] ));
$case('Freigabe: eingereicht', $action($page, 'checkin'));
$get('Freigabe: eigene Anfrage, selbst prüfen', $request, $view($page));
$get('Freigabe: Rita sieht nur den Hinweis', $rita, $view($page));
$case('Freigabe: ablehnen ohne Begründung', ['html' => preg_replace('~'. date('d\.m\.Y') .',? \d\d:\d\d~', '[jetzt]', ( $answer = $action($page, 'reject') )['html'])] + $answer);
$case('Freigabe: zurück zur Überarbeitung', $action($page, 'return', ['approvalComment' => 'Bitte <kürzen>']));
$get('Freigabe: zurückgegeben', $request, $view($page));
$action($page, 'checkin');
$case('Freigabe: zugestimmt', $action($page, 'approve'));
$get('Freigabe: danach', $request, $view($page));

/* 7. Medien */

$get('Medien: Kacheln', $request, "media/?container=$media");
$get('Medien: Liste', $request, "media/?container=$media&view=list");
$get('Medien: Liste gemerkt', $request, "media/?container=$media");
$get('Medien: Ordner über content/ geöffnet', $request, "content/?container=$media");
$get('Medien: lesen', $request, "media/?id={$images[1]}");
$get('Medien: bearbeiten', $request, "media/?action=edit&id={$images[1]}");
$get('Medien: neu', $request, "media/?action=new&container=$media");
$get('Medien: Suche', $request, "media/?action=search&container=$media");
$get('Medien: Udo', $udo, "media/?container=$media");
$get('Medien: Udo liest', $udo, "media/?id={$images[0]}");
$get('Medien: Udo, Beiträge', $udo, $list);
$get('Medien: Udo, neu', $udo, "media/?action=new&container=$media");

/* 8. Rechte */

$pages = ['Startseite' => 'content/', 'Übersicht' => $list, 'Papierkorb' => $at('trash'), 'Suche' => $at('search'), 'Neu' => $at('new'), 'Lesen' => $view($post[2]), 'Eigener Beitrag' => $view($post[11]), 'Privater Beitrag' => $view($post[4]), 'Gelöschter Beitrag' => $view($post[9]), 'Bearbeiten' => $edit($post[2]), 'Relationen' => "content/?action=relation&id=$article", 'Auschecken' => $view($page), 'Container ohne Recht' => 'content/?container=2', 'Allgemeine Suche' => 'content/?action=searchGlobal', 'Medien' => 'media/'];
foreach( ['Rita' => $rita, 'Leo' => $leo, 'Nina' => $nina, 'Superadmin' => $super, 'Abgemeldet' => $browser($url)] as $name => $browse ) {
    foreach( $pages as $title => $path ) {
        $get("$name: $title", $browse, $path);
    }
}

/* 9. Löschen und Wiederherstellen */

$press = function(string $name, callable $browse, int $id, array $change = []) use ( $forms, $get, $view ): void {
    $html = $browse($view($id))['html'];
    foreach( $forms($html) as $data ) {
        if( isset($data['submitForm'], $data['hash']) ) {
            $get($name, $browse, 'content/?action='. ( str_contains($html, 'id="lightboxDelete"') ? 'delete' : 'deleteFinal' ) ."&id=$id", $change + $data);
            return;
        }
    }
    tCheck("Formular für $name", false);
};
$press('Löschen: falscher Hash', $request, $post[2], ['hash' => 'x']);
$press('Löschen', $request, $post[2]);
$press('Löschen: endgültig', $request, $post[2]);
$recover = $form($request($view($post[9]))['html'], 'recover');
$get('Wiederherstellen: falscher Hash', $request, $view($post[9]), ['hash' => 'x'] + $recover);
$get('Wiederherstellen', $request, $view($post[9]), $recover);
$get('Wiederherstellen: danach im Beitrag', $request, $view($post[9]));

/* 10. Ungültige Aufrufe */

$get('Unbekannte Aktion', $request, 'content/?action=gibtsnicht');
foreach( ['structure', 'edit', 'delete', 'versions', 'export'] as $name ) {
    $get("Aktion $name ohne Beitrag", $request, $at($name));
}
$get('Aktion new ohne Container', $request, 'content/?action=new');
$get('Löschen ohne Formular', $request, "content/?action=delete&id={$post[1]}");
$get('Aktion trash mit Beitrag', $request, "content/?action=trash&id={$post[1]}");

// Kopf und Navigation wiederholen sich: nur beim ersten Mal ausgeben
$known = [];
foreach( $cases as $name => $html ) {
    $position = strpos($html, '<div class="page">');
    if( $position !== false ) {
        $top = substr($html, 0, $position);
        if( isset($known[$top]) ) {
            $cases[$name] = "200\n[Kopf und Navigation wie in: {$known[$top]}]\n". substr($html, $position);
        }
        $known[$top] ??= $name;
    }
}

$compare('postpages');
