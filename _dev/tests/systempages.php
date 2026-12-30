<?php

/* Einstellungen, Mandantenwechsel, Datenbank-Update, Download des Private Keys und Feldtyp "Aktion", verglichen mit systempages.txt */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\systempages.php neu
// schreibt systempages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
// Unter Windows findet OpenSSL seine Einstellungen nur über diese Angabe
if( DIRECTORY_SEPARATOR === '\\' ) {
    putenv('OPENSSL_CONF='. dirname(PHP_BINARY) .'\\extras\\ssl\\openssl.cnf');
}

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';

$note = fn(string $name, mixed $value) => $case($name, ['code' => 0, 'location' => '', 'html' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
$end = fn(array $response) => preg_replace('~^.*/admin/~', '', $response['location']);

/* Beispieldaten */

$valid = ['status' => 'active', 'valid' => 'permanent'];
$expired = ['valid' => 'limited', 'validFrom' => '2020-01-01 00:00:00', 'validTill' => '2020-02-01 00:00:00'];
$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];

// Rolle samt Gruppe, Rückgabe: Gruppe
$roles = [];
$group = function(int $client, string $name, array $rights = [], array $data = []) use ( $pdo, $valid, &$roles ): int {
    $roles[$name] = tInsert($pdo, 'role', $rights + ['clientId' => $client, 'name' => $name]);
    return tInsert($pdo, 'group', $data + $valid + ['clientId' => $client, 'name' => $name, 'roleId' => $roles[$name]]);
};
// Benutzer anlegen und anmelden
$person = function(string $name, array $rights) use ( $pdo, $account, $group, $clientId, $valid, $browser, $url, $signIn ): callable {
    $user = tInsert($pdo, 'user', $account + ['email' => strtolower($name) .'@example.test', 'firstname' => $name]);
    tInsert($pdo, 'user_group_client', $valid + ['userId' => $user, 'groupId' => $group($clientId, $name, $rights), 'clientId' => $clientId, 'type' => 'user']);
    $browse = $browser($url);
    tCheck("Anmeldung $name", $signIn($browse, strtolower($name) .'@example.test')['code'] === 302);
    return $browse;
};
$super = $browser($url);
$signIn($super, 'super@example.test');
$guest = $browser($url);

/* 1. Einstellungen */

$case('Einstellungen: Admin', $request('settings/'));
$case('Einstellungen: Superadmin', $super('settings/'));
$note('Einstellungen: nicht angemeldet', $end($guest('settings/')));
$user = $person('Ute', []);
$note('Einstellungen: ohne Rechte', $end($user('settings/')));
foreach( ['Content', 'Media', 'Template', 'Rule', 'Group', 'Role', 'Workflow', 'Approval'] as $area ) {
    // Wer etwas anlegen, bearbeiten oder löschen darf, sieht den Bereich
    foreach( ['New', 'Edit', 'Delete'] as $right ) {
        $pdo->exec("UPDATE `cube_role` SET `admin$area$right` = 1 WHERE `id` = {$roles['Ute']}");
        preg_match('~<div class="nav-sub">(.*?)<div class="page">~s', $user('settings/')['html'], $m);
        preg_match_all('~href="[^"]*/admin/([^"]+)" class="text">([^<]+)~', $m[1] ?? '', $m);
        $note("Einstellungen: nur $area $right", array_combine($m[1], $m[2]));
        $pdo->exec("UPDATE `cube_role` SET `admin$area$right` = NULL WHERE `id` = {$roles['Ute']}");
    }
}
$pdo->exec("UPDATE `cube_user_group_client` SET `lastAction` = NULL WHERE `id` = $ugcId");
$request('settings/');
$note('Einstellungen: letzte Aktion gemerkt', $one("SELECT `lastAction` IS NOT NULL FROM `cube_user_group_client` WHERE `id` = $ugcId"));

/* 2. Mandant wechseln */

$clients = ['Testmandant' => $clientId];
foreach( ['Zweiter' => $valid, 'Dritter' => $valid, 'Inaktiv' => ['status' => 'inactive'] + $valid, 'Abgelaufen' => $expired + $valid, 'Gelöscht' => ['deleted' => 1] + $valid, 'Ohne Gruppe' => $valid, 'Fremd' => $valid] as $name => $data ) {
    $clients[$name] = tInsert($pdo, 'client', $data + ['name' => $name, 'created' => '2026-01-01 00:00:00']);
}
$assign = [];
foreach( ['Zweiter' => [], 'Dritter' => ['status' => 'inactive'], 'Inaktiv' => [], 'Abgelaufen' => [], 'Gelöscht' => []] as $name => $data ) {
    $assign[$name] = tInsert($pdo, 'user_group_client', $data + $valid + ['userId' => $userId, 'groupId' => $group($clients[$name], "Gruppe $name"), 'clientId' => $clients[$name], 'type' => 'user']);
}
$assign['Ohne Gruppe'] = tInsert($pdo, 'user_group_client', $valid + ['userId' => $userId, 'groupId' => $group($clients['Ohne Gruppe'], 'Inaktive Gruppe', [], ['status' => 'inactive']), 'clientId' => $clients['Ohne Gruppe'], 'type' => 'admin']);

// Wer ist wo angemeldet?
$where = function(callable $browse) use ( $pdo, $userId ): array {
    $html = $browse('dashboard/')['html'];
    return [
        'angezeigt' => preg_match('~class="btn btn-white btn-icon-right">([^<]+)~', $html, $m) ? trim($m[1]) : null,
        'Sitzung' => $pdo->query("SELECT c.`name` FROM `cube_user_group_client` ugc JOIN `cube_client` c ON c.`id` = ugc.`clientId` WHERE ugc.`userId` = $userId AND ugc.`session` IS NOT NULL AND ugc.`ip` IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN),
        'zuletzt' => $pdo->query("SELECT c.`name` FROM `cube_user` u JOIN `cube_client` c ON c.`id` = u.`lastClient` WHERE u.`id` = $userId")->fetchColumn()
    ];
};
$note('Mandant: vorher', $where($request));
foreach( ['Zweiter', 'Zweiter', 'Dritter', 'Inaktiv', 'Abgelaufen', 'Gelöscht', 'Ohne Gruppe', 'Fremd', 'Testmandant'] as $name ) {
    $response = $request("changeClient/?id={$clients[$name]}");
    $note('Mandant: zu '. $name . ( isset($cases["Mandant: zu $name"]) ? ' nochmal' : '' ), [$response['code'], $end($response)] + $where($request));
}
foreach( ['ohne ID' => '', 'unbekannt' => '?id=99999', 'Text' => '?id=abc', 'Liste' => '?id[]='. $clients['Zweiter'], 'negativ' => '?id=-1'] as $name => $query ) {
    $response = $request("changeClient/$query");
    $note("Mandant: $name", [$response['code'], $end($response)] + $where($request));
}
$note('Mandant: nicht angemeldet', $end($guest("changeClient/?id={$clients['Zweiter']}")));

// Ein Fehler beim Wechsel lässt die Anmeldung, wie sie war
$pdo->exec("CREATE TRIGGER `testfehler` BEFORE UPDATE ON `cube_user` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'");
$response = $request("changeClient/?id={$clients['Zweiter']}");
$pdo->exec('DROP TRIGGER `testfehler`');
$note('Mandant: Fehler beim Speichern', [$response['code'], $end($response)] + $where($request));

$superClient = fn() => $pdo->query("SELECT c.`name` FROM `cube_user` u JOIN `cube_client` c ON c.`id` = u.`lastClient` WHERE u.`email` = 'super@example.test'")->fetchColumn();
foreach( ['Zweiter', 'Inaktiv', 'Gelöscht', 'Testmandant'] as $name ) {
    $super("changeClient/?id={$clients[$name]}");
    $note("Mandant: Superadmin zu $name", [$superClient(), $where($super)['angezeigt']]);
}

/* 3. Private Key abholen */

$values = $form($request('apis/?action=new')['html'], 'submitForm');
$values['api'] = array_replace($values['api'], ['name' => 'Zugang', 'issuer' => 'TestIssuer0000000001', 'status' => 'active', 'groups' => [(string)$one("SELECT `groupId` FROM `cube_user_group_client` WHERE `id` = $ugcId")]]);
tCheck('Zugang angelegt', str_contains(( $response = $request('apis/?action=new', $values) )['location'], 'id='), $brief($response));
$note('Private Key: nicht angemeldet', $end($guest('downloadPrivateKey/')));
$note('Private Key: andere Person', $end($super('downloadPrivateKey/')));
$response = $request('downloadPrivateKey/');
preg_match_all('~^(Content-\w+|Cache-Control|X-Content-Type-Options): (.*?)\r?$~mi', $response['headers'], $m);
$headers = array_combine(array_map('strtolower', $m[1]), $m[2]);
ksort($headers);
$note('Private Key: Länge stimmt', (int)( $headers['content-length'] ?? 0 ) === strlen($response['html']));
unset($headers['content-length']);
$note('Private Key', [$response['code'], preg_replace('~private_key_api\d+~', 'private_key_api[id]', $headers), preg_match('~^-----BEGIN PRIVATE KEY-----.*-----END PRIVATE KEY-----\s*$~s', $response['html'])]);
$note('Private Key: ein zweites Mal', $end($request('downloadPrivateKey/')));

/* 4. Feldtyp "Aktion" */

// Fremder Dienst: antwortet je nach Pfad und schickt zurück, was er bekommen hat
mkdir(T_WORK .'dienst');
file_put_contents(T_WORK .'dienst/router.php', <<<'PHP'
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if( $path === '/fehler' ) {
    http_response_code(500);
}
if( $path === '/text' ) {
    echo 'Nur Text';
    return;
}
echo json_encode(['titel' => 'Neu', 'zahl' => 7, 'falsch' => 'x', 'anfrage' => [$_SERVER['REQUEST_METHOD'], $_GET, json_decode(file_get_contents('php://input'), true), $_SERVER['HTTP_X_TEST'] ?? null]]);
PHP);
$service = tServer(T_WORK .'dienst', [], T_WORK .'dienst/router.php');

$container = tInsert($pdo, 'content_container', ['clientId' => $clientId, 'type' => 'content', 'name' => 'Aktionen', 'depth' => 1, 'itemsPerPage' => 25, 'sort' => 'title', 'order' => 'asc', 'visibility' => 'visible', 'defaultWorkflow' => $workflow]);
$fields = [];
foreach( ['title' => ['Titel', 'text'], 'zahl' => ['Zahl', 'integer'], 'antwort' => ['Antwort', 'text'], 'aktion' => ['Aktion', 'action'], 'notiz' => ['Notiz', 'checkbox']] as $fieldname => [$label, $type] ) {
    $fields[$fieldname] = tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => $container, 'type' => $type, 'fieldname' => $fieldname, 'label' => $label, 'view' => 1, 'edit' => 1]);
}
$pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = ?')->execute([json_encode(['tabs' => ['a' => 'Inhalt'], 'fieldsets' => ['a' => ['rows' => [['headline' => null, 'blocks' => [array_values($fields)]]]]]]), $container]);
$configure = function(array $values) use ( $pdo, $fields, $service ): void {
    $map = fn(string $key, string $field) => ['key' => $key, 'fieldId' => $fields[$field], 'condition' => 'always', 'values' => [], 'position' => 'replace', 'separator' => ''];
    $config = $values + ['buttonLabel' => 'Holen', 'url' => $service .'daten', 'method' => 'POST', 'headers' => ['X-Test: ja'], 'timeout' => 5, 'sourceFields' => [$fields['title'], $fields['zahl'], $fields['notiz']], 'response' => 'multiple',
        'mappings' => [$map('titel', 'title'), $map('zahl', 'zahl'), $map('anfrage.0', 'antwort')]];
    $pdo->prepare('UPDATE `cube_fields` SET `action` = ? WHERE `id` = ?')->execute([json_encode($config), $fields['aktion']]);
};
$configure([]);

// Knopf in der Maske eines neuen Beitrags: Angaben, die er mitschickt
$button = function(callable $browse) use ( $container ): array {
    preg_match('~<button[^>]*_fieldAction[^>]*>~', $browse("content/?action=new&container=$container")['html'], $m);
    preg_match_all('~data-(\w+)="([^"]*)"~', $m[0] ?? '', $m);
    return array_combine($m[1], $m[2]) + ['values' => '{}'];
};
$names = array_flip($fields);
$run = function(string $name, callable $browse, ?array $post) use ( $case, $fields, $service ): void {
    $response = $browse('ajax/fieldAction.php', $post);
    $type = preg_match('~^Content-Type: (.*?)\r?$~mi', $response['headers'], $m) ? $m[1] : '';
    // Felder mit ihrem Namen, Adresse des Dienstes ohne den zufälligen Port
    $html = str_replace([$service, trim(json_encode($service), '"')], 'http://dienst/', $response['html']);
    foreach( $fields as $fieldname => $id ) {
        $html = str_replace('"'. $id .'":', '"['. $fieldname .']":', $html);
    }
    $case("Aktion: $name", ['html' => "$type\n$html"] + $response);
};
$post = $button($request);
tCheck('Knopf der Aktion in der Maske', isset($post['hash'], $post['field'], $post['container'], $post['zone']), $post);
$filled = ['values' => json_encode([$fields['title'] => 'Alt', $fields['zahl'] => '3', $fields['notiz'] => '1'])];

$run('Admin', $request, $filled + $post);
$run('ohne Werte', $request, $post);
$run('Werte kein JSON', $request, ['values' => '{kaputt'] + $post);
$run('Werte als Liste', $request, ['values' => ['a']] + $post);
$run('ohne Werte im Aufruf', $request, array_diff_key($post, ['values' => 0]));
$run('GET', $request, null);
foreach( ['hash' => ['a'], 'field' => [$post['field'] .'a', '', ['1'], '99999', (string)$fields['title']], 'container' => ['x', '1', ['1']], 'zone' => ['media', 'x', ['content']]] as $key => $list ) {
    foreach( $list as $i => $value ) {
        $run("$key falsch ". ( $i + 1 ), $request, [$key => $value] + $post);
    }
}
$run('ohne Hash', $request, array_diff_key($post, ['hash' => 0]));
$run('nicht angemeldet', $guest, $post);
$run('Hash einer anderen Person', $super, $post);
$run('Hash einer anderen Person mit Recht', $person('Ben', ['contentView' => json_encode([(string)$container]), 'contentEdit' => json_encode([(string)$container]), 'contentNew' => json_encode([(string)$container])]), $post);

// Rechte: Hash holen, dann das Recht ändern
$list = json_encode([(string)$container]);
$cora = $person('Cora', ['contentView' => $list, 'contentEdit' => $list, 'contentNew' => $list]);
$own = $button($cora);
$right = fn(array $rights) => $pdo->prepare("UPDATE `cube_role` SET `contentEdit` = ?, `contentNew` = ? WHERE `id` = {$roles['Cora']}")->execute($rights);
foreach( ['nur bearbeiten' => [$list, null], 'nur anlegen' => [null, $list], 'nur lesen' => [null, null], 'anderer Container' => ['["1"]', '["1"]'], 'IDs als Zahl' => ["[$container]", null]] as $name => $rights ) {
    $right($rights);
    $run($name, $cora, $own);
}

// Einstellungen des Feldes
$errors = fn() => count(preg_grep('/Aktion: Request/', file(T_WORK .'php.log')));
$configure(['method' => 'GET', 'mappings' => [['key' => 'anfrage.1.title', 'fieldId' => $fields['antwort'], 'condition' => 'always', 'values' => [], 'position' => 'replace', 'separator' => '']]]);
$run('per GET', $request, $filled + $post);
foreach( ['anfrage.2.title' => 'antwort', 'anfrage.2.zahl' => 'antwort', 'anfrage.2.notiz' => 'antwort', 'anfrage.3' => 'antwort'] as $key => $field ) {
    $configure(['mappings' => [['key' => $key, 'fieldId' => $fields[$field], 'condition' => 'always', 'values' => [], 'position' => 'replace', 'separator' => '']]]);
    $run("der Dienst bekommt $key", $request, $filled + $post);
}
$configure(['mappings' => [['key' => 'falsch', 'fieldId' => $fields['zahl'], 'condition' => 'always', 'values' => [], 'position' => 'replace', 'separator' => '']]]);
$run('unpassender Wert', $request, $filled + $post);
$configure(['url' => $service .'text']);
$run('Antwort kein JSON', $request, $filled + $post);
$configure(['url' => $service .'fehler']);
$run('Dienst meldet Fehler', $request, $filled + $post);
$note('Aktion: Fehler des Dienstes im Protokoll', $errors());
$configure(['url' => '']);
$run('ohne Adresse', $request, $post);
$pdo->exec("UPDATE `cube_fields` SET `action` = NULL WHERE `id` = {$fields['aktion']}");
$run('nicht eingerichtet', $request, $post);
$configure([]);
foreach( ['Feld nicht bearbeitbar' => ['fields', 'edit', 'NULL', '1', $fields['aktion']], 'Container im Papierkorb' => ['content_container', 'deleted', '1', 'NULL', $container]] as $name => [$table, $column, $value, $back, $id] ) {
    $pdo->exec("UPDATE `cube_$table` SET `$column` = $value WHERE `id` = $id");
    $run($name, $request, $post);
    $pdo->exec("UPDATE `cube_$table` SET `$column` = $back WHERE `id` = $id");
}
$pdo->exec("UPDATE `cube_user_group_client` SET `lastAction` = NULL WHERE `id` = $ugcId");
$request('ajax/fieldAction.php', $post);
$note('Aktion: letzte Aktion gemerkt', $one("SELECT `lastAction` IS NOT NULL FROM `cube_user_group_client` WHERE `id` = $ugcId"));

/* 5. Datenbank-Update */

$stripped = function(string $name, array $response) use ( $case ): void {
    $response['html'] = preg_replace('~^.*?(<div class="login">.*)$~s', '$1', $response['html']);
    $case("Update: $name", $response);
};
$case('Update: nichts zu tun, nicht angemeldet', $guest('update/'));
$stripped('nichts zu tun, Superadmin', $super('update/'));

// Eigene Migrationen mit hohen Nummern, damit der Test von künftigen nicht abhängt
$migrations = $site .'admin/migrations/';
$pdo->exec("UPDATE `cube_system` SET `value` = '900' WHERE `name` = 'schemaVersion'");
file_put_contents($migrations .'901_test_a.sql', "-- Migration 901 (2026-01-01): Erste <b>Tabelle</b>\nCREATE TABLE `{PREFIX}testupdate` (`id` int);\n");
file_put_contents($migrations .'902_test_b.sql', "-- Zweite, ohne Nummer im Titel\nINSERT INTO `{PREFIX}testupdate` SET `gibtsnicht` = 1;\n");
file_put_contents($migrations .'903_test_c.sql', "\nINSERT INTO `{PREFIX}testupdate` SET `id` = 3;\n");
$note('Update: andere Seiten führen dorthin', [$end($request('dashboard/')), $end($super('settings/')), $end($guest('settings/'))]);
$stripped('nicht angemeldet', $guest('update/'));
$stripped('Admin', $request('update/'));
$stripped('Superadmin', $super('update/'));

$start = fn(callable $browse, array $values = []) => $browse('update/', $values + ( $form($browse('update/')['html'], 'hash') ?? [] ));
$state = fn() => [(int)$one("SELECT `value` FROM `cube_system` WHERE `name` = 'schemaVersion'"), count($pdo->query("SHOW TABLES LIKE 'cube\\_testupdate'")->fetchAll())];
foreach( ['ohne Hash' => [$super, ['action' => 'run', 'hash' => '']], 'nicht angemeldet' => [$guest, ['action' => 'run', 'hash' => 'a']], 'Admin' => [$request, ['action' => 'run']], 'Hash als Liste' => [$super, ['action' => 'run', 'hash' => ['a']]]] as $name => [$browse, $values] ) {
    $response = $start($browse, $values);
    $note("Update starten, $name", [$end($response), $state()]);
    $stripped("Meldung, $name", $browse('update/'));
}
$pdo->exec("UPDATE `cube_user_group_client` SET `status` = 'inactive' WHERE `type` = 'superadmin'");
$note('Update: Superadmin inzwischen inaktiv', $form($super('update/')['html'], 'hash')['action'] ?? null);
// Außerhalb einer Befristung gilt wie bei der Anmeldung der umgekehrte Status
$pdo->exec("UPDATE `cube_user_group_client` SET `valid` = 'limited', `validFrom` = '2020-01-01', `validTill` = '2020-02-01' WHERE `type` = 'superadmin'");
$note('Update: Superadmin nach der Befristung wieder aktiv', $form($super('update/')['html'], 'hash')['action'] ?? null);
$pdo->exec("UPDATE `cube_user_group_client` SET `status` = 'active' WHERE `type` = 'superadmin'");
$note('Update: Zugang des Superadmins abgelaufen', $form($super('update/')['html'], 'hash')['action'] ?? null);
$pdo->exec("UPDATE `cube_user_group_client` SET `valid` = 'permanent' WHERE `type` = 'superadmin'");

// Ein anderes Update läuft gerade
$lock = $pdo->quote(substr('cube_update_'. T_DB .'_cube_', 0, 64));
$pdo->query("SELECT GET_LOCK($lock, 0)")->fetchAll();
$start($super);
$pdo->query("SELECT RELEASE_LOCK($lock)")->fetchAll();
$stripped('läuft schon', $super('update/'));

$start($super);
$note('Update: zweite Migration scheitert', $state());
$stripped('Meldung nach dem Fehler', $super('update/'));
file_put_contents($migrations .'902_test_b.sql', "-- Migration 902 (2026-01-01): Zweite\nINSERT INTO `{PREFIX}testupdate` SET `id` = 2;\n");
$response = $start($super);
$note('Update: läuft durch', [$end($response), $state(), $pdo->query('SELECT `id` FROM `cube_testupdate`')->fetchAll(PDO::FETCH_COLUMN)]);
$stripped('Meldung nach dem Erfolg', $super('update/'));
$stripped('Meldung nur einmal', $super('update/'));

/* Absichtlich ausgelöste Fehler und das Protokoll des Updates gehören nicht zu den PHP-Meldungen */

$log = file(T_WORK .'php.log');
$expected = '/TESTFEHLER|CUBE Update: Migration|Aktion: Request an/';
tCheck('Fehler und Update stehen im Protokoll', count(preg_grep('/TESTFEHLER/', $log)) === 1 && count(preg_grep('/CUBE Update/', $log)) === 4, preg_grep($expected, $log));
file_put_contents(T_WORK .'php.log', implode('', preg_grep($expected, $log, PREG_GREP_INVERT)));

$compare('systempages');
