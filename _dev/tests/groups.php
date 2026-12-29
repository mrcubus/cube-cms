<?php

/* Gruppen: speichern, Eltern und Tiefe, Papierkorb samt Benutzern, Rechte je Aktion, Suche, Datenbankfehler */

// Welche Rolle ein Benutzer einer Gruppe geben darf, prüft roles.php, das Aussehen der Seiten grouppages.php.

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include $site .'admin/function/function.cbFormHash.php';
require T_ROOT .'admin/src/autoload.php';

/* Beispieldaten und Hilfen */

$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);
$add = fn(string $name, array $data = []) => tInsert($pdo, 'group', $data + ['clientId' => $clientId, 'name' => $name, 'itemsPerPage' => 25, 'sort' => 'name']);
$addRole = fn(string $name, array $data = []) => tInsert($pdo, 'role', $data + ['clientId' => $clientId, 'name' => $name]);
$row = fn(int $id) => $pdo->query("SELECT * FROM `cube_group` WHERE `id` = $id")->fetch() ?: [];
$all = fn() => array_map(fn($table) => $pdo->query("SELECT * FROM `cube_$table` ORDER BY `id`")->fetchAll(), ['group' => 'group', 'role' => 'role']);
$users = fn() => $pdo->query('SELECT `id` FROM `cube_user` ORDER BY `id`')->fetchAll(PDO::FETCH_COLUMN);
$ends = fn(array $response, string $path) => $response['code'] === 302 && str_ends_with($response['location'], "/admin/$path");
$newId = fn(array $response) => preg_match('~/group/\?id=(\d+)$~', $response['location'], $m) ? (int)$m[1] : 0;

$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$member = function(string $name, int $group, ?int $client = null) use ( $pdo, $account, $clientId ): array {
    $user = $pdo->query("SELECT `id` FROM `cube_user` WHERE `email` = '$name@example.test'")->fetchColumn() ?: tInsert($pdo, 'user', $account + ['email' => "$name@example.test", 'firstname' => $name]);
    return [(int)$user, tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $group, 'clientId' => $client ?? $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent'])];
};
$ugcOf = [];
$person = function(string $name, array $rights) use ( $browser, $url, $signIn, $add, $addRole, $member, &$ugcOf ): array {
    $group = $add("Gruppe $name", ['roleId' => $addRole("Rolle $name", $rights)]);
    [, $ugc] = $member($name, $group);
    $request = $browser($url);
    $ugcOf[spl_object_id($request)] = $ugc;
    tCheck("Anmeldung $name", $signIn($request, "$name@example.test")['code'] === 302);
    return [$request, $group];
};

// Gültigen Formular-Hash selbst berechnen. Damit lässt sich auch abschicken, wofür es keinen Knopf und keine Maske gibt.
$ugcOf[spl_object_id($request)] = (int)$ugcId;
$sign = function(callable $as, string $action, ?int $id) use ( &$ugcOf, $one ): array {
    $ugc = $ugcOf[spl_object_id($as)];
    $_SESSION['sessionId'] = $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = $ugc");
    $id = $id === null ? null : (string)$id;
    return ( $id === null ? [] : ['id' => $id] ) + ['hash' => cbFormHash('settingsGroup', $action, $id, $ugc), 'submitForm' => '1'];
};

// Maske öffnen, einzelne Angaben ändern und abschicken
$save = function(callable $browse, ?int $id, array $values, array $extra = []) use ( $form, $sign ): array {
    $path = $id ? "group/?action=edit&id=$id" : 'group/?action=new';
    $response = $browse($path);
    $post = $form($response['html'], 'submitForm');
    if( !$post ) {
        $post = $sign($browse, $id ? 'edit' : 'new', $id) + ['group' => ['name' => 'Ohne Maske']];
    }
    $post['group'] = array_replace($post['group'], $values);
    return $browse($path, array_replace($post, $extra));
};

// Aktion abschicken, für "clear" ohne ID
$press = fn(callable $as, ?int $id, string $action) => $as($action === 'recover' ? "group/?id=$id" : "group/?action=$action", $sign($as, $action, $id));

/* 1. Speichern: jede Angabe landet in ihrer Spalte */

$roleId = $addRole('Leser');
$parent = $add('Eltern');
$values = ['name' => 'Alles "<b>"', 'comment' => "Zeile 1\nZeile 2", 'itemsPerPage' => '50', 'sort' => 'createdBy', 'order' => 'desc', 'visibility' => 'visible', 'parent' => (string)$parent, 'status' => 'active',
    'valid' => 'limited', 'validFrom' => ['date' => '1.5.2026', 'time' => '8:30'], 'validTill' => ['date' => '2099-06-02', 'time' => ''], 'role' => (string)$roleId, 'trash' => 'enabled', 'recoverable' => '15'];
$expected = ['parentId' => $parent, 'depth' => 2, 'clientId' => $clientId, 'name' => 'Alles "<b>"', 'itemsPerPage' => 50, 'sort' => 'createdBy', 'order' => 'desc', 'visibility' => 'visible', 'status' => 'active',
    'valid' => 'limited', 'validFrom' => '2026-05-01 08:30:00', 'validTill' => '2099-06-02 00:00:00', 'roleId' => $roleId, 'trash' => 'enabled', 'recoverable' => 15, 'version' => 1, 'createdBy' => $ugcId, 'changed' => null, 'deleted' => null];
$response = $save($request, null, $values);
$id = $newId($response);
$differences = array_filter($expected, fn($value, $key) => ( $row($id)[$key] ?? null ) != $value, ARRAY_FILTER_USE_BOTH);
tCheck('Neue Gruppe: alle Angaben gespeichert', $id > 0 && !$differences && preg_replace('/\R/', "\n", $row($id)['comment']) === $values['comment'], $differences ?: $brief($response));

$before = $row($id);
$response = $save($request, $id, []);
$verwaltung = array_flip(['changed', 'changedBy']);
tCheck('Unverändert gespeichert: Version bleibt', $newId($response) === $id && array_diff_key($row($id), $verwaltung) == array_diff_key($before, $verwaltung) && $row($id)['changedBy'] == $ugcId, $brief($response));
foreach( ['name' => 'Anders', 'comment' => 'Neu', 'itemsPerPage' => '10', 'sort' => 'id', 'order' => 'asc', 'visibility' => 'hidden', 'status' => 'inactive', 'recoverable' => '1', 'role' => '0', 'validTill' => ['date' => '', 'time' => '']] as $field => $value ) {
    $version = $row($id)['version'];
    $save($request, $id, [$field => $value]);
    $is = $row($id)[$field === 'role' ? 'roleId' : $field];
    tCheck("Nur $field geändert: gespeichert, Version steigt", $row($id)['version'] == $version + 1 && $is == ( in_array($field, ['role', 'validTill']) ? null : $value ), $is);
}
$save($request, $id, ['trash' => 'disabled', 'valid' => 'permanent']);
tCheck('Unbegrenzt und ohne Papierkorb: Zeitraum und Tage leer', [$row($id)['trash'], $row($id)['recoverable'], $row($id)['valid'], $row($id)['validFrom']] === ['disabled', null, 'permanent', null]);

/* 2. Eingabefehler */

$errors = ['name' => 'Der Name darf nicht leer sein.', 'taken' => 'Es gibt bereits eine Gruppe mit diesem Name.', 'role' => 'Bitte wählen Sie eine gültige Rolle aus.'];
$add('Nur im anderen Mandanten', ['clientId' => $second]);
$add('Nur im Papierkorb', ['deleted' => 1]);
foreach( [
    'Name leer'              => [['name' => ''], $errors['name']],
    'Name nur Leerzeichen'   => [['name' => '   '], $errors['name']],
    'Name zu lang'           => [['name' => str_repeat('x', 201)], 'Name darf max. 200 Zeichen haben.'],
    'Name vergeben'          => [['name' => 'ELTERN'], $errors['taken']],
    'Kommentar zu lang'      => [['name' => 'Neu', 'comment' => str_repeat('x', 1001)], 'max. 1000 Zeichen haben.'],
    'Rolle gibt es nicht'    => [['name' => 'Neu', 'role' => '999999'], $errors['role']],
    'Zeitraum fehlt'         => [['name' => 'Neu', 'valid' => 'limited'], 'Start- und/oder Enddatum'],
    'Beginn ungültig'        => [['name' => 'Neu', 'valid' => 'limited', 'validFrom' => ['date' => '31.02.2026', 'time' => '']], 'ab wann der Status'],
    'Ende ungültig'          => [['name' => 'Neu', 'valid' => 'limited', 'validTill' => ['date' => 'x', 'time' => '']], 'bis wann der Status'],
    'Ende vor Beginn'        => [['name' => 'Neu', 'valid' => 'limited', 'validFrom' => ['date' => '2.5.2026', 'time' => ''], 'validTill' => ['date' => '1.5.2026', 'time' => '']], 'Ablaufdatum des Status'],
] as $label => [$wrong, $message] )
{
    $before = $all();
    $responses = [$save($request, null, $wrong), $save($request, $id, $wrong)];
    $kept = $form($responses[0]['html'], 'submitForm')['group']['name'] ?? null;
    tCheck("$label: Meldung bei neu und bearbeiten, nichts gespeichert", $shows($responses[0], $message) && $shows($responses[1], $message) && $all() === $before && $kept === $wrong['name'] , $brief($responses[0]) .' | '. $brief($responses[1]));
}
$response = $save($request, $id, ['name' => 'Nur im anderen Mandanten']);
tCheck('Name eines anderen Mandanten ist frei', $newId($response) === $id, $brief($response));
$save($request, $id, ['itemsPerPage' => '7', 'sort' => 'password', 'order' => 'x', 'visibility' => 'x', 'status' => 'x', 'valid' => 'x', 'parent' => '999999', 'trash' => 'enabled', 'recoverable' => '3']);
$is = $row($id);
tCheck('Unerlaubte Werte: Standard gilt', [$is['itemsPerPage'], $is['sort'], $is['order'], $is['visibility'], $is['status'], $is['valid'], $is['parentId'], $is['trash'], $is['recoverable']] == [25, 'id', 'asc', 'visible', 'inactive', 'permanent', null, 'enabled', null], $is);
$before = $all();
tCheck('Falscher Hash oder andere ID im Formular', $ends($save($request, $id, ['name' => 'Fremd'], ['hash' => 'x']), 'group/') && $ends($save($request, $id, ['name' => 'Fremd'], ['id' => (string)$parent]), 'group/') && $ends($save($request, null, ['name' => 'Fremd'], ['hash' => 'x']), 'group/') && $all() === $before);

/* 3. Baum: Eltern und Tiefe */

$a = $newId($save($request, null, ['name' => 'A']));
$b = $newId($save($request, null, ['name' => 'B', 'parent' => (string)$a]));
$c = $newId($save($request, null, ['name' => 'C', 'parent' => (string)$b]));
$depth = fn() => [$row($a)['depth'], $row($b)['depth'], $row($c)['depth']];
tCheck('Tiefe neuer Gruppen', $depth() == [1, 2, 3], $depth());
$save($request, $a, ['parent' => (string)$parent]);
tCheck('Gruppe verschieben: Tiefe der Untergruppen folgt', $depth() == [2, 3, 4], $depth());
$save($request, $b, ['parent' => '0']);
tCheck('Zurück auf die oberste Ebene', $depth() == [2, 1, 2] && $row($b)['parentId'] === null, $depth());
$save($request, $b, ['parent' => (string)$c]);
$save($request, $c, ['parent' => (string)$c]);
tCheck('Nicht unter sich selbst oder eine Untergruppe', $row($b)['parentId'] === null && $row($c)['parentId'] === null, [$row($b)['parentId'], $row($c)['parentId']]);
$save($request, $c, ['parent' => (string)$b]);

/* 4. Papierkorb */

$before = $all();
$press($request, $b, 'delete');
tCheck('Gruppe mit Untergruppen nicht löschbar', $all() === $before);
$response = $press($request, $c, 'delete');
tCheck('In den Papierkorb', $row($c)['deleted'] == 1 && $ends($response, 'group/') && $row($c)['version'] == $before['group'][array_search($c, array_column($before['group'], 'id'))]['version'], $brief($response));
$response = $press($request, $c, 'recover');
tCheck('Wiederherstellen: Version steigt', $row($c)['deleted'] === null && $row($c)['parentId'] == $b && $row($c)['changedBy'] == $ugcId && $ends($response, 'group/'), $brief($response));
$press($request, $c, 'delete');
$same = $add('C');
$response = $press($request, $c, 'recover');
tCheck('Wiederherstellen: Name inzwischen vergeben', $shows($response, $errors['taken']) && $row($c)['deleted'] == 1, $brief($response));
$pdo->exec("DELETE FROM `cube_group` WHERE `id` = $same");

// Benutzer verschwinden mit der Gruppe, außer sie gehören noch woanders dazu
[$only] = $member('nurhier', $c);
[$both] = $member('beide', $c);
$member('beide', $add('Im zweiten Mandanten', ['clientId' => $second]), $second);
$api = tInsert($pdo, 'api', ['clientId' => $clientId, 'name' => 'API']);
tInsert($pdo, 'api_group', ['apiId' => $api, 'groupId' => $c]);
$response = $press($request, $c, 'deleteFinal');
tCheck('Endgültig löschen: Gruppe, API-Zuordnung und Benutzer ohne andere Zuordnung', !$row($c) && $ends($response, 'group/?action=trash') && !$one("SELECT COUNT(*) FROM `cube_api_group` WHERE `groupId` = $c") && !in_array($only, $users()) && in_array($both, $users()), $brief($response));

$trash = [$add('Papierkorb 1', ['deleted' => 1]), $add('Papierkorb 2', ['deleted' => 1])];
$foreign = $add('Papierkorb fremd', ['clientId' => $second, 'deleted' => 1]);
[$only] = $member('nurpapierkorb', $trash[0]);
$response = $press($request, null, 'clear');
tCheck('Papierkorb leeren: nur der eigene Mandant, Benutzer inbegriffen', !$row($trash[0]) && !$row($trash[1]) && $row($foreign) && $row($a) && !in_array($only, $users()) && $ends($response, 'group/'), $brief($response));

/* 5. Rechte je Aktion */

$people = [
    'neu'    => $person('neu', ['adminGroupNew' => 1]),
    'edit'   => $person('edit', ['adminGroupEdit' => 1]),
    'loesch' => $person('loesch', ['adminGroupDelete' => 1]),
    'nichts' => $person('nichts', ['adminRoleEdit' => 1]),
];
foreach( ['neu' => ['new', 'recover'], 'edit' => ['edit'], 'loesch' => ['delete', 'deleteFinal', 'clear'], 'nichts' => []] as $name => $allowed )
{
    [$browse, $own] = $people[$name];
    $live = $add("Ziel $name");
    $dead = $add("Papierkorb $name", ['deleted' => 1]);
    $tries = [
        'new'         => fn() => $newId($save($browse, null, ['name' => "Neu von $name"])) > 0,
        'edit'        => fn() => $newId($save($browse, $live, ['comment' => 'x'])) > 0 && $row($live)['comment'] === 'x',
        'delete'      => fn() => [$press($browse, $live, 'delete'), $row($live)['deleted'] == 1][1],
        'recover'     => fn() => [$press($browse, $dead, 'recover'), $row($dead)['deleted'] === null][1],
        'deleteFinal' => fn() => [$pdo->exec("UPDATE `cube_group` SET `deleted` = 1 WHERE `id` = $dead"), $press($browse, $dead, 'deleteFinal'), !$row($dead)][2],
        'clear'       => fn() => [$more = $add("Leeren $name", ['deleted' => 1]), $press($browse, null, 'clear'), !$row($more)][2],
    ];
    $done = array_keys(array_filter($tries, fn($try) => $try()));
    sort($done);
    sort($allowed);
    tCheck("Benutzer $name: ". ( implode(', ', $allowed) ?: 'gar nichts' ), $done === $allowed, $done);
    $before = $all();
    $save($browse, $own, ['comment' => 'Selbst']);
    $press($browse, $own, 'delete');
    tCheck("Benutzer $name: eigene Gruppe bleibt", $all() === $before);
    $pdo->exec('DELETE FROM `cube_group` WHERE `deleted` = 1');
}
$before = $all();
$save($request, (int)$admin['groupId'], ['comment' => 'Selbst']);
$press($request, (int)$admin['groupId'], 'delete');
$press($request, $one("SELECT `id` FROM `cube_group` WHERE `clientId` = $second"), 'delete');
tCheck('Auch ein Admin ändert weder die eigene Gruppe noch einen anderen Mandanten', $all() === $before);

/* 6. Datenbankfehler: Meldung, nichts gespeichert, Eingaben bleiben */

foreach( ['INSERT' => null, 'UPDATE' => $parent] as $event => $target )
{
    $before = $all();
    $path = $target ? "group/?action=edit&id=$target" : 'group/?action=new';
    $post = $form($request($path)['html'], 'submitForm');
    $post['group']['name'] = 'Bleibt stehen';
    $pdo->exec("CREATE TRIGGER `testfehler` BEFORE $event ON `cube_group` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'");
    $response = $request($path, $post);
    $pdo->exec('DROP TRIGGER `testfehler`');
    tCheck("$event scheitert", $shows($response, 'Ein technischer Fehler ist aufgetreten.') && ( $form($response['html'], 'submitForm')['group']['name'] ?? '' ) === 'Bleibt stehen' && $all() === $before, $brief($response));
}

// Scheitert erst das Anpassen der Untergruppen, bleibt auch die Gruppe selbst, wo sie war
$top = $add('Umzug', ['depth' => 1]);
$below = $add('Umzug unten', ['parentId' => $top, 'depth' => 2]);
$before = $all();
$pdo->exec("CREATE TRIGGER `testfehler` BEFORE UPDATE ON `cube_group` FOR EACH ROW BEGIN IF OLD.`id` = $below THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'; END IF; END");
$response = $save($request, $top, ['parent' => (string)$parent]);
$pdo->exec('DROP TRIGGER `testfehler`');
tCheck('Umzug: alles oder nichts', $shows($response, 'Ein technischer Fehler ist aufgetreten.') && $all() === $before, $brief($response));

/* 7. Superadmin: Gruppen ja, Rollen nein */

$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$super = $browser($url);
$signIn($super, 'super@example.test');
$ugcOf[spl_object_id($super)] = (int)$one("SELECT `id` FROM `cube_user_group_client` WHERE `type` = 'superadmin'");
$id = $newId($save($super, null, ['name' => 'Vom Superadmin', 'role' => (string)$roleId]));
tCheck('Superadmin legt an, ohne Rolle', $id > 0 && $row($id)['roleId'] === null);
$pdo->exec("UPDATE `cube_group` SET `roleId` = $roleId WHERE `id` = $id");
$save($super, $id, ['comment' => 'Geändert', 'role' => '0']);
tCheck('Superadmin ändert, die Rolle bleibt', $row($id)['comment'] === 'Geändert' && $row($id)['roleId'] == $roleId);
$press($super, $id, 'delete');
$gone = $row($id)['deleted'] == 1;
$press($super, $id, 'recover');
tCheck('Superadmin löscht und stellt wieder her', $gone && $row($id)['deleted'] === null);

/* 8. Suche und Übersicht */

$pdo->exec("DELETE FROM `cube_group` WHERE `clientId` = $clientId AND `id` != {$admin['groupId']}");
$old = ['created' => '2026-03-04 05:06:07', 'createdBy' => $ugcId];
$red = $add('Rot 100%', $old + ['comment' => 'a_b', 'roleId' => $roleId, 'trash' => 'enabled', 'visibility' => 'hidden']);
$blue = $add('Rot blau', ['parentId' => $red, 'depth' => 2, 'created' => '2026-03-04 23:59:59', 'status' => 'inactive', 'itemsPerPage' => 50]);
$green = $add('Grün', ['created' => '2026-03-05 00:00:00', 'valid' => 'limited', 'validTill' => '2001-01-01 00:00:00']);
$add('Rot fremd', ['clientId' => $second]);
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
    $response = $request('group/?action=search', ['submitForm' => 1, 'search' => $search]);
    return $response['code'] === 302 ? $rows($request('group/?action=searchResult&sort=id&order=asc')['html']) : ['nicht abgeschickt'];
};
$adminGroup = (int)$admin['groupId'];
foreach( [
    'Name enthält'              => [[[['name', 'like', 'ot', null]]], [$red, $blue]],
    'Prozentzeichen wörtlich'   => [[[['name', 'like', '%', null]]], [$red]],
    'Unterstrich wörtlich'      => [[[['comment', 'like', 'a_', null]]], [$red]],
    'beginnt mit'               => [[[['name', 'start', 'Gr', null]]], [$green]],
    'endet mit'                 => [[[['name', 'end', 'blau', null]]], [$blue]],
    'enthalten in'              => [[[['name', 'in', 'Grün, Rot blau', null]]], [$blue, $green]],
    'regulärer Ausdruck'        => [[[['name', 'regex', '^Rot b', null]]], [$blue]],
    'ID größer'                 => [[[['id', 'greater', (string)$blue, null]]], [$green]],
    'ID größer gleich'          => [[[['id', 'greaterEqual', (string)$blue, null]]], [$blue, $green]],
    'Rolle'                     => [[[['role', 'equal', (string)$roleId, null]]], [$red]],
    'Status, abgelaufen zählt'  => [[[['status', 'equal', 'inactive', null]]], [$blue, $green]],
    'Sichtbarkeit'              => [[[['visibility', 'equal', 'hidden', null]]], [$red]],
    'Einträge pro Seite'        => [[[['itemsPerPage', 'equal', '50', null]]], [$blue]],
    'Datum ist der ganze Tag'   => [[[['created', 'equal', ['date' => '2026-03-04', 'time' => ''], null]]], [$red, $blue]],
    'Datum mit Uhrzeit'         => [[[['created', 'equal', ['date' => '2026-03-04', 'time' => '05:06'], null]]], [$red]],
    'nach einem Datum'          => [[[['created', 'greater', ['date' => '2026-03-04', 'time' => ''], null], ['name', 'equal', 'Rot blau', null]], [['id', 'greater', (string)$adminGroup, null]]], [$blue, $green]],
    'ausschließen, auch leere'  => [[[['comment', 'like', 'a', 'exclude']], [['id', 'greater', (string)$adminGroup, null]]], [$blue, $green]],
    'zwei Blöcke: und'          => [[[['name', 'like', 'Rot', null]], [['name', 'like', 'blau', null]]], [$blue]],
    'zwei Zeilen: oder'         => [[[['name', 'like', 'Grün', null], ['name', 'like', 'blau', null]]], [$blue, $green]],
    'versuchtes SQL'            => [[[['name', 'equal', "' OR 1=1 -- ", null]]], []],
] as $label => [$sets, $wanted] ) {
    tCheck("Suche: $label", ( $is = $found($sets) ) === $wanted, [$is, $wanted]);
}
// Die Sortierung der Ergebnisse gilt nur bis zur nächsten Suche
$results = fn(string $query = '') => $rows($request("group/?action=searchResult$query")['html']);
$found([[['id', 'greater', (string)$adminGroup, null]]]);
$sorted = [$results('&sort=id&order=desc'), $results()];
$request('group/?action=search', $form($request('group/?action=search')['html'], 'submitForm'));
tCheck('Neue Suche beginnt mit der Standard-Sortierung', $sorted === [[$green, $blue, $red], [$green, $blue, $red]] && ( $is = $results() ) === [$green, $red, $blue], [$sorted, $is ?? null]);
$request('group/?action=resetSearch');

$toggle = fn(callable $browse, int $id, string $set = 'open') => $browse("ajax/ajax.php?action=toggleItem&area=settingsGroup&set=$set&id=$id")['html'];
tCheck('Übersicht zeigt nur die oberste Ebene des Mandanten', !array_diff([$red, $green], $is = $rows($request('group/')['html'])) && !in_array($blue, $is) && count($is) === 3, $is);
tCheck('Aufklappen liefert die Untergruppen', $rows($toggle($request, $red)) === [$blue] && in_array($blue, $rows($request('group/')['html'])));
tCheck('Aufklappen nur mit Zugriff auf die Gruppen', $toggle($person('blind', ['adminRoleEdit' => 1])[0], $red) === '' && $rows($toggle($person('sieht', ['adminGroupEdit' => 1])[0], $red)) === [$blue]);
tCheck('Gruppe eines anderen Mandanten lässt sich nicht aufklappen', !$rows($toggle($request, $foreign)));

// Ob eine Gruppe gerade gilt, steht einmal als SQL (Übersicht) und einmal in Group (Lesen). Beides muss übereinstimmen.
foreach( [['active', null, null], ['active', '2001-01-01', null], ['active', '2099-01-01', null], ['active', null, '2001-01-01'], ['inactive', '2099-01-01', null], ['inactive', '2001-01-01', '2099-01-01'], ['inactive', null, '2001-01-01']] as $i => [$status, $from, $till] ) {
    $add("Zeitraum $i", ['status' => $status, 'valid' => 'limited', 'validFrom' => $from, 'validTill' => $till]);
}
$active = array_column(array_filter($pdo->query("SELECT * FROM `cube_group` WHERE `clientId` = $clientId AND `deleted` IS NULL ORDER BY `id`")->fetchAll(), fn($group) => Cube\Group\Group::fromRow($group)->isActive()), 'id');
$is = $rows($request('group/?filter=active&items=100')['html']);
sort($is);
tCheck('Status: Übersicht und Gruppe sind sich einig', $is == $active && count($active) >= 4, [$is, $active]);

$log = tLog('/TESTFEHLER/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
