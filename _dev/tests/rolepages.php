<?php

/* Bereich Rollen: HTML und Weiterleitungen jeder Seite, Zeichen für Zeichen mit rolepages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\rolepages.php neu
// schreibt rolepages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Was gespeichert wird, prüft roles.php. Hier geht es nur darum, was die Seiten anzeigen.

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';
include $site .'admin/function/function.cbFormHash.php';

/* Beispieldaten */

$areas = ['content', 'media', 'template', 'rule', 'group'];
$rights = ['view', 'edit', 'delete', 'deleteOwn', 'new', 'searchLocal'];
$adminAreas = ['content', 'media', 'template', 'rule', 'group', 'role', 'workflow', 'approval'];
$adminActions = ['new', 'edit', 'delete'];
$time = ['created' => '2026-01-02 03:04:05', 'createdBy' => $ugcId];

// Je Bereich ein Ordner, darin ein weiterer
$c = [];
foreach( ['content' => 'content_container', 'media' => 'content_container', 'template' => 'template_container', 'rule' => 'rule_container', 'group' => 'group'] as $area => $table ) {
    $type = $table === 'content_container' ? ['type' => $area] : [];
    $parent = tInsert($pdo, $table, $type + ['clientId' => $clientId, 'name' => "$area <oben> & \"mehr\""]);
    $c[$area] = [(string)$parent, (string)tInsert($pdo, $table, $type + ['clientId' => $clientId, 'name' => "$area unten", 'parentId' => $parent])];
}

// $grant entscheidet, welche Rechte die Rolle bekommt
$role = function(string $name, callable $grant, array $extra = []) use ( $pdo, $clientId, $time, $areas, $rights, $adminAreas, $adminActions, $c ): int {
    $data = $extra + $time + ['clientId' => $clientId, 'name' => $name];
    $i = 0;
    foreach( $areas as $area ) {
        $data[$area .'SearchGlobal'] = $grant($i++) ? 1 : null;
        foreach( $rights as $right ) {
            $ids = array_values(array_filter($c[$area], function() use ( $grant, &$i ) { return $grant($i++); }));
            $data[$area . ucfirst($right)] = $ids ? json_encode($ids) : null;
        }
    }
    foreach( $adminAreas as $area ) {
        foreach( $adminActions as $action ) {
            $data['admin'. ucfirst($area) . ucfirst($action)] = $grant($i++) ? 1 : null;
        }
    }
    return tInsert($pdo, 'role', $data);
};
$all = $role('Alles <b>&', fn() => true, ['comment' => "Zeile 1 <i>\nZeile 2", 'changed' => '2026-02-03 14:05:06', 'changedBy' => $ugcId, 'version' => 4]);
$some = $role('Jedes dritte Recht', fn(int $i) => $i % 3 === 0);
$none = $role('Nichts', fn() => false);
tInsert($pdo, 'role_workflow', ['roleId' => $all, 'containerId' => $c['content'][0], 'workflowId' => $workflow]);
foreach( ['Zweite Gruppe', 'Ändern & <Prüfen>'] as $name ) {
    tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => $name, 'roleId' => $all]);
}

// Benutzer: Rita darf Rollen verwalten, Nina nur anlegen, Udo hat gar keinen Zugriff
$password2 = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$person = function(string $name, array $rights) use ( $pdo, $password2, $clientId, $browser, $url, $signIn, $time ): array {
    $roleId = tInsert($pdo, 'role', $rights + $time + ['clientId' => $clientId, 'name' => "Rolle $name"]);
    $groupId = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => "Gruppe $name", 'roleId' => $roleId]);
    $user = tInsert($pdo, 'user', $password2 + ['email' => "$name@example.test", 'firstname' => ucfirst($name)]);
    $id = tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $groupId, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
    $request = $browser($url);
    tCheck("Anmeldung $name", $signIn($request, "$name@example.test")['code'] === 302);
    return [$request, $roleId, $id];
};
$view = json_encode([$c['content'][0]]);
[$rita, $ritaRole, $ritaUgc] = $person('rita', ['adminRoleNew' => 1, 'adminRoleEdit' => 1, 'adminRoleDelete' => 1, 'contentView' => $view, 'groupView' => json_encode($c['group'])]);
[$nina] = $person('nina', ['adminRoleNew' => 1]);
[$udo] = $person('udo', ['adminGroupEdit' => 1]);
$weak = tInsert($pdo, 'role', $time + ['clientId' => $clientId, 'name' => 'Schwächer als Rita', 'contentView' => $view]);

// Formular-Hash wie auf der Seite berechnen
$sign = function(int|string $ugcId, string $action, int $id) use ( $one ): array {
    $_SESSION['sessionId'] = $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = ". (int)$ugcId);
    return ['id' => (string)$id, 'hash' => cbFormHash('settingsRole', $action, (string)$id, $ugcId)];
};

/* Seiten abrufen */

$get = fn(string $name, callable $browse, string $query = '', ?array $post = null) => $case($name, $browse('role/'. $query, $post));

// Formular öffnen, Angaben ändern, abschicken
$send = function(string $name, callable $browse, string $query, array $values) use ( $form, $case ): void {
    $post = $form($browse('role/'. $query)['html'], 'submitForm') ?? [];
    $post['role'] = $values + ( $post['role'] ?? [] );
    $case($name, $browse('role/'. $query, $post));
};

/* 1. Lesen, neu, bearbeiten */

$get('Übersicht', $request);
$get('Lesen: alle Rechte, Kommentar, Gruppen', $request, "?id=$all");
$get('Lesen: einzelne Rechte', $request, "?id=$some");
$get('Lesen: keine Rechte', $request, "?id=$none");
$get('Neu', $request, '?action=new');
$get('Bearbeiten: alle Rechte', $request, "?action=edit&id=$all");
$get('Bearbeiten: einzelne Rechte', $request, "?action=edit&id=$some");
$send('Neu: Fehler, Eingaben bleiben', $request, '?action=new', ['name' => '', 'comment' => str_repeat('x', 1001), 'content' => ['view' => [$c['content'][1]], 'workflow' => [$c['content'][0] => (string)$workflow]], 'admin' => ['role' => ['new' => '1']]]);
$send('Bearbeiten: Fehler, Eingaben bleiben', $request, "?action=edit&id=$some", ['name' => 'Admin', 'comment' => '<Neu>']);

/* 2. Benutzer ohne Admin-Status */

$get('Rita: Übersicht', $rita);
$get('Rita: Neu', $rita, '?action=new');
$get('Rita: stärkere Rolle lesen', $rita, "?id=$some");
$get('Rita: schwächere Rolle lesen', $rita, "?id=$weak");
$get('Rita: eigene Rolle lesen', $rita, "?id=$ritaRole");
$get('Rita: stärkere Rolle bearbeiten', $rita, "?action=edit&id=$some");
$get('Rita: eigene Rolle bearbeiten', $rita, "?action=edit&id=$ritaRole");
$get('Nina: Übersicht', $nina);
$get('Nina: lesen', $nina, "?id=$none");
$get('Nina: bearbeiten', $nina, "?action=edit&id=$none");
$get('Udo: Übersicht', $udo);

/* 3. Suche */

$get('Suchergebnisse ohne Suche', $request, '?action=searchResult');
$get('Suche', $request, '?action=search');
$get('Suche: leer abgeschickt', $request, '?action=search', ['submitForm' => 1]);
$search = fn(string $value) => ['submitForm' => 1, 'search' => ['abcde1' => ['fghij1' => ['condition' => 'include', 'field' => 'name', 'operator' => 'in', 'value' => $value]]]];
$get('Suche: abgeschickt', $request, '?action=search', $search('Nichts, Jedes dritte Recht'));
$get('Suchergebnisse', $request, '?action=searchResult');
$get('Suche: gespeicherte Suche', $request, '?action=search');
$get('Übersicht mit aktiver Suche', $request);
$get('Lesen mit aktiver Suche', $request, "?id=$none");
$get('Suchergebnisse: Reihenfolge', $request, '?action=searchResult&sort=name&order=desc');
$get('Suchergebnisse zurücksetzen', $request, '?action=resetSearchResult');
$get('Suche: ohne Treffer abgeschickt', $request, '?action=search', $search('Gibt es nicht'));
$get('Suchergebnisse: keine Treffer', $request, '?action=searchResult');
$get('Suche zurücksetzen', $request, '?action=resetSearch');

/* 4. Papierkorb */

$get('Papierkorb: leer', $request, '?action=trash');
foreach( [$some, $weak, $none] as $i => $id ) {
    $pdo->exec("UPDATE `cube_role` SET `deleted` = 1, `changed` = '2026-03-0". ( $i + 1 ) ." 10:00:00', `changedBy` = $ugcId WHERE `id` = $id");
}
$get('Papierkorb', $request, '?action=trash');
$get('Papierkorb: Rolle lesen', $request, "?id=$some");
$get('Papierkorb: Rolle bearbeiten', $request, "?action=edit&id=$some");
$get('Übersicht mit Papierkorb', $request);
$get('Neu mit Papierkorb', $request, '?action=new');
$get('Rita: Papierkorb', $rita, '?action=trash');
$get('Rita: stärkere Rolle im Papierkorb', $rita, "?id=$some");
$get('Rita: schwächere Rolle im Papierkorb', $rita, "?id=$weak");
$get('Nina: Papierkorb', $nina, '?action=trash');
$get('Nina: Rolle im Papierkorb', $nina, "?id=$none");
tInsert($pdo, 'role', $time + ['clientId' => $clientId, 'name' => 'Nichts']);
$get('Wiederherstellen: Name vergeben', $request, "?id=$none", $sign($ugcId, 'recover', $none));
$get('Wiederherstellen', $request, "?id=$weak", $sign($ugcId, 'recover', $weak));
$get('Endgültig löschen', $request, '?action=deleteFinal', $sign($ugcId, 'deleteFinal', $none));
$get('Löschen', $request, '?action=delete', $sign($ugcId, 'delete', $weak));
$get('Löschen: falscher Hash', $request, '?action=delete', ['hash' => 'x'] + $sign($ugcId, 'delete', $all));
$get('Papierkorb leeren: falscher Hash', $request, '?action=clear', ['hash' => 'x']);
$get('Papierkorb zurücksetzen', $request, '?action=resetTrash');

/* 5. Sortieren und blättern */

for( $i = 1; $i <= 110; $i++ ) {
    tInsert($pdo, 'role', $time + ['clientId' => $clientId, 'name' => sprintf('Viele %03d', $i)]);
}
$get('Seite 1 von mehreren', $request);
$get('Seite 3, 10 Einträge, absteigend nach ID', $request, '?items=10&page=3&sort=id&order=desc');
$get('Einstellungen bleiben beim nächsten Aufruf', $request);
$get('Seite 1 leitet um', $request, '?page=1&sort=id');
$get('Seite, die es nicht gibt', $request, '?page=99');
$get('Übersicht zurücksetzen', $request, '?action=resetOverview');
$get('100 Einträge', $request, '?items=100');
$request('role/?action=resetOverview');
$get('Unerlaubte Anzahl', $request, '?items=7&action=');
$get('Unerlaubtes Sortierfeld', $request, '?sort=comment');
$get('Unerlaubte Reihenfolge', $request, '?order=x');

/* 6. Ungültige Aufrufe */

$get('Unbekannte Aktion', $request, '?action=gibtesnicht');
$get('Unbekannte ID', $request, '?id=999999');
$get('Ungültige ID', $request, '?id=1x');
$get('Bearbeiten ohne ID', $request, '?action=edit');
$get('Abgemeldet', $browser($url));

$compare('rolepages');
