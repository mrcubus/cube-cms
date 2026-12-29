<?php

/* Bereich Superadmins: HTML und Weiterleitungen jeder Seite, Zeichen für Zeichen mit superadminpages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\superadminpages.php neu
// schreibt superadminpages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Was gespeichert und verschickt wird, prüft superadmins.php. Hier geht es nur darum, was die Seiten anzeigen.

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';
include $site .'admin/function/function.cbFormHash.php';

/* Beispieldaten */

$superUgc = (int)$one("SELECT `id` FROM `cube_user_group_client` WHERE `type` = 'superadmin'");
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$super = $browser($url);
tCheck('Anmeldung als Superadmin', $signIn($super, 'super@example.test')['code'] === 302);

$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'version' => 1];
// Rückgabe: ID der Zuordnung
$add = function(string $name, array $data = [], array $user = []) use ( $pdo, $account, $superUgc ): int {
    $id = tInsert($pdo, 'user', $user + $account + ['email' => "$name@example.test", 'firstname' => ucfirst($name)]);
    return tInsert($pdo, 'user_group_client', $data + ['created' => '2026-01-02 03:04:05', 'createdBy' => $superUgc, 'userId' => $id, 'type' => 'superadmin', 'status' => 'active', 'valid' => 'permanent']);
};

$profile = ['lastname' => 'Voll <b>', 'organization' => 'Firma & Co', 'department' => 'Abteilung', 'position' => 'Leitung', 'street' => 'Weg', 'hnr' => '5a', 'postalCode' => '01234', 'city' => 'Köln', 'phone' => '+49 1'];
$gone = $add('Weg', ['deleted' => 1, 'changed' => '2026-02-01 01:02:03', 'changedBy' => $superUgc]);
$full = $add('Vera', ['changed' => '2026-02-03 14:05:06', 'changedBy' => $gone], $profile + ['emailPending' => 'neu@example.test', 'dateFormat' => 'm/d/Y', 'timeFormat' => '12h', 'version' => 7]);
$open = $add('Offen', ['createdBy' => $full], ['verified' => null]);
$past = $add('Frist', ['valid' => 'limited', 'validFrom' => '2020-01-01 08:30:00', 'validTill' => '2021-01-01 00:00:00', 'createdBy' => null]);
$soon = $add('Bald', ['status' => 'inactive', 'valid' => 'limited', 'validFrom' => '2099-01-01 00:00:00', 'createdBy' => $ugcId], ['city' => 'Ulm']);
$secret = $add('Zweifaktor');
tInsert($pdo, 'user_totp', ['userId' => $one("SELECT `userId` FROM `cube_user_group_client` WHERE `id` = $secret"), 'secret' => 'x', 'lastStep' => 0, 'created' => '2026-01-01 00:00:00']);

// Überall andere Werte: Bei gleichen wäre die Reihenfolge in der Übersicht Zufall. [erstellt von, geändert von]
$history = [$superUgc => [$secret, 'NULL'], $full => [$superUgc, $gone], $open => [$full, $superUgc], $past => ['NULL', $full], $soon => [$ugcId, $open], $secret => [$past, $soon]];
foreach( $history as $id => [$createdBy, $changedBy] ) {
    $changed = $changedBy === 'NULL' ? 'NULL' : "'2026-02-03 14:05:$id'";
    $pdo->exec("UPDATE `cube_user_group_client` SET `created` = '2026-01-02 03:04:$id', `createdBy` = $createdBy, `changed` = $changed, `changedBy` = $changedBy WHERE `id` = $id");
}

// Formular-Hash wie auf der Seite berechnen
$sign = function(string $action, ?int $id) use ( $one, $superUgc ): array {
    $_SESSION['sessionId'] = $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = $superUgc");
    return ['id' => (string)$id, 'hash' => cbFormHash('settingsSuperadmin', $action, $id === null ? null : (string)$id, $superUgc), 'submitForm' => '1'];
};

$get = fn(string $name, string $query = '', ?array $post = null) => $case($name, $super('superadmin/'. $query, $post));

// Formular öffnen, Angaben ändern, abschicken
$send = function(string $name, string $query, array $values, array $extra = []) use ( $form, $case, $super ): void {
    $post = $form($super('superadmin/'. $query)['html'], 'submitForm') ?? [];
    $post['superadmin'] = array_replace($post['superadmin'] ?? [], $values);
    $case($name, $super('superadmin/'. $query, array_replace($post, $extra)));
};

/* 1. Übersicht */

$get('Übersicht');
foreach( ['changed', 'changedBy', 'created', 'createdBy', 'email', 'id', 'name', 'status'] as $sort ) {
    $get("Übersicht: nach $sort", "?sort=$sort&order=desc");
}
$get('Übersicht: gemerkte Sortierung');
$get('Übersicht zurücksetzen', '?action=resetOverview');
$get('Unerlaubtes Sortierfeld', '?sort=password');
$get('Unerlaubte Reihenfolge und Anzahl', '?order=x&items=7');

/* 2. Lesen, neu, bearbeiten */

$get('Lesen: alle Angaben, neue E-Mail-Adresse offen', "?id=$full");
$get('Lesen: unbestätigt', "?id=$open");
$get('Lesen: Frist abgelaufen', "?id=$past");
$get('Lesen: Frist beginnt später, nur Ort', "?id=$soon");
$get('Lesen: Zwei-Faktor-Anmeldung', "?id=$secret");
$get('Lesen: eigenes Konto', "?id=$superUgc");
$get('Neu', '?action=new');
$get('Bearbeiten: alle Angaben, neue E-Mail-Adresse offen', "?action=edit&id=$full");
$get('Bearbeiten: unbestätigt', "?action=edit&id=$open");
$get('Bearbeiten: Frist', "?action=edit&id=$past");
$wrong = ['firstname' => '', 'lastname' => '<Neu>', 'hnr' => str_repeat('1', 21), 'city' => 'Ulm', 'timeFormat' => '12h', 'status' => 'active', 'valid' => 'limited', 'validFrom' => ['date' => '2026-02-31', 'time' => '10:15']];
$send('Neu: Fehler, Eingaben bleiben', '?action=new', $wrong + ['email' => ' a@b ', 'emailRepeat' => 'a@c']);
$send('Bearbeiten: Fehler, Eingaben bleiben', "?action=edit&id=$full", $wrong + ['emailNew' => ' a@b ', 'emailNewRepeat' => 'a@c', 'sendNewPassword' => '1', 'removePendingEmail' => '1']);
$send('Neu: falscher Hash', '?action=new', ['firstname' => 'Bleibt', 'email' => 'bleibt@example.test', 'status' => 'active'], ['hash' => 'x']);
$send('Bearbeiten: falscher Hash', "?action=edit&id=$full", ['firstname' => 'Bleibt', 'status' => 'inactive'], ['hash' => 'x']);

/* 3. Suche */

$get('Suchergebnisse ohne Suche', '?action=searchResult');
$get('Suche', '?action=search');
$get('Suche: leer abgeschickt', '?action=search', ['submitForm' => 1]);
$search = fn(string $value) => ['submitForm' => 1, 'search' => ['abcde1' => ['fghij1' => ['condition' => 'include', 'field' => 'lastname', 'operator' => 'in', 'value' => $value]]]];
$get('Suche: abgeschickt', '?action=search', $search('Test'));
$get('Suchergebnisse', '?action=searchResult');
$get('Suche: gespeicherte Suche', '?action=search');
$get('Übersicht mit aktiver Suche');
$get('Lesen mit aktiver Suche', "?id=$full");
$get('Neu mit aktiver Suche', '?action=new');
$get('Bearbeiten mit aktiver Suche', "?action=edit&id=$full");
$get('Suchergebnisse: Reihenfolge', '?action=searchResult&sort=email&order=desc');
$get('Suche: ein Treffer abgeschickt', '?action=search', $search('Voll'));
$get('Suchergebnisse: ein Treffer', '?action=searchResult');
$get('Suche: ohne Treffer abgeschickt', '?action=search', $search('Gibt es nicht'));
$get('Suchergebnisse: keine Treffer', '?action=searchResult');
$get('Suche zurücksetzen', '?action=resetSearch');

/* 4. Papierkorb */

$get('Papierkorb', '?action=trash');
$get('Papierkorb: Reihenfolge', '?action=trash&sort=name&order=asc');
$get('Papierkorb zurücksetzen', '?action=resetTrash');
$get('Papierkorb: lesen', "?id=$gone");
$get('Papierkorb: bearbeiten', "?action=edit&id=$gone");
$pdo->exec("UPDATE `cube_user` SET `emailPending` = 'Weg@example.test' WHERE `email` = 'Bald@example.test'");
$get('Wiederherstellen: Adresse vergeben', "?id=$gone", ['recover' => '1'] + $sign('recover', $gone));
$get('Wiederherstellen: falscher Hash', "?id=$gone", ['recover' => '1', 'hash' => 'x'] + $sign('recover', $gone));
$pdo->exec("UPDATE `cube_user` SET `emailPending` = NULL WHERE `email` = 'Bald@example.test'");
$get('Wiederherstellen', "?id=$gone", ['recover' => '1'] + $sign('recover', $gone));
$pdo->exec("UPDATE `cube_user_group_client` SET `changed` = '2026-02-06 01:02:03' WHERE `id` = $gone");
$get('Papierkorb: leer', '?action=trash');
$get('Übersicht ohne Papierkorb');
$get('Lesen ohne Papierkorb', "?id=$soon");
$get('Suche ohne Papierkorb', '?action=search');
$get('Löschen', '?action=delete', $sign('delete', $gone));
$get('Löschen: eigenes Konto', '?action=delete', $sign('delete', $superUgc));
$get('Löschen: falscher Hash', '?action=delete', ['hash' => 'x'] + $sign('delete', $past));
$get('Endgültig löschen: falscher Hash', '?action=deleteFinal', ['hash' => 'x'] + $sign('deleteFinal', $gone));
$get('Endgültig löschen', '?action=deleteFinal', $sign('deleteFinal', $gone));
$get('Papierkorb leeren: falscher Hash', '?action=clear', ['hash' => 'x']);
$get('Papierkorb leeren', '?action=clear', $sign('clear', null));

/* 5. Hinweise nach einer Aktion */

$get('Zwei-Faktor zurücksetzen: falscher Hash', "?id=$secret", ['hash' => 'x', 'twoFactorReset' => '1'] + $sign('twoFactorReset', $secret));
$get('Zwei-Faktor zurücksetzen', "?id=$secret", ['twoFactorReset' => '1'] + $sign('twoFactorReset', $secret));
$get('Hinweis nach dem Zurücksetzen', "?id=$secret");
$get('Hinweis erscheint nur einmal', "?id=$secret");
$get('Einladung: bereits bestätigt', "?id=$secret", ['invite' => '1'] + $sign('invite', $secret));

/* 6. Blättern */

for( $i = 1; $i <= 110; $i++ ) {
    $add(sprintf('Viele%03d', $i));
}
$get('Seite 1 von mehreren');
$get('Seite 3, 10 Einträge, absteigend nach E-Mail', '?items=10&page=3&sort=email&order=desc');
$get('Einstellungen bleiben beim nächsten Aufruf');
$get('Seite 1', '?page=1&sort=email');
$get('Seite, die es nicht gibt', '?page=99');
$super('superadmin/?action=resetOverview');
$get('100 Einträge', '?items=100');

/* 7. Ungültige Aufrufe */

foreach( ['Unbekannte Aktion' => '?action=gibtesnicht', 'Unbekannte ID' => '?id=999999', 'Ungültige ID' => '?id=1x', 'Kein Superadmin' => "?id=$ugcId", 'Bearbeiten ohne ID' => '?action=edit', 'Bearbeiten: eigenes Konto' => "?action=edit&id=$superUgc",
    'Löschen ohne ID' => '?action=delete', 'Suche mit ID' => "?action=search&id=$past", 'Löschen mit ID' => "?action=delete&id=$past", 'Unbekannte Aktion mit ID' => "?action=gibtesnicht&id=$past"] as $name => $query ) {
    $get($name, $query);
}
$case('Admin: kein Zugriff', $request('superadmin/'));
$case('Abgemeldet', $browser($url)('superadmin/'));

$compare('superadminpages');
