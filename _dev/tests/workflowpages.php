<?php

/* Bereich Workflows: HTML und Weiterleitungen jeder Seite, Zeichen für Zeichen mit workflowpages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\workflowpages.php neu
// schreibt workflowpages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Was gespeichert wird, prüft workflows.php. Hier geht es nur darum, was die Seiten anzeigen.

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';
include $site .'admin/function/function.cbFormHash.php';

/* Beispieldaten */

$time = ['created' => '2026-01-02 03:04:05', 'createdBy' => $ugcId];
$add = fn(string $name, array $data = []) => tInsert($pdo, 'workflow', $data + $time + ['clientId' => $clientId, 'name' => $name]);
$approve = fn(int $id, string $transition, int $processId) => tInsert($pdo, 'workflow_approval', ['workflowId' => $id, 'transition' => $transition, 'processId' => $processId]);

$process2 = tInsert($pdo, 'approval_process', $time + ['clientId' => $clientId, 'name' => 'Ämter <b> & "Recht"']);
$processTrashed = tInsert($pdo, 'approval_process', $time + ['clientId' => $clientId, 'name' => 'Alter Prozess', 'deleted' => 1]);

// Benutzer: Rita darf alles mit Workflows und einiges sehen, Nina nur anlegen, Udo hat gar keinen Zugriff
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
[$rita, $ritaRole, $ritaUgc] = $person('rita', ['adminWorkflowNew' => 1, 'adminWorkflowEdit' => 1, 'adminWorkflowDelete' => 1, 'adminApprovalEdit' => 1, 'adminContentEdit' => 1, 'groupView' => json_encode([(string)$admin['groupId']])]);
[$nina] = $person('nina', ['adminWorkflowNew' => 1]);
[$udo] = $person('udo', ['adminGroupEdit' => 1]);
[, , $gone] = $person('gelöscht', ['adminGroupEdit' => 1]);
$pdo->exec("UPDATE `cube_user_group_client` SET `deleted` = 1 WHERE `id` = $gone");

$all = $add('Alles <b>&', ['comment' => "Zeile 1 <i>\nZeile 2", 'newPrivate' => 1, 'newDraft' => 1, 'newActive' => 2, 'privateDraft' => 2, 'draftActive' => 2, 'activeDraft' => 1, 'inactiveActive' => 2, 'checkin' => 2, 'changed' => '2026-02-03 14:05:06', 'changedBy' => $ritaUgc]);
$approve($all, 'newActive', $process2);
$approve($all, 'draftActive', $processTrashed);
$approve($all, 'inactiveActive', $process);
$approve($all, 'checkin', $process2);
$none = $add('Nichts', ['createdBy' => null]);
$strange = $add('Freigabe für privat', ['newPrivate' => 2, 'createdBy' => $gone]);
$used = $add('In Rollen & Medien');
$containers = array_map(fn(array $data) => tInsert($pdo, 'content_container', $data + ['clientId' => $clientId, 'defaultWorkflow' => $used]), [
    ['type' => 'content', 'name' => 'Artikel <neu>'], ['type' => 'media', 'name' => 'Bilder'], ['type' => 'content', 'name' => 'Weg', 'deleted' => 1]
]);
foreach( [['name' => 'Redaktion <1>'], ['name' => 'Alte Rolle', 'deleted' => 1]] as $data ) {
    $roleId = tInsert($pdo, 'role', $data + ['clientId' => $clientId]);
    foreach( array_slice($containers, 0, 2) as $containerId ) {
        tInsert($pdo, 'role_workflow', ['roleId' => $roleId, 'containerId' => $containerId, 'workflowId' => $used]);
    }
}

// Formular-Hash wie auf der Seite berechnen
$sign = function(int|string $ugcId, string $action, int $id) use ( $one ): array {
    $_SESSION['sessionId'] = $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = ". (int)$ugcId);
    return ['id' => (string)$id, 'hash' => cbFormHash('settingsWorkflow', $action, (string)$id, $ugcId)];
};

/* Seiten abrufen */

$get = fn(string $name, callable $browse, string $query = '', ?array $post = null) => $case($name, $browse('workflow/'. $query, $post));

// Formular öffnen, Angaben ändern, abschicken
$send = function(string $name, callable $browse, string $query, array $values) use ( $form, $case ): void {
    $post = $form($browse('workflow/'. $query)['html'], 'submitForm') ?? [];
    $post['workflow'] = array_replace_recursive($post['workflow'] ?? [], $values);
    $case($name, $browse('workflow/'. $query, $post));
};

/* 1. Lesen, neu, bearbeiten */

$get('Übersicht', $request);
$get('Lesen: alle Arten von Übergängen, Kommentar', $request, "?id=$all");
$get('Lesen: nichts erlaubt, Ersteller unbekannt', $request, "?id=$none");
$get('Lesen: Ersteller gelöscht', $request, "?id=$strange");
$get('Lesen: genutzt von Containern und Rollen', $request, "?id=$used");
$get('Neu', $request, '?action=new');
$get('Bearbeiten', $request, "?action=edit&id=$all");
$get('Bearbeiten: Freigabe für privat gespeichert', $request, "?action=edit&id=$strange");
$send('Neu: Fehler, Eingaben bleiben', $request, '?action=new', ['name' => '', 'comment' => str_repeat('x', 1001), 'mode' => ['newActive' => 'approval', 'draftActive' => 'approval', 'checkin' => 'approval', 'newPrivate' => 'approval', 'activeDraft' => 'direct'], 'process' => ['newActive' => (string)$process2]]);
$send('Bearbeiten: Fehler, Eingaben bleiben', $request, "?action=edit&id=$none", ['name' => 'Alles <b>&', 'comment' => '<Neu>', 'mode' => ['checkin' => 'direct']]);

/* 2. Benutzer ohne Admin-Status */

$get('Rita: Übersicht', $rita);
$get('Rita: Neu', $rita, '?action=new');
$get('Rita: lesen', $rita, "?id=$all");
$get('Rita: genutzten Workflow lesen', $rita, "?id=$used");
$get('Rita: bearbeiten', $rita, "?action=edit&id=$all");
$get('Nina: Übersicht', $nina);
$get('Nina: lesen', $nina, "?id=$all");
$get('Nina: genutzten Workflow lesen', $nina, "?id=$used");
$get('Nina: bearbeiten', $nina, "?action=edit&id=$none");
$get('Udo: Übersicht', $udo);

/* 3. Suche */

$get('Suchergebnisse ohne Suche', $request, '?action=searchResult');
$get('Suche', $request, '?action=search');
$get('Suche: leer abgeschickt', $request, '?action=search', ['submitForm' => 1]);
$search = fn(string $value) => ['submitForm' => 1, 'search' => ['abcde1' => ['fghij1' => ['condition' => 'include', 'field' => 'name', 'operator' => 'in', 'value' => $value]]]];
$get('Suche: abgeschickt', $request, '?action=search', $search('Nichts, Freigabe für privat'));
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
foreach( [$strange, $none, $used] as $i => $id ) {
    $pdo->exec("UPDATE `cube_workflow` SET `deleted` = 1, `changed` = '2026-03-0". ( $i + 1 ) ." 10:00:00', `changedBy` = $ugcId WHERE `id` = $id");
}
$get('Papierkorb', $request, '?action=trash');
$get('Papierkorb: Workflow lesen', $request, "?id=$none");
$get('Papierkorb: genutzten Workflow lesen', $request, "?id=$used");
$get('Papierkorb: Workflow bearbeiten', $request, "?action=edit&id=$none");
$get('Übersicht mit Papierkorb', $request);
$get('Neu mit Papierkorb', $request, '?action=new');
$get('Rita: Papierkorb', $rita, '?action=trash');
$get('Rita: Workflow im Papierkorb', $rita, "?id=$none");
$get('Nina: Papierkorb', $nina, '?action=trash');
$get('Nina: Workflow im Papierkorb', $nina, "?id=$none");
$add('Nichts');
$get('Wiederherstellen: Name vergeben', $request, "?id=$none", $sign($ugcId, 'recover', $none));
$get('Wiederherstellen', $request, "?id=$strange", $sign($ugcId, 'recover', $strange));
$get('Endgültig löschen: genutzt', $request, '?action=deleteFinal', $sign($ugcId, 'deleteFinal', $used));
$get('Endgültig löschen: Meldung nach der Weiterleitung', $request, "?id=$used");
$get('Endgültig löschen: Meldung erscheint nur einmal', $request, "?id=$used");
$get('Endgültig löschen', $request, '?action=deleteFinal', $sign($ugcId, 'deleteFinal', $none));
$get('Löschen', $request, '?action=delete', $sign($ugcId, 'delete', $strange));
$get('Löschen: genutzt', $request, '?action=delete', $sign($ugcId, 'delete', $workflow));
$get('Löschen: Meldung nach der Weiterleitung', $request, "?id=$workflow");
$get('Löschen: falscher Hash', $request, '?action=delete', ['hash' => 'x'] + $sign($ugcId, 'delete', $all));
$get('Papierkorb leeren: falscher Hash', $request, '?action=clear', ['hash' => 'x']);
$get('Papierkorb zurücksetzen', $request, '?action=resetTrash');

/* 5. Sortieren und blättern */

for( $i = 1; $i <= 110; $i++ ) {
    $add(sprintf('Viele %03d', $i));
}
$get('Seite 1 von mehreren', $request);
$get('Seite 3, 10 Einträge, absteigend nach ID', $request, '?items=10&page=3&sort=id&order=desc');
$get('Einstellungen bleiben beim nächsten Aufruf', $request);
$get('Seite 1 leitet um', $request, '?page=1&sort=id');
$get('Seite, die es nicht gibt', $request, '?page=99');
$get('Übersicht zurücksetzen', $request, '?action=resetOverview');
$get('100 Einträge', $request, '?items=100');
$request('workflow/?action=resetOverview');
$get('Unerlaubte Anzahl', $request, '?items=7&action=');
$get('Unerlaubtes Sortierfeld', $request, '?sort=comment');
$get('Unerlaubte Reihenfolge', $request, '?order=x');

/* 6. Ohne Freigabe-Prozesse */

$pdo->exec("UPDATE `cube_approval_process` SET `deleted` = 1");
$get('Neu ohne Prozesse', $request, '?action=new');
$get('Nina: neu ohne Prozesse', $nina, '?action=new');

/* 7. Ungültige Aufrufe */

$get('Unbekannte Aktion', $request, '?action=gibtesnicht');
$get('Unbekannte ID', $request, '?id=999999');
$get('Ungültige ID', $request, '?id=1x');
$get('Bearbeiten ohne ID', $request, '?action=edit');
$get('Abgemeldet', $browser($url));

$compare('workflowpages');
