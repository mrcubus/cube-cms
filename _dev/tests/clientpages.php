<?php

/* Bereich Mandanten: HTML und Weiterleitungen jeder Seite, Zeichen für Zeichen mit clientpages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\clientpages.php neu
// schreibt clientpages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Was gespeichert und gelöscht wird, prüft clients.php. Hier geht es nur darum, was die Seiten anzeigen.

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';
include $site .'admin/function/function.cbFormHash.php';

/* Beispieldaten */

$superUgc = (int)$one("SELECT `id` FROM `cube_user_group_client` WHERE `type` = 'superadmin'");
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$super = $browser($url);
tCheck('Anmeldung als Superadmin', $signIn($super, 'super@example.test')['code'] === 302);

$person = function(string $name, array $data = []) use ( $pdo ): int {
    $id = tInsert($pdo, 'user', ['email' => "$name@example.test", 'password' => '', 'firstname' => $name, 'lastname' => 'Test']);
    return tInsert($pdo, 'user_group_client', $data + ['userId' => $id, 'type' => 'superadmin', 'status' => 'active', 'valid' => 'permanent']);
};
$anna = $person('Anna');
$gone = $person('Weg', ['deleted' => 1]);
$paul = $person('Paul', ['status' => 'inactive']);

$add = fn(string $name, array $data = []) => tInsert($pdo, 'client', $data + ['name' => $name, 'domain' => strtolower($name) .'.test', 'status' => 'active', 'valid' => 'permanent', 'created' => '2026-01-02 03:04:05', 'createdBy' => $superUgc]);
$full = $add('Voll <b>', ['comment' => "Zeile 1\nZeile & 2", 'protocol' => 'https', 'domain' => 'voll.test', 'port' => '8443', 'version' => 7]);
$past = $add('Frist', ['valid' => 'limited', 'validFrom' => '2020-01-01 08:30:00', 'validTill' => '2021-01-01 00:00:00']);
$soon = $add('Bald', ['status' => 'inactive', 'valid' => 'limited', 'validFrom' => '2099-01-01 00:00:00']);
$trashed = $add('Entsorgt', ['deleted' => 1, 'changed' => '2026-02-01 01:02:03', 'changedBy' => $superUgc]);

// Überall andere Werte: Bei gleichen wäre die Reihenfolge in der Übersicht Zufall. [erstellt von, geändert von]
foreach( [$clientId => [$paul, 'NULL'], $full => [$superUgc, $gone], $past => ['NULL', $superUgc], $soon => [$anna, $paul]] as $id => [$createdBy, $changedBy] ) {
    $changed = $changedBy === 'NULL' ? 'NULL' : "'2026-02-03 14:05:1$id'";
    $pdo->exec("UPDATE `cube_client` SET `created` = '2026-01-02 03:04:1$id', `createdBy` = $createdBy, `changed` = $changed, `changedBy` = $changedBy WHERE `id` = $id");
}

// Formular-Hash wie auf der Seite berechnen
$sign = function(string $action, ?int $id) use ( $one, $superUgc ): array {
    $_SESSION['sessionId'] = $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = $superUgc");
    return ['id' => (string)$id, 'hash' => cbFormHash('settingsClient', $action, $id === null ? null : (string)$id, $superUgc), 'submitForm' => '1'];
};

$get = fn(string $name, string $query = '', ?array $post = null) => $case($name, $super('client/'. $query, $post));

// Formular öffnen, Angaben ändern, abschicken
$send = function(string $name, string $query, array $values, array $extra = []) use ( $form, $case, $super ): void {
    $post = $form($super('client/'. $query)['html'], 'submitForm') ?? [];
    $post['client'] = array_replace($post['client'] ?? [], $values);
    $case($name, $super('client/'. $query, array_replace($post, $extra)));
};

/* 1. Übersicht */

$get('Übersicht');
foreach( ['changed', 'changedBy', 'created', 'createdBy', 'id', 'name', 'status'] as $sort ) {
    $get("Übersicht: nach $sort", "?sort=$sort&order=desc");
}
$get('Übersicht: gemerkte Sortierung');
$get('Übersicht zurücksetzen', '?action=resetOverview');
$get('Unerlaubtes Sortierfeld', '?sort=domain');
$get('Unerlaubte Reihenfolge und Anzahl', '?order=x&items=7');

/* 2. Lesen, neu, bearbeiten */

$get('Lesen: alle Angaben, geändert von Gelöschtem', "?id=$full");
$get('Lesen: Frist abgelaufen', "?id=$past");
$get('Lesen: Frist beginnt später', "?id=$soon");
$get('Lesen: aktiver Mandant', "?id=$clientId");
$get('Neu', '?action=new');
$get('Bearbeiten: alle Angaben', "?action=edit&id=$full");
$get('Bearbeiten: Frist', "?action=edit&id=$past");
$wrong = ['name' => '', 'comment' => '<Neu>', 'protocol' => str_repeat('p', 51), 'domain' => 'frist.test', 'port' => str_repeat('1', 51), 'status' => 'active', 'valid' => 'limited', 'validFrom' => ['date' => '2026-02-31', 'time' => '10:15']];
$send('Neu: Fehler, Eingaben bleiben', '?action=new', $wrong);
$send('Bearbeiten: Fehler, Eingaben bleiben', "?action=edit&id=$full", $wrong);
$send('Neu: falscher Hash', '?action=new', ['name' => 'Falsch', 'domain' => 'falsch.test'], ['hash' => 'x']);
$send('Bearbeiten: falscher Hash', "?action=edit&id=$full", ['name' => 'Falsch'], ['hash' => 'x']);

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
$pdo->exec("UPDATE `cube_client` SET `domain` = 'entsorgt.test' WHERE `id` = $soon");
$get('Wiederherstellen: Domain vergeben', "?id=$trashed", ['recover' => '1'] + $sign('recover', $trashed));
$get('Wiederherstellen: falscher Hash', "?id=$trashed", ['recover' => '1', 'hash' => 'x'] + $sign('recover', $trashed));
$pdo->exec("UPDATE `cube_client` SET `domain` = 'bald.test' WHERE `id` = $soon");
$get('Wiederherstellen', "?id=$trashed", ['recover' => '1'] + $sign('recover', $trashed));
$pdo->exec("UPDATE `cube_client` SET `changed` = '2026-02-06 01:02:03' WHERE `id` = $trashed");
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
$super('client/?action=resetOverview');
$get('100 Einträge', '?items=100');

/* 6. Ungültige Aufrufe */

foreach( ['Unbekannte Aktion' => '?action=gibtesnicht', 'Unbekannte ID' => '?id=999999', 'Ungültige ID' => '?id=1x', 'Bearbeiten ohne ID' => '?action=edit',
    'Löschen ohne ID' => '?action=delete', 'Suche mit ID' => "?action=search&id=$past", 'Löschen mit ID' => "?action=delete&id=$past", 'Unbekannte Aktion mit ID' => "?action=gibtesnicht&id=$past"] as $name => $query ) {
    $get($name, $query);
}
$case('Admin: kein Zugriff', $request('client/'));
$case('Abgemeldet', $browser($url)('client/'));

$compare('clientpages');
