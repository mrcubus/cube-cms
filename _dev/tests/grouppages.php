<?php

/* Bereich Gruppen: HTML und Weiterleitungen jeder Seite, Zeichen für Zeichen mit grouppages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\grouppages.php neu
// schreibt grouppages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Was gespeichert wird, prüft groups.php. Hier geht es nur darum, was die Seiten anzeigen.

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';

/* Beispieldaten */

$time = ['created' => '2026-01-02 03:04:05', 'createdBy' => $ugcId];
$pdo->exec("UPDATE `cube_group` SET `created` = '2026-01-01 00:00:00', `changed` = NULL");

$role = fn(string $name, array $data = []) => tInsert($pdo, 'role', $data + $time + ['clientId' => $clientId, 'name' => $name]);
$weak = $role('Schwach <b>&');
$strong = $role('Stark', ['adminRoleNew' => 1, 'adminRoleEdit' => 1]);
$role('Gelöschte Rolle', ['deleted' => 1]);

$group = fn(string $name, array $data = []) => tInsert($pdo, 'group', $data + $time + ['clientId' => $clientId, 'name' => $name, 'itemsPerPage' => 25, 'sort' => 'name', 'visibility' => 'visible']);
$top = $group('Oben <b> & "mehr"', ['comment' => "Zeile 1 <i>\nZeile 2", 'roleId' => $strong, 'itemsPerPage' => 50, 'sort' => 'createdBy', 'order' => 'desc', 'trash' => 'enabled', 'recoverable' => 7, 'changed' => '2026-02-03 14:05:06', 'changedBy' => $ugcId, 'version' => 4]);
$middle = $group('Mitte', ['parentId' => $top, 'depth' => 2, 'roleId' => $weak, 'visibility' => 'hidden']);
$bottom = $group('Unten', ['parentId' => $middle, 'depth' => 3]);
$group('Ändern', ['parentId' => $top, 'depth' => 2, 'status' => 'inactive']);
$expired = $group('Abgelaufen', ['valid' => 'limited', 'validFrom' => '2001-02-03 04:05:00', 'validTill' => '2002-02-03 16:05:00']);
$future = $group('Später inaktiv', ['valid' => 'limited', 'status' => 'inactive', 'validFrom' => '2099-02-03 04:05:00']);
$lone = $group('Einzeln', ['visibility' => 'hidden', 'status' => 'inactive']);

// Benutzer: Gustav darf Gruppen verwalten, Nina nur anlegen, Dora nur löschen, Udo hat gar keinen Zugriff
$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$person = function(string $name, array $rights) use ( $pdo, $account, $clientId, $browser, $url, $signIn, $role, $group ): array {
    $groupId = $group("Gruppe $name", ['roleId' => $role("Rolle $name", $rights)]);
    $user = tInsert($pdo, 'user', $account + ['email' => "$name@example.test", 'firstname' => ucfirst($name)]);
    $id = tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $groupId, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
    $request = $browser($url);
    tCheck("Anmeldung $name", $signIn($request, "$name@example.test")['code'] === 302);
    return [$request, $groupId, $id];
};
[$gustav, $gustavGroup, $gustavUgc] = $person('gustav', ['adminGroupNew' => 1, 'adminGroupEdit' => 1, 'adminGroupDelete' => 1, 'groupView' => json_encode([(string)$top])]);
[$nina, $ninaGroup] = $person('nina', ['adminGroupNew' => 1]);
[$dora] = $person('dora', ['adminGroupDelete' => 1]);
[$udo] = $person('udo', ['adminRoleEdit' => 1]);

// Ein Superadmin verwaltet Gruppen des zuletzt gewählten Mandanten, sieht aber keine Rollen
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$super = $browser($url);
tCheck('Anmeldung als Superadmin', $signIn($super, 'super@example.test')['code'] === 302);
$superUgc = $one("SELECT `id` FROM `cube_user_group_client` WHERE `type` = 'superadmin'");
$pdo->exec("UPDATE `cube_group` SET `createdBy` = $superUgc, `changed` = '2026-02-04 10:00:00', `changedBy` = $gustavUgc WHERE `id` = $middle");

/* Seiten abrufen */

$get = fn(string $name, callable $browse, string $query = '', ?array $post = null) => $case($name, $browse('group/'. $query, $post));

// Formular öffnen, Angaben ändern, abschicken
$send = function(string $name, callable $browse, string $query, array $values) use ( $form, $case ): void {
    $post = $form($browse('group/'. $query)['html'], 'submitForm') ?? [];
    $post['group'] = $values + ( $post['group'] ?? [] );
    $case($name, $browse('group/'. $query, $post));
};

// Formular einer Seite mit dieser Aktion abschicken, z.B. "delete" oder "recover"
$press = function(string $name, callable $browse, string $page, string $target, array $change = []) use ( $forms, $case ): void {
    $wanted = $target === 'recover' ? 'recover' : 'submitForm';
    foreach( $forms($browse('group/'. $page)['html']) as $post ) {
        if( isset($post[$wanted], $post['hash']) ) {
            $case($name, $browse('group/'. ( $target === 'recover' ? $page : "?action=$target" ), $change + $post));
            return;
        }
    }
    tCheck("Formular für $name", false);
};

/* 1. Übersicht: Baum und Filter */

$get('Übersicht', $request);
$ajax = fn(string $name, callable $browse, int $id, string $set = 'open') => $case($name, $browse("ajax/ajax.php?action=toggleItem&area=settingsGroup&set=$set&id=$id"));
$ajax('Aufklappen', $request, $top);
$ajax('Aufklappen: zweite Ebene', $request, $middle);
$ajax('Aufklappen: ohne Untergruppen', $request, $lone);
$ajax('Aufklappen: gibt es nicht', $request, 999999);
$get('Übersicht aufgeklappt', $request);
$get('Aufgeklappt, absteigend nach Rolle', $request, '?sort=role&order=desc');
$ajax('Zuklappen', $request, $middle, 'close');
$get('Übersicht teilweise zugeklappt', $request);
$get('Übersicht zurücksetzen', $request, '?action=resetOverview');
foreach( ['visible', 'hidden', 'active', 'inactive', 'quatsch'] as $filter ) {
    $get("Filter $filter", $request, "?filter=$filter");
}
foreach( ['id', 'visibility', 'status'] as $field ) {
    $get("Sortiert nach $field", $request, "?sort=$field&filter=visible");
}
$request('group/?action=resetOverview');

/* 2. Lesen, neu, bearbeiten */

$get('Lesen: alle Angaben, Untergruppen', $request, "?id=$top");
$get('Lesen: mit Elterngruppe, vom Superadmin angelegt', $request, "?id=$middle");
$get('Lesen: ohne Untergruppen', $request, "?id=$bottom");
$get('Lesen: abgelaufen', $request, "?id=$expired");
$get('Lesen: später', $request, "?id=$future");
$get('Lesen: eigene Gruppe', $request, "?id={$admin['groupId']}");
$get('Neu', $request, '?action=new');
$get('Bearbeiten: alle Angaben', $request, "?action=edit&id=$top");
$get('Bearbeiten: mit Elterngruppe', $request, "?action=edit&id=$middle");
$get('Bearbeiten: abgelaufen', $request, "?action=edit&id=$expired");
$get('Bearbeiten: eigene Gruppe', $request, "?action=edit&id={$admin['groupId']}");
$send('Neu: Fehler, Eingaben bleiben', $request, '?action=new', ['name' => '', 'comment' => str_repeat('x', 1001), 'itemsPerPage' => '100', 'sort' => 'changed', 'order' => 'desc', 'visibility' => 'visible', 'parent' => (string)$middle, 'status' => 'active', 'role' => (string)$weak, 'trash' => 'enabled', 'recoverable' => '15']);
$send('Neu: Zeitraum fehlt', $request, '?action=new', ['name' => 'Zeit', 'valid' => 'limited']);
$send('Neu: Beginn ungültig', $request, '?action=new', ['name' => 'Zeit', 'valid' => 'limited', 'validFrom' => ['date' => '31.02.2026', 'time' => '08:00'], 'validTill' => ['date' => '2.6.2099', 'time' => '']]);
$send('Neu: Ende ungültig', $request, '?action=new', ['name' => 'Zeit', 'valid' => 'limited', 'validFrom' => ['date' => '', 'time' => ''], 'validTill' => ['date' => 'x', 'time' => '09:30']]);
$send('Neu: Ende vor Beginn', $request, '?action=new', ['name' => 'Zeit', 'valid' => 'limited', 'validFrom' => ['date' => '2026-05-01', 'time' => '08:00'], 'validTill' => ['date' => '2026-04-01', 'time' => '08:00']]);
$send('Bearbeiten: Name vergeben, Rolle unbekannt', $request, "?action=edit&id=$lone", ['name' => 'MITTE', 'role' => '999999', 'comment' => '<Neu>']);

/* 3. Benutzer ohne Admin-Status, Superadmin */

$get('Gustav: Übersicht', $gustav);
$get('Gustav: Neu', $gustav, '?action=new');
$get('Gustav: Gruppe mit stärkerer Rolle lesen', $gustav, "?id=$top");
$get('Gustav: andere Gruppe lesen', $gustav, "?id=$lone");
$get('Gustav: Gruppe mit stärkerer Rolle bearbeiten', $gustav, "?action=edit&id=$top");
$get('Gustav: eigene Gruppe lesen', $gustav, "?id=$gustavGroup");
$get('Gustav: eigene Gruppe bearbeiten', $gustav, "?action=edit&id=$gustavGroup");
$get('Nina: Übersicht', $nina);
$get('Nina: lesen', $nina, "?id=$lone");
$get('Nina: bearbeiten', $nina, "?action=edit&id=$lone");
$get('Dora: Übersicht', $dora);
$get('Dora: lesen', $dora, "?id=$lone");
$get('Dora: neu', $dora, '?action=new');
$get('Udo: Übersicht', $udo);
$get('Superadmin: Übersicht', $super);
$get('Superadmin: lesen', $super, "?id=$middle");
$get('Superadmin: Gruppe des Admins lesen', $super, "?id={$admin['groupId']}");
$get('Superadmin: Neu', $super, '?action=new');
$get('Superadmin: bearbeiten', $super, "?action=edit&id=$top");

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
foreach( [$bottom, $lone, $expired] as $i => $id ) {
    $pdo->exec("UPDATE `cube_group` SET `deleted` = 1, `changed` = '2026-03-0". ( $i + 1 ) ." 10:00:00', `changedBy` = $ugcId WHERE `id` = $id");
}
$get('Papierkorb', $request, '?action=trash');
$get('Papierkorb: nach Name', $request, '?action=trash&sort=name&order=asc');
$get('Papierkorb: Gruppe lesen', $request, "?id=$bottom");
$get('Papierkorb: Gruppe bearbeiten', $request, "?action=edit&id=$bottom");
$get('Übersicht mit Papierkorb', $request);
$get('Neu mit Papierkorb', $request, '?action=new');
$get('Gustav: Papierkorb', $gustav, '?action=trash');
$get('Gustav: Gruppe im Papierkorb', $gustav, "?id=$lone");
$get('Nina: Papierkorb', $nina, '?action=trash');
$get('Nina: Gruppe im Papierkorb', $nina, "?id=$lone");
$group('Einzeln');
$press('Wiederherstellen: Name vergeben', $request, "?id=$lone", 'recover');
$press('Wiederherstellen', $request, "?id=$bottom", 'recover');
$press('Löschen: falscher Hash', $request, "?id=$bottom", 'delete', ['hash' => 'x']);
$press('Löschen', $request, "?id=$bottom", 'delete');
$press('Endgültig löschen', $request, "?id=$bottom", 'deleteFinal');
$press('Papierkorb leeren: falscher Hash', $request, '?action=trash', 'clear', ['hash' => 'x']);
$get('Papierkorb zurücksetzen', $request, '?action=resetTrash');
$press('Papierkorb leeren', $request, '?action=trash', 'clear');

/* 6. Sortieren und blättern */

for( $i = 1; $i <= 110; $i++ ) {
    $group(sprintf('Viele %03d', $i));
}
$get('Seite 1 von mehreren', $request);
$get('Seite 3, 10 Einträge, absteigend nach ID', $request, '?items=10&page=3&sort=id&order=desc');
$get('Einstellungen bleiben beim nächsten Aufruf', $request);
$get('Filter ohne Seite 3', $request, '?filter=hidden');
$get('Seite 1 leitet um', $request, '?page=1&sort=id&filter=visible');
$get('Seite, die es nicht gibt', $request, '?page=99');
$get('Übersicht zurücksetzen nach dem Blättern', $request, '?action=resetOverview');
$get('100 Einträge', $request, '?items=100');
$request('group/?action=resetOverview');
$get('Unerlaubte Anzahl', $request, '?items=7&action=');
$get('Unerlaubtes Sortierfeld', $request, '?sort=comment');
$get('Unerlaubte Reihenfolge', $request, '?order=x');

/* 7. Ungültige Aufrufe */

$get('Unbekannte Aktion', $request, '?action=gibtesnicht');
$get('Aktion recover ohne ID', $request, '?action=recover');
$get('Unbekannte ID', $request, '?id=999999');
$get('Ungültige ID', $request, '?id=1x');
$get('Bearbeiten ohne ID', $request, '?action=edit');
$get('Abgemeldet', $browser($url));

$compare('grouppages');
