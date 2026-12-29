<?php

/* Bereich Template-Ordner: HTML und Weiterleitungen jeder Seite, Zeichen für Zeichen mit templatefolderpages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\templatefolderpages.php neu
// schreibt templatefolderpages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Was gespeichert wird, prüft templatefolders.php. Hier geht es nur darum, was die Seiten anzeigen.
include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';

/* Beispieldaten */

$time = ['created' => '2026-01-02 03:04:05', 'createdBy' => $ugcId];
$folder = fn(string $name, array $data = []) => tInsert($pdo, 'template_container', $data + $time + ['clientId' => $clientId, 'name' => $name, 'depth' => 1, 'itemsPerPage' => 25, 'sort' => 'filename', 'visibility' => 'visible']);

$top = $folder('Oben <b> & "mehr"', ['comment' => "Zeile 1 <i>\nZeile 2", 'itemsPerPage' => 50, 'sort' => 'createdBy', 'order' => 'desc', 'trash' => 'enabled', 'recoverable' => 7,
    'versionControl' => 'optional', 'versionControlDefault' => 'new', 'maxVersions' => 50, 'caching' => 'enabled', 'cachetime' => 1621, 'cacheChange' => 1, 'cachedrop' => 'optional', 'cachedropDefault' => 'keep', 'changed' => '2026-02-03 14:05:06', 'changedBy' => $ugcId, 'version' => 4]);
$middle = $folder('Mitte', ['parentId' => $top, 'depth' => 2, 'visibility' => 'hidden', 'versionControl' => 'forced', 'caching' => 'enabled', 'cachetime' => 1, 'cachedrop' => 'forced']);
$bottom = $folder('Unten', ['parentId' => $middle, 'depth' => 3, 'caching' => 'enabled', 'cachetime' => 525600, 'cachedrop' => 'disabled']);
$folder('Ändern', ['parentId' => $top, 'depth' => 2]);
$short = $folder('Kurz', ['caching' => 'enabled', 'cachetime' => 45]);
$empty = $folder('Ohne Dauer', ['caching' => 'enabled', 'cachetime' => null]);
$lone = $folder('Einzeln', ['visibility' => 'hidden']);

// Benutzer: Nina darf nur anlegen, Emil nur bearbeiten, Dora nur löschen, Udo hat gar keinen Zugriff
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

[$nina] = $person('nina', ['adminTemplateNew' => 1]);
[$emil, $emilUgc] = $person('emil', ['adminTemplateEdit' => 1]);
[$dora] = $person('dora', ['adminTemplateDelete' => 1]);
[$udo] = $person('udo', ['adminRoleEdit' => 1]);
$super = $browser($url);
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$signIn($super, 'super@example.test');

// Geändert von jemandem, dessen Zugang gelöscht ist
$gone = tInsert($pdo, 'user_group_client', ['userId' => $userId, 'groupId' => $admin['groupId'], 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent', 'deleted' => 1]);
$pdo->exec("UPDATE `cube_template_container` SET `createdBy` = $gone, `changed` = '2026-02-04 10:00:00', `changedBy` = $emilUgc WHERE `id` = $middle");

/* Seiten abrufen */

$get = fn(string $name, callable $browse, string $query = '', ?array $post = null) => $case($name, $browse('settingsTemplate/'. $query, $post));

// Formular öffnen, Angaben ändern, abschicken
$send = function(string $name, callable $browse, string $query, array $values) use ( $form, $case ): void {
    $post = $form($browse('settingsTemplate/'. $query)['html'], 'submitForm') ?? [];
    $post['templateContainer'] = $values + ( $post['templateContainer'] ?? [] );
    $case($name, $browse('settingsTemplate/'. $query, $post));
};

// Formular einer Seite mit dieser Aktion abschicken, z.B. "delete" oder "recover"
$press = function(string $name, callable $browse, string $page, string $target, array $change = []) use ( $forms, $case ): void {
    $wanted = $target === 'recover' ? 'recover' : 'submitForm';
    foreach( $forms($browse('settingsTemplate/'. $page)['html']) as $post ) {
        if( isset($post[$wanted], $post['hash']) ) {
            $case($name, $browse('settingsTemplate/'. ( $target === 'recover' ? $page : "?action=$target" ), $change + $post));
            return;
        }
    }
    tCheck("Formular für $name", false);
};

/* 1. Übersicht: Baum und Filter */

$get('Übersicht', $request);
$ajax = fn(string $name, int $id, string $set = 'open') => $case($name, $request("ajax/ajax.php?action=toggleItem&area=settingsTemplate&set=$set&id=$id"));
$ajax('Aufklappen', $top);
$ajax('Aufklappen: zweite Ebene', $middle);
$ajax('Aufklappen: ohne Unterordner', $lone);
$ajax('Aufklappen: gibt es nicht', 999999);
$get('Übersicht aufgeklappt', $request);
$get('Aufgeklappt, absteigend nach Sichtbarkeit', $request, '?sort=visibility&order=desc');
$ajax('Zuklappen', $middle, 'close');
$get('Übersicht teilweise zugeklappt', $request);
$get('Übersicht zurücksetzen', $request, '?action=resetOverview');
foreach( ['visible', 'hidden', 'quatsch'] as $filter ) {
    $get("Filter $filter", $request, "?filter=$filter");
}
$get('Sortiert nach id', $request, '?sort=id&filter=visible');
$request('settingsTemplate/?action=resetOverview');

/* 2. Lesen, neu, bearbeiten */

$get('Lesen: alle Angaben, Unterordner', $request, "?id=$top");
$get('Lesen: mit Eltern-Ordner, gelöschter Ersteller', $request, "?id=$middle");
$get('Lesen: ohne Unterordner', $request, "?id=$bottom");
$get('Lesen: Cache-Dauer unter einer Stunde', $request, "?id=$short");
$get('Lesen: Cache ohne Dauer', $request, "?id=$empty");
$get('Neu', $request, '?action=new');
$get('Bearbeiten: alle Angaben', $request, "?action=edit&id=$top");
$get('Bearbeiten: mit Eltern-Ordner', $request, "?action=edit&id=$middle");
$send('Neu: Fehler, Eingaben bleiben', $request, '?action=new', ['name' => '', 'comment' => str_repeat('x', 1001), 'itemsPerPage' => '100', 'sort' => 'changed', 'order' => 'desc', 'visibility' => 'visible', 'parent' => (string)$middle, 'trash' => 'enabled', 'recoverable' => '15',
    'versionControl' => 'forced', 'versionControlDefault' => 'new', 'maxVersions' => '100', 'caching' => 'enabled', 'cachetime' => '999999', 'cacheChange' => '1', 'cachedrop' => 'optional', 'cachedropDefault' => 'keep']);
$send('Bearbeiten: Name vergeben', $request, "?action=edit&id=$lone", ['name' => 'MITTE', 'comment' => '<Neu>']);

/* 3. Benutzer ohne Admin-Status, Superadmin */

foreach( ['Nina' => $nina, 'Emil' => $emil, 'Dora' => $dora] as $name => $browse ) {
    $get("$name: Übersicht", $browse);
    $get("$name: lesen", $browse, "?id=$lone");
    $get("$name: neu", $browse, '?action=new');
    $get("$name: bearbeiten", $browse, "?action=edit&id=$lone");
}
$get('Udo: Übersicht', $udo);
$get('Superadmin: Übersicht', $super);

/* 4. Suche */

$get('Suchergebnisse ohne Suche', $request, '?action=searchResult');
$get('Suche', $request, '?action=search');
$get('Suche: leer abgeschickt', $request, '?action=search', ['submitForm' => 1]);
$search = fn(string $value) => ['submitForm' => 1, 'search' => ['abcde1' => ['fghij1' => ['condition' => 'include', 'field' => 'name', 'operator' => 'in', 'value' => $value]]]];
$get('Suche: abgeschickt', $request, '?action=search', $search('Mitte, Unten, Einzeln'));
$get('Suchergebnisse', $request, '?action=searchResult');
$get('Suche: gespeicherte Suche', $request, '?action=search');
$get('Übersicht mit aktiver Suche', $request);
$get('Lesen mit aktiver Suche', $request, "?id=$lone");
$get('Neu mit aktiver Suche', $request, '?action=new');
$get('Suchergebnisse: Reihenfolge', $request, '?action=searchResult&sort=name&order=desc');
$get('Suchergebnisse: bleibt sortiert', $request, '?action=searchResult');
$get('Suche: ohne Treffer abgeschickt', $request, '?action=search', $search('Gibt es nicht'));
$get('Suchergebnisse: keine Treffer', $request, '?action=searchResult');
$get('Suche zurücksetzen', $request, '?action=resetSearch');
$get('Suchergebnisse nach dem Zurücksetzen', $request, '?action=searchResult');

/* 5. Papierkorb */

$get('Papierkorb: leer', $request, '?action=trash');
foreach( [$bottom, $lone, $middle] as $i => $id ) {
    $pdo->exec("UPDATE `cube_template_container` SET `deleted` = 1, `changed` = '2026-03-0". ( $i + 1 ) ." 10:00:00', `changedBy` = $ugcId WHERE `id` = $id");
}
$get('Papierkorb', $request, '?action=trash');
$get('Papierkorb: nach Name', $request, '?action=trash&sort=name&order=asc');
$get('Papierkorb: Eltern-Ordner auch gelöscht', $request, "?id=$bottom");
$get('Papierkorb: mit Unterordner', $request, "?id=$middle");
$get('Papierkorb: einzelner Ordner', $request, "?id=$lone");
$get('Papierkorb: Ordner bearbeiten', $request, "?action=edit&id=$lone");
$get('Übersicht mit Papierkorb', $request);
$get('Neu mit Papierkorb', $request, '?action=new');
foreach( ['Nina' => $nina, 'Emil' => $emil, 'Dora' => $dora] as $name => $browse ) {
    $get("$name: Papierkorb", $browse, '?action=trash');
    $get("$name: Ordner im Papierkorb", $browse, "?id=$lone");
}

$same = $folder('Einzeln');
$press('Wiederherstellen: Name vergeben', $request, "?id=$lone", 'recover');
$pdo->exec("DELETE FROM `cube_template_container` WHERE `id` = $same");
$press('Wiederherstellen: falscher Hash', $request, "?id=$lone", 'recover', ['hash' => 'x']);
$press('Wiederherstellen', $request, "?id=$lone", 'recover');
$press('Löschen: falscher Hash', $request, "?id=$lone", 'delete', ['hash' => 'x']);
$press('Löschen', $request, "?id=$lone", 'delete');
$press('Endgültig löschen', $request, "?id=$lone", 'deleteFinal');
$press('Papierkorb leeren: falscher Hash', $request, '?action=trash', 'clear', ['hash' => 'x']);
$get('Papierkorb zurücksetzen', $request, '?action=resetTrash');
$press('Papierkorb leeren', $request, '?action=trash', 'clear');

/* 6. Sortieren und blättern */

for( $i = 1; $i <= 110; $i++ ) {
    $folder(sprintf('Viele %03d', $i));
}
$get('Seite 1 von mehreren', $request);
$get('Seite 3, 10 Einträge, absteigend nach ID', $request, '?items=10&page=3&sort=id&order=desc');
$get('Einstellungen bleiben beim nächsten Aufruf', $request);
$get('Seite 1 leitet um', $request, '?page=1&sort=id&filter=visible');
$get('Seite, die es nicht gibt', $request, '?page=99');
$get('Übersicht zurücksetzen nach dem Blättern', $request, '?action=resetOverview');
$get('Unerlaubte Anzahl', $request, '?items=7&action=');
$get('Unerlaubtes Sortierfeld', $request, '?sort=comment');
$get('Unerlaubte Reihenfolge', $request, '?order=x');

/* 7. Ungültige Aufrufe */

$get('Unbekannte Aktion', $request, '?action=gibtesnicht');
$get('Unbekannte ID', $request, '?id=999999');
$get('Ungültige ID', $request, '?id=1x');
$get('Bearbeiten ohne ID', $request, '?action=edit');
$get('Löschen ohne Formular', $request, '?action=delete');
$get('Abgemeldet', $browser($url));

$compare('templatefolderpages');
