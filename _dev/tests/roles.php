<?php

/* Rollen und Rechte: speichern, Grenzen für Benutzer ohne Admin-Status, Papierkorb, cbPermission() */

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';

define('C_TABLEPREFIX', 'cube_');
require T_ROOT .'admin/src/autoload.php';
include $site .'admin/function/function.cbFormHash.php';
include $site .'admin/function/function.cbHasAdminPermission.php';
include $site .'admin/function/function.cbPermission.php';

// Besitzt jemand mit diesen Rechten alle Rechte der Rolle selbst?
$covers = fn(array $row, array $permission) => ( new Cube\Role\RolePolicy(new Cube\Access\Access($permission)) )->covers(Cube\Role\Role::fromRow($row));

/* Beispieldaten und Hilfen */

$areas = ['content', 'media', 'template', 'rule', 'group'];
$rights = ['view', 'edit', 'delete', 'deleteOwn', 'new', 'searchLocal'];
$adminAreas = ['content', 'media', 'template', 'rule', 'group', 'role', 'workflow', 'approval'];
$adminActions = ['new', 'edit', 'delete'];

$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);

// Je Bereich zwei Container, dazu einer im Papierkorb und einer im anderen Mandanten
$addContainer = function(string $area, string $name, array $extra = []) use ( $pdo, $clientId ): string {
    $table = ['content' => 'content_container', 'media' => 'content_container', 'template' => 'template_container', 'rule' => 'rule_container', 'group' => 'group'][$area];
    $type = in_array($area, ['content', 'media']) ? ['type' => $area] : [];
    return (string)tInsert($pdo, $table, $extra + $type + ['clientId' => $clientId, 'name' => "$area $name"]);
};
$c = $trashed = $foreign = [];
foreach( $areas as $area ) {
    $c[$area] = [$addContainer($area, 'eins'), $addContainer($area, 'zwei')];
    $trashed[$area] = $addContainer($area, 'Papierkorb', ['deleted' => 1]);
    $foreign[$area] = $addContainer($area, 'fremd', ['clientId' => $second]);
}
$workflow2 = (string)tInsert($pdo, 'workflow', ['clientId' => $clientId, 'name' => 'Zweiter Workflow']);
$workflowTrashed = (string)tInsert($pdo, 'workflow', ['clientId' => $clientId, 'name' => 'Gelöscht', 'deleted' => 1]);
$workflowForeign = (string)tInsert($pdo, 'workflow', ['clientId' => $second, 'name' => 'Fremd']);

$row = fn(int|string $id) => $pdo->query("SELECT * FROM `cube_role` WHERE `id` = ". (int)$id)->fetch();
$count = fn() => (int)$one('SELECT COUNT(*) FROM `cube_role`');
$workflows = fn(int|string $id) => $pdo->query("SELECT `containerId`, `workflowId` FROM `cube_role_workflow` WHERE `roleId` = ". (int)$id ." ORDER BY `containerId`")->fetchAll(PDO::FETCH_KEY_PAIR);
$all = fn() => [$pdo->query('SELECT * FROM `cube_role` ORDER BY `id`')->fetchAll(), $pdo->query('SELECT * FROM `cube_role_workflow` ORDER BY `id`')->fetchAll()];
$newId = fn(array $response) => preg_match('~/role/\?id=(\d+)$~', $response['location'], $m) ? (int)$m[1] : 0;
$ends = fn(array $response, string $path) => $response['code'] === 302 && str_ends_with($response['location'], "/admin/$path");
// Inhalt der Rolle ohne Verwaltungsdaten
$content = fn(int|string $id) => array_diff_key($row($id) ?: [], array_flip(['id', 'version', 'created', 'createdBy', 'changed', 'changedBy']));

// Formular öffnen, einzelne Angaben ändern und abschicken. $values: 'name' oder 'content.view' => Wert, null = weglassen
$save = function(callable $person, ?int $id, array $values, array $extra = []) use ( $form ): array {
    $path = $id ? "role/?action=edit&id=$id" : 'role/?action=new';
    $response = $person($path);
    $post = $form($response['html'], 'submitForm');
    if( !$post ) {
        return $response;
    }
    foreach( $values as $key => $value )
    {
        $target = &$post['role'];
        $parts = explode('.', $key);
        $last = array_pop($parts);
        foreach( $parts as $part ) {
            $target = &$target[$part];
        }
        if( $value === null ) {
            unset($target[$last]);
        } else {
            $target[$last] = $value;
        }
        unset($target);
    }
    return $person($path, array_replace($post, $extra));
};

// Domains nicht per DNS prüfen: Der Test läuft ohne Internet, nur .test gilt als erreichbar
$file = $site .'admin/function/function.cbValidateEmail.php';
file_put_contents($file, preg_replace('/return checkdnsrr.*;/', "return str_ends_with(\$fqdn, '.test.');", file_get_contents($file), -1, $replaced));
tCheck('DNS-Abfrage ersetzt', $replaced === 1);

// Benutzer mit eigener Rolle und Gruppe anlegen und anmelden
$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$ugc = [];
$person = function(string $name, array $role) use ( $pdo, $account, $clientId, $browser, $url, $signIn, &$ugc ): array {
    $roleId = tInsert($pdo, 'role', $role + ['clientId' => $clientId, 'name' => "Rolle $name"]);
    $groupId = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => "Gruppe $name", 'roleId' => $roleId]);
    $user = tInsert($pdo, 'user', $account + ['email' => "$name@example.test", 'firstname' => ucfirst($name)]);
    $id = tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $groupId, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
    $request = $browser($url);
    $signIn($request, "$name@example.test");
    return $ugc[$name] = ['request' => $request, 'role' => $roleId, 'group' => $groupId, 'user' => $user, 'ugc' => $id];
};

// Gültigen Formular-Hash selbst berechnen. Damit lassen sich Aktionen abschicken, für die es keinen Knopf gibt
$sign = function(int|string $ugcId, string $action, ?string $id) use ( $one ): array {
    $_SESSION['sessionId'] = $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = ". (int)$ugcId);
    return ['id' => $id, 'hash' => cbFormHash('settingsRole', $action, $id, $ugcId)];
};
$act = fn(callable $request, int|string $ugcId, string $action, int $id) => $request("role/?action=$action", $sign($ugcId, $action, (string)$id));

/* 1. Rolle anlegen: jedes Recht landet in seiner Spalte */

$values = ['name' => 'Alles', 'comment' => 'Mit "allen" <Rechten>'];
$expected = ['deleted' => null, 'clientId' => $clientId, 'name' => 'Alles', 'comment' => 'Mit "allen" <Rechten>', 'status' => 'active', 'mediaWorkflow' => null];
foreach( $areas as $a => $area )
{
    $values["$area.searchGlobal"] = '1';
    $expected[$area .'SearchGlobal'] = 1;
    foreach( $rights as $r => $right ) {
        // Abwechselnd erster, zweiter oder beide Container, damit vertauschte Spalten auffallen
        $ids = [[$c[$area][0]], [$c[$area][1]], $c[$area]][( $a + $r ) % 3];
        $values["$area.$right"] = $ids;
        $expected[$area . ucfirst($right)] = json_encode($ids);
    }
}
foreach( $adminAreas as $a => $area ) {
    foreach( $adminActions as $i => $action ) {
        $on = ( $a + $i ) % 2 === 0;
        $values["admin.$area.$action"] = $on ? '1' : null;
        $expected['admin'. ucfirst($area) . ucfirst($action)] = $on ? 1 : null;
    }
}
$response = $save($request, null, $values);
$full = $newId($response);
$differences = array_filter(array_keys($expected), fn($key) => ( $content($full)[$key] ?? null ) != $expected[$key]);
tCheck('Neue Rolle: alle Rechte gespeichert', $full > 0 && !$differences && count($content($full)) === count($expected), $differences ?: $brief($response));
tCheck('Neue Rolle: Version 1, angelegt vom Admin', $row($full)['version'] == 1 && $row($full)['createdBy'] == $ugcId && $row($full)['changed'] === null);
tCheck('Leseansicht zeigt die Rolle', $shows($request("role/?id=$full"), 'Mit "allen" <Rechten>') && $shows($request('role/'), 'Alles'));

$before = $content($full);
$response = $save($request, $full, []);
tCheck('Unverändert speichern: Rechte und Version bleiben', $newId($response) === $full && $content($full) === $before && $row($full)['version'] == 1, $brief($response));
tCheck('Unverändert speichern: geändert von', $row($full)['changedBy'] == $ugcId && $row($full)['changed'] !== null);

$response = $save($request, $full, ['content.view' => [], 'admin.role.new' => '1', 'media.searchGlobal' => null]);
$after = $content($full);
tCheck('Einzelne Rechte ändern', $after['contentView'] === null && $after['adminRoleNew'] == 1 && $after['mediaSearchGlobal'] === null
    && array_diff_key($after, array_flip(['contentView', 'adminRoleNew', 'mediaSearchGlobal'])) === array_diff_key($before, array_flip(['contentView', 'adminRoleNew', 'mediaSearchGlobal'])), $brief($response));
tCheck('Änderung erhöht die Version', $row($full)['version'] == 2);

$empty = $newId($save($request, null, ['name' => 'Leer']));
$set = array_filter(array_diff_key($content($empty), array_flip(['clientId', 'name', 'status'])), fn($value) => $value !== null);
tCheck('Rolle ohne Rechte: alle Spalten leer', $empty > 0 && !$set, $set);

/* 2. Name und Kommentar */

tInsert($pdo, 'role', ['clientId' => $second, 'name' => 'Nur im anderen Mandanten']);
tInsert($pdo, 'role', ['clientId' => $clientId, 'name' => 'Nur im Papierkorb', 'deleted' => 1]);
$pages = [$request('role/')['html'], $request('role/?action=trash')['html']];
tCheck('Übersicht zeigt nur Rollen des eigenen Mandanten', str_contains($pages[0], 'Alles') && !str_contains($pages[0], 'Nur im'));
foreach( [
    'leer'                 => ['name' => '', 'Der Name darf nicht leer sein.'],
    'nur Leerzeichen'      => ['name' => '   ', 'Der Name darf nicht leer sein.'],
    'als Liste geschickt'  => ['name' => ['x'], 'Der Name darf nicht leer sein.'],
    '201 Zeichen'          => ['name' => str_repeat('x', 201), 'Name darf max. 200 Zeichen haben.'],
    'Admin'                => ['name' => 'Admin', 'Dieser Name wird vom System verwendet.'],
    'SUPERADMIN mit Leerzeichen' => ['name' => ' SUPERADMIN ', 'Dieser Name wird vom System verwendet.'],
    'schon vergeben'       => ['name' => 'Alles', 'Es gibt bereits eine Rolle mit diesem Name.'],
    'vergeben, andere Schreibweise' => ['name' => 'ALLES', 'Es gibt bereits eine Rolle mit diesem Name.'],
] as $label => $case )
{
    $before = $all();
    $response = $save($request, null, ['name' => $case['name'], 'comment' => 'Eingabe bleibt', 'content.edit' => [$c['content'][1]]]);
    $kept = $form($response['html'], 'submitForm')['role'] ?? [];
    tCheck("Neu, Name $label: Meldung, nichts gespeichert, Eingaben bleiben", $response['code'] === 200 && $shows($response, $case[0]) && $all() === $before
        && ( $kept['comment'] ?? '' ) === 'Eingabe bleibt' && ( $kept['content']['edit'] ?? [] ) === [$c['content'][1]], $brief($response));

    $response = $save($request, $empty, ['name' => $case['name']]);
    tCheck("Bearbeiten, Name $label: Meldung, nichts gespeichert", $response['code'] === 200 && $shows($response, $case[0]) && $all() === $before, $brief($response));
}
$before = $all();
$response = $save($request, null, ['name' => 'Langer Kommentar', 'comment' => str_repeat('x', 1001)]);
tCheck('Kommentar mit 1001 Zeichen abgelehnt', $shows($response, 'Kommentar darf max. 1000 Zeichen haben.') && $all() === $before, $brief($response));
tCheck('Name mit 200 und Kommentar mit 1000 Zeichen erlaubt', $newId($save($request, null, ['name' => str_repeat('y', 200), 'comment' => str_repeat('x', 1000)])) > 0);
tCheck('Name aus dem anderen Mandanten ist frei', $newId($save($request, null, ['name' => 'Nur im anderen Mandanten'])) > 0);
tCheck('Name einer Rolle im Papierkorb ist frei', $newId($save($request, null, ['name' => 'Nur im Papierkorb'])) > 0);

/* 3. Nur vorhandene Container des eigenen Mandanten */

$values = ['name' => 'Fremde IDs'];
foreach( $areas as $area ) {
    foreach( $rights as $right ) {
        $values["$area.$right"] = [$foreign[$area], $trashed[$area], '999999', $c[$area][0] .'x', ['1'], $c[$area][1]];
    }
}
$values['content.view'][] = $c['media'][0]; # Medien-Ordner ist keine Beitragsart
$values['media.view'][] = $c['content'][0];
$values['content.workflow'] = [$c['content'][0] => $workflowForeign, $c['content'][1] => $workflowTrashed, $foreign['content'] => $workflow2, $trashed['content'] => $workflow2, 1 => '999999'];
$id = $newId($response = $save($request, null, $values));
$wrong = [];
foreach( $areas as $area ) {
    foreach( $rights as $right ) {
        if( ( $row($id)[$area . ucfirst($right)] ?? null ) !== json_encode([$c[$area][1]]) ) {
            $wrong[] = "$area.$right: ". ( $row($id)[$area . ucfirst($right)] ?? 'leer' );
        }
    }
}
tCheck('Fremde, gelöschte und ungültige IDs werden verworfen', $id > 0 && !$wrong, $wrong ?: $brief($response));
tCheck('Fremde und gelöschte Workflows werden verworfen', $workflows($id) === [], $workflows($id));
tCheck('Rechte als Text statt Liste zählen nicht', ( $id2 = $newId($save($request, null, ['name' => 'Text statt Liste', 'content.view' => $c['content'][0]])) ) > 0 && $row($id2)['contentView'] === null);

$response = $request('role/?action=edit&id='. $one("SELECT `id` FROM `cube_role` WHERE `clientId` = $second"));
tCheck('Rolle eines anderen Mandanten nicht erreichbar', $ends($response, 'dashboard/'), $brief($response));

/* 4. Workflows je Container */

$id = $newId($save($request, null, ['name' => 'Workflows', 'content.workflow' => [$c['content'][0] => (string)$workflow, $c['content'][1] => '0'], 'media.workflow' => [$c['media'][0] => $workflow2]]));
tCheck('Zuordnungen gespeichert, „Standard“ ohne Zeile', $workflows($id) == [$c['content'][0] => $workflow, $c['media'][0] => $workflow2], $workflows($id));
$save($request, $id, []);
tCheck('Unverändert speichern: Zuordnungen bleiben', $workflows($id) == [$c['content'][0] => $workflow, $c['media'][0] => $workflow2], $workflows($id));

tInsert($pdo, 'role_workflow', ['roleId' => $id, 'containerId' => $trashed['content'], 'workflowId' => $workflow2]);
$save($request, $id, ['content.workflow' => [$c['content'][0] => $workflow2], 'media.workflow' => []]);
$expected = [$c['content'][0] => $workflow2, $trashed['content'] => $workflow2];
ksort($expected);
tCheck('Ändern und entfernen; Zuordnung eines Containers im Papierkorb bleibt', $workflows($id) == $expected, $workflows($id));

/* 5. Formular-Hash und Datenbankfehler */

$before = $all();
$save($request, null, ['name' => 'Ohne Hash'], ['hash' => 'x']);
$save($request, null, ['name' => 'Ohne Hash'], ['hash' => ['x']]);
$save($request, $empty, ['name' => 'Ohne Hash'], ['hash' => 'x']);
$save($request, $empty, ['name' => 'Ohne Hash'], ['id' => (string)$full]);
$request("role/?action=edit&id=$full", ['id' => (string)$full] + ( $form($request("role/?action=edit&id=$empty")['html'], 'submitForm') ?? [] ));
tCheck('Falscher Hash oder andere ID: nichts gespeichert', $all() === $before);

foreach( ['Neu' => null, 'Bearbeiten' => $id] as $label => $target )
{
    $before = $all();
    $pdo->exec("CREATE TRIGGER `testfehler` BEFORE INSERT ON `cube_role_workflow` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'");
    $response = $save($request, $target, ['name' => 'Datenbankfehler', 'content.workflow' => [$c['content'][1] => $workflow2]]);
    $pdo->exec('DROP TRIGGER `testfehler`');
    tCheck("$label: Workflow nicht speicherbar, Rolle bleibt unverändert", preg_grep('/RoleService save.*TESTFEHLER/', file(T_WORK .'php.log')) && $all() === $before, $brief($response));
    $kept = $form($response['html'], 'submitForm')['role'] ?? [];
    tCheck("$label: Meldung erscheint, Eingaben bleiben", $response['code'] === 200 && $shows($response, 'Ein technischer Fehler ist aufgetreten.') && ( $kept['name'] ?? '' ) === 'Datenbankfehler' && ( $kept['content']['workflow'][$c['content'][1]] ?? '' ) === $workflow2, $brief($response));
}

// Eine Tabelle ist nicht lesbar: Speichern würde Rechte oder Zuordnungen löschen, also abbrechen
$before = $all();
$edit = $form($request("role/?action=edit&id=$id")['html'], 'submitForm');
$new = $form($request('role/?action=new')['html'], 'submitForm');
foreach( ['template_container', 'rule_container', 'workflow', 'role_workflow'] as $table )
{
    $pdo->exec("RENAME TABLE `cube_$table` TO `testfehler_$table`");
    $results = [];
    foreach( ['Bearbeiten' => ["role/?action=edit&id=$id", $edit], 'Neu' => ['role/?action=new', $new]] as $label => [$path, $post] ) {
        // Eine neue Rolle braucht die bisherigen Zuordnungen nicht
        if( $label === 'Neu' && $table === 'role_workflow' ) {
            continue;
        }
        $post['role']['name'] = 'Tabelle fehlt';
        $response = $request($path, $post);
        $results[$label] = $response['code'] === 200 && $shows($response, 'Ein technischer Fehler ist aufgetreten.') && ( $form($response['html'], 'submitForm')['role']['name'] ?? '' ) === 'Tabelle fehlt';
    }
    $opened = $table === 'role_workflow' ? $ends($request("role/?action=edit&id=$id"), 'role/') && $ends($request("role/?id=$id"), 'role/') : true;
    $pdo->exec("RENAME TABLE `testfehler_$table` TO `cube_$table`");
    tCheck("Tabelle $table nicht lesbar: Meldung, nichts gespeichert, Eingaben bleiben", !in_array(false, $results, true) && $opened && $all() === $before, $results + ['Öffnen' => $opened]);
}

/* 6. Benutzer ohne Admin-Status vergeben nur Rechte, die sie selbst haben */

$own = ['adminRoleNew' => 1, 'adminRoleEdit' => 1, 'adminRoleDelete' => 1, 'contentSearchGlobal' => 1,
    'contentView' => json_encode([$c['content'][0]]), 'contentEdit' => json_encode([(int)$c['content'][0]]), 'groupView' => json_encode([$c['group'][0]])];
['request' => $rita, 'role' => $ritaRole, 'ugc' => $ritaUgc] = $person('rita', $own);

$values = ['name' => 'Von Rita'];
foreach( $areas as $area ) {
    $values["$area.searchGlobal"] = '1';
    foreach( $rights as $right ) {
        $values["$area.$right"] = $c[$area];
    }
}
foreach( $adminAreas as $area ) {
    foreach( $adminActions as $action ) {
        $values["admin.$area.$action"] = '1';
    }
}
$byRita = $newId($response = $save($rita, null, $values));
$granted = array_filter(array_diff_key($content($byRita), array_flip(['clientId', 'name', 'status'])), fn($value) => $value !== null);
$expected = ['contentEdit' => json_encode([$c['content'][0]])] + $own;
ksort($granted);
ksort($expected);
tCheck('Neue Rolle: nur eigene Rechte vergeben', $byRita > 0 && $granted == $expected, $granted ?: $brief($response));

$strong = $newId($save($request, null, ['name' => 'Stark'] + $values));
$before = $content($strong);
$response = $save($rita, $strong, array_fill_keys(array_keys(array_slice($values, 1)), null));
$after = $content($strong);
$removed = array_keys(array_filter($before, fn($value, $key) => $after[$key] !== $value, ARRAY_FILTER_USE_BOTH));
sort($removed);
$expectedKeys = array_keys($own);
sort($expectedKeys);
tCheck('Fremde Rolle: nur eigene Rechte entzogen', $newId($response) === $strong && $removed === $expectedKeys, $removed ?: $brief($response));
tCheck('Rechte an anderen Containern bleiben erhalten', $after['contentView'] === json_encode([$c['content'][1]]) && $after['groupView'] === json_encode([$c['group'][1]]) && $after['contentSearchGlobal'] === null);
$save($rita, $strong, ['content.view' => $c['content'], 'media.new' => null]);
tCheck('Eigenes Recht wieder vergeben', $row($strong)['contentView'] === json_encode($c['content']) && $row($strong)['mediaNew'] === json_encode($c['media']));

$before = $all();
$response = $save($rita, $ritaRole, ['name' => 'Selbst']);
$response2 = $rita("role/?action=edit&id=$ritaRole", ['submitForm' => 1, 'role' => ['name' => 'Selbst']] + $sign($ritaUgc, 'edit', (string)$ritaRole));
tCheck('Eigene Rolle nicht änderbar, auch nicht direkt', $ends($response, 'role/') && $ends($response2, 'role/') && $all() === $before, [$brief($response), $brief($response2)]);
$zero = '0'. $ritaRole;
$rita("role/?action=edit&id=$zero", ['submitForm' => 1, 'role' => ['name' => 'Selbst']] + $sign($ritaUgc, 'edit', $zero));
$rita('role/?action=delete', $sign($ritaUgc, 'delete', $zero));
tCheck('Eigene Rolle auch mit führender Null in der ID gesperrt', $ends($rita("role/?action=edit&id=$zero"), 'role/') && $all() === $before);

/* 7. Löschen, wiederherstellen, endgültig löschen */

$deleted = fn(int $id) => $row($id)['deleted'] ?? null;
$act($rita, $ritaUgc, 'delete', $strong);
$act($rita, $ritaUgc, 'delete', $ritaRole);
$act($rita, $ritaUgc, 'delete', (int)$one("SELECT `id` FROM `cube_role` WHERE `clientId` = $second"));
tCheck('Stärkere, eigene und fremde Rolle nicht löschbar', $all() === $before);
$rita('role/?action=delete', ['id' => (string)$byRita, 'hash' => 'x']);
$rita('role/?action=delete', $sign($ritaUgc, 'edit', (string)$byRita));
tCheck('Löschen mit falschem Hash', $all() === $before);
$act($rita, $ritaUgc, 'deleteFinal', $byRita);
tCheck('Endgültig löschen nur aus dem Papierkorb', $all() === $before);
$response = $act($rita, $ritaUgc, 'delete', $byRita);
tCheck('Rolle mit höchstens den eigenen Rechten löschen', $deleted($byRita) == 1 && $ends($response, 'role/') && $shows($rita('role/?action=trash'), 'Von Rita'), $brief($response));
tCheck('Rolle im Papierkorb nicht bearbeitbar', $ends($request("role/?action=edit&id=$byRita"), 'role/'));

$recover = fn(callable $request, int|string $ugcId, int $id) => $request("role/?id=$id", $sign($ugcId, 'recover', (string)$id));
$act($request, $ugcId, 'delete', $strong);
$before = $all();
$recover($rita, $ritaUgc, $strong);
$act($rita, $ritaUgc, 'deleteFinal', $strong);
tCheck('Stärkere Rolle im Papierkorb: weder wiederherstellen noch endgültig löschen', $deleted($strong) == 1 && $all() === $before);
$version = $row($byRita)['version'];
$recover($rita, $ritaUgc, $byRita);
tCheck('Wiederherstellen', $deleted($byRita) === null && $row($byRita)['version'] == $version + 1 && $row($byRita)['contentView'] === $own['contentView']);

$act($rita, $ritaUgc, 'delete', $byRita);
$same = $newId($save($request, null, ['name' => 'Von Rita']));
$response = $recover($rita, $ritaUgc, $byRita);
tCheck('Wiederherstellen: Name inzwischen vergeben', $shows($response, 'Es gibt bereits eine Rolle mit diesem Name.') && $deleted($byRita) == 1, $brief($response));

tInsert($pdo, 'role_workflow', ['roleId' => $byRita, 'containerId' => 1, 'workflowId' => $workflow2]);
$rita('role/?action=clear', ['hash' => 'x']);
$kept = $row($byRita) !== false;
$foreignTrash = tInsert($pdo, 'role', ['clientId' => $second, 'name' => 'Papierkorb des anderen Mandanten', 'deleted' => 1]);
tCheck('Papierkorb zeigt nur Rollen des eigenen Mandanten', str_contains($pages[1], 'Nur im Papierkorb') && !str_contains($request('role/?action=trash')['html'], 'Papierkorb des anderen'));
$rita('role/?action=clear', array_filter($sign($ritaUgc, 'clear', null)));
tCheck('Papierkorb leeren: stärkere Rollen und andere Mandanten bleiben', $kept && $row($byRita) === false && $workflows($byRita) === [] && $deleted($strong) == 1 && $deleted($foreignTrash) == 1);
$act($request, $ugcId, 'deleteFinal', $strong);
tCheck('Admin löscht jede Rolle endgültig', $row($strong) === false);

/* 8. Zugriff je Aktion */

$paths = ['Übersicht' => 'role/', 'Ansehen' => "role/?id=$full", 'Neu' => 'role/?action=new', 'Bearbeiten' => "role/?action=edit&id=$full"];
$access = fn(callable $request) => array_keys(array_filter($paths, fn($path) => $request($path)['code'] === 200));
tCheck('Admin: alles', $access($request) === array_keys($paths), $access($request));
foreach( ['neu' => ['adminRoleNew', ['Übersicht', 'Ansehen', 'Neu']], 'edit' => ['adminRoleEdit', ['Übersicht', 'Ansehen', 'Bearbeiten']], 'loesch' => ['adminRoleDelete', ['Übersicht', 'Ansehen']], 'nichts' => ['adminGroupEdit', []]] as $name => [$column, $allowed] )
{
    ['request' => $visitor, 'ugc' => $visitorUgc] = $person($name, [$column => 1]);
    tCheck("Nur $column: ". ( $allowed ? implode(', ', $allowed) : 'kein Zugriff' ), $access($visitor) === $allowed, $access($visitor));

    $before = $all();
    $target = tInsert($pdo, 'role', ['clientId' => $clientId, 'name' => "Ziel $name"]);
    $visitor('role/?action=new', ['submitForm' => 1, 'role' => ['name' => "Neu $name"]] + array_filter($sign($visitorUgc, 'new', null)));
    $visitor("role/?action=edit&id=$target", ['submitForm' => 1, 'role' => ['name' => "Geändert $name"]] + $sign($visitorUgc, 'edit', (string)$target));
    $done = [(bool)$one("SELECT COUNT(*) FROM `cube_role` WHERE `name` = 'Neu $name'"), $row($target)['name'] === "Geändert $name"];
    $act($visitor, $visitorUgc, 'delete', $target);
    $done[] = $deleted($target) == 1;
    $pdo->exec("UPDATE `cube_role` SET `deleted` = 1 WHERE `id` = $target");
    $recover($visitor, $visitorUgc, $target);
    $done[] = $deleted($target) === null;
    tCheck("Nur $column: Formulare direkt abgeschickt", $done === [$name === 'neu', $name === 'edit', $name === 'loesch', $name === 'neu'], $done);
}
$super = $browser($url);
$signIn($super, 'super@example.test');
tCheck('Superadmin verwaltet keine Rollen', $super('dashboard/')['code'] === 200 && $ends($super('role/'), 'dashboard/'));
tCheck('Unbekannte Aktion und Rolle', $ends($request('role/?action=unsinn'), 'dashboard/') && $ends($request('role/?id=999999'), 'dashboard/'));

$bin = tInsert($pdo, 'role', ['clientId' => $clientId, 'name' => 'Bleibt im Papierkorb', 'deleted' => 1]);
$ugc['edit']['request']('role/?action=clear', array_filter($sign($ugc['edit']['ugc'], 'clear', null)));
tCheck('Papierkorb leeren nur mit dem Recht zum Löschen', $row($bin) !== false);
$pdo->exec("DELETE FROM `cube_role` WHERE `id` = $bin");

/* 9. cbPermission(): Rechte auslesen */

$roleId = tInsert($pdo, 'role', ['clientId' => $clientId, 'name' => 'Lesen']);
$groupId = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => 'Lesen', 'roleId' => $roleId]);
$user = tInsert($pdo, 'user', $account + ['email' => 'lea@example.test', 'firstname' => 'Lea', 'previewKey' => 'vorschau']);
$lea = tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $groupId, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent', 'ip' => '10.0.0.1', 'session' => 'lea-sitzung']);
$change = function(string $table, int $id, array $data) use ( $pdo ): void {
    $pdo->prepare("UPDATE `cube_$table` SET ". implode(', ', array_map(fn($column) => "`$column` = ?", array_keys($data))) .' WHERE `id` = ?')->execute([...array_values($data), $id]);
};
$_SERVER['REMOTE_ADDR'] = '10.0.0.1';
$_SESSION['sessionId'] = 'lea-sitzung';
$backend = fn() => cbPermission($pdo, 'user', 'backend');
$forApi = fn(array $other = []) => cbPermission($pdo, 'user', 'api', ...array_values(array_replace(['ugcId' => $lea, 'userId' => $user, 'groupId' => $groupId, 'clientId' => $clientId], $other)));

$permission = $backend();
$basis = array_intersect_key($permission, array_flip(['clientId', 'groupId', 'roleId', 'previewKey', 'type', 'ugcId', 'userId']));
tCheck('Basisdaten', $basis == ['clientId' => $clientId, 'groupId' => $groupId, 'roleId' => $roleId, 'previewKey' => 'vorschau', 'type' => 'user', 'ugcId' => $lea, 'userId' => $user], $basis);

// Alle gesetzten Rechte als Liste "Bereich.Recht" (ohne "view" der Verwaltung)
$granted = function(array $permission) use ( $areas, $adminAreas ): array {
    $list = [];
    foreach( $areas as $area ) {
        foreach( $permission[$area] ?? [] as $right => $value ) {
            if( $value !== null ) {
                $list[] = $area . ucfirst($right);
            }
        }
    }
    foreach( $adminAreas as $area ) {
        foreach( $permission['admin'][$area] ?? [] as $action => $value ) {
            if( $value !== null ) {
                $list[] = 'admin'. ucfirst($area) . ucfirst($action);
            }
        }
    }
    return $list;
};
tCheck('Leere Rolle: keine Rechte', $granted($permission) === [], $granted($permission));

$columns = [];
foreach( $areas as $area ) {
    $columns[$area .'SearchGlobal'] = 1;
    foreach( $rights as $right ) {
        $columns[$area . ucfirst($right)] = '["7"]';
    }
}
foreach( $adminAreas as $area ) {
    foreach( $adminActions as $action ) {
        $columns['admin'. ucfirst($area) . ucfirst($action)] = 1;
    }
}
$wrong = $uncovered = [];
$owner = ['type' => 'user'] + $permission;
foreach( $columns as $column => $value )
{
    $change('role', $roleId, [$column => $value]);
    $expected = [$column];
    if( str_starts_with($column, 'admin') ) {
        array_unshift($expected, preg_replace('/(New|Edit|Delete)$/', 'View', $column));
    }
    foreach( [$backend(), $forApi()] as $permission ) {
        if( $granted($permission) !== $expected ) {
            $wrong[$column] = $granted($permission);
        }
    }
    // Ohne genau dieses Recht darf man die Rolle nicht löschen, mit ihm schon
    if( $covers($row($roleId), $owner) || !$covers($row($roleId), $permission) ) {
        $uncovered[] = $column;
    }
    $change('role', $roleId, [$column => null]);
}
tCheck(count($columns) .' Rechte: jede Spalte ergibt genau ein Recht (Backend und API)', !$wrong, $wrong);
tCheck(count($columns) .' Rechte: jedes zählt beim Vergleich mit den eigenen Rechten', !$uncovered, $uncovered);
$rolecolumns = array_diff(array_keys($row($roleId)), ['id', 'deleted', 'clientId', 'name', 'comment', 'status', 'mediaWorkflow', 'version', 'created', 'createdBy', 'changed', 'changedBy']);
tCheck('Keine Rechte-Spalte vergessen', !array_diff($rolecolumns, array_keys($columns)) && !array_diff(array_keys($columns), $rolecolumns), array_diff($rolecolumns, array_keys($columns)));

$change('role', $roleId, ['contentView' => '{"0":"1","5":"3"}', 'contentEdit' => 'kaputt', 'contentNew' => '5', 'contentDelete' => '', 'contentSearchGlobal' => 0, 'mediaView' => '[]']);
$permission = $backend();
tCheck('Liste mit Lücken wird fortlaufend', $permission['content']['view'] === ['1', '3'], $permission['content']);
tCheck('Ungültige Angaben sind kein Recht', [$permission['content']['edit'], $permission['content']['new'], $permission['content']['delete'], $permission['content']['searchGlobal']] === [null, null, null, null], $permission['content']);
tCheck('Leere Liste enthält keinen Container', $permission['media']['view'] === []);

$has = fn() => ( $backend()['content']['view'] ?? null ) !== null;
foreach( [
    'Rolle im Papierkorb'                => ['role', $roleId, ['deleted' => 1], ['deleted' => null], false],
    'Rolle eines anderen Mandanten'      => ['role', $roleId, ['clientId' => $second], ['clientId' => $clientId], false],
    'Standardrolle ohne Mandant'         => ['role', $roleId, ['clientId' => null], ['clientId' => $clientId], true],
    'Gruppe eines anderen Mandanten'     => ['group', $groupId, ['clientId' => $second], ['clientId' => $clientId], false],
    'Gruppe ohne Rolle'                  => ['group', $groupId, ['roleId' => null], ['roleId' => $roleId], false],
] as $label => [$table, $id, $data, $reset, $expected] )
{
    $change($table, $id, $data);
    $permission = $backend();
    tCheck("$label: ". ( $expected ? 'Rechte gelten' : 'angemeldet, aber ohne Rechte' ), $has() === $expected && $permission['ugcId'] == $lea, $permission['content'] ?? []);
    $change($table, $id, $reset);
}
$past = date('Y-m-d H:i:s', time() - 86400 * 3);
$yesterday = date('Y-m-d H:i:s', time() - 86400 * 2);
$future = date('Y-m-d H:i:s', time() + 86400 * 3);
foreach( [
    'inaktiv'                            => [['status' => 'inactive'], false],
    'aktiv, Zeitraum läuft'              => [['valid' => 'limited', 'validFrom' => $past, 'validTill' => $future], true],
    'aktiv, Zeitraum abgelaufen'         => [['valid' => 'limited', 'validFrom' => $past, 'validTill' => $yesterday], false],
    'aktiv, Zeitraum beginnt erst'       => [['valid' => 'limited', 'validFrom' => $future], false],
    'aktiv, nur Ende in der Zukunft'     => [['valid' => 'limited', 'validTill' => $future], true],
    'inaktiv, Zeitraum läuft'            => [['status' => 'inactive', 'valid' => 'limited', 'validFrom' => $past, 'validTill' => $future], false],
    'inaktiv, Zeitraum abgelaufen'       => [['status' => 'inactive', 'valid' => 'limited', 'validFrom' => $past, 'validTill' => $yesterday], true],
] as $label => [$data, $expected] )
{
    $change('user_group_client', $lea, $data);
    tCheck("Zuordnung $label: ". ( $expected ? 'Rechte' : 'nichts' ), $has() === $expected && ( $backend() === [] ) === !$expected && ( $forApi() === [] ) === !$expected);
    $change('user_group_client', $lea, ['status' => 'active', 'valid' => 'permanent', 'validFrom' => null, 'validTill' => null]);
}
$wrong = array_keys(array_filter(['ugcId' => $lea + 1000, 'userId' => $userId, 'groupId' => $admin['groupId'], 'clientId' => $second], fn($value, $key) => $forApi([$key => $value]) !== [], ARRAY_FILTER_USE_BOTH));
tCheck('API: alle vier Angaben müssen zusammenpassen', $forApi() !== [] && !$wrong, $wrong);
$_SERVER['REMOTE_ADDR'] = '10.0.0.2';
$otherIp = $backend();
[$_SERVER['REMOTE_ADDR'], $_SESSION['sessionId']] = ['10.0.0.1', 'andere'];
tCheck('Backend: Sitzung und IP-Adresse müssen passen', $otherIp === [] && $backend() === []);

tCheck('Verwaltungsrecht: Admin immer, Superadmin und Unbekannte nie', cbHasAdminPermission(['type' => 'admin'], 'role', 'new') && !cbHasAdminPermission(['type' => 'superadmin', 'admin' => ['role' => ['new' => 1]]], 'role', 'new') && !cbHasAdminPermission([], 'role', 'new')
    && cbHasAdminPermission(['type' => 'user', 'admin' => ['role' => ['new' => 1]]], 'role', 'new') && !cbHasAdminPermission(['type' => 'user', 'admin' => ['role' => ['new' => 1]]], 'role', 'edit'));

/* 10. Änderungen gelten sofort, auch für angemeldete Benutzer */

['request' => $mia, 'role' => $miaRole, 'group' => $miaGroup, 'ugc' => $miaUgc] = $person('mia', ['contentView' => '["1"]']);
$sees = fn() => $mia('content/?container=1')['code'] === 200;
tCheck('Recht vorhanden', $sees());
$save($request, $miaRole, ['content.view' => []]);
tCheck('Recht entzogen', !$sees() && $mia('dashboard/')['code'] === 200);
$save($request, $miaRole, ['content.view' => ['1']]);
tCheck('Recht wieder vergeben', $sees());
$act($request, $ugcId, 'delete', $miaRole);
tCheck('Rolle im Papierkorb: angemeldet, aber ohne Zugriff', !$sees() && $mia('dashboard/')['code'] === 200);
$recover($request, $ugcId, $miaRole);
tCheck('Rolle wiederhergestellt', $sees());
foreach( ['Gruppe inaktiv' => ['group', $miaGroup, ['status' => 'inactive']], 'Gruppe gelöscht' => ['group', $miaGroup, ['deleted' => 1]], 'Benutzer inaktiv' => ['user_group_client', $miaUgc, ['status' => 'inactive']],
    'Benutzer gelöscht' => ['user_group_client', $miaUgc, ['deleted' => 1]], 'Mandant inaktiv' => ['client', $clientId, ['status' => 'inactive']]] as $label => [$table, $id, $data] )
{
    $change($table, $id, $data);
    $out = $ends($mia('dashboard/'), '');
    $signIn($mia, 'mia@example.test');
    $blocked = $mia('dashboard/')['code'] === 302;
    $change($table, $id, isset($data['deleted']) ? ['deleted' => null] : ['status' => 'active']);
    $signIn($mia, 'mia@example.test');
    tCheck("$label: abgemeldet, keine Anmeldung, danach wieder möglich", $out && $blocked && $sees(), [$out, $blocked, $sees()]);
}

/* 11. Rolle einer Gruppe: Benutzer vergeben nur Rollen, deren Rechte sie selbst haben */

$signIn($request, $email);
$roleOf = fn(int|string $id) => $one("SELECT `roleId` FROM `cube_group` WHERE `id` = ". (int)$id);
$saveGroup = function(callable $person, ?int $id, array $values) use ( $form ): array {
    $path = $id ? "group/?action=edit&id=$id" : 'group/?action=new';
    $post = $form($person($path)['html'], 'submitForm') ?? [];
    $post['group'] = array_replace($post['group'] ?? [], $values);
    return $person($path, $post);
};
$offers = function(array $response): array {
    preg_match('~<select[^>]*name="group\[role\]">(.*?)</select>~s', $response['html'], $m);
    preg_match_all('/value="(\d+)"/', $m[1] ?? '', $m);
    sort($m[1]);
    return array_map('intval', $m[1]);
};
$target = (int)$c['group'][0];
$ownRights = ['adminGroupNew' => 1, 'adminGroupEdit' => 1, 'groupView' => json_encode([(string)$target]), 'groupNew' => json_encode([(string)$target])];
['request' => $gerd, 'role' => $gerdRole] = $person('gerd', $ownRights);
$weak = tInsert($pdo, 'role', ['clientId' => $clientId, 'name' => 'Schwächer', 'adminGroupNew' => 1]);
$covered = array_map('intval', array_column(array_filter($pdo->query("SELECT * FROM `cube_role` WHERE `clientId` = $clientId AND `deleted` IS NULL")->fetchAll(),
    fn($role) => $covers($role, ['type' => 'user', 'group' => ['view' => [$target], 'new' => [$target]], 'admin' => ['group' => ['new' => 1, 'edit' => 1]]])), 'id'));
$covered[] = 0;
sort($covered);

$response = $gerd("group/?action=edit&id=$target");
tCheck('Auswahl enthält nur Rollen mit höchstens den eigenen Rechten', $offers($response) === $covered && in_array($weak, $covered) && in_array($gerdRole, $covered) && !in_array($full, $covered), $offers($response));
tCheck('Auswahl bei einer neuen Gruppe ebenso', $offers($gerd('group/?action=new')) === $covered);
tCheck('Admin kann jede Rolle wählen', in_array($full, $offers($request("group/?action=edit&id=$target"))) && !array_diff($covered, $offers($request('group/?action=new'))));

$response = $saveGroup($gerd, $target, ['role' => (string)$full]);
tCheck('Stärkere Rolle abgelehnt: Meldung, nichts gespeichert, Auswahl bleibt', $response['code'] === 200 && $shows($response, 'Bitte wählen Sie eine gültige Rolle aus.') && $roleOf($target) === null && $offers($response) === $covered, $brief($response));
$response = $saveGroup($gerd, null, ['name' => 'Neu mit starker Rolle', 'role' => (string)$full]);
tCheck('Stärkere Rolle in neuer Gruppe abgelehnt', $response['code'] === 200 && $shows($response, 'Bitte wählen Sie eine gültige Rolle aus.') && !$one("SELECT COUNT(*) FROM `cube_group` WHERE `name` = 'Neu mit starker Rolle'"), $brief($response));
tCheck('Rolle eines anderen Mandanten und Rolle als Liste abgelehnt', $shows($saveGroup($gerd, $target, ['role' => (string)$foreignTrash]), 'gültige Rolle') && $shows($saveGroup($request, $target, ['role' => ['1']]), 'gültige Rolle') && $roleOf($target) === null);
$saveGroup($gerd, $target, ['role' => (string)$weak]);
$given = $roleOf($target) == $weak;
$saveGroup($gerd, $target, ['role' => '0']);
tCheck('Schwächere Rolle vergeben und wieder entfernen', $given && $roleOf($target) === null);

$saveGroup($request, $target, ['role' => (string)$full]);
$given = $roleOf($target) == $full;
$response = $gerd("group/?action=edit&id=$target");
tCheck('Vom Admin vergebene stärkere Rolle: einzige Auswahl', $given && $offers($response) === [$full], $offers($response));
foreach( ['0', (string)$weak] as $role ) {
    $response = $saveGroup($gerd, $target, ['role' => $role, 'comment' => "Rolle $role"]);
}
tCheck('Sie bleibt, andere Angaben sind änderbar', $roleOf($target) == $full && $one("SELECT `comment` FROM `cube_group` WHERE `id` = $target") === "Rolle $weak", $brief($response));
$pdo->exec("UPDATE `cube_role` SET `deleted` = 1 WHERE `id` = $full");
$saveGroup($gerd, $target, ['comment' => 'Papierkorb']);
$pdo->exec("UPDATE `cube_role` SET `deleted` = NULL WHERE `id` = $full");
tCheck('Sie bleibt auch, solange sie im Papierkorb liegt', $roleOf($target) == $full && $one("SELECT `comment` FROM `cube_group` WHERE `id` = $target") === 'Papierkorb');
tCheck('Gruppe ansehen zeigt die Rolle', $shows($gerd("group/?id=$target"), 'Alles') && $shows($request("group/?id=$target"), 'Alles'));

$response = $saveGroup($request, $target, ['name' => '']);
tCheck('Nach einem Eingabefehler bleibt die Rolle ausgewählt', $response['code'] === 200 && ( $form($response['html'], 'submitForm')['group']['role'] ?? '' ) === (string)$full, $brief($response));
$saveGroup($request, $target, ['valid' => 'limited', 'validFrom' => ['date' => '01.05.2026', 'time' => '08:30'], 'validTill' => ['date' => '2.6.2099', 'time' => '']]);
tCheck('Gruppe: Datum in deutscher Schreibweise', $pdo->query("SELECT `validFrom`, `validTill` FROM `cube_group` WHERE `id` = $target")->fetch(PDO::FETCH_NUM) === ['2026-05-01 08:30:00', '2099-06-02 00:00:00']);

/* 12. Workflows in Rollen: nur mit dem Recht, Workflows zu bearbeiten */

$id = $newId($save($request, null, ['name' => 'Mit Workflow', 'content.workflow' => [$c['content'][1] => (string)$workflow]]));
$before = [$workflows($id), $row($id)['version']];
$locked = $rita("role/?action=edit&id=$id")['html'];
$save($rita, $id, []);
$save($rita, $id, ['content.workflow' => [$c['content'][1] => $workflow2, $c['content'][0] => $workflow2], 'media.workflow' => [$c['media'][0] => $workflow2]]);
$save($rita, $id, ['content.workflow' => [$c['content'][1] => '0']]);
tCheck('Ohne das Recht bleiben Workflows unverändert', [$workflows($id), $row($id)['version']] == $before, $workflows($id));
tCheck('Auswahl dann gesperrt, zeigt aber den Workflow', preg_match('~<select[^>]*workflow\]\['. $c['content'][1] .'\]" disabled>(.*?)</select>~s', $locked, $m) === 1 && str_contains($m[1], "value=\"$workflow\" selected"));

tInsert($pdo, 'role_workflow', ['roleId' => $ritaRole, 'containerId' => $c['content'][0], 'workflowId' => $workflow2]);
$response = $rita('role/?action=new');
$new = $newId($save($rita, null, ['name' => 'Erbt Workflow', 'content.workflow' => [$c['content'][0] => '0', $c['content'][1] => (string)$workflow]]));
tCheck('Neue Rolle übernimmt die Workflows der eigenen Rolle', $workflows($new) == [$c['content'][0] => $workflow2] && preg_match('~workflow\]\['. $c['content'][0] .'\]" disabled>[^/]*?(?:</option>[^/]*?)*value="'. $workflow2 .'" selected~s', $response['html']) === 1, $workflows($new));

$pdo->exec("UPDATE `cube_role` SET `adminWorkflowEdit` = 1 WHERE `id` = $ritaRole");
$save($rita, $id, ['content.workflow' => [$c['content'][1] => $workflow2]]);
tCheck('Mit dem Recht änderbar, die Version steigt', $workflows($id) == [$c['content'][1] => $workflow2] && $row($id)['version'] == $before[1] + 1, [$workflows($id), $row($id)['version']]);
$save($rita, $id, []);
tCheck('Unverändert: Version bleibt', $row($id)['version'] == $before[1] + 1);

/* 13. Meldungen */

$log = tLog('/TESTFEHLER|Base table or view not found/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
