<?php

/* Workflows: Übergänge und Prozesse speichern, Eingabefehler, Papierkorb, Nutzung, Rechte je Aktion, Suche, Datenbankfehler */

// Das Aussehen der Seiten prüft workflowpages.php.

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include $site .'admin/function/function.cbFormHash.php';
require T_ROOT .'admin/src/autoload.php';

/* Beispieldaten und Hilfen */

$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);
$add = fn(string $name, array $data = []) => tInsert($pdo, 'workflow', $data + ['clientId' => $clientId, 'name' => $name]);
$addProcess = fn(string $name, array $data = []) => (string)tInsert($pdo, 'approval_process', $data + ['clientId' => $clientId, 'name' => $name]);
$row = fn(int $id) => $pdo->query("SELECT * FROM `cube_workflow` WHERE `id` = $id")->fetch() ?: [];
$approvals = fn(int $id) => $pdo->query("SELECT `transition`, `processId` FROM `cube_workflow_approval` WHERE `workflowId` = $id ORDER BY `transition`")->fetchAll(PDO::FETCH_KEY_PAIR);
$all = fn() => array_map(fn($table) => $pdo->query("SELECT * FROM `cube_$table` ORDER BY `id`")->fetchAll(), ['workflow', 'workflow_approval', 'role_workflow', 'content_container']);
$ends = fn(array $response, string $path) => $response['code'] === 302 && str_ends_with($response['location'], "/admin/$path");
$newId = fn(array $response) => preg_match('~/workflow/\?id=(\d+)$~', $response['location'], $m) ? (int)$m[1] : 0;

$transitions = ['newPrivate', 'newDraft', 'newActive', 'newInactive', 'privateDraft', 'privateActive', 'privateInactive', 'draftActive', 'draftInactive', 'activeDraft', 'activeInactive', 'inactiveDraft', 'inactiveActive', 'checkin'];
$modes = fn(int $id) => array_filter(array_intersect_key($row($id), array_flip($transitions)), fn($value) => $value !== null);

$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$ugcOf = [spl_object_id($request) => (int)$ugcId];
$person = function(string $name, array $rights) use ( $pdo, $browser, $url, $signIn, $account, $clientId, &$ugcOf ): callable {
    $roleId = tInsert($pdo, 'role', $rights + ['clientId' => $clientId, 'name' => "Rolle $name"]);
    $groupId = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => "Gruppe $name", 'roleId' => $roleId]);
    $user = tInsert($pdo, 'user', $account + ['email' => "$name@example.test", 'firstname' => $name]);
    $ugc = tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $groupId, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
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
    return ( $id === null ? [] : ['id' => $id] ) + ['hash' => cbFormHash('settingsWorkflow', $action, $id, $ugc), 'submitForm' => '1'];
};

// Maske öffnen, einzelne Angaben ändern und abschicken
$save = function(callable $browse, ?int $id, array $values, array $extra = []) use ( $form, $sign ): array {
    $path = $id ? "workflow/?action=edit&id=$id" : 'workflow/?action=new';
    $post = $form($browse($path)['html'], 'submitForm') ?: $sign($browse, $id ? 'edit' : 'new', $id) + ['workflow' => ['name' => 'Ohne Maske']];
    $post['workflow'] = array_replace_recursive($post['workflow'], $values);
    return $browse($path, array_replace($post, $extra));
};

// Aktion abschicken, für "clear" ohne ID
$press = fn(callable $as, ?int $id, string $action) => $as($action === 'recover' ? "workflow/?id=$id" : "workflow/?action=$action", $sign($as, $action, $id));

/* 1. Speichern */

$processId = (string)$process;
$process2 = $addProcess('Zweiter Prozess');
$processTrashed = $addProcess('Gelöscht', ['deleted' => 1]);
$processForeign = $addProcess('Fremd', ['clientId' => $second]);

$response = $save($request, null, ['name' => 'Neu "<b>"', 'comment' => "Zeile 1\nZeile 2"]);
$id = $newId($response);
$is = $row($id);
tCheck('Neuer Workflow: Vorgabe ist nur direktes Einchecken', $id > 0 && $modes($id) == ['checkin' => 1] && !$approvals($id), $brief($response) .' '. json_encode($modes($id)));
tCheck('Neuer Workflow: Name, Kommentar, Ersteller', $is && $is['name'] === 'Neu "<b>"' && preg_replace('/\R/', "\n", $is['comment']) === "Zeile 1\nZeile 2" && $is['clientId'] == $clientId && $is['createdBy'] == $ugcId && $is['created'] && $is['changed'] === null && $is['deleted'] === null, $is);

foreach( $transitions as $transition )
{
    $save($request, $id, ['mode' => array_replace(array_fill_keys($transitions, 'none'), [$transition => 'direct']), 'process' => [$transition => $processId]]);
    tCheck("$transition direkt: Prozess wird ignoriert", $modes($id) == [$transition => 1] && !$approvals($id), $modes($id));

    $before = $all();
    $response = $save($request, $id, ['mode' => [$transition => 'approval'], 'process' => [$transition => $process2]]);
    if( $transition === 'newPrivate' ) {
        tCheck('Freigabe nach „Privat“ gibt es nicht', $shows($response, 'keine Freigabe möglich') && $all() === $before, $brief($response));
    } else {
        tCheck("$transition mit Freigabe", $modes($id) == [$transition => 2] && $approvals($id) == [$transition => $process2], [$modes($id), $approvals($id)]);
    }
}

$save($request, $id, ['mode' => array_fill_keys($transitions, 'none')]);
$save($request, $id, ['mode' => ['draftActive' => 'approval', 'activeDraft' => 'approval', 'newDraft' => 'direct'], 'process' => ['draftActive' => $processId, 'activeDraft' => $process2]]);
tCheck('Mehrere Übergänge mit verschiedenen Prozessen', $modes($id) == ['draftActive' => 2, 'activeDraft' => 2, 'newDraft' => 1] && $approvals($id) == ['activeDraft' => $process2, 'draftActive' => $processId], $approvals($id));
$before = [$modes($id), $approvals($id), $row($id)['comment']];
$response = $save($request, $id, []);
tCheck('Unverändert gespeichert: alles bleibt', $newId($response) === $id && [$modes($id), $approvals($id), $row($id)['comment']] == $before && $row($id)['changedBy'] == $ugcId, $brief($response));
$save($request, $id, ['mode' => ['activeDraft' => 'none'], 'process' => ['draftActive' => $process2]]);
tCheck('Prozess gewechselt und entfernt', $approvals($id) == ['draftActive' => $process2], $approvals($id));
$save($request, $id, ['mode' => ['activeDraft' => 'x', 'newDraft' => '1'], 'comment' => '']);
tCheck('Unbekannte Auswahl heißt „nicht erlaubt“, leerer Kommentar ist NULL', $modes($id) == ['draftActive' => 2] && $row($id)['comment'] === null, $modes($id));

/* 2. Eingabefehler */

$add('Nur im anderen Mandanten', ['clientId' => $second]);
$add('Nur im Papierkorb', ['deleted' => 1]);
$add('Vergeben');
$needs = fn(string $process) => ['name' => 'Neu', 'mode' => ['activeInactive' => 'approval'], 'process' => ['activeInactive' => $process]];
foreach( [
    'Name leer'                  => [['name' => ''], 'Der Name darf nicht leer sein.'],
    'Name nur Leerzeichen'       => [['name' => '   '], 'Der Name darf nicht leer sein.'],
    'Name zu lang'               => [['name' => str_repeat('ü', 201)], 'Name darf max. 200 Zeichen haben.'],
    'Name vergeben'              => [['name' => 'VERGEBEN'], 'Es existiert bereits ein Workflow mit diesem Name.'],
    'Kommentar zu lang'          => [['name' => 'Neu', 'comment' => str_repeat('ü', 1001)], 'max. 1000 Zeichen haben.'],
    'Kein Prozess gewählt'       => [$needs('0'), 'aber kein Freigabe-Prozess'],
    'Prozess im Papierkorb'      => [$needs($processTrashed), 'aber kein Freigabe-Prozess'],
    'Prozess anderer Mandant'    => [$needs($processForeign), 'aber kein Freigabe-Prozess'],
    'Prozess gibt es nicht'      => [$needs('999999'), 'aber kein Freigabe-Prozess'],
    'Einchecken ohne Prozess'    => [['name' => 'Neu', 'mode' => ['checkin' => 'approval'], 'process' => ['checkin' => '0']], 'aber kein Freigabe-Prozess'],
] as $label => [$wrong, $message] )
{
    $before = $all();
    $responses = [$save($request, null, $wrong), $save($request, $id, $wrong)];
    $kept = $form($responses[0]['html'], 'submitForm')['workflow']['name'] ?? null;
    tCheck("$label: Meldung bei neu und bearbeiten, nichts gespeichert", $shows($responses[0], $message) && $shows($responses[1], $message) && $all() === $before && $kept === $wrong['name'], $brief($responses[0]) .' | '. $brief($responses[1]));
}
foreach( ['Nur im anderen Mandanten', 'Nur im Papierkorb', str_repeat('ü', 200), 'Neu'] as $name ) {
    $response = $save($request, $id, ['name' => $name]);
    tCheck('Erlaubter Name: '. mb_substr($name, 0, 30), $newId($response) === $id && $row($id)['name'] === $name, $brief($response));
}
$before = $all();
$response = $request("workflow/?action=edit&id=$id", ['workflow' => ['name' => ['x'], 'comment' => ['x'], 'mode' => 'x', 'process' => 'x']] + $sign($request, 'edit', $id));
tCheck('Manipulierte Angaben: Meldung statt Fehler', $shows($response, 'Der Name darf nicht leer sein.') && $all() === $before, $brief($response));
tCheck('Falscher Hash oder andere ID im Formular', $ends($save($request, $id, ['name' => 'Fremd'], ['hash' => 'x']), 'workflow/') && $ends($save($request, $id, ['name' => 'Fremd'], ['id' => (string)$workflow]), 'workflow/') && $ends($save($request, null, ['name' => 'Fremd'], ['hash' => 'x']), 'workflow/') && $all() === $before);

/* 3. Papierkorb */

$response = $press($request, $id, 'delete');
tCheck('In den Papierkorb', $row($id)['deleted'] == 1 && $row($id)['changedBy'] == $ugcId && $ends($response, 'workflow/'), $brief($response));
$before = $all();
$save($request, $id, ['name' => 'Im Papierkorb']);
tCheck('Im Papierkorb nicht änderbar', $all() === $before);
$response = $press($request, $id, 'recover');
tCheck('Wiederherstellen', $row($id)['deleted'] === null && $approvals($id) == ['draftActive' => $process2] && $ends($response, 'workflow/'), $brief($response));
$before = $all();
$press($request, $id, 'deleteFinal');
tCheck('Endgültig löschen nur aus dem Papierkorb', $all() === $before);
$press($request, $id, 'delete');
$same = $add('Neu');
$response = $press($request, $id, 'recover');
tCheck('Wiederherstellen: Name inzwischen vergeben', $shows($response, 'Es existiert bereits ein Workflow mit diesem Name.') && $row($id)['deleted'] == 1, $brief($response));
$pdo->exec("DELETE FROM `cube_workflow` WHERE `id` = $same");
$response = $press($request, $id, 'deleteFinal');
tCheck('Endgültig löschen: samt Prozess-Zuordnungen', !$row($id) && !$approvals($id) && $ends($response, 'workflow/?action=trash'), $brief($response));

// Genutzte Workflows bleiben, auch wenn nur ein Container oder eine Rolle im Papierkorb sie nutzt
$container = fn(int $workflowId, array $data = []) => tInsert($pdo, 'content_container', $data + ['clientId' => $clientId, 'type' => 'content', 'name' => 'Nutzer', 'defaultWorkflow' => $workflowId]);
$role = fn(int $workflowId, array $data = []) => tInsert($pdo, 'role_workflow', ['roleId' => tInsert($pdo, 'role', $data + ['clientId' => $clientId, 'name' => 'Nutzer']), 'containerId' => 1, 'workflowId' => $workflowId]);
$pdo->exec("DELETE FROM `cube_workflow` WHERE `clientId` = $clientId AND `deleted` = 1");
$inUse = [];
foreach( ['Container' => $container, 'Rolle' => $role] as $label => $use ) {
    foreach( ['' => [], ' im Papierkorb' => ['deleted' => 1]] as $state => $data )
    {
        $live = $add("Genutzt $label$state");
        $inUse[] = $dead = $add("Papierkorb $label$state", ['deleted' => 1]);
        $use($live, $data);
        $use($dead, $data);
        $before = $all();
        $responses = [$press($request, $live, 'delete'), $press($request, $dead, 'deleteFinal')];
        tCheck("Genutzt von $label$state: nicht löschbar, weiter zum Workflow", $all() === $before && $ends($responses[0], "workflow/?id=$live") && $ends($responses[1], "workflow/?id=$dead"), array_map($brief, $responses));
        $shown = [$shows($request("workflow/?id=$dead"), 'wird noch von Containern oder Rollen verwendet'), $shows($request("workflow/?id=$dead"), 'wird noch von Containern oder Rollen verwendet')];
        tCheck("Genutzt von $label$state: Hinweis genau einmal", $shown === [true, false], $shown);
    }
}
// Wird ein Workflow erst zwischen Prüfen und Löschen zugeordnet, bleibt er trotzdem
$workflows = new Cube\Workflow\WorkflowRepository($pdo, 'cube_', (int)$clientId);
$before = $all();
$workflows->moveToTrash($live, (int)$ugcId);
array_map($workflows->deleteFromTrash(...), $inUse);
tCheck('Genutzte Workflows schützt auch die Abfrage selbst', $all() === $before);

$free = $add('Papierkorb frei', ['deleted' => 1]);
$foreign = $add('Papierkorb fremd', ['clientId' => $second, 'deleted' => 1]);
$response = $press($request, null, 'clear');
$left = $pdo->query('SELECT `id` FROM `cube_workflow` WHERE `deleted` = 1 ORDER BY `id`')->fetchAll(PDO::FETCH_COLUMN);
tCheck('Papierkorb leeren: genutzte und fremde bleiben', !$row($free) && $left == [...$inUse, $foreign] && $ends($response, 'workflow/'), $left);
$before = $all();
$request('workflow/?action=clear', ['hash' => 'x', 'submitForm' => 1]);
$request('workflow/?action=delete', ['hash' => 'x'] + $sign($request, 'delete', $live));
$request('workflow/?action=delete', ['id' => (string)$workflow] + $sign($request, 'delete', $live));
tCheck('Löschen nur mit passendem Hash', $all() === $before);

/* 4. Rechte je Aktion */

$people = [
    'neu'    => $person('neu', ['adminWorkflowNew' => 1]),
    'edit'   => $person('edit', ['adminWorkflowEdit' => 1]),
    'loesch' => $person('loesch', ['adminWorkflowDelete' => 1]),
    'nichts' => $person('nichts', ['adminRoleEdit' => 1]),
];
foreach( ['neu' => ['new', 'recover'], 'edit' => ['edit'], 'loesch' => ['delete', 'deleteFinal', 'clear'], 'nichts' => []] as $name => $allowed )
{
    $browse = $people[$name];
    $live = $add("Ziel $name");
    $dead = $add("Papierkorb $name", ['deleted' => 1]);
    $tries = [
        'new'         => fn() => $newId($save($browse, null, ['name' => "Neu von $name"])) > 0,
        'edit'        => fn() => $newId($save($browse, $live, ['comment' => 'x'])) > 0 && $row($live)['comment'] === 'x',
        'delete'      => fn() => [$press($browse, $live, 'delete'), $row($live)['deleted'] == 1][1],
        'recover'     => fn() => [$press($browse, $dead, 'recover'), $row($dead)['deleted'] === null][1],
        'deleteFinal' => fn() => [$pdo->exec("UPDATE `cube_workflow` SET `deleted` = 1 WHERE `id` = $dead"), $press($browse, $dead, 'deleteFinal'), !$row($dead)][2],
        'clear'       => fn() => [$more = $add("Leeren $name", ['deleted' => 1]), $press($browse, null, 'clear'), !$row($more)][2],
    ];
    $done = array_keys(array_filter($tries, fn($try) => $try()));
    sort($done);
    sort($allowed);
    tCheck("Benutzer $name: ". ( implode(', ', $allowed) ?: 'gar nichts' ), $done === $allowed, $done);
}
tCheck('Ohne Recht kein Zugriff auf die Seiten', $ends($people['nichts']('workflow/'), 'dashboard/') && $ends($people['nichts']("workflow/?id=$workflow"), 'dashboard/'));

$foreignLive = $add('Fremd', ['clientId' => $second]);
$before = $all();
$responses = [$request("workflow/?id=$foreignLive"), $save($request, $foreignLive, ['name' => 'Übernommen'])];
foreach( [[$foreignLive, 'delete'], [$foreign, 'deleteFinal'], [$foreign, 'recover']] as [$target, $action] ) {
    $press($request, $target, $action);
}
tCheck('Workflows eines anderen Mandanten bleiben unerreichbar', $all() === $before && $ends($responses[0], 'dashboard/') && $ends($responses[1], 'dashboard/'), array_map($brief, $responses));

/* 5. Datenbankfehler: Meldung, nichts gespeichert, Eingaben bleiben */

$target = $add('Datenbankfehler', ['checkin' => 2]);
tInsert($pdo, 'workflow_approval', ['workflowId' => $target, 'transition' => 'checkin', 'processId' => $process]);
foreach( [[null, 'workflow', 'INSERT'], [null, 'workflow_approval', 'INSERT'], [$target, 'workflow', 'UPDATE'], [$target, 'workflow_approval', 'DELETE'], [$target, 'workflow_approval', 'INSERT']] as [$edit, $table, $event] )
{
    $before = $all();
    $path = $edit ? "workflow/?action=edit&id=$edit" : 'workflow/?action=new';
    $post = $form($request($path)['html'], 'submitForm');
    $post['workflow'] = array_replace_recursive($post['workflow'], ['name' => 'Bleibt stehen', 'mode' => ['draftActive' => 'approval'], 'process' => ['draftActive' => $process2]]);
    $pdo->exec("CREATE TRIGGER `testfehler` BEFORE $event ON `cube_$table` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'");
    $response = $request($path, $post);
    $pdo->exec('DROP TRIGGER `testfehler`');
    $kept = $form($response['html'], 'submitForm')['workflow'] ?? [];
    tCheck(( $edit ? 'Bearbeiten' : 'Neu' ) .": $event in $table scheitert", $shows($response, 'konnte wegen eines technischen Fehlers nicht gespeichert werden') && ( $kept['name'] ?? '' ) === 'Bleibt stehen' && ( $kept['process']['draftActive'] ?? '' ) === $process2 && $all() === $before, $brief($response));
}

// Ist nicht feststellbar, ob ein Workflow genutzt wird, bleibt er
$pdo->exec('RENAME TABLE `cube_role_workflow` TO `cube_role_workflow_x`');
$dead = $add('Nutzung unklar', ['deleted' => 1]);
$press($request, $target, 'delete');
$press($request, $dead, 'deleteFinal');
$press($request, null, 'clear');
$page = $request("workflow/?id=$target");
$pdo->exec('RENAME TABLE `cube_role_workflow_x` TO `cube_role_workflow`');
tCheck('Nutzung nicht lesbar: kein Löschen, Seite erscheint', $row($target)['deleted'] === null && $row($dead) && $page['code'] === 200 && !str_contains($page['html'], 'data-modal="lightboxDelete"'), $brief($page));

/* 6. Suche */

$pdo->exec("DELETE FROM `cube_workflow` WHERE `clientId` = $clientId AND `id` != $workflow");
$red = $add('Rot 100%', ['comment' => 'a_b', 'created' => '2026-03-04 05:06:07', 'createdBy' => $ugcId]);
$blue = $add('Rot blau', ['created' => '2026-03-04 23:59:59']);
$green = $add('Grün', ['created' => '2026-03-05 00:00:00']);
$add('Rot fremd', ['clientId' => $second]);
$add('Rot gelöscht', ['deleted' => 1]);
$rows = function(string $html): array {
    preg_match_all('~data-item-id="(\d+)"~', $html, $m);
    return array_map('intval', $m[1]);
};
$found = function(array $sets) use ( $request, $rows ): array {
    $search = [];
    foreach( $sets as $s => $lines ) {
        foreach( $lines as $l => [$field, $operator, $value] ) {
            $search["abcde$s"]["fghij$l"] = ['condition' => 'include', 'field' => $field, 'operator' => $operator, 'value' => $value];
        }
    }
    $response = $request('workflow/?action=search', ['submitForm' => 1, 'search' => $search]);
    return $response['code'] === 302 ? $rows($request('workflow/?action=searchResult&sort=id&order=asc')['html']) : ['nicht abgeschickt'];
};
foreach( [
    'Name enthält'          => [[[['name', 'like', 'Rot']]], [$red, $blue]],
    'beginnt mit'           => [[[['name', 'start', 'Gr']]], [$green]],
    'Kommentar'             => [[[['comment', 'equal', 'a_b']]], [$red]],
    'ID größer'             => [[[['id', 'greater', (string)$blue]]], [$green]],
    'zwei Blöcke: und'      => [[[['name', 'like', 'Rot']], [['name', 'like', 'blau']]], [$blue]],
    'zwei Zeilen: oder'     => [[[['name', 'like', 'Grün'], ['name', 'like', 'blau']]], [$blue, $green]],
    'versuchtes SQL'        => [[[['name', 'equal', "' OR 1=1 -- "]]], []],
] as $label => [$sets, $wanted] ) {
    tCheck("Suche: $label", ( $is = $found($sets) ) === $wanted, [$is, $wanted]);
}
$request('workflow/?action=resetSearch');
$is = $rows($request('workflow/')['html']);
tCheck('Übersicht: nur eigene, aktive Workflows', !array_diff([$red, $blue, $green, $workflow], $is) && count($is) === 4, $is);

$log = tLog('/TESTFEHLER|cube_role_workflow\'? doesn\'t exist/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
