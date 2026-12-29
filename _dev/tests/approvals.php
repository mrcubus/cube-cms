<?php

/* Freigabe-Prozesse: Stufen und Prüfer speichern, Eingabefehler, Neustart offener Anfragen, Papierkorb, Rechte, Datenbankfehler */

// Das Aussehen der Seiten prüft approvalpages.php, den Ablauf einer Freigabe site.php.

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include $site .'admin/function/function.cbFormHash.php';

/* Beispieldaten und Hilfen */

$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);
$add = fn(string $name, array $data = []) => tInsert($pdo, 'approval_process', $data + ['clientId' => $clientId, 'name' => $name]);
$addGroup = fn(string $name, array $data = []) => tInsert($pdo, 'group', $data + ['clientId' => $clientId, 'name' => $name, 'status' => 'active', 'valid' => 'permanent']);
$row = fn(int $id) => $pdo->query("SELECT * FROM `cube_approval_process` WHERE `id` = $id")->fetch() ?: [];
$all = fn() => array_map(fn($table) => $pdo->query("SELECT * FROM `cube_$table` ORDER BY `id`")->fetchAll(), ['approval_process', 'approval_step', 'approval_step_approver', 'approval_request', 'approval_decision', 'workflow_approval']);
$ends = fn(array $response, string $path) => $response['code'] === 302 && str_ends_with($response['location'], "/admin/$path");
$newId = fn(array $response) => preg_match('~/approval/\?id=(\d+)$~', $response['location'], $m) ? (int)$m[1] : 0;

// Stufen in Kurzform: "Name|Modus|Anzahl|Selbst|Ablehnen: g1+ u2" (+ = mit Untergruppen)
$steps = fn(int $id) => array_map(fn($step) => implode('|', [$step['name'], $step['mode'], $step['minApprovals'], $step['selfApproval'], $step['onReject']]) .': '. $step['approvers'],
    $pdo->query("SELECT s.*, ( SELECT GROUP_CONCAT( CONCAT( IF( a.`type` = 'group', CONCAT('g', a.`groupId`), CONCAT('u', a.`userId`) ), IF( a.`includeSubgroups` = 1, '+', '' ) ) ORDER BY a.`id` SEPARATOR ' ' ) FROM `cube_approval_step_approver` AS a WHERE a.`stepId` = s.`id` ) AS `approvers`
        FROM `cube_approval_step` AS s WHERE s.`processId` = $id ORDER BY s.`sort`")->fetchAll());

$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$ugcOf = [spl_object_id($request) => (int)$ugcId];
$member = function(string $name, int $groupId, array $data = [], ?int $client = null) use ( $pdo, $account, $clientId ): array {
    $user = tInsert($pdo, 'user', $account + ['email' => "$name@example.test", 'firstname' => $name]);
    return [$user, tInsert($pdo, 'user_group_client', $data + ['userId' => $user, 'groupId' => $groupId, 'clientId' => $client ?? $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent'])];
};
$person = function(string $name, array $rights) use ( $pdo, $browser, $url, $signIn, $addGroup, $member, $clientId, &$ugcOf ): callable {
    [, $ugc] = $member($name, $addGroup("Gruppe $name", ['roleId' => tInsert($pdo, 'role', $rights + ['clientId' => $clientId, 'name' => "Rolle $name"])]));
    $request = $browser($url);
    $ugcOf[spl_object_id($request)] = $ugc;
    tCheck("Anmeldung $name", $signIn($request, "$name@example.test")['code'] === 302);
    return $request;
};

// Gültigen Formular-Hash selbst berechnen. Damit lässt sich auch abschicken, wofür es keinen Knopf und keine Maske gibt.
$sign = function(callable $as, string $action, ?int $id) use ( &$ugcOf, $one ): array {
    $ugc = $ugcOf[spl_object_id($as)];
    $_SESSION['sessionId'] = $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = $ugc");
    $id = $id === null ? null : (string)$id;
    return ( $id === null ? [] : ['id' => $id] ) + ['hash' => cbFormHash('settingsApproval', $action, $id, $ugc), 'submitForm' => '1'];
};

// Maske öffnen, einzelne Angaben ersetzen und abschicken. 'steps' ersetzt alle Stufen.
$save = function(callable $browse, ?int $id, array $values, array $extra = []) use ( $form, $sign, $userId ): array {
    $path = $id ? "approval/?action=edit&id=$id" : 'approval/?action=new';
    $post = $form($browse($path)['html'], 'submitForm') ?: $sign($browse, $id ? 'edit' : 'new', $id) + ['approval' => ['name' => 'Ohne Maske', 'steps' => [['users' => [(string)$userId]]]]];
    $post['approval'] = array_replace($post['approval'], $values);
    return $browse($path, array_replace($post, $extra));
};

// Aktion abschicken, für "clear" ohne ID
$press = fn(callable $as, ?int $id, string $action) => $as($action === 'recover' ? "approval/?id=$id" : "approval/?action=$action", $sign($as, $action, $id));

$group = $addGroup('Redaktion');
$below = $addGroup('Unterredaktion', ['parentId' => $group]);
$deep = $addGroup('Ganz unten', ['parentId' => $below]);
$emptyGroup = $addGroup('Leer');
$offGroup = $addGroup('Ausgeschaltet', ['status' => 'inactive']);
$foreignGroup = $addGroup('Fremd', ['clientId' => $second]);
[$anna] = $member('anna', $group);
[$bert] = $member('bert', $deep);
[$cora] = $member('cora', $offGroup);
[$dora] = $member('dora', $below, ['status' => 'inactive']);
[$fremd] = $member('fremd', $foreignGroup, [], $second);
$me = (int)$userId;

// Angaben einer Stufe, wie das Formular sie schickt
$step = fn(array $groups, array $users, array $data = []) => $data + ['mode' => 'any', 'groups' => array_map('strval', $groups), 'users' => array_map('strval', $users)];

/* 1. Speichern */

$response = $save($request, null, ['name' => 'Neu "<b>"', 'comment' => "Zeile 1\nZeile 2", 'steps' => [
    'n9' => $step([$group, $below], [$me, $anna], ['name' => '  Erste ', 'mode' => 'min', 'minApprovals' => '2', 'selfApproval' => '1', 'onReject' => 'previousStep', 'includeSubgroups' => '1']),
    'n1' => $step([], [$me], ['name' => ' ', 'mode' => 'any', 'minApprovals' => '7', 'onReject' => 'previousStep', 'includeSubgroups' => '1']),
    's1' => $step([$group], [], ['mode' => 'all']),
    'x'  => 'keine Stufe'
]]);
$id = $newId($response);
$is = $row($id);
tCheck('Neuer Prozess: Name, Kommentar, Ersteller', $is && $is['name'] === 'Neu "<b>"' && preg_replace('/\R/', "\n", $is['comment']) === "Zeile 1\nZeile 2" && $is['clientId'] == $clientId && $is['createdBy'] == $ugcId && $is['created'] && $is['changed'] === null && $is['deleted'] === null, $brief($response));
$wanted = ["Erste|min|2|1|author: g$group+ g$below+ u$me u$anna", "|any|||previousStep: u$me", "|all|||author: g$group"];
tCheck('Stufen in der Reihenfolge des Formulars, erste ohne vorherige Stufe', ( $is = $steps($id) ) === $wanted, $is);
$response = $save($request, $id, []);
tCheck('Unverändert gespeichert: alles bleibt', $newId($response) === $id && ( $is = $steps($id) ) === $wanted && $row($id)['changedBy'] == $ugcId, [$brief($response), $is ?? null]);

$save($request, $id, ['comment' => '', 'steps' => [$step([$group, $group, $foreignGroup, 999999], [$anna, $fremd, 'x'], ['mode' => 'x', 'onReject' => 'x', 'selfApproval' => 'x', 'includeSubgroups' => 'x'])]]);
tCheck('Unerlaubte Werte und fremde Prüfer fallen weg', ( $is = $steps($id) ) === ["|any|||author: g$group u$anna"] && $row($id)['comment'] === null, $is);

// Zugewiesene Prüfer, die es nicht mehr gibt, bleiben beim Speichern erhalten. Neu wählen lassen sie sich nicht.
$goneGroup = $addGroup('Bald weg');
[$goneUser, $goneUgc] = $member('bald', $group);
$save($request, $id, ['steps' => [$step([$goneGroup], [$me, $goneUser])]]);
$pdo->exec("UPDATE `cube_group` SET `deleted` = 1 WHERE `id` = $goneGroup");
$pdo->exec("UPDATE `cube_user_group_client` SET `deleted` = 1 WHERE `id` = $goneUgc");
$save($request, $id, ['comment' => 'x']);
tCheck('Gelöschte Gruppe und Benutzer bleiben Prüfer', $row($id)['comment'] === 'x' && ( $is = $steps($id) ) === ["|any|||author: g$goneGroup u$me u$goneUser"], $is ?? null);
$other = $newId($save($request, null, ['name' => 'Anderer', 'steps' => [$step([$goneGroup], [$me, $goneUser])]]));
tCheck('In einem neuen Prozess nicht wählbar', $steps($other) === ["|any|||author: u$me"], $steps($other));

/* 2. Eingabefehler */

$add('Nur im anderen Mandanten', ['clientId' => $second]);
$add('Nur im Papierkorb', ['deleted' => 1]);
$add('Vergeben');
$with = fn(array ...$list) => ['name' => 'Neu', 'steps' => $list];
$good = $step([], [$me]);
foreach( [
    'Name leer'                  => [['name' => ''], 'Der Name darf nicht leer sein.'],
    'Name nur Leerzeichen'       => [['name' => '   '], 'Der Name darf nicht leer sein.'],
    'Name zu lang'               => [['name' => str_repeat('ü', 201)], 'Name darf max. 200 Zeichen haben.'],
    'Name vergeben'              => [['name' => 'VERGEBEN'], 'Es existiert bereits ein Freigabe-Prozess mit diesem Name.'],
    'Kommentar zu lang'          => [['name' => 'Neu', 'comment' => str_repeat('ü', 1001)], 'max. 1000 Zeichen haben.'],
    'Keine Stufe'                => [$with(), 'Bitte mindestens eine Stufe anlegen.'],
    'Stufe: Name zu lang'        => [$with($good, ['name' => str_repeat('ü', 201)] + $good), 'Stufe 2: Name darf max. 200 Zeichen haben.'],
    'Stufe: kein Prüfer'         => [$with($good, $good, $step([], [])), 'Stufe 3: Bitte mindestens eine Gruppe'],
    'Stufe: nur fremde Prüfer'   => [$with($step([$foreignGroup], [$fremd])), 'Stufe 1: Bitte mindestens eine Gruppe'],
    'Stufe: leere Gruppe'        => [$with($step([$emptyGroup], [])), 'Stufe 1: Keiner der gewählten Prüfer'],
    'Stufe: inaktive Gruppe'     => [$with($step([$offGroup], [$cora])), 'Stufe 1: Keiner der gewählten Prüfer'],
    'Stufe: inaktiver Benutzer'  => [$with($step([], [$dora])), 'Stufe 1: Keiner der gewählten Prüfer'],
    'Stufe: Anzahl fehlt'        => [$with(['mode' => 'min', 'minApprovals' => ''] + $good), 'Stufe 1: Bitte eine Mindestanzahl'],
    'Stufe: Anzahl 0'            => [$with(['mode' => 'min', 'minApprovals' => '0'] + $good), 'Stufe 1: Bitte eine Mindestanzahl'],
    'Stufe: Anzahl negativ'      => [$with(['mode' => 'min', 'minApprovals' => '-1'] + $good), 'Stufe 1: Bitte eine Mindestanzahl'],
    'Stufe: Anzahl unerreichbar' => [$with($step([$group], [$anna], ['mode' => 'min', 'minApprovals' => '2'])), 'Stufe 1: Es gibt derzeit nur 1 mögliche Prüfer'],
    'Stufe: alle, einer leer'    => [$with($step([$emptyGroup], [$me], ['mode' => 'all'])), 'Stufe 1: Bei „Alle Prüfer“ muss jeder'],
] as $label => [$wrong, $message] )
{
    $before = $all();
    $responses = [$save($request, null, $wrong + ['steps' => [$good]]), $save($request, $id, $wrong)];
    $kept = $form($responses[0]['html'], 'submitForm')['approval'] ?? [];
    tCheck("$label: Meldung bei neu und bearbeiten, nichts gespeichert", $shows($responses[0], $message) && $shows($responses[1], $message) && $all() === $before && ( $kept['name'] ?? null ) === $wrong['name'] && count($kept['steps'] ?? []) === count($wrong['steps'] ?? [1]), $brief($responses[0]) .' | '. $brief($responses[1]));
}
$response = $save($request, $id, $with($step([$group], [$me], ['mode' => 'min', 'minApprovals' => '3', 'includeSubgroups' => '1'])));
tCheck('Untergruppen auf jeder Ebene zählen bei der Mindestanzahl', $newId($response) === $id && $steps($id) === ["|min|3||author: g$group+ u$me"], $brief($response));
foreach( ['Nur im anderen Mandanten', 'Nur im Papierkorb', str_repeat('ü', 200), 'Neu'] as $name ) {
    $response = $save($request, $id, ['name' => $name]);
    tCheck('Erlaubter Name: '. mb_substr($name, 0, 30), $newId($response) === $id && $row($id)['name'] === $name, $brief($response));
}
$before = $all();
$response = $request("approval/?action=edit&id=$id", ['approval' => ['name' => ['x'], 'comment' => ['x'], 'steps' => [['name' => ['x'], 'mode' => ['x'], 'groups' => 'x', 'users' => [['x']], 'onReject' => ['x']]]]] + $sign($request, 'edit', $id));
tCheck('Manipulierte Angaben: Meldung statt Fehler', $shows($response, 'Der Name darf nicht leer sein.') && $shows($response, 'Stufe 1: Bitte mindestens eine Gruppe') && $all() === $before, $brief($response));
tCheck('Falscher Hash oder andere ID im Formular', $ends($save($request, $id, ['name' => 'Fremd'], ['hash' => 'x']), 'approval/') && $ends($save($request, $id, ['name' => 'Fremd'], ['id' => (string)$process]), 'approval/') && $ends($save($request, null, ['name' => 'Fremd'], ['hash' => 'x']), 'approval/') && $all() === $before);

/* 3. Offene Anfragen beginnen nur dann von vorn, wenn sich Ablauf, Prüfer oder Regeln ändern */

$flow = $newId($save($request, null, ['name' => 'Ablauf', 'steps' => [$step([$group], [$me], ['name' => 'Eins']), $step([], [$me], ['name' => 'Zwei', 'minApprovals' => '4'])]]));
$ask = fn(int $number, string $status = 'open') => tInsert($pdo, 'approval_request', ['clientId' => $clientId, 'postId' => $article, 'processId' => $flow, 'transition' => 'newActive', 'stepNumber' => $number, 'status' => $status]);
$decide = fn(int $requestId, int $number, string $decision) => tInsert($pdo, 'approval_decision', ['requestId' => $requestId, 'stepNumber' => $number, 'decision' => $decision, 'ugcId' => $ugcId, 'userId' => $userId]);
$state = fn(int $requestId) => $one("SELECT `stepNumber` FROM `cube_approval_request` WHERE `id` = $requestId") .' '. implode(',', $pdo->query("SELECT `decision` FROM `cube_approval_decision` WHERE `requestId` = $requestId ORDER BY `id`")->fetchAll(PDO::FETCH_COLUMN));

$first = ['name' => 'Eins', 'mode' => 'any'];
$last = $step([], [$me], ['name' => 'Zwei']);
foreach( [
    'Name und Kommentar'         => [false, ['name' => 'Ablauf 2', 'comment' => 'x']],
    'Bezeichnung der Stufe'      => [false, ['steps' => [$step([$group], [$me], ['name' => 'Andere'] + $first), $last]]],
    'Zurück an vorherige Stufe'  => [false, ['steps' => [$step([$group], [$me], $first), ['onReject' => 'previousStep'] + $last]]],
    'Untergruppen ohne Gruppe'   => [false, ['steps' => [$step([$group], [$me], $first), ['includeSubgroups' => '1'] + $last]]],
    'Prüfer dazu'                => [true,  ['steps' => [$step([$group], [$me, $anna], $first), $last]]],
    'Prüfer weg'                 => [true,  ['steps' => [$step([$group], [], $first), $last]]],
    'Untergruppen'               => [true,  ['steps' => [$step([$group], [], ['includeSubgroups' => '1'] + $first), $last]]],
    'Eigene Freigabe'            => [true,  ['steps' => [$step([$group], [], ['includeSubgroups' => '1', 'selfApproval' => '1'] + $first), $last]]],
    'Regel'                      => [true,  ['steps' => [$step([$group], [$me], ['mode' => 'min', 'minApprovals' => '1'] + $first), $last]]],
    'Mindestanzahl'              => [true,  ['steps' => [$step([$group], [$me], ['mode' => 'min', 'minApprovals' => '2'] + $first), $last]]],
    'Reihenfolge der Stufen'     => [true,  ['steps' => [$last, $step([$group], [$me], ['mode' => 'min', 'minApprovals' => '2'] + $first)]]],
    'Stufe weg'                  => [true,  ['steps' => [$last]]],
    'Stufe dazu'                 => [true,  ['steps' => [$last, $last]]],
] as $label => [$restart, $values] )
{
    $pdo->exec("DELETE FROM `cube_approval_request` WHERE `processId` = $flow");
    [$later, $approved, $fresh, $done] = [$ask(2), $ask(1), $ask(1), $ask(2, 'approved')];
    $decide($later, 1, 'approve');
    $decide($approved, 1, 'approve');
    $decide($done, 1, 'approve');
    $response = $save($request, $flow, $values);
    $is = [$state($later), $state($approved), $state($fresh), $state($done)];
    tCheck("$label geändert: ". ( $restart ? 'von vorn' : 'läuft weiter' ), $newId($response) === $flow && $is === ( $restart ? ['1 approve,restart', '1 approve,restart', '1 ', '2 approve'] : ['2 approve', '1 approve', '1 ', '2 approve'] ), [$brief($response), $is]);
}
$is = $pdo->query("SELECT `stepNumber`, `ugcId`, `userId`, `comment` FROM `cube_approval_decision` WHERE `requestId` = $later AND `decision` = 'restart'")->fetch();
tCheck('Neustart steht im Verlauf mit bisheriger Stufe und Person', $is == ['stepNumber' => 2, 'ugcId' => $ugcId, 'userId' => $userId, 'comment' => null], $is);
$pdo->exec("CREATE TRIGGER `testfehler` BEFORE UPDATE ON `cube_approval_request` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'");
$pdo->exec("UPDATE `cube_approval_decision` SET `decision` = 'approve' WHERE `requestId` = $later AND `decision` = 'restart'");
$before = $all();
$response = $save($request, $flow, ['steps' => [$last]]);
$pdo->exec('DROP TRIGGER `testfehler`');
tCheck('Neustart scheitert: Prozess bleibt unverändert', $shows($response, 'technischen Fehlers nicht gespeichert') && $all() === $before, $brief($response));

/* 4. Papierkorb */

$response = $press($request, $id, 'delete');
tCheck('In den Papierkorb', $row($id)['deleted'] == 1 && $row($id)['changedBy'] == $ugcId && $ends($response, 'approval/'), $brief($response));
$before = $all();
$save($request, $id, ['name' => 'Im Papierkorb']);
tCheck('Im Papierkorb nicht änderbar', $all() === $before);
$response = $press($request, $id, 'recover');
tCheck('Wiederherstellen', $row($id)['deleted'] === null && count($steps($id)) === 1 && $ends($response, 'approval/'), $brief($response));
$before = $all();
$press($request, $id, 'deleteFinal');
tCheck('Endgültig löschen nur aus dem Papierkorb', $all() === $before);
$press($request, $id, 'delete');
$same = $add('Neu');
$response = $press($request, $id, 'recover');
tCheck('Wiederherstellen: Name inzwischen vergeben', $shows($response, 'Es existiert bereits ein Freigabe-Prozess mit diesem Name.') && $row($id)['deleted'] == 1, $brief($response));
$pdo->exec("DELETE FROM `cube_approval_process` WHERE `id` = $same");
$response = $press($request, $id, 'deleteFinal');
tCheck('Endgültig löschen: samt Stufen', !$row($id) && !$steps($id) && $ends($response, 'approval/?action=trash'), $brief($response));

// Genutzte Prozesse bleiben
$uses = [
    'Workflow'               => fn(int $id) => tInsert($pdo, 'workflow_approval', ['workflowId' => $workflow, 'transition' => "x$id", 'processId' => $id]),
    'Workflow im Papierkorb' => fn(int $id) => tInsert($pdo, 'workflow_approval', ['workflowId' => tInsert($pdo, 'workflow', ['clientId' => $clientId, 'name' => 'Weg', 'deleted' => 1]), 'transition' => 'checkin', 'processId' => $id]),
    'offener Anfrage'        => fn(int $id) => tInsert($pdo, 'approval_request', ['clientId' => $clientId, 'postId' => $article, 'processId' => $id, 'transition' => 'newActive', 'status' => 'open'])
];
$pdo->exec("DELETE FROM `cube_approval_process` WHERE `clientId` = $clientId AND `deleted` = 1");
$inUse = [];
$hint = 'wird noch in Workflows oder von offenen Anfragen verwendet';
foreach( $uses as $label => $use )
{
    $live = $add("Genutzt $label");
    $inUse[] = $dead = $add("Papierkorb $label", ['deleted' => 1]);
    $use($live);
    $use($dead);
    $before = $all();
    $responses = [$press($request, $live, 'delete'), $press($request, $dead, 'deleteFinal')];
    tCheck("Genutzt von $label: nicht löschbar, weiter zum Prozess", $all() === $before && $ends($responses[0], "approval/?id=$live") && $ends($responses[1], "approval/?id=$dead"), array_map($brief, $responses));
    $shown = [$shows($request("approval/?id=$dead"), $hint), $shows($request("approval/?id=$dead"), $hint)];
    tCheck("Genutzt von $label: Hinweis genau einmal", $shown === [true, false], $shown);
}
$free = $add('Papierkorb frei', ['deleted' => 1]);
$finished = $add('Papierkorb erledigt', ['deleted' => 1]);
$old = tInsert($pdo, 'approval_request', ['clientId' => $clientId, 'postId' => $article, 'processId' => $finished, 'transition' => 'newActive', 'status' => 'approved']);
$foreign = $add('Papierkorb fremd', ['clientId' => $second, 'deleted' => 1]);
$response = $press($request, null, 'clear');
$left = $pdo->query('SELECT `id` FROM `cube_approval_process` WHERE `deleted` = 1 ORDER BY `id`')->fetchAll(PDO::FETCH_COLUMN);
tCheck('Papierkorb leeren: genutzte und fremde bleiben, erledigte Anfragen halten nicht auf', $left == [...$inUse, $foreign] && $one("SELECT COUNT(*) FROM `cube_approval_request` WHERE `id` = $old AND `processId` IS NULL") == 1 && $ends($response, 'approval/'), $left);
$before = $all();
$request('approval/?action=clear', ['hash' => 'x', 'submitForm' => 1]);
$request('approval/?action=delete', ['hash' => 'x'] + $sign($request, 'delete', $other));
$request('approval/?action=delete', ['id' => (string)$flow] + $sign($request, 'delete', $other));
tCheck('Löschen nur mit passendem Hash', $all() === $before);

/* 5. Rechte je Aktion */

$people = [
    'neu'    => $person('neu', ['adminApprovalNew' => 1]),
    'edit'   => $person('edit', ['adminApprovalEdit' => 1]),
    'loesch' => $person('loesch', ['adminApprovalDelete' => 1]),
    'nichts' => $person('nichts', ['adminRoleEdit' => 1]),
];
foreach( ['neu' => ['new', 'recover'], 'edit' => ['edit'], 'loesch' => ['delete', 'deleteFinal', 'clear'], 'nichts' => []] as $name => $allowed )
{
    $browse = $people[$name];
    $live = $add("Ziel $name");
    $dead = $add("Papierkorb $name", ['deleted' => 1]);
    $tries = [
        'new'         => fn() => $newId($save($browse, null, ['name' => "Neu von $name", 'steps' => [$good]])) > 0,
        'edit'        => fn() => $newId($save($browse, $live, ['comment' => 'x', 'steps' => [$good]])) > 0 && $row($live)['comment'] === 'x',
        'delete'      => fn() => [$press($browse, $live, 'delete'), $row($live)['deleted'] == 1][1],
        'recover'     => fn() => [$press($browse, $dead, 'recover'), $row($dead)['deleted'] === null][1],
        'deleteFinal' => fn() => [$pdo->exec("UPDATE `cube_approval_process` SET `deleted` = 1 WHERE `id` = $dead"), $press($browse, $dead, 'deleteFinal'), !$row($dead)][2],
        'clear'       => fn() => [$more = $add("Leeren $name", ['deleted' => 1]), $press($browse, null, 'clear'), !$row($more)][2],
    ];
    $done = array_keys(array_filter($tries, fn($try) => $try()));
    sort($done);
    sort($allowed);
    tCheck("Benutzer $name: ". ( implode(', ', $allowed) ?: 'gar nichts' ), $done === $allowed, $done);
}
tCheck('Ohne Recht kein Zugriff auf die Seiten', $ends($people['nichts']('approval/'), 'dashboard/') && $ends($people['nichts']("approval/?id=$process"), 'dashboard/'));

$foreignLive = $add('Fremd', ['clientId' => $second]);
$before = $all();
$responses = [$request("approval/?id=$foreignLive"), $save($request, $foreignLive, ['name' => 'Übernommen'])];
foreach( [[$foreignLive, 'delete'], [$foreign, 'deleteFinal'], [$foreign, 'recover']] as [$target, $action] ) {
    $press($request, $target, $action);
}
tCheck('Prozesse eines anderen Mandanten bleiben unerreichbar', $all() === $before && $ends($responses[0], 'dashboard/') && $ends($responses[1], 'dashboard/'), array_map($brief, $responses));

/* 6. Datenbankfehler: Meldung, nichts gespeichert, Eingaben bleiben */

$target = $newId($save($request, null, ['name' => 'Datenbankfehler', 'steps' => [$good]]));
foreach( [[null, 'approval_process', 'INSERT'], [null, 'approval_step', 'INSERT'], [null, 'approval_step_approver', 'INSERT'], [$target, 'approval_process', 'UPDATE'], [$target, 'approval_step', 'DELETE'], [$target, 'approval_step', 'INSERT'], [$target, 'approval_step_approver', 'INSERT']] as [$edit, $table, $event] )
{
    $before = $all();
    $path = $edit ? "approval/?action=edit&id=$edit" : 'approval/?action=new';
    $post = $form($request($path)['html'], 'submitForm');
    $post['approval'] = ['name' => 'Bleibt stehen', 'steps' => [['name' => 'Bleibt auch'] + $good]] + $post['approval'];
    $pdo->exec("CREATE TRIGGER `testfehler` BEFORE $event ON `cube_$table` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'");
    $response = $request($path, $post);
    $pdo->exec('DROP TRIGGER `testfehler`');
    $kept = $form($response['html'], 'submitForm')['approval'] ?? [];
    tCheck(( $edit ? 'Bearbeiten' : 'Neu' ) .": $event in $table scheitert", $shows($response, 'konnte wegen eines technischen Fehlers nicht gespeichert werden') && ( $kept['name'] ?? '' ) === 'Bleibt stehen' && ( $kept['steps']['s1']['name'] ?? '' ) === 'Bleibt auch' && $all() === $before, $brief($response));
}

// Ist nicht feststellbar, ob ein Prozess genutzt wird, bleibt er
$dead = $add('Nutzung unklar', ['deleted' => 1]);
$pdo->exec('RENAME TABLE `cube_workflow_approval` TO `cube_workflow_approval_x`');
$press($request, $target, 'delete');
$press($request, $dead, 'deleteFinal');
$press($request, null, 'clear');
$response = $request("approval/?id=$target");
$pdo->exec('RENAME TABLE `cube_workflow_approval_x` TO `cube_workflow_approval`');
tCheck('Nutzung nicht lesbar: kein Löschen, Seite erscheint', $row($target)['deleted'] === null && $row($dead) && $response['code'] === 200 && !str_contains($response['html'], 'data-modal="lightboxDelete"'), $brief($response));

$log = tLog('/TESTFEHLER|cube_workflow_approval\'? doesn\'t exist/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
