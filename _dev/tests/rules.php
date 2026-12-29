<?php

/* Regeln: speichern, verschieben, Papierkorb samt Zuweisungen, Rechte je Ordner und Aktion, Code, Datenbankfehler */

// Die Ordner selbst prüft rulefolders.php, die Suche search.php, das Aussehen der Seiten rulepages.php.
include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include $site .'admin/function/function.cbFormHash.php';

/* Beispieldaten und Hilfen */

$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);

$addFolder = fn(string $name, array $data = []) => tInsert($pdo, 'rule_container', $data + ['clientId' => $clientId, 'name' => $name, 'itemsPerPage' => 25, 'sort' => 'name', 'order' => 'asc', 'visibility' => 'visible', 'trash' => 'enabled']);
$add = fn(string $name, int $folder, array $data = []) => tInsert($pdo, 'rule', $data + ['clientId' => $clientId, 'containerId' => $folder, 'name' => $name, 'function' => 'testRegel', 'status' => 'active']);
$assign = fn(int $rule) => tInsert($pdo, 'content_container_rules', ['clientId' => $clientId, 'containerId' => 1, 'ruleId' => $rule, 'order' => 1, 'status' => 'active', 'mode' => 'always', 'apply' => 'all']);

$row = fn(int $id) => $pdo->query("SELECT * FROM `cube_rule` WHERE `id` = $id")->fetch() ?: [];
$all = fn() => array_map(fn($table) => $pdo->query("SELECT * FROM `cube_$table` ORDER BY `id`")->fetchAll(), ['rule' => 'rule', 'assigned' => 'content_container_rules', 'content' => 'content']);
$assigned = fn(int $id) => (int)$one("SELECT COUNT(*) FROM `cube_content_container_rules` WHERE `ruleId` = $id");

$rows = fn() => (int)$one('SELECT COUNT(*) FROM `cube_content_container_rules`');

$ends = fn(array $response, string $path) => $response['code'] === 302 && str_ends_with($response['location'], "/admin/$path");
$newId = fn(array $response) => preg_match('~/rule/\?id=(\d+)$~', $response['location'], $m) ? (int)$m[1] : 0;

$main = $addFolder('Haupt');
$other = $addFolder('Anderer');
$direct = $addFolder('Ohne Papierkorb', ['trash' => 'disabled']);
$hidden = $addFolder('Ausgeblendet', ['visibility' => 'hidden']);
$foreign = $addFolder('Fremd', ['clientId' => $second]);

$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$ugcOf = [];

// Recht => Ordner, z.B. ['ruleView' => [1, 2]]
$person = function(string $name, array $rights) use ( $pdo, $clientId, $account, $browser, $url, $signIn, &$ugcOf ): callable {
    $role = tInsert($pdo, 'role', array_map(fn($ids) => json_encode(array_map('strval', $ids)), $rights) + ['clientId' => $clientId, 'name' => "Rolle $name"]);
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
$sign = function(callable $as, string $action, int $id) use ( &$ugcOf, $one ): array {
    $ugc = $ugcOf[spl_object_id($as)];
    $_SESSION['sessionId'] = $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = $ugc");
    $hash = cbFormHash('rule', $action, (string)$id, $ugc);
    return ['id' => (string)$id, 'hash' => $hash, 'submitForm' => '1'];
};

$mask = fn(string $html) => $form($html, 'rule');

// Maske öffnen, einzelne Angaben ändern und abschicken. $id = Regel, sonst neue Regel in $folder
$save = function(callable $browse, ?int $id, array $values, array $extra = [], int $folder = 0) use ( $mask, $sign, $main ): array {
    $path = $id ? "rule/?action=edit&id=$id" : 'rule/?action=new&container='. ( $folder ?: $main );
    $post = $mask($browse($path)['html']);
    if( !$post ) {
        $post = $sign($browse, $id ? 'edit' : 'new', $id ?: ( $folder ?: $main )) + ['rule' => ['name' => 'Ohne Maske', 'function' => 'testRegel']];
    }
    $post['rule'] = array_replace($post['rule'], $values);
    return $browse($path, array_replace($post, $extra));
};

// Aktion für eine Regel abschicken, bei "clear" ist es der Ordner
$press = fn(callable $as, int $id, string $action, array $change = []) => $as(match( $action ) {
    'recover' => "rule/?id=$id",
    'clear'   => "rule/?action=clear&container=$id",
    default   => "rule/?action=$action&id=$id"
}, $change + ( $action === 'recover' ? ['recover' => '1'] : [] ) + $sign($as, $action, $id));

/* 1. Speichern: jede Angabe landet in ihrer Spalte */

$response = $save($request, null, ['name' => '  Alles "<b>"  ', 'function' => 'meineRegel_1', 'comment' => " Zeile 1\nZeile 2 ", 'status' => 'active', 'available' => ['3', '1', '999999']]);
$id = $newId($response);
$is = $row($id);
tCheck('Neue Regel: alle Angaben gespeichert', $id > 0 && [$is['name'], $is['function'], preg_replace('/\R/', "\n", $is['comment']), $is['status'], $is['containerId'], $is['clientId'], $is['createdBy'], $is['changed'], $is['deleted']] == ['Alles "<b>"', 'meineRegel_1', "Zeile 1\nZeile 2", 'active', $main, $clientId, $ugcId, null, null], $is ?: $brief($response));

$available = json_decode($is['available'], true);
sort($available);
tCheck('Verfügbar nur in vorhandenen Containern', $available == [1, 3], $is['available']);
tCheck('Die Zuweisung im Container findet die Regel', (bool)$one("SELECT JSON_CONTAINS(`available`, '1') FROM `cube_rule` WHERE `id` = $id") === true);

$response = $save($request, $id, ['name' => 'Anders', 'function' => 'andere', 'comment' => '  ', 'status' => 'inactive', 'available' => null]);
$is = $row($id);
tCheck('Bearbeiten: alle Angaben geändert', $newId($response) === $id && [$is['name'], $is['function'], $is['comment'], $is['status'], $is['containerId'], $is['changedBy'], $is['available']] == ['Anders', 'andere', null, 'inactive', $main, $ugcId, null], $is);

$post = $mask($request("rule/?action=edit&id=$id")['html']);
unset($post['rule']['available'], $post['rule']['status']);
$request("rule/?action=edit&id=$id", $post);
tCheck('Ohne Status abgeschickt: inaktiv', $row($id)['status'] === 'inactive');

$save($request, $id, ['container' => (string)$other]);
tCheck('In einen anderen Ordner verschieben', $row($id)['containerId'] == $other);
foreach( ['fremder Mandant' => $foreign, 'gibt es nicht' => 999999] as $label => $target ) {
    $save($request, $id, ['container' => (string)$target]);
    tCheck("Verschieben: $label, die Regel bleibt im Ordner", $row($id)['containerId'] == $other, $row($id)['containerId']);
}
$save($request, $id, ['container' => (string)$main]);

/* 2. Eingabefehler */

$add('Vergeben', $other);
$add('Nur im anderen Mandanten', $foreign, ['clientId' => $second]);
$add('Nur im Papierkorb', $main, ['deleted' => 1]);

foreach( [
    'Name leer'              => [['name' => ' '], 'Der Name darf nicht leer sein.'],
    'Name zu lang'           => [['name' => str_repeat('x', 201)], 'Name darf max. 200 Zeichen haben.'],
    'Name vergeben'          => [['name' => 'VERGEBEN'], 'Es gibt bereits eine Regel mit diesem Name.'],
    'Funktion leer'          => [['name' => 'Neu', 'function' => ''], 'Der Funktionsname darf nicht leer sein.'],
    'Funktion zu lang'       => [['name' => 'Neu', 'function' => str_repeat('x', 201)], 'max. 200 Zeichen haben.'],
    'Funktion mit Pfad'      => [['name' => 'Neu', 'function' => '../regel'], 'Der Funktionsname enthält ungültige Zeichen.'],
    'Funktion mit cb'        => [['name' => 'Neu', 'function' => 'CbRegel'], 'Der Funktionsname darf nicht mit "cb" beginnen.'],
    'Kommentar zu lang'      => [['name' => 'Neu', 'comment' => str_repeat('x', 1001)], 'max. 1000 Zeichen haben.'],
] as $label => [$wrong, $message] )
{
    $before = $all();
    $responses = [$save($request, null, $wrong + ['function' => 'testRegel', 'comment' => 'Bleibt']), $save($request, $id, $wrong)];
    $kept = $mask($responses[0]['html'])['rule'] ?? [];
    tCheck("$label: Meldung bei neu und bearbeiten, nichts gespeichert", $shows($responses[0], $message) && $shows($responses[1], $message) && $all() === $before, $brief($responses[0]) .' | '. $brief($responses[1]));
    tCheck("$label: Eingaben bleiben", ( $kept['name'] ?? null ) === trim($wrong['name']) && ( $kept['function'] ?? null ) === ( $wrong['function'] ?? 'testRegel' ) && ( $kept['comment'] ?? null ) === ( $wrong['comment'] ?? 'Bleibt' ), $kept);
}

foreach( ['Nur im anderen Mandanten', 'Nur im Papierkorb'] as $name ) {
    tCheck("Name ist frei: $name", $newId($save($request, $id, ['name' => $name])) === $id && $row($id)['name'] === $name);
}
$save($request, $id, ['name' => 'Anders']);

$before = $all();
$responses = [$save($request, $id, ['name' => 'Fremd'], ['hash' => 'x']), $save($request, $id, ['name' => 'Fremd'], ['id' => '999999'])];
$responses[] = $save($request, null, ['name' => 'Fremd', 'function' => 'fremd'], ['hash' => 'x']);
tCheck('Falscher Hash (auch neu) oder andere ID im Formular', array_column($responses, 'code') === [302, 302, 302] && $all() === $before);

/* 3. Löschen und wiederherstellen */

$first = $add('Eins', $main);
$assign($first);
$assign($id);
$response = $press($request, $first, 'delete');
tCheck('In den Papierkorb, die Zuweisungen entfallen', $row($first)['deleted'] == 1 && $assigned($first) === 0 && $assigned($id) === 1 && $ends($response, "rule/?container=$main"), $brief($response));

$response = $press($request, $first, 'recover');
tCheck('Wiederherstellen', $row($first)['deleted'] === null && $row($first)['changedBy'] == $ugcId && $ends($response, "rule/?container=$main"), $brief($response));

$press($request, $first, 'delete');
$same = $add('EINS', $other);
$press($request, $first, 'recover');
tCheck('Wiederherstellen: Name inzwischen vergeben', $row($first)['deleted'] == 1);
$pdo->exec("DELETE FROM `cube_rule` WHERE `id` = $same");

$response = $press($request, $first, 'deleteFinal');
tCheck('Endgültig löschen', !$row($first) && $ends($response, "rule/?action=trash&container=$main"), $brief($response));

$straight = $add('Direkt', $direct);
$assign($straight);
$response = $press($request, $straight, 'deleteFinal');
tCheck('Ordner ohne Papierkorb: sofort weg, samt Zuweisung', !$row($straight) && $assigned($straight) === 0 && $ends($response, "rule/?container=$direct"), $brief($response));

$trash = [$add('Papierkorb 1', $main, ['deleted' => 1]), $add('Papierkorb 2', $main, ['deleted' => 1])];
$kept = $rows();
$assign($trash[0]);
$stays = $add('Papierkorb woanders', $other, ['deleted' => 1]);
$before = $all();
$press($request, $main, 'clear', ['hash' => 'x']);
tCheck('Papierkorb leeren: falscher Hash', $all() === $before);
$response = $press($request, $main, 'clear');
tCheck('Papierkorb leeren: Zuweisungen entfallen', $assigned($trash[0]) === 0 && $rows() === $kept, $rows());
tCheck('Papierkorb leeren: nur dieser Ordner, nur Gelöschtes', !$row($trash[0]) && !$row($trash[1]) && $row($stays) && $row($id) && $ends($response, "rule/?container=$main"), $brief($response));

/* 4. Rechte je Ordner und Aktion */

$view = ['ruleView' => [$main, $other, $hidden]];
$people = [
    'liest'   => [$person('liest', $view), []],
    'neu'     => [$person('neu', $view + ['ruleNew' => [$main]]), ['new', 'recover']],
    'edit'    => [$person('edit', $view + ['ruleEdit' => [$main]]), ['edit']],
    'loesch'  => [$person('loesch', $view + ['ruleDelete' => [$main]]), ['clear', 'delete', 'deleteFinal']],
    'eigene'  => [$person('eigene', $view + ['ruleDeleteOwn' => [$main]]), ['delete eigene']],
    'blind'   => [$person('blind', ['ruleView' => [$other], 'ruleNew' => [$main], 'ruleEdit' => [$main], 'ruleDelete' => [$main]]), []],
];

foreach( $people as $name => [$browse, $allowed] )
{
    foreach( ['Haupt' => [$main, $allowed], 'Anderer' => [$other, []]] as $label => [$folder, $wanted] )
    {
        $live = $add("Ziel $name $label", $folder);
        $own = $add("Eigene $name $label", $folder, ['createdBy' => $ugcOf[spl_object_id($browse)]]);
        $dead = $add("Papierkorb $name $label", $folder, ['deleted' => 1]);
        $tries = [
            'new'           => fn() => $newId($save($browse, null, ['name' => "Neu von $name $label", 'function' => 'neu'], [], $folder)) > 0,
            'edit'          => fn() => [$save($browse, $live, ['name' => "Ziel $name $label", 'comment' => 'x']), $row($live)['comment'] === 'x'][1],
            'delete'        => fn() => [$press($browse, $live, 'delete'), $row($live)['deleted'] == 1][1],
            'delete eigene' => fn() => [$press($browse, $own, 'delete'), $row($own)['deleted'] == 1][1],
            'recover'       => fn() => [$press($browse, $dead, 'recover'), $row($dead)['deleted'] === null][1],
            'deleteFinal'   => fn() => [$pdo->exec("UPDATE `cube_rule` SET `deleted` = 1 WHERE `id` = $dead"), $press($browse, $dead, 'deleteFinal'), !$row($dead)][2],
            'clear'         => fn() => [$more = $add("Leeren $name $label", $folder, ['deleted' => 1]), $press($browse, $folder, 'clear'), !$row($more)][2],
        ];
        $done = array_keys(array_filter($tries, fn($try) => $try()));

        // Wer alle löschen darf, darf auch die eigenen
        $done = in_array('delete', $done) ? array_values(array_diff($done, ['delete eigene'])) : $done;
        sort($done);
        tCheck("Benutzer $name im Ordner $label: ". ( implode(', ', $wanted) ?: 'gar nichts' ), $done === $wanted, $done);
        $pdo->exec('DELETE FROM `cube_rule` WHERE `deleted` = 1');
    }
}

$secret = $add('Versteckt', $hidden);
$alien = $add('Fremde Regel', $foreign, ['clientId' => $second]);
foreach( ['ausgeblendeter Ordner' => $hidden, 'anderer Mandant' => $foreign, 'gibt es nicht' => 999999] as $label => $folder ) {
    tCheck("Ordner nicht erreichbar: $label", $request("rule/?container=$folder")['code'] === 302);
}
tCheck('Regel in einem ausgeblendeten Ordner nicht erreichbar', $request("rule/?id=$secret")['code'] === 302);

[$both] = [$person('beides', $view + ['ruleNew' => [$other], 'ruleEdit' => [$main]])];
$move = $add('Zieht um', $main);
$save($both, $move, ['container' => (string)$other]);
tCheck('Verschieben: mit dem Recht "neu" im Ziel', $row($move)['containerId'] == $other);
$pdo->exec("UPDATE `cube_rule` SET `containerId` = $main WHERE `id` = $move");
$save($people['edit'][0], $move, ['container' => (string)$other]);
tCheck('Verschieben: ohne das Recht bleibt sie', $row($move)['containerId'] == $main);

$searcher = $person('sucht', $view + ['ruleSearchLocal' => [$main]]);
tCheck('Suche nur mit Recht für den Ordner', $searcher("rule/?action=search&container=$main")['code'] === 200 && $searcher("rule/?action=search&container=$other")['code'] === 302 && $both("rule/?action=search&container=$main")['code'] === 302);

$super = $browser($url);
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$signIn($super, 'super@example.test');
tCheck('Superadmins haben keinen Zugriff', $ends($super('rule/'), 'dashboard/') && $ends($super("rule/?container=$main"), 'dashboard/'));

/* 5. Code der Regel */

mkdir("{$site}rules/$clientId");
$code = function(string $content, string $function = 'zeigen') use ( $site, $clientId, $pdo, $id, $request ): string {
    file_put_contents("{$site}rules/$clientId/zeigen.cube", $content);
    $pdo->prepare('UPDATE `cube_rule` SET `function` = ? WHERE `id` = ?')->execute([$function, $id]);
    return html_entity_decode(strip_tags($request("rule/?id=$id")['html']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
};
$none = 'Die Regel enthält keinen gültigen Code';
tCheck('Code wird angezeigt, HTML maskiert', str_contains($is = $code("<?php\nfunction zeigen() {\n    return 'KENNWORT <b>';\n}\n"), 'KENNWORT <b>') && !str_contains($is, $none));
tCheck('Code: Syntaxfehler', str_contains($is = $code('<?php function zeigen( {'), $none) && !str_contains($is, 'function zeigen('));
tCheck('Code: Funktion fehlt', str_contains($code('<?php function andere() { return zeigen(); }'), $none));
tCheck('Code: leere Datei', str_contains($code(''), $none));
tCheck('Code: Datei fehlt', str_contains($code('<?php function zeigen() {}', 'fehlt'), $none));

/* 6. Datenbankfehler: nichts oder nur alles zusammen */

$fail = function(string $event, string $table, callable $do) use ( $pdo ): array {
    $pdo->exec("CREATE TRIGGER `testfehler` BEFORE $event ON `cube_$table` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'");
    $response = $do();
    $pdo->exec('DROP TRIGGER `testfehler`');
    return $response;
};

$message = 'Ein technischer Fehler ist aufgetreten.';
$broken = $add('Bleibt', $main);
$assign($broken);
$before = $all();
$fail('DELETE', 'content_container_rules', fn() => $press($request, $broken, 'delete'));
tCheck('Löschen: alles oder nichts', $all() === $before);
tCheck('Löschen: Meldung auf der Seite der Regel', $shows($request("rule/?id=$broken"), $message));

$response = $press($request, $broken, 'deleteFinal');
tCheck('Aktive Regel nicht am Papierkorb vorbei löschen', $all() === $before && $ends($response, 'rule/'), $brief($response));

$pdo->exec("UPDATE `cube_rule` SET `deleted` = 1 WHERE `id` = $broken");
$before = $all();
$fail('DELETE', 'rule', fn() => $press($request, $broken, 'deleteFinal'));
tCheck('Endgültig löschen: alles oder nichts', $all() === $before);
$request("rule/?id=$broken");
$response = $fail('DELETE', 'rule', fn() => $press($request, $main, 'clear'));
tCheck('Papierkorb leeren: alles oder nichts, mit Meldung', $all() === $before && $ends($response, "rule/?action=trash&container=$main") && $shows($request("rule/?action=trash&container=$main"), $message));

$responses = [$fail('INSERT', 'rule', fn() => $save($request, null, ['name' => 'Fehler', 'function' => 'fehler'])), $fail('UPDATE', 'rule', fn() => $save($request, $id, ['name' => 'Fehler']))];
$responses[] = $fail('UPDATE', 'rule', fn() => $press($request, $broken, 'recover'));
tCheck('Speichern und Wiederherstellen: Meldung, nichts geändert', $all() === $before && !array_filter($responses, fn($response) => !$shows($response, $message)), array_map($brief, $responses));

$log = tLog('/TESTFEHLER/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));

tDone();
