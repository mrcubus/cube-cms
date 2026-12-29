<?php

/* Bereiche Beitragsarten und Medien-Ordner: HTML und Weiterleitungen jeder Seite, Zeichen für Zeichen mit containerpages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\containerpages.php neu
// schreibt containerpages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Was gespeichert wird, prüft containers.php. Hier geht es nur darum, was die Seiten anzeigen.
// Beide Bereiche nutzen denselben Code: Die Beitragsarten werden ganz geprüft, von den Medien-Ordnern nur, was dort anders heißt.
include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';

/* Beispieldaten */

// Die Container aus site_setup.php gehören nicht hierher
$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);
$pdo->exec("UPDATE `cube_content_container` SET `clientId` = $second");

$time = ['created' => '2026-01-02 03:04:05', 'createdBy' => $ugcId];
$container = fn(string $name, array $data = []) => tInsert($pdo, 'content_container', $data + $time + ['clientId' => $clientId, 'type' => 'content', 'name' => $name, 'depth' => 1, 'itemsPerPage' => 25, 'sort' => 'title', 'visibility' => 'visible']);

$top = $container('Oben <b> & "mehr"', ['comment' => "Zeile 1 <i>\nZeile 2", 'itemsPerPage' => 50, 'sort' => 'createdBy', 'order' => 'desc', 'defaultWorkflow' => $workflow, 'checkout' => 1, 'cachedrop' => 'optional', 'icon' => 'folder.svg', 'export' => 'json',
    'trash' => 'enabled', 'recoverable' => 7, 'versionControl' => 'optional', 'versionControlDefault' => 'new', 'maxVersions' => '50', 'changed' => '2026-02-03 14:05:06', 'changedBy' => $ugcId, 'version' => 4]);
$pdo->exec("UPDATE `cube_template` SET `default` = '[$top]' WHERE `id` = $template");
$pdo->exec("UPDATE `cube_content_container` SET `defaultTemplate` = $template WHERE `id` = $top");
$middle = $container('Mitte', ['parentId' => $top, 'depth' => 2, 'visibility' => 'hidden', 'versionControl' => 'forced', 'cachedrop' => 'forced', 'icon' => 'gibtesnicht.svg']);
$bottom = $container('Unten', ['parentId' => $middle, 'depth' => 3]);
$container('Ändern', ['parentId' => $top, 'depth' => 2]);
$lone = $container('Einzeln', ['visibility' => 'hidden']);

$mediaTop = $container('Bilder', ['type' => 'media', 'comment' => 'Alle Bilder', 'versionControl' => 'optional', 'trash' => 'enabled', 'recoverable' => 30]);
$mediaBelow = $container('Logos', ['type' => 'media', 'parentId' => $mediaTop, 'depth' => 2]);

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

[$nina] = $person('nina', ['adminContentNew' => 1]);
[$emil, $emilUgc] = $person('emil', ['adminContentEdit' => 1]);
[$dora] = $person('dora', ['adminContentDelete' => 1]);
[$udo] = $person('udo', ['adminMediaEdit' => 1]);
$super = $browser($url);
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$signIn($super, 'super@example.test');

// Geändert von jemandem, dessen Zugang gelöscht ist
$gone = tInsert($pdo, 'user_group_client', ['userId' => $userId, 'groupId' => $admin['groupId'], 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent', 'deleted' => 1]);
$pdo->exec("UPDATE `cube_content_container` SET `createdBy` = $gone, `changed` = '2026-02-04 10:00:00', `changedBy` = $emilUgc WHERE `id` = $middle");

/* Seiten abrufen */

// Die Auswahl der Symbole steht in jeder Maske, festgehalten wird sie nur einmal
$icons = false;
$case = function(string $name, array $response) use ( $case, &$icons ): void {
    if( str_contains($response['html'], 'id="iconPickerList"') ) {
        if( $icons ) {
            $response['html'] = preg_replace('~(id="iconPickerList">).*?(<p class="x" id="iconPickerEmpty">)~s', '$1[Symbole wie im ersten Fall]$2', $response['html']);
        }
        $icons = true;
    }
    $case($name, $response);
};
$zone = 'settingsContent';
$key = 'contentContainer';

$get = function(string $name, callable $browse, string $query = '', ?array $post = null) use ( $case, &$zone ): void {
    $case($name, $browse("$zone/". $query, $post));
};

// Formular öffnen, Angaben ändern, abschicken
$send = function(string $name, callable $browse, string $query, array $values) use ( $form, $case, &$zone, &$key ): void {
    $post = $form($browse("$zone/". $query)['html'], 'submitForm') ?? [];
    $post[$key] = $values + ( $post[$key] ?? [] );
    $case($name, $browse("$zone/". $query, $post));
};

// Formular einer Seite mit dieser Aktion abschicken, z.B. "delete" oder "recover"
$press = function(string $name, callable $browse, string $page, string $target, array $change = []) use ( $forms, $case, &$zone ): void {
    $wanted = $target === 'recover' ? 'recover' : 'submitForm';
    foreach( $forms($browse("$zone/". $page)['html']) as $post ) {
        if( isset($post[$wanted], $post['hash']) ) {
            $case($name, $browse("$zone/". ( $target === 'recover' ? $page : "?action=$target" ), $change + $post));
            return;
        }
    }
    tCheck("Formular für $name", false);
};

/* 1. Übersicht: Baum und Filter */

$get('Übersicht', $request);
$ajax = function(string $name, int $id, string $set = 'open') use ( $case, $request, &$zone ): void {
    $case($name, $request("ajax/ajax.php?action=toggleItem&area=$zone&set=$set&id=$id"));
};
$ajax('Aufklappen', $top);
$ajax('Aufklappen: zweite Ebene', $middle);
$ajax('Aufklappen: ohne Container darunter', $lone);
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
$request("$zone/?action=resetOverview");

/* 2. Lesen, neu, bearbeiten */

$get('Lesen: alle Angaben, Container darunter', $request, "?id=$top");
$get('Lesen: mit Eltern-Element, gelöschter Ersteller', $request, "?id=$middle");
$get('Lesen: ohne Container darunter', $request, "?id=$bottom");
$get('Neu', $request, '?action=new');
$get('Bearbeiten: alle Angaben', $request, "?action=edit&id=$top");
$get('Bearbeiten: mit Eltern-Element', $request, "?action=edit&id=$middle");
$send('Neu: Fehler, Eingaben bleiben', $request, '?action=new', ['name' => '', 'comment' => str_repeat('x', 1001), 'itemsPerPage' => '100', 'sort' => 'changed', 'order' => 'desc', 'visibility' => 'visible', 'parent' => (string)$middle, 'trash' => 'enabled', 'recoverable' => '15',
    'defaultWorkflow' => (string)$workflow, 'checkout' => '1', 'cachedrop' => 'forced', 'icon' => 'photo.svg', 'export' => ['json'], 'versionControl' => 'forced', 'versionControlDefault' => 'new', 'maxVersions' => '100']);
$send('Bearbeiten: Fehler, Eingaben bleiben', $request, "?action=edit&id=$lone", ['name' => ' ', 'comment' => '<Neu>']);

/* 3. Benutzer ohne Admin-Status, Superadmin */

foreach( ['Nina' => $nina, 'Emil' => $emil, 'Dora' => $dora] as $name => $browse ) {
    $get("$name: Übersicht", $browse);
    $get("$name: lesen", $browse, "?id=$lone");
    $get("$name: neu", $browse, '?action=new');
    $get("$name: bearbeiten", $browse, "?action=edit&id=$lone");
}
$get('Udo: Übersicht (nur Medien-Ordner erlaubt)', $udo);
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
    $pdo->exec("UPDATE `cube_content_container` SET `deleted` = 1, `changed` = '2026-03-0". ( $i + 1 ) ." 10:00:00', `changedBy` = $ugcId WHERE `id` = $id");
}
$get('Papierkorb', $request, '?action=trash');
$get('Papierkorb: nach Name', $request, '?action=trash&sort=name&order=asc');
$get('Papierkorb: Eltern-Element auch gelöscht', $request, "?id=$bottom");
$get('Papierkorb: mit Container darunter', $request, "?id=$middle");
$get('Papierkorb: einzelner Container', $request, "?id=$lone");
$get('Papierkorb: Container bearbeiten', $request, "?action=edit&id=$lone");
$get('Übersicht mit Papierkorb', $request);
$get('Neu mit Papierkorb', $request, '?action=new');
foreach( ['Nina' => $nina, 'Emil' => $emil, 'Dora' => $dora] as $name => $browse ) {
    $get("$name: Papierkorb", $browse, '?action=trash');
    $get("$name: Container im Papierkorb", $browse, "?id=$lone");
}

$same = $container('Einzeln');
$press('Wiederherstellen: Name vergeben', $request, "?id=$lone", 'recover');
$pdo->exec("DELETE FROM `cube_content_container` WHERE `id` = $same");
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
    $container(sprintf('Viele %03d', $i));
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

/* 8. Medien-Ordner */

$zone = 'settingsMedia';
$key = 'mediaContainer';
$get('Medien: Übersicht', $request);
$ajax('Medien: aufklappen', $mediaTop);
$ajax('Medien: Beitragsart aufklappen', $top);
$get('Medien: Udo, Übersicht', $udo);
$get('Medien: Nina, Übersicht', $nina);
$get('Medien: lesen', $request, "?id=$mediaTop");
$get('Medien: Beitragsart lesen', $request, "?id=$top");
$get('Medien: neu', $request, '?action=new');
$get('Medien: bearbeiten', $request, "?action=edit&id=$mediaBelow");
$send('Medien: Fehler', $request, '?action=new', ['name' => '']);
$get('Medien: Suche', $request, '?action=search');
$press('Medien: löschen', $request, "?id=$mediaBelow", 'delete');
$pdo->exec("UPDATE `cube_content_container` SET `changed` = '2026-03-04 10:00:00' WHERE `id` = $mediaBelow");
$get('Medien: Papierkorb', $request, '?action=trash');
$get('Medien: lesen im Papierkorb', $request, "?id=$mediaBelow");
$get('Medien: Container darunter im Papierkorb', $request, "?id=$mediaTop");
$press('Medien: endgültig löschen', $request, "?id=$mediaBelow", 'deleteFinal');
$press('Medien: oberen löschen', $request, "?id=$mediaTop", 'delete');
$press('Medien: Papierkorb leeren', $request, '?action=trash', 'clear');

$compare('containerpages');
