<?php

/* Bereich Benutzer: HTML und Weiterleitungen jeder Seite, Zeichen für Zeichen mit userpages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\userpages.php neu
// schreibt userpages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Was gespeichert und verschickt wird, prüft users.php. Hier geht es nur darum, was die Seiten anzeigen.

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';
include $site .'admin/function/function.cbFormHash.php';

/* Beispieldaten */

$time = ['created' => '2026-01-02 03:04:05', 'createdBy' => $ugcId];
$addGroup = fn(string $name, array $data = []) => tInsert($pdo, 'group', $data + ['clientId' => $clientId, 'name' => $name, 'status' => 'active', 'valid' => 'permanent', 'itemsPerPage' => 25, 'sort' => 'id', 'order' => 'asc', 'trash' => 'enabled']);
$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];

// Rückgabe: ID der Zuordnung
$add = function(string $name, int $group, array $data = [], array $user = []) use ( $pdo, $account, $time, $clientId ): int {
    $id = tInsert($pdo, 'user', $user + $account + ['email' => "$name@example.test", 'firstname' => ucfirst($name)]);
    return tInsert($pdo, 'user_group_client', $data + $time + ['userId' => $id, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
};
$userOf = fn(int $id) => (int)$one("SELECT `userId` FROM `cube_user_group_client` WHERE `id` = $id");

$team = $addGroup('Team <1>');
$child = $addGroup('Unterteam', ['parentId' => $team, 'itemsPerPage' => 10, 'sort' => 'email', 'order' => 'desc', 'trash' => 'disabled', 'status' => 'inactive']);
$many = $addGroup('Ganz viele', ['itemsPerPage' => null, 'sort' => 'name', 'status' => 'active', 'valid' => 'limited', 'validTill' => '2001-01-01 00:00:00']);
$empty = $addGroup('Leer');
$hidden = $addGroup('Versteckt', ['visibility' => 'hidden']);
$weg = $addGroup('Gelöscht', ['deleted' => 1]);

// Personen mit Anmeldung: Rita darf in "Team" alles, Leo nur lesen, Eva Eigenes löschen und anlegen, Udo sieht keine Gruppe
$person = function(string $name, array $rights) use ( $pdo, $clientId, $browser, $url, $signIn, $time, $addGroup, $add ): array {
    $id = $add($name, $addGroup("Gruppe $name", ['roleId' => tInsert($pdo, 'role', $rights + $time + ['clientId' => $clientId, 'name' => "Rolle $name"])]));
    $request = $browser($url);
    tCheck("Anmeldung $name", $signIn($request, "$name@example.test")['code'] === 302);
    return [$request, $id];
};
$ids = fn(int ...$ids) => json_encode(array_map('strval', $ids));
[$rita, $ritaUgc] = $person('rita', ['groupView' => $ids($team, $child), 'groupNew' => $ids($team, $child), 'groupEdit' => $ids($team), 'groupDelete' => $ids($team), 'groupSearchGlobal' => 1, 'adminGroupEdit' => 1]);
[$leo, $leoUgc] = $person('leo', ['groupView' => $ids($team)]);
[$eva, $evaUgc] = $person('eva', ['groupView' => $ids($team), 'groupNew' => $ids($team), 'groupDeleteOwn' => $ids($team)]);
[$udo] = $person('udo', ['adminGroupEdit' => 1]);

$second = tInsert($pdo, 'client', ['name' => 'Zweiter <Mandant>', 'status' => 'active', 'valid' => 'permanent']);
$secondGroup = tInsert($pdo, 'group', ['clientId' => $second, 'name' => 'Fremde Gruppe']);
$superUgc = (int)$one("SELECT `id` FROM `cube_user_group_client` WHERE `type` = 'superadmin'");

$profile = ['lastname' => 'Voll <b>', 'organization' => 'Firma & Co', 'department' => 'Abteilung', 'position' => 'Leitung', 'street' => 'Weg', 'hnr' => '5a', 'postalCode' => '01234', 'city' => 'Köln', 'phone' => '+49 1'];
$full = $add('Vera', $team, ['changed' => '2026-02-03 14:05:06', 'changedBy' => $ritaUgc], $profile + ['emailPending' => 'neu@example.test', 'dateFormat' => 'm/d/Y', 'timeFormat' => '12h', 'version' => 7]);
$open = $add('Offen', $team, ['createdBy' => $evaUgc], ['verified' => null, 'dateFormat' => null, 'timeFormat' => null, 'language' => null]);
$boss = $add('Chef', $team, ['type' => 'admin', 'createdBy' => null]);
$past = $add('Frist', $team, ['valid' => 'limited', 'validFrom' => '2020-01-01 08:30:00', 'validTill' => '2021-01-01 00:00:00', 'createdBy' => $superUgc]);
$soon = $add('Bald', $team, ['status' => 'inactive', 'valid' => 'limited', 'validFrom' => '2099-01-01 00:00:00']);
$off = $add('Aus', $child, ['status' => 'inactive']);
$shared = $add('Doppelt', $team, [], ['firstname' => 'Zwei', 'lastname' => 'Mandanten']);
tInsert($pdo, 'user_group_client', ['userId' => $userOf($shared), 'groupId' => $secondGroup, 'clientId' => $second, 'type' => 'admin', 'status' => 'active', 'valid' => 'permanent']);
tInsert($pdo, 'user_group_client', ['userId' => $userId, 'groupId' => $secondGroup, 'clientId' => $second, 'type' => 'admin', 'status' => 'active', 'valid' => 'permanent']);
$secret = $add('Zweifaktor', $child);
tInsert($pdo, 'user_totp', ['userId' => $userOf($secret), 'secret' => 'x', 'lastStep' => 0, 'created' => '2026-01-01 00:00:00']);
$goneUgc = $add('Weg', $weg);
$pdo->exec("UPDATE `cube_user_group_client` SET `changed` = '2026-02-05 01:02:03', `changedBy` = $goneUgc WHERE `id` = $off");
$hiddenUser = $add('Verborgen', $hidden);

$pdo->exec("UPDATE `cube_user_group_client` SET `created` = '2026-01-01 10:00:00' WHERE `id` IN ($ugcId, $superUgc)");
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` IN ('super@example.test', 'admin@example.test')");
$super = $browser($url);
tCheck('Anmeldung als Superadmin', $signIn($super, 'super@example.test')['code'] === 302);

// Formular-Hash wie auf der Seite berechnen
$sign = function(int|string $ugcId, string $action, int $id) use ( $one ): array {
    $_SESSION['sessionId'] = $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = ". (int)$ugcId);
    return ['id' => (string)$id, 'hash' => cbFormHash('user', $action, (string)$id, $ugcId), 'submitForm' => '1'];
};

/* Seiten abrufen */

$get = fn(string $name, callable $browse, string $query = '', ?array $post = null) => $case($name, $browse('user/'. $query, $post));

// Formular öffnen, Angaben ändern, abschicken
$send = function(string $name, callable $browse, string $query, array $values, array $extra = []) use ( $form, $case ): void {
    $post = $form($browse('user/'. $query)['html'], 'submitForm') ?? [];
    $post['user'] = array_replace($post['user'] ?? [], $values);
    $case($name, $browse('user/'. $query, array_replace($post, $extra)));
};

/* 1. Übersicht einer Gruppe */

$get('Ohne Gruppe', $request);
$get('Übersicht', $request, "?group=$team");
$get('Übersicht: Untergruppe mit eigenen Einstellungen', $request, "?group=$child");
$get('Übersicht: leere Gruppe', $request, "?group=$empty");
foreach( ['active', 'inactive', 'verified', 'user', 'admin', 'unsinn'] as $filter ) {
    $get("Übersicht: Filter $filter", $request, "?group=$team&filter=$filter");
}
foreach( ['email', 'name', 'firstname', 'status', 'address', 'createdBy', 'changedBy', 'type', 'verified'] as $sort ) {
    $get("Übersicht: nach $sort", $request, "?group=$team&sort=$sort&order=desc");
}
$get('Übersicht: gemerkte Sortierung', $request, "?group=$team");
$get('Übersicht: andere Gruppe unabhängig davon', $request, "?group=$child");
$get('Übersicht zurücksetzen', $request, "?group=$team&action=resetOverview");
$get('Unerlaubtes Sortierfeld', $request, "?group=$team&sort=password");
$get('Unerlaubte Reihenfolge und Anzahl', $request, "?group=$team&order=x&items=7");

/* 2. Spalten der Übersicht */

$columns = fn(array $data, int $group) => $data + $sign($ugcId, 'columns', $group);
$get('Spalten: eigene Auswahl', $request, "?action=columns&group=$team", $columns(['scope' => 'user', 'columns' => ['address', 'phone', 'phone', 'unsinn', 'id', 'organization']], $team));
$get('Spalten: Übersicht mit eigener Auswahl', $request, "?group=$team");
$get('Spalten: als Standard der Gruppe', $request, "?action=columns&group=$team", $columns(['scope' => 'container', 'columns' => ['name', 'department', 'position'], 'returnAction' => 'trash'], $team));
$get('Spalten: Übersicht mit Standard der Gruppe', $request, "?group=$team");
$get('Spalten: Leo sieht den Standard', $leo, "?group=$team");
$get('Spalten: Leo darf keinen Standard setzen', $leo, "?action=columns&group=$team", ['scope' => 'containerReset'] + $sign($leoUgc, 'columns', $team));
$get('Spalten: Leo wählt eigene', $leo, "?action=columns&group=$team", ['scope' => 'user', 'columns' => ['email'], 'returnAction' => 'searchResult'] + $sign($leoUgc, 'columns', $team));
$get('Spalten: Übersicht von Leo', $leo, "?group=$team");
$get('Spalten: Leo setzt zurück', $leo, "?action=columns&group=$team", ['scope' => 'reset'] + $sign($leoUgc, 'columns', $team));
$get('Spalten: falscher Hash', $request, "?action=columns&group=$team", ['hash' => 'x'] + $columns(['scope' => 'containerReset'], $team));
$get('Spalten: leere Auswahl', $request, "?action=columns&group=$team", $columns(['scope' => 'user', 'columns' => []], $team));
$get('Spalten: Standard der Gruppe entfernen', $request, "?action=columns&group=$team", $columns(['scope' => 'containerReset'], $team));
$get('Spalten: Übersicht wieder wie zu Beginn', $request, "?group=$team");

/* 3. Lesen, neu, bearbeiten */

$get('Lesen: alle Angaben, neue E-Mail-Adresse offen', $request, "?id=$full");
$get('Lesen: unbestätigt', $request, "?id=$open");
$get('Lesen: Admin, Ersteller unbekannt', $request, "?id=$boss");
$get('Lesen: Frist abgelaufen', $request, "?id=$past");
$get('Lesen: Frist beginnt später', $request, "?id=$soon");
$get('Lesen: inaktiv, von Gelöschtem geändert', $request, "?id=$off");
$get('Lesen: zwei Mandanten', $request, "?id=$shared");
$get('Lesen: Zwei-Faktor-Anmeldung', $request, "?id=$secret");
$get('Lesen: eigenes Konto', $request, "?id=$ugcId");
$get('Neu', $request, "?action=new&group=$team");
$get('Bearbeiten: alle Angaben, neue E-Mail-Adresse offen', $request, "?action=edit&id=$full");
$get('Bearbeiten: unbestätigt', $request, "?action=edit&id=$open");
$get('Bearbeiten: Frist', $request, "?action=edit&id=$past");
$get('Bearbeiten: Frist beginnt später', $request, "?action=edit&id=$soon");
$get('Bearbeiten: gesperrtes Konto', $request, "?action=edit&id=$shared");
$get('Bearbeiten: eigenes Konto', $request, "?action=edit&id=$ugcId");
$wrong = ['firstname' => '', 'lastname' => '<Neu>', 'hnr' => str_repeat('1', 21), 'city' => 'Ulm', 'timeFormat' => '12h', 'status' => 'active', 'valid' => 'limited', 'validFrom' => ['date' => '2026-02-31', 'time' => '10:15'], 'type' => 'admin'];
$send('Neu: Fehler, Eingaben bleiben', $request, "?action=new&group=$team", $wrong + ['email' => ' A@b ', 'emailRepeat' => 'a@c']);
$send('Bearbeiten: Fehler, Eingaben bleiben', $request, "?action=edit&id=$full", $wrong + ['emailNew' => ' A@b ', 'emailNewRepeat' => 'a@c', 'sendNewPassword' => '1', 'removePendingEmail' => '1', 'group' => (string)$child]);
$send('Bearbeiten: Fehler bei gesperrtem Konto', $request, "?action=edit&id=$shared", $wrong);
$send('Neu: falscher Hash', $request, "?action=new&group=$team", ['firstname' => 'Bleibt', 'email' => 'bleibt@example.test', 'status' => 'active'], ['hash' => 'x']);
$send('Bearbeiten: falscher Hash', $request, "?action=edit&id=$full", ['firstname' => 'Bleibt', 'status' => 'inactive'], ['hash' => 'x']);
$send('Bearbeiten: gesperrtes Konto, falscher Hash', $request, "?action=edit&id=$shared", ['firstname' => 'Falsch'], ['hash' => 'x']);

/* 4. Suche */

$get('Suchergebnisse ohne Suche', $request, "?action=searchResult&group=$team");
$get('Suche', $request, "?action=search&group=$team");
$get('Suche: leer abgeschickt', $request, "?action=search&group=$team", ['submitForm' => 1]);
$search = fn(string $value) => ['submitForm' => 1, 'search' => ['abcde1' => ['fghij1' => ['condition' => 'include', 'field' => 'lastname', 'operator' => 'in', 'value' => $value]]]];
$get('Suche: abgeschickt', $request, "?action=search&group=$team", $search('Voll, Mandanten'));
$get('Suchergebnisse', $request, "?action=searchResult&group=$team");
$get('Suche: gespeicherte Suche', $request, "?action=search&group=$team");
$get('Übersicht mit aktiver Suche', $request, "?group=$team");
$get('Lesen mit aktiver Suche', $request, "?id=$full");
$get('Neu mit aktiver Suche', $request, "?action=new&group=$team");
$get('Andere Gruppe ohne Suche', $request, "?group=$child");
$get('Suchergebnisse: Reihenfolge', $request, "?action=searchResult&group=$team&sort=lastname&order=desc");
$get('Suche: ohne Treffer abgeschickt', $request, "?action=search&group=$team", $search('Gibt es nicht'));
$get('Suchergebnisse: keine Treffer', $request, "?action=searchResult&group=$team");
$get('Suche zurücksetzen', $request, "?action=resetSearch&group=$team");
$get('Allgemeine Suche', $request, '?action=searchGlobal');
$get('Allgemeine Suche: Begriff', $request, '?action=searchGlobal&s=Voll');
$get('Allgemeine Suche: Ergebnis', $request, '?action=searchGlobal');
$get('Allgemeine Suche zurücksetzen', $request, '?action=searchGlobalReset');
$get('Allgemeine Suche: Rita', $rita, '?action=searchGlobal');
$get('Allgemeine Suche: Leo ohne Recht', $leo, '?action=searchGlobal');

/* 5. Benutzer ohne Admin-Status und Superadmin */

$get('Rita: Übersicht', $rita, "?group=$team");
$get('Rita: Gruppe mit weniger Rechten', $rita, "?group=$child");
$get('Rita: nicht erlaubte Gruppe', $rita, "?group=$many");
$get('Rita: lesen', $rita, "?id=$full");
$get('Rita: Admin lesen', $rita, "?id=$boss");
$get('Rita: in Gruppe mit weniger Rechten lesen', $rita, "?id=$off");
$get('Rita: neu', $rita, "?action=new&group=$team");
$get('Rita: bearbeiten', $rita, "?action=edit&id=$full");
$get('Rita: Admin bearbeiten', $rita, "?action=edit&id=$boss");
$get('Rita: Benutzer einer anderen Gruppe', $rita, "?id=$ugcId");
$get('Leo: ohne Gruppe', $leo);
$get('Leo: Übersicht', $leo, "?group=$team");
$get('Leo: lesen', $leo, "?id=$full");
$get('Leo: neu', $leo, "?action=new&group=$team");
$get('Leo: bearbeiten', $leo, "?action=edit&id=$full");
$get('Eva: Übersicht', $eva, "?group=$team");
$get('Eva: fremden Benutzer lesen', $eva, "?id=$full");
$get('Eva: eigenen Benutzer lesen', $eva, "?id=$open");
$get('Udo: kein Zugriff', $udo);
$get('Superadmin: ohne Gruppe', $super);
$get('Superadmin: Übersicht', $super, "?group=$team");
$get('Superadmin: lesen', $super, "?id=$shared");
$get('Superadmin: Zwei-Faktor-Anmeldung', $super, "?id=$secret");
$get('Superadmin: bearbeiten', $super, "?action=edit&id=$shared");
$get('Superadmin: neu', $super, "?action=new&group=$team");

/* 6. Papierkorb */

$get('Papierkorb: leer', $request, "?action=trash&group=$team");
foreach( [$full, $boss, $open] as $i => $id ) {
    $pdo->exec("UPDATE `cube_user_group_client` SET `deleted` = 1, `changed` = '2026-03-0". ( $i + 1 ) ." 10:00:00', `changedBy` = $ugcId WHERE `id` = $id");
}
$get('Papierkorb', $request, "?action=trash&group=$team");
$get('Papierkorb: lesen', $request, "?id=$full");
$get('Papierkorb: bearbeiten', $request, "?action=edit&id=$full");
$get('Übersicht mit Papierkorb', $request, "?group=$team");
$get('Lesen mit Papierkorb', $request, "?id=$past");
$get('Neu mit Papierkorb', $request, "?action=new&group=$team");
$get('Suche mit Papierkorb', $request, "?action=search&group=$team");
$get('Rita: Papierkorb', $rita, "?action=trash&group=$team");
$get('Rita: im Papierkorb lesen', $rita, "?id=$full");
$get('Rita: Admin im Papierkorb lesen', $rita, "?id=$boss");
$get('Leo: Papierkorb', $leo, "?action=trash&group=$team");
$get('Leo: im Papierkorb lesen', $leo, "?id=$full");
$get('Eva: eigenen im Papierkorb lesen', $eva, "?id=$open");
$get('Papierkorb: Reihenfolge', $request, "?action=trash&group=$team&sort=name&order=asc");
$get('Papierkorb zurücksetzen', $request, "?action=resetTrash&group=$team");
$pdo->exec("UPDATE `cube_user` SET `email` = 'alt@example.test' WHERE `id` = ". $userOf($full));
$get('Wiederherstellen', $request, "?id=$full", $sign($ugcId, 'recover', $full));
$get('Löschen', $request, "?action=delete&id=$full", $sign($ugcId, 'delete', $full));
$get('Löschen: eigenes Konto', $request, "?action=delete&id=$ugcId", $sign($ugcId, 'delete', (int)$ugcId));
$get('Löschen: falscher Hash', $request, "?action=delete&id=$past", ['hash' => 'x'] + $sign($ugcId, 'delete', $past));
$get('Endgültig löschen', $request, "?action=deleteFinal&id=$full", $sign($ugcId, 'deleteFinal', $full));
$get('Endgültig löschen: nicht im Papierkorb', $request, "?action=deleteFinal&id=$past", $sign($ugcId, 'deleteFinal', $past));
$get('Löschen ohne Papierkorb', $request, "?action=delete&id=$off", $sign($ugcId, 'delete', $off));
$get('Papierkorb leeren: falscher Hash', $request, "?action=clear&group=$team", ['hash' => 'x'] + $sign($ugcId, 'clear', $team));
$get('Papierkorb leeren: ohne Recht', $leo, "?action=clear&group=$team", $sign($leoUgc, 'clear', $team));
$get('Papierkorb leeren', $request, "?action=clear&group=$team", $sign($ugcId, 'clear', $team));

/* 7. Hinweise nach einer Aktion */

$get('Zwei-Faktor zurücksetzen: falscher Hash', $request, "?action=twoFactorReset&id=$secret", ['hash' => 'x', 'twoFactorReset' => '1'] + $sign($ugcId, 'twoFactorReset', $secret));
$get('Zwei-Faktor zurücksetzen', $request, "?action=twoFactorReset&id=$secret", ['twoFactorReset' => '1'] + $sign($ugcId, 'twoFactorReset', $secret));
$get('Hinweis nach dem Zurücksetzen', $request, "?id=$secret");
$get('Hinweis erscheint nur einmal', $request, "?id=$secret");
$get('Einladung: bereits bestätigt', $request, "?action=invite&id=$secret", $sign($ugcId, 'invite', $secret));

/* 8. Blättern */

for( $i = 1; $i <= 110; $i++ ) {
    $add(sprintf('Viele%03d', $i), $many);
}
$get('Seite 1 von mehreren', $request, "?group=$many");
$get('Seite 3, 10 Einträge, absteigend nach ID', $request, "?group=$many&items=10&page=3&sort=id&order=desc");
$get('Einstellungen bleiben beim nächsten Aufruf', $request, "?group=$many");
$get('Seite 1', $request, "?group=$many&page=1&sort=id");
$get('Seite, die es nicht gibt', $request, "?group=$many&page=99");
$get('Filter mit Seite, die es nicht gibt', $request, "?group=$many&page=99&filter=user");
$request("user/?group=$many&action=resetOverview");
$get('Filter mit mehreren Seiten', $request, "?group=$many&filter=user&page=2");
$request("user/?group=$many&action=resetOverview");
$get('100 Einträge', $request, "?group=$many&items=100");

/* 9. Ungültige Aufrufe */

foreach( ['Unbekannte Aktion' => '?action=gibtesnicht', 'Unbekannte ID' => '?id=999999', 'Ungültige ID' => '?id=1x', 'Unbekannte Gruppe' => '?group=999999', 'Versteckte Gruppe' => "?group=$hidden", 'Gelöschte Gruppe' => "?group=$weg", 'Gruppe eines anderen Mandanten' => "?group=$secondGroup", 'Benutzer in versteckter Gruppe' => "?id=$hiddenUser", 'Superadmin lesen' => "?id=$superUgc",
    'Bearbeiten ohne ID' => '?action=edit', 'Neu ohne Gruppe' => '?action=new', 'Suche ohne Gruppe' => '?action=search', 'Löschen ohne ID' => '?action=delete', 'Bearbeiten mit Gruppe' => "?action=edit&group=$team", 'Suche mit ID' => "?action=search&id=$past", 'Papierkorb leeren mit ID' => "?action=clear&id=$past"] as $name => $query ) {
    $get($name, $request, $query);
}
$get('Abgemeldet', $browser($url));

$compare('userpages');
