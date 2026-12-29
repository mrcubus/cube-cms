<?php

/* Bereich Freigabe-Prozesse: HTML und Weiterleitungen jeder Seite, Zeichen für Zeichen mit approvalpages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\approvalpages.php neu
// schreibt approvalpages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Was gespeichert wird, prüft approvals.php. Hier geht es nur darum, was die Seiten anzeigen.

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';
include $site .'admin/function/function.cbFormHash.php';

/* Beispieldaten */

$time = ['created' => '2026-01-02 03:04:05', 'createdBy' => $ugcId];
$add = fn(string $name, array $data = []) => tInsert($pdo, 'approval_process', $data + $time + ['clientId' => $clientId, 'name' => $name]);
$addGroup = fn(string $name, array $data = []) => tInsert($pdo, 'group', $data + ['clientId' => $clientId, 'name' => $name, 'status' => 'active', 'valid' => 'permanent']);

// Stufe mit Prüfern: [Gruppen-IDs, Benutzer-IDs]
$addStep = function(int $processId, int $sort, array $data, array $groups, array $users, ?int $subgroups = null) use ( $pdo ): void {
    $stepId = tInsert($pdo, 'approval_step', $data + ['processId' => $processId, 'sort' => $sort, 'mode' => 'any', 'onReject' => 'author']);
    foreach( $groups as $id ) {
        tInsert($pdo, 'approval_step_approver', ['stepId' => $stepId, 'type' => 'group', 'groupId' => $id, 'includeSubgroups' => $subgroups]);
    }
    foreach( $users as $id ) {
        tInsert($pdo, 'approval_step_approver', ['stepId' => $stepId, 'type' => 'user', 'userId' => $id]);
    }
};

$top = $addGroup('Redaktion <1>');
$below = $addGroup('Unterredaktion', ['parentId' => $top]);
$off = $addGroup('Ausgeschaltet', ['status' => 'inactive']);
$expired = $addGroup('Abgelaufen', ['valid' => 'limited', 'validTill' => '2001-01-01 00:00:00']);
$trashed = $addGroup('Im Papierkorb', ['deleted' => 1]);

// Benutzer: Rita darf alles mit Freigabe-Prozessen und einiges sehen, Nina nur anlegen, Udo hat gar keinen Zugriff
$password2 = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$users = [];
$person = function(string $name, array $rights) use ( $pdo, $password2, $clientId, $browser, $url, $signIn, $time, $addGroup, &$users ): array {
    $roleId = tInsert($pdo, 'role', $rights + $time + ['clientId' => $clientId, 'name' => "Rolle $name"]);
    $groupId = $addGroup("Gruppe $name", ['roleId' => $roleId]);
    $users[$name] = tInsert($pdo, 'user', $password2 + ['email' => "$name@example.test", 'firstname' => ucfirst($name)]);
    $id = tInsert($pdo, 'user_group_client', ['userId' => $users[$name], 'groupId' => $groupId, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
    $request = $browser($url);
    tCheck("Anmeldung $name", $signIn($request, "$name@example.test")['code'] === 302);
    return [$request, $groupId, $id];
};
[$rita, , $ritaUgc] = $person('rita', ['adminApprovalNew' => 1, 'adminApprovalEdit' => 1, 'adminApprovalDelete' => 1, 'adminWorkflowEdit' => 1, 'adminGroupEdit' => 1, 'groupView' => json_encode([(string)$admin['groupId']])]);
[$nina] = $person('nina', ['adminApprovalNew' => 1]);
[$udo] = $person('udo', ['adminGroupEdit' => 1]);
[, , $gone] = $person('gelöscht', ['adminGroupEdit' => 1]);
$pdo->exec("UPDATE `cube_user_group_client` SET `deleted` = 1 WHERE `id` = $gone");
[, , $asleep] = $person('schläft', ['adminGroupEdit' => 1]);
$pdo->exec("UPDATE `cube_user_group_client` SET `status` = 'inactive' WHERE `id` = $asleep");

$all = $add('Alles <b>&', ['comment' => "Zeile 1 <i>\nZeile 2", 'changed' => '2026-02-03 14:05:06', 'changedBy' => $ritaUgc]);
$addStep($all, 1, ['name' => 'Fach <Abteilung>', 'selfApproval' => 1], [$top, $off], [$userId], 1);
$addStep($all, 2, ['mode' => 'min', 'minApprovals' => 2, 'onReject' => 'previousStep'], [], [$userId, $users['rita']]);
$addStep($all, 3, ['name' => 'Leitung', 'mode' => 'all'], [$expired, $trashed], [$users['gelöscht'], $users['schläft']]);
$empty = $add('Ohne Stufen', ['createdBy' => null]);
$plain = $add('Einfach', ['createdBy' => $gone]);
$addStep($plain, 1, [], [], [$users['rita']]);

// Genutzt von einem Workflow im Papierkorb und zwei offenen Anfragen
$used = $add('Mit Anfragen');
$addStep($used, 1, [], [], [$userId]);
tInsert($pdo, 'workflow_approval', ['workflowId' => tInsert($pdo, 'workflow', ['clientId' => $clientId, 'name' => 'Alter <Workflow>', 'deleted' => 1]), 'transition' => 'checkin', 'processId' => $used]);
foreach( ['open', 'open', 'approved'] as $status ) {
    tInsert($pdo, 'approval_request', ['clientId' => $clientId, 'postId' => $article, 'processId' => $used, 'transition' => 'newActive', 'status' => $status]);
}

// Formular-Hash wie auf der Seite berechnen
$sign = function(int|string $ugcId, string $action, int $id) use ( $one ): array {
    $_SESSION['sessionId'] = $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = ". (int)$ugcId);
    return ['id' => (string)$id, 'hash' => cbFormHash('settingsApproval', $action, (string)$id, $ugcId)];
};

/* Seiten abrufen */

$get = fn(string $name, callable $browse, string $query = '', ?array $post = null) => $case($name, $browse('approval/'. $query, $post));

// Formular öffnen, Angaben ändern, abschicken
$send = function(string $name, callable $browse, string $query, array $values) use ( $form, $case ): void {
    $post = $form($browse('approval/'. $query)['html'], 'submitForm') ?? [];
    $post['approval'] = array_replace($post['approval'] ?? [], $values);
    $case($name, $browse('approval/'. $query, $post));
};

/* 1. Lesen, neu, bearbeiten */

$get('Übersicht', $request);
$get('Lesen: alle Arten von Stufen, Kommentar', $request, "?id=$all");
$get('Lesen: ohne Stufen, Ersteller unbekannt', $request, "?id=$empty");
$get('Lesen: Ersteller gelöscht', $request, "?id=$plain");
$get('Lesen: genutzt von Workflow und Anfragen', $request, "?id=$used");
$get('Neu', $request, '?action=new');
$get('Bearbeiten', $request, "?action=edit&id=$all");
$get('Bearbeiten: ohne Stufen', $request, "?action=edit&id=$empty");
$get('Bearbeiten: offene Anfragen', $request, "?action=edit&id=$used");
$send('Neu: Fehler, Eingaben bleiben', $request, '?action=new', ['name' => '', 'comment' => str_repeat('x', 1001), 'steps' => [
    'n5' => ['name' => '<Erste>', 'mode' => 'min', 'minApprovals' => '3', 'selfApproval' => '1', 'groups' => [(string)$top], 'users' => [(string)$userId], 'includeSubgroups' => '1'],
    'n2' => ['name' => '', 'mode' => 'min', 'minApprovals' => '0', 'onReject' => 'previousStep'],
    's1' => ['mode' => 'all', 'groups' => [(string)$off], 'users' => [(string)$userId]],
    'n3' => ['groups' => [(string)$expired]]
]]);
$send('Bearbeiten: Fehler, Eingaben bleiben', $request, "?action=edit&id=$all", ['name' => 'Einfach', 'comment' => '<Neu>']);
$send('Bearbeiten: keine Stufen abgeschickt', $request, "?action=edit&id=$used", ['steps' => []]);

/* 2. Benutzer ohne Admin-Status */

$get('Rita: Übersicht', $rita);
$get('Rita: Neu', $rita, '?action=new');
$get('Rita: lesen', $rita, "?id=$all");
$get('Rita: genutzten Prozess lesen', $rita, "?id=$used");
$get('Rita: bearbeiten', $rita, "?action=edit&id=$all");
$get('Nina: Übersicht', $nina);
$get('Nina: lesen', $nina, "?id=$all");
$get('Nina: genutzten Prozess lesen', $nina, "?id=$used");
$get('Nina: bearbeiten', $nina, "?action=edit&id=$plain");
$get('Udo: Übersicht', $udo);

/* 3. Papierkorb */

$get('Papierkorb: leer', $request, '?action=trash');
foreach( [$plain, $empty, $used] as $i => $id ) {
    $pdo->exec("UPDATE `cube_approval_process` SET `deleted` = 1, `changed` = '2026-03-0". ( $i + 1 ) ." 10:00:00', `changedBy` = $ugcId WHERE `id` = $id");
}
$get('Papierkorb', $request, '?action=trash');
$get('Papierkorb: Prozess lesen', $request, "?id=$empty");
$get('Papierkorb: genutzten Prozess lesen', $request, "?id=$used");
$get('Papierkorb: Prozess bearbeiten', $request, "?action=edit&id=$empty");
$get('Übersicht mit Papierkorb', $request);
$get('Neu mit Papierkorb', $request, '?action=new');
$get('Rita: Papierkorb', $rita, '?action=trash');
$get('Rita: Prozess im Papierkorb', $rita, "?id=$empty");
$get('Nina: Papierkorb', $nina, '?action=trash');
$get('Nina: Prozess im Papierkorb', $nina, "?id=$empty");
$add('Ohne Stufen');
$get('Wiederherstellen: Name vergeben', $request, "?id=$empty", $sign($ugcId, 'recover', $empty));
$get('Wiederherstellen', $request, "?id=$plain", $sign($ugcId, 'recover', $plain));
$get('Endgültig löschen: genutzt', $request, '?action=deleteFinal', $sign($ugcId, 'deleteFinal', $used));
$get('Endgültig löschen: Meldung nach der Weiterleitung', $request, "?id=$used");
$get('Endgültig löschen: Meldung erscheint nur einmal', $request, "?id=$used");
$get('Endgültig löschen', $request, '?action=deleteFinal', $sign($ugcId, 'deleteFinal', $empty));
$get('Löschen', $request, '?action=delete', $sign($ugcId, 'delete', $plain));
$get('Löschen: genutzt', $request, '?action=delete', $sign($ugcId, 'delete', $process));
$get('Löschen: Meldung nach der Weiterleitung', $request, "?id=$process");
$get('Löschen: falscher Hash', $request, '?action=delete', ['hash' => 'x'] + $sign($ugcId, 'delete', $all));
$get('Papierkorb leeren: falscher Hash', $request, '?action=clear', ['hash' => 'x']);
$get('Papierkorb: Reihenfolge', $request, '?action=trash&sort=name&order=asc');
$get('Papierkorb zurücksetzen', $request, '?action=resetTrash');

/* 4. Sortieren und blättern */

for( $i = 1; $i <= 110; $i++ ) {
    $add(sprintf('Viele %03d', $i));
}
$get('Seite 1 von mehreren', $request);
$get('Seite 3, 10 Einträge, absteigend nach ID', $request, '?items=10&page=3&sort=id&order=desc');
$get('Einstellungen bleiben beim nächsten Aufruf', $request);
$get('Seite 1', $request, '?page=1&sort=id');
$get('Seite, die es nicht gibt', $request, '?page=99');
$get('Übersicht zurücksetzen', $request, '?action=resetOverview');
$get('100 Einträge', $request, '?items=100');
$request('approval/?action=resetOverview');
$get('Unerlaubte Anzahl', $request, '?items=7&action=');
$get('Unerlaubtes Sortierfeld', $request, '?sort=comment');
$get('Unerlaubte Reihenfolge', $request, '?order=x');

/* 5. Ungültige Aufrufe */

$get('Unbekannte Aktion', $request, '?action=gibtesnicht');
$get('Suche gibt es hier nicht', $request, '?action=search');
$get('Unbekannte ID', $request, '?id=999999');
$get('Ungültige ID', $request, '?id=1x');
$get('Bearbeiten ohne ID', $request, '?action=edit');
$get('Abgemeldet', $browser($url));

$compare('approvalpages');
