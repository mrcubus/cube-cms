<?php

/* Bereich API-Zugänge: HTML und Weiterleitungen jeder Seite, Zeichen für Zeichen mit apipages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\apipages.php neu
// schreibt apipages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Was gespeichert und gelöscht wird, prüft apis.php. Hier geht es nur darum, was die Seiten anzeigen.

// Unter Windows findet OpenSSL seine Einstellungen nur über diese Angabe
if( DIRECTORY_SEPARATOR === '\\' ) {
    putenv('OPENSSL_CONF='. dirname(PHP_BINARY) .'\\extras\\ssl\\openssl.cnf');
}

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';
include $site .'admin/function/function.cbFormHash.php';

/* Beispieldaten */

$person = function(string $name, array $data = []) use ( $pdo, $clientId, $admin ): int {
    $id = tInsert($pdo, 'user', ['email' => "$name@example.test", 'password' => '', 'firstname' => $name, 'lastname' => 'Test']);
    return tInsert($pdo, 'user_group_client', $data + ['userId' => $id, 'clientId' => $clientId, 'groupId' => $admin['groupId'], 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
};
$anna = $person('Anna');
$gone = $person('Weg', ['deleted' => 1]);

$group = fn(string $name, array $data = []) => tInsert($pdo, 'group', $data + ['clientId' => $clientId, 'name' => $name, 'status' => 'active', 'valid' => 'permanent']);
$parent = $group('Redaktion <b>');
$child = $group('Sport', ['parentId' => $parent]);
$group('Archiv', ['parentId' => $child]);
$group('Entsorgte Gruppe', ['deleted' => 1]);

$add = fn(string $name, array $data = []) => tInsert($pdo, 'api', $data + ['clientId' => $clientId, 'name' => $name, 'issuer' => 'Issuer1234567890'. $name, 'kid' => "kid-$name", 'publicKey' => "-----BEGIN PUBLIC KEY-----\n$name\n-----END PUBLIC KEY-----\n", 'status' => 'active', 'valid' => 'permanent', 'created' => '2026-01-02 03:04:05', 'createdBy' => $ugcId]);
$full = $add('Voll <b>', ['comment' => "Zeile 1\nZeile & 2", 'changed' => '2026-02-03 14:05:11', 'changedBy' => $gone]);
$past = $add('Frist', ['valid' => 'limited', 'validFrom' => '2020-01-01 08:30:00', 'validTill' => '2021-01-01 00:00:00', 'createdBy' => $anna, 'changed' => '2026-02-03 14:05:12', 'changedBy' => $ugcId]);
$soon = $add('Bald', ['status' => 'inactive', 'valid' => 'limited', 'validFrom' => '2099-01-01 00:00:00', 'createdBy' => null, 'comment' => '']);
$off = $add('Aus', ['status' => 'inactive']);
$trashed = $add('Entsorgt', ['deleted' => 1, 'changed' => '2026-02-01 01:02:03', 'changedBy' => $ugcId]);
$add('Alt', ['deleted' => 1, 'status' => 'inactive', 'changed' => '2026-02-02 01:02:03', 'changedBy' => $ugcId]);
foreach( [$parent, $child] as $groupId ) {
    tInsert($pdo, 'api_group', ['apiId' => $full, 'groupId' => $groupId]);
}

// Formular-Hash wie auf der Seite berechnen
$sign = function(string $action, ?int $id) use ( $one, $ugcId ): array {
    $_SESSION['sessionId'] = $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = $ugcId");
    return ['id' => (string)$id, 'hash' => cbFormHash('settingsApi', $action, $id === null ? null : (string)$id, $ugcId), 'submitForm' => '1'];
};

$get = fn(string $name, string $query = '', ?array $post = null) => $case($name, $request('apis/'. $query, $post));

// Formular öffnen, Angaben ändern, abschicken
$send = function(string $name, string $query, array $values, array $extra = []) use ( $form, $case, $request ): void {
    $post = $form($request('apis/'. $query)['html'], 'submitForm') ?? [];
    $post['api'] = array_replace($post['api'] ?? [], $values);
    $case($name, $request('apis/'. $query, array_replace($post, $extra)));
};

/* 1. Übersicht */

$get('Übersicht');
foreach( ['id', 'name', 'status'] as $sort ) {
    $get("Übersicht: nach $sort", "?sort=$sort&order=desc");
}
$get('Übersicht: gemerkte Sortierung');
$get('Übersicht zurücksetzen', '?action=resetOverview');
$get('Filter aktiv', '?filter=active');
$get('Filter inaktiv', '?filter=inactive&sort=name&order=desc');
$get('Unbekannter Filter', '?filter=unsinn');
$request('apis/?action=resetOverview');
$get('Unerlaubtes Sortierfeld', '?sort=issuer');
$get('Unerlaubte Reihenfolge und Anzahl', '?order=x&items=7');

/* 2. Lesen, neu, bearbeiten */

$get('Lesen: alle Angaben, geändert von Gelöschtem', "?id=$full");
$get('Lesen: Frist abgelaufen', "?id=$past");
$get('Lesen: Frist beginnt später', "?id=$soon");
$get('Lesen: inaktiv, nie geändert', "?id=$off");
$get('Neu', '?action=new');
$get('Bearbeiten: alle Angaben', "?action=edit&id=$full");
$get('Bearbeiten: Frist', "?action=edit&id=$past");
$wrong = ['name' => '', 'comment' => '<Neu>', 'issuer' => 'kurz', 'groups' => [(string)$parent, '999999'], 'status' => 'active', 'valid' => 'limited', 'validFrom' => ['date' => '2026-02-31', 'time' => '10:15']];
$send('Neu: Fehler, Eingaben bleiben', '?action=new', $wrong);
$send('Bearbeiten: Fehler, Eingaben bleiben', "?action=edit&id=$full", $wrong);
$send('Neu: falscher Hash', '?action=new', ['name' => 'Falsch', 'issuer' => 'Falscher1234567890abc'], ['hash' => 'x']);
$send('Bearbeiten: falscher Hash', "?action=edit&id=$full", ['name' => 'Falsch'], ['hash' => 'x']);

// Private Key: Seite nach dem Anlegen, Schlüssel und Key ID ersetzen
$post = $form($request('apis/?action=new')['html'], 'submitForm');
$post['api'] = array_replace($post['api'], ['name' => 'Schlüssel', 'issuer' => 'Schluessel1234567890']);
$response = $request('apis/?action=new', $post);
$case('Neu: gespeichert', $response);
$id = $one('SELECT MAX(`id`) FROM `cube_api`');
$pdo->exec("UPDATE `cube_api` SET `kid` = 'kid', `created` = '2026-01-02 03:04:05' WHERE `id` = $id");
$response = $request("apis/?id=$id");
$response['html'] = preg_replace('/(-----BEGIN [A-Z ]+-----).*?(-----END)/s', '$1 [Schlüssel] $2', $response['html']);
$case('Lesen mit Private Key', $response);
$pdo->exec("DELETE FROM `cube_api` WHERE `id` = $id");
$request('downloadPrivateKey/');
$case('Private Key: nichts abzuholen', $request('downloadPrivateKey/'));

/* 3. Suche */

$get('Suchergebnisse ohne Suche', '?action=searchResult');
$get('Suche', '?action=search');
$get('Suche: leer abgeschickt', '?action=search', ['submitForm' => 1]);
$search = fn(string $value) => ['submitForm' => 1, 'search' => ['abcde1' => ['fghij1' => ['condition' => 'include', 'field' => 'name', 'operator' => 'like', 'value' => $value]]]];
$get('Suche: abgeschickt', '?action=search', $search('l'));
$get('Suchergebnisse', '?action=searchResult');
$get('Suche: gespeicherte Suche', '?action=search');
$get('Übersicht mit aktiver Suche');
$get('Lesen mit aktiver Suche', "?id=$full");
$get('Neu mit aktiver Suche', '?action=new');
$get('Bearbeiten mit aktiver Suche', "?action=edit&id=$full");
$get('Suchergebnisse: Reihenfolge', '?action=searchResult&sort=id&order=desc');
$get('Suchergebnisse: gefiltert', '?action=searchResult&filter=active');
$get('Suche: ein Treffer abgeschickt', '?action=search', $search('Voll'));
$get('Suchergebnisse: ein Treffer', '?action=searchResult');
$get('Suche: ohne Treffer abgeschickt', '?action=search', $search('Gibt es nicht'));
$get('Suchergebnisse: keine Treffer', '?action=searchResult');
$get('Suche zurücksetzen', '?action=resetSearch');

/* 4. Papierkorb */

$get('Papierkorb', '?action=trash');
$get('Papierkorb: Reihenfolge', '?action=trash&sort=name&order=asc');
$get('Papierkorb zurücksetzen', '?action=resetTrash');
$get('Papierkorb: lesen', "?id=$trashed");
$get('Papierkorb: bearbeiten', "?action=edit&id=$trashed");
$pdo->exec("UPDATE `cube_api` SET `name` = 'ENTSORGT', `issuer` = 'Issuer1234567890Entsorgt' WHERE `id` = $soon");
$get('Wiederherstellen: Name und Issuer vergeben', "?id=$trashed", ['recover' => '1'] + $sign('recover', $trashed));
$get('Wiederherstellen: falscher Hash', "?id=$trashed", ['recover' => '1', 'hash' => 'x'] + $sign('recover', $trashed));
$pdo->exec("UPDATE `cube_api` SET `name` = 'Bald', `issuer` = 'Issuer1234567890Bald' WHERE `id` = $soon");
$get('Wiederherstellen', "?id=$trashed", ['recover' => '1'] + $sign('recover', $trashed));
$pdo->exec("UPDATE `cube_api` SET `changed` = '2026-02-06 01:02:03' WHERE `id` = $trashed");
$pdo->exec('DELETE FROM `cube_api` WHERE `deleted` = 1');
$get('Papierkorb: leer', '?action=trash');
$get('Übersicht ohne Papierkorb');
$get('Lesen ohne Papierkorb', "?id=$soon");
$get('Suche ohne Papierkorb', '?action=search');
$get('Löschen', '?action=delete', $sign('delete', $trashed));
$get('Löschen: falscher Hash', '?action=delete', ['hash' => 'x'] + $sign('delete', $past));
$get('Endgültig löschen: falscher Hash', '?action=deleteFinal', ['hash' => 'x'] + $sign('deleteFinal', $trashed));
$get('Endgültig löschen', '?action=deleteFinal', $sign('deleteFinal', $trashed));
$get('Papierkorb leeren: falscher Hash', '?action=clear', ['hash' => 'x']);
$get('Papierkorb leeren', '?action=clear', $sign('clear', null));

/* 5. Blättern */

for( $i = 1; $i <= 110; $i++ ) {
    $add(sprintf('Viele%03d', $i));
}
$get('Seite 1 von mehreren');
$get('Seite 3, 10 Einträge, absteigend nach Name', '?items=10&page=3&sort=name&order=desc');
$get('Einstellungen bleiben beim nächsten Aufruf');
$get('Seite 1', '?page=1&sort=name');
$get('Seite, die es nicht gibt', '?page=99');
$request('apis/?action=resetOverview');
$get('100 Einträge', '?items=100');
$get('Seite 2, dann Filter mit wenigen Treffern', '?page=2');
$get('Filter ohne diese Seite', '?filter=inactive');

/* 6. Ungültige Aufrufe */

foreach( ['Unbekannte Aktion' => '?action=gibtesnicht', 'Unbekannte ID' => '?id=999999', 'Ungültige ID' => '?id=1x', 'Bearbeiten ohne ID' => '?action=edit',
    'Löschen ohne ID' => '?action=delete', 'Suche mit ID' => "?action=search&id=$past", 'Löschen mit ID' => "?action=delete&id=$past", 'Unbekannte Aktion mit ID' => "?action=gibtesnicht&id=$past"] as $name => $query ) {
    $get($name, $query);
}
$super = $browser($url);
$signIn($super, 'super@example.test');
$case('Superadmin: kein Zugriff', $super('apis/'));
$case('Abgemeldet', $browser($url)('apis/'));

$compare('apipages');
