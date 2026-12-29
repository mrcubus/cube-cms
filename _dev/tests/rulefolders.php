<?php

/* Regel-Ordner: speichern, Eltern und Tiefe, Papierkorb samt Regeln und Zuweisungen, Rechte je Aktion, Suche, Datenbankfehler */

// Die Regeln in den Ordnern prüft rules.php, das Aussehen der Seiten rulefolderpages.php.
include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include $site .'admin/function/function.cbFormHash.php';

/* Beispieldaten und Hilfen */

$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);

$add = fn(string $name, array $data = []) => tInsert($pdo, 'rule_container', $data + ['clientId' => $clientId, 'name' => $name, 'itemsPerPage' => 25, 'sort' => 'name', 'order' => 'asc', 'visibility' => 'visible']);
$addRule = fn(string $name, int $folder, array $data = []) => tInsert($pdo, 'rule', $data + ['clientId' => $clientId, 'containerId' => $folder, 'name' => $name, 'function' => 'testRegel', 'status' => 'active']);
$assign = fn(int $rule, int $container = 1, array $data = []) => tInsert($pdo, 'content_container_rules', $data + ['clientId' => $clientId, 'containerId' => $container, 'ruleId' => $rule, 'order' => 1, 'status' => 'active', 'mode' => 'always', 'apply' => 'all']);

$row = fn(int $id) => $pdo->query("SELECT * FROM `cube_rule_container` WHERE `id` = $id")->fetch() ?: [];
$all = fn() => array_map(fn($table) => $pdo->query("SELECT * FROM `cube_$table` ORDER BY `id`")->fetchAll(), ['folder' => 'rule_container', 'rule' => 'rule', 'assigned' => 'content_container_rules']);
$exists = fn(string $table, int $id) => (bool)$one("SELECT COUNT(*) FROM `cube_$table` WHERE `id` = $id");

$ends = fn(array $response, string $path) => $response['code'] === 302 && str_ends_with($response['location'], "/admin/$path");
$newId = fn(array $response) => preg_match('~/settingsRule/\?id=(\d+)$~', $response['location'], $m) ? (int)$m[1] : 0;

$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$ugcOf = [];

$person = function(string $name, array $rights) use ( $pdo, $clientId, $account, $browser, $url, $signIn, &$ugcOf ): callable {
    $role = tInsert($pdo, 'role', $rights + ['clientId' => $clientId, 'name' => "Rolle $name"]);
    $group = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => "Gruppe $name", 'roleId' => $role]);
    $user = tInsert($pdo, 'user', $account + ['email' => "$name@example.test", 'firstname' => $name]);
    $ugc = tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
    $request = $browser($url);
    $ugcOf[spl_object_id($request)] = $ugc;
    tCheck("Anmeldung $name", $signIn($request, "$name@example.test")['code'] === 302);
    return $request;
};

// Gültigen Formular-Hash selbst berechnen. Damit lässt sich auch abschicken, wofür es keinen Knopf und keine Maske gibt.
$ugcOf[spl_object_id($request)] = (int)$ugcId;
$sign = function(callable $as, string $action, ?int $id) use ( &$ugcOf, $one ): array {
    $ugc = $ugcOf[spl_object_id($as)];
    $_SESSION['sessionId'] = $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = $ugc");
    $id = $id === null ? null : (string)$id;
    return ( $id === null ? [] : ['id' => $id] ) + ['hash' => cbFormHash('settingsRule', $action, $id, $ugc), 'submitForm' => '1'];
};

// Maske öffnen, einzelne Angaben ändern und abschicken
$save = function(callable $browse, ?int $id, array $values, array $extra = []) use ( $form, $sign ): array {
    $path = $id ? "settingsRule/?action=edit&id=$id" : 'settingsRule/?action=new';
    $response = $browse($path);
    $post = $form($response['html'], 'submitForm');
    if( !isset($post['ruleContainer']) ) {
        $post = $sign($browse, $id ? 'edit' : 'new', $id) + ['ruleContainer' => ['name' => 'Ohne Maske']];
    }
    $post['ruleContainer'] = array_replace($post['ruleContainer'], $values);
    return $browse($path, array_replace($post, $extra));
};

// Aktion abschicken, für "clear" ohne ID
$press = fn(callable $as, ?int $id, string $action) => $as($action === 'recover' ? "settingsRule/?id=$id" : "settingsRule/?action=$action", ( $action === 'recover' ? ['recover' => '1'] : [] ) + $sign($as, $action, $id));

// Meldung auf der Seite oder auf der, zu der sie weiterleitet
$tells = fn(array $response, string $text) => $shows($response['code'] === 302 ? $request(substr($response['location'], strlen("{$url}admin/"))) : $response, $text);

/* 1. Speichern: jede Angabe landet in ihrer Spalte */

$parent = $add('Eltern');
$values = ['name' => 'Alles "<b>"', 'comment' => "Zeile 1\nZeile 2", 'itemsPerPage' => '50', 'sort' => 'createdBy', 'order' => 'desc', 'visibility' => 'visible', 'parent' => (string)$parent, 'trash' => 'enabled', 'recoverable' => '15'];
$expected = ['parentId' => $parent, 'depth' => 2, 'clientId' => $clientId, 'name' => 'Alles "<b>"', 'itemsPerPage' => 50, 'sort' => 'createdBy', 'order' => 'desc', 'visibility' => 'visible',
    'trash' => 'enabled', 'recoverable' => 15, 'version' => 1, 'createdBy' => $ugcId, 'changed' => null, 'deleted' => null];

$response = $save($request, null, $values);
$id = $newId($response);
$differences = array_filter($expected, fn($value, $key) => ( $row($id)[$key] ?? null ) != $value, ARRAY_FILTER_USE_BOTH);
tCheck('Neuer Ordner: alle Angaben gespeichert', $id > 0 && !$differences && preg_replace('/\R/', "\n", $row($id)['comment']) === $values['comment'], $differences ?: $brief($response));

$before = $row($id);
$response = $save($request, $id, []);
$changes = array_flip(['changed', 'changedBy']);
tCheck('Unverändert gespeichert: Version bleibt', $newId($response) === $id && array_diff_key($row($id), $changes) == array_diff_key($before, $changes) && $row($id)['changedBy'] == $ugcId, $brief($response));

foreach( ['name' => 'Anders', 'comment' => 'Neu', 'itemsPerPage' => '10', 'sort' => 'id', 'order' => 'asc', 'visibility' => 'hidden', 'recoverable' => '1'] as $field => $value ) {
    $version = $row($id)['version'];
    $save($request, $id, [$field => $value]);
    tCheck("Nur $field geändert: gespeichert, Version steigt", $row($id)['version'] == $version + 1 && $row($id)[$field] == $value, $row($id)[$field]);
}

$save($request, $id, ['trash' => 'disabled']);
tCheck('Ohne Papierkorb: Tage leer', [$row($id)['trash'], $row($id)['recoverable']] === ['disabled', null]);

/* 2. Eingabefehler */

$errors = ['name' => 'Der Name darf nicht leer sein.', 'taken' => 'Es gibt bereits einen Regel-Ordner mit diesem Name.'];
$add('Nur im anderen Mandanten', ['clientId' => $second]);
$add('Nur im Papierkorb', ['deleted' => 1]);

foreach( [
    'Name leer'            => [['name' => ''], $errors['name']],
    'Name nur Leerzeichen' => [['name' => '   '], $errors['name']],
    'Name zu lang'         => [['name' => str_repeat('x', 201)], 'Name darf max. 200 Zeichen haben.'],
    'Name vergeben'        => [['name' => 'ELTERN'], $errors['taken']],
    'Kommentar zu lang'    => [['name' => 'Neu', 'comment' => str_repeat('x', 1001)], 'max. 1000 Zeichen haben.'],
] as $label => [$wrong, $message] )
{
    $before = $all();
    $responses = [$save($request, null, $wrong), $save($request, $id, $wrong)];
    $kept = $form($responses[0]['html'], 'submitForm')['ruleContainer']['name'] ?? null;
    tCheck("$label: Meldung bei neu und bearbeiten, nichts gespeichert", $shows($responses[0], $message) && $shows($responses[1], $message) && $all() === $before && $kept === $wrong['name'], $brief($responses[0]) .' | '. $brief($responses[1]));
}

foreach( ['Nur im anderen Mandanten', 'Nur im Papierkorb'] as $name ) {
    tCheck("Name ist frei: $name", $newId($save($request, $id, ['name' => $name])) === $id && $row($id)['name'] === $name);
}

$save($request, $id, ['itemsPerPage' => '7', 'sort' => 'password', 'order' => 'x', 'visibility' => 'x', 'parent' => '999999', 'trash' => 'enabled', 'recoverable' => '3']);
$is = $row($id);
tCheck('Unerlaubte Werte: Standard gilt', [$is['itemsPerPage'], $is['sort'], $is['order'], $is['visibility'], $is['parentId'], $is['trash'], $is['recoverable']] == [25, 'id', 'asc', 'visible', null, 'enabled', null], $is);

$before = $all();
$responses = [$save($request, $id, ['name' => 'Fremd'], ['hash' => 'x']), $save($request, $id, ['name' => 'Fremd'], ['id' => (string)$parent]), $save($request, null, ['name' => 'Fremd'], ['hash' => 'x'])];
tCheck('Falscher Hash oder andere ID im Formular', array_column($responses, 'code') === [302, 302, 302] && $all() === $before);

/* 3. Baum: Eltern und Tiefe */

$a = $newId($save($request, null, ['name' => 'A']));
$b = $newId($save($request, null, ['name' => 'B', 'parent' => (string)$a]));
$c = $newId($save($request, null, ['name' => 'C', 'parent' => (string)$b]));
$depth = fn() => [$row($a)['depth'], $row($b)['depth'], $row($c)['depth']];
tCheck('Tiefe neuer Ordner', $depth() == [1, 2, 3], $depth());

$save($request, $a, ['parent' => (string)$parent]);
tCheck('Ordner verschieben: Tiefe der Unterordner folgt', $depth() == [2, 3, 4], $depth());

$save($request, $b, ['parent' => '0']);
tCheck('Zurück auf die oberste Ebene', $depth() == [2, 1, 2] && $row($b)['parentId'] === null, $depth());

$save($request, $b, ['parent' => (string)$c]);
$save($request, $c, ['parent' => (string)$c]);
tCheck('Nicht unter sich selbst oder einen Unterordner', $row($b)['parentId'] === null && $row($c)['parentId'] === null, [$row($b)['parentId'], $row($c)['parentId']]);
$save($request, $c, ['parent' => (string)$b]);

/* 4. Papierkorb: Unterordner, Regeln, Zuweisungen */

$before = $all();
$response = $press($request, $b, 'delete');
tCheck('Ordner mit Unterordnern nicht löschbar', $all() === $before && $tells($response, 'wenn alle Unterordner gelöscht sind.'), $brief($response));

$rule = $addRule('In C', $c);
$assigned = $assign($rule);
$before = $all();
$response = $press($request, $c, 'delete');
tCheck('Ordner mit zugewiesener Regel nicht löschbar, die Beitragsart wird genannt', $all() === $before && $tells($response, 'Entferne zuerst die Zuweisungen in: Artikel'), $brief($response));

$pdo->exec("UPDATE `cube_content_container_rules` SET `status` = 'inactive' WHERE `id` = $assigned");
$pdo->exec('UPDATE `cube_content_container` SET `deleted` = 1 WHERE `id` = 1');
$press($request, $c, 'delete');
tCheck('Auch nicht bei inaktiver Zuweisung und Beitragsart im Papierkorb', $row($c)['deleted'] === null && $shows($request("settingsRule/?id=$c"), 'Artikel (Papierkorb)'));
$pdo->exec('UPDATE `cube_content_container` SET `deleted` = NULL WHERE `id` = 1');

$pdo->exec("DELETE FROM `cube_content_container_rules` WHERE `id` = $assigned");
$response = $press($request, $c, 'delete');
tCheck('In den Papierkorb, die Regel bleibt', $row($c)['deleted'] == 1 && $row($c)['changedBy'] == $ugcId && $exists('rule', $rule) && $ends($response, 'settingsRule/'), $brief($response));

$version = $row($c)['version'];
$press($request, $c, 'recover');
tCheck('Wiederherstellen: Version steigt', $row($c)['deleted'] === null && $row($c)['parentId'] == $b && $row($c)['version'] == $version + 1);

$press($request, $c, 'delete');
$same = $add('C');
$response = $press($request, $c, 'recover');
tCheck('Wiederherstellen: Name inzwischen vergeben', $shows($response, $errors['taken']) && $row($c)['deleted'] == 1, $brief($response));
$pdo->exec("DELETE FROM `cube_rule_container` WHERE `id` = $same");

$press($request, $b, 'delete');
$response = $press($request, $c, 'recover');
tCheck('Wiederherstellen: Eltern-Ordner im Papierkorb', $shows($response, 'Stelle zuerst den Eltern-Ordner wieder her.') && $row($c)['deleted'] == 1, $brief($response));

$before = $all();
$response = $press($request, $b, 'deleteFinal');
tCheck('Endgültig löschen: nicht mit Unterordner im Papierkorb', $all() === $before && $tells($response, 'Das gilt auch für Unterordner im Papierkorb.'), $brief($response));
$press($request, $a, 'deleteFinal');
tCheck('Endgültig löschen: nur aus dem Papierkorb', $all() === $before);

$assigned = $assign($rule);
$trashed = $addRule('Gelöscht in C', $c, ['deleted' => 1]);
$other = $addRule('In A', $a);
$otherAssigned = $assign($other);
$response = $press($request, $c, 'deleteFinal');
tCheck('Endgültig löschen: Ordner, Regeln und Zuweisungen', !$row($c) && !$exists('rule', $rule) && !$exists('rule', $trashed) && !$exists('content_container_rules', $assigned) && $ends($response, 'settingsRule/?action=trash'), $brief($response));
tCheck('Andere Ordner bleiben', $exists('rule', $other) && $exists('content_container_rules', $otherAssigned));

// Papierkorb leeren: B hat einen Unterordner, der nicht im Papierkorb liegt, und bleibt deshalb, samt dem Ordner darüber
$grand = $add('Ganz oben', ['deleted' => 1]);
$pdo->exec("UPDATE `cube_rule_container` SET `parentId` = $grand WHERE `id` = $b");
$live = $add('Lebt noch', ['parentId' => $b]);
$pair = [$add('Papierkorb oben', ['deleted' => 1])];
$pair[] = $add('Papierkorb unten', ['deleted' => 1, 'parentId' => $pair[0]]);
$foreign = $add('Papierkorb fremd', ['clientId' => $second, 'deleted' => 1]);
$rule = $addRule('Im Papierkorb', $pair[1]);
$assigned = $assign($rule);
$response = $press($request, null, 'clear');
tCheck('Papierkorb leeren: Ordner samt Regeln und Zuweisungen', !$row($pair[0]) && !$row($pair[1]) && !$exists('rule', $rule) && !$exists('content_container_rules', $assigned) && $ends($response, 'settingsRule/'), $brief($response));
tCheck('Papierkorb leeren: Ordner über einem aktiven und andere Mandanten bleiben', $row($grand) && $row($b) && $row($live)['parentId'] == $b && $row($foreign) && $exists('rule', $other));

/* 5. Rechte je Aktion */

$people = [
    'neu'    => $person('neu', ['adminRuleNew' => 1]),
    'edit'   => $person('edit', ['adminRuleEdit' => 1]),
    'loesch' => $person('loesch', ['adminRuleDelete' => 1]),
    'nichts' => $person('nichts', ['adminGroupEdit' => 1, 'ruleView' => json_encode([(string)$a]), 'ruleEdit' => json_encode([(string)$a])]),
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
        'deleteFinal' => fn() => [$pdo->exec("UPDATE `cube_rule_container` SET `deleted` = 1 WHERE `id` = $dead"), $press($browse, $dead, 'deleteFinal'), !$row($dead)][2],
        'clear'       => fn() => [$more = $add("Leeren $name", ['deleted' => 1]), $press($browse, null, 'clear'), !$row($more)][2],
    ];
    $done = array_keys(array_filter($tries, fn($try) => $try()));
    sort($done);
    sort($allowed);
    tCheck("Benutzer $name: ". ( implode(', ', $allowed) ?: 'gar nichts' ), $done === $allowed, $done);
    $pdo->exec('DELETE FROM `cube_rule_container` WHERE `deleted` = 1');
}

$foreign = $add('Fremd', ['clientId' => $second]);
$before = $all();
$press($request, $foreign, 'delete');
$save($request, $foreign, ['name' => 'Meiner']);
tCheck('Auch ein Admin ändert keinen anderen Mandanten', $all() === $before && $ends($request("settingsRule/?id=$foreign"), 'dashboard/'));

$super = $browser($url);
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$signIn($super, 'super@example.test');
tCheck('Superadmins haben keinen Zugriff', $ends($super('settingsRule/'), 'dashboard/'));

/* 6. Datenbankfehler: Meldung, nichts gespeichert, Eingaben bleiben */

$fail = function(string $event, string $table, callable $do, string $when = 'TRUE') use ( $pdo ): array {
    $pdo->exec("CREATE TRIGGER `testfehler` BEFORE $event ON `cube_$table` FOR EACH ROW BEGIN IF $when THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'; END IF; END");
    $response = $do();
    $pdo->exec('DROP TRIGGER `testfehler`');
    return $response;
};

foreach( ['INSERT' => null, 'UPDATE' => $parent] as $event => $target )
{
    $before = $all();
    $path = $target ? "settingsRule/?action=edit&id=$target" : 'settingsRule/?action=new';
    $post = $form($request($path)['html'], 'submitForm');
    $post['ruleContainer']['name'] = 'Bleibt stehen';
    $response = $fail($event, 'rule_container', fn() => $request($path, $post));
    tCheck("$event scheitert", $shows($response, 'konnte wegen eines technischen Fehlers nicht gespeichert werden.') && ( $form($response['html'], 'submitForm')['ruleContainer']['name'] ?? '' ) === 'Bleibt stehen' && $all() === $before, $brief($response));
}

// Scheitert erst das Anpassen der Unterordner, bleibt auch der Ordner selbst, wo er war
$top = $add('Umzug', ['depth' => 1]);
$below = $add('Umzug unten', ['parentId' => $top, 'depth' => 2]);
$before = $all();
$response = $fail('UPDATE', 'rule_container', fn() => $save($request, $top, ['parent' => (string)$parent]), "OLD.`id` = $below");
tCheck('Umzug: alles oder nichts', $shows($response, 'technischen Fehlers') && $all() === $before, $brief($response));

$rule = $addRule('Bleibt', $below);
$assign($rule);
$pdo->exec("UPDATE `cube_rule` SET `deleted` = 1 WHERE `id` = $rule");
$before = $all();
$response = $fail('UPDATE', 'rule_container', fn() => $press($request, $below, 'delete'));
tCheck('Löschen scheitert: Meldung', $all() === $before && $tells($response, 'nicht gelöscht werden.'), $brief($response));

$pdo->exec("UPDATE `cube_rule_container` SET `deleted` = 1 WHERE `id` = $below");
$before = $all();
$response = $fail('DELETE', 'rule_container', fn() => $press($request, $below, 'deleteFinal'));
tCheck('Endgültig löschen scheitert: Regeln und Zuweisungen bleiben', $all() === $before && $tells($response, 'nicht gelöscht werden.'), $brief($response));
$response = $fail('DELETE', 'rule_container', fn() => $press($request, null, 'clear'));
tCheck('Papierkorb leeren scheitert: alles bleibt', $all() === $before && $tells($response, 'nicht geleert werden.'), $brief($response));
$response = $fail('UPDATE', 'rule_container', fn() => $press($request, $below, 'recover'));
tCheck('Wiederherstellen scheitert: Meldung', $all() === $before && $tells($response, 'nicht wiederhergestellt werden.'), $brief($response));

/* 7. Suche und Übersicht */

$pdo->exec('DELETE FROM `cube_rule_container`');
$old = ['created' => '2026-03-04 05:06:07', 'createdBy' => $ugcId];
$red = $add('Rot 100%', $old + ['comment' => 'a_b', 'trash' => 'enabled', 'visibility' => 'hidden']);
$blue = $add('Rot blau', ['parentId' => $red, 'depth' => 2, 'created' => '2026-03-04 23:59:59', 'itemsPerPage' => 50]);
$green = $add('Grün', ['created' => '2026-03-05 00:00:00']);
$foreign = $add('Rot fremd', ['clientId' => $second]);

$rows = function(string $html): array {
    preg_match_all('~data-item-id="(\d+)"~', $html, $m);
    return array_map('intval', $m[1]);
};

$found = function(array $sets) use ( $request, $rows ): array {
    $search = [];
    foreach( $sets as $s => $lines ) {
        foreach( $lines as $l => [$field, $operator, $value, $condition] ) {
            $search["abcde$s"]["fghij$l"] = ['condition' => $condition ?? 'include', 'field' => $field, 'operator' => $operator, 'value' => $value];
        }
    }
    $response = $request('settingsRule/?action=search', ['submitForm' => 1, 'search' => $search]);
    return $response['code'] === 302 ? $rows($request('settingsRule/?action=searchResult&sort=id&order=asc')['html']) : ['nicht abgeschickt'];
};

foreach( [
    'Name enthält'            => [[[['name', 'like', 'ot', null]]], [$red, $blue]],
    'Prozentzeichen wörtlich' => [[[['name', 'like', '%', null]]], [$red]],
    'Unterstrich wörtlich'    => [[[['comment', 'like', 'a_', null]]], [$red]],
    'enthalten in'            => [[[['name', 'in', 'Grün, Rot blau', null]]], [$blue, $green]],
    'ID größer gleich'        => [[[['id', 'greaterEqual', (string)$blue, null]]], [$blue, $green]],
    'Sichtbarkeit'            => [[[['visibility', 'equal', 'hidden', null]]], [$red]],
    'Papierkorb'              => [[[['trash', 'equal', 'enabled', null]]], [$red]],
    'Einträge pro Seite'      => [[[['itemsPerPage', 'equal', '50', null]]], [$blue]],
    'Datum ist der ganze Tag' => [[[['created', 'equal', ['date' => '2026-03-04', 'time' => ''], null]]], [$red, $blue]],
    'erstellt von'            => [[[['createdBy', 'equal', (string)$ugcId, null]]], [$red]],
    'ausschließen'            => [[[['comment', 'like', 'a', 'exclude']]], [$blue, $green]],
    'zwei Blöcke: und'        => [[[['name', 'like', 'Rot', null]], [['name', 'like', 'blau', null]]], [$blue]],
    'zwei Zeilen: oder'       => [[[['name', 'like', 'Grün', null], ['name', 'like', 'blau', null]]], [$blue, $green]],
    'versuchtes SQL'          => [[[['name', 'equal', "' OR 1=1 -- ", null]]], []],
] as $label => [$sets, $wanted] ) {
    tCheck("Suche: $label", ( $is = $found($sets) ) === $wanted, [$is, $wanted]);
}

$request('settingsRule/?action=resetSearch');
$toggle = fn(int $id) => $request("ajax/ajax.php?action=toggleItem&area=settingsRule&set=open&id=$id")['html'];
tCheck('Übersicht zeigt nur die oberste Ebene des Mandanten', ( $is = $rows($request('settingsRule/')['html']) ) === [$green, $red], $is);
tCheck('Aufklappen liefert die Unterordner', $rows($toggle($red)) === [$blue] && $rows($request('settingsRule/')['html']) === [$green, $red, $blue]);
tCheck('Ordner eines anderen Mandanten lässt sich nicht aufklappen', !$rows($toggle($foreign)));

$pdo->exec("UPDATE `cube_rule_container` SET `deleted` = 1 WHERE `id` = $red");
tCheck('Liegt der Eltern-Ordner im Papierkorb, steht der Unterordner oben', ( $is = $rows($request('settingsRule/')['html']) ) === [$green, $blue], $is);

$log = tLog('/TESTFEHLER/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));

tDone();
