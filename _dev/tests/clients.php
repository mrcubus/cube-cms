<?php

/* Mandanten: anlegen, bearbeiten, Papierkorb, endgültig löschen samt Benutzern, Feldern und Dateien */

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include $site .'admin/function/function.cbFormHash.php';

/* Hilfen */

$super = $browser($url);
tCheck('Anmeldung als Superadmin', $signIn($super, 'super@example.test')['code'] === 302);
$superUgc = (int)$one("SELECT `id` FROM `cube_user_group_client` WHERE `type` = 'superadmin'");
$superUser = (int)$one("SELECT `userId` FROM `cube_user_group_client` WHERE `id` = $superUgc");

$row = fn(int $id) => $pdo->query("SELECT * FROM `cube_client` WHERE `id` = $id")->fetch();
$all = fn() => [$pdo->query('SELECT * FROM `cube_client` ORDER BY `id`')->fetchAll(), $pdo->query('SELECT `id`, `lastClient` FROM `cube_user` ORDER BY `id`')->fetchAll(), $pdo->query('SELECT `id`, `clientId` FROM `cube_user_group_client` ORDER BY `id`')->fetchAll()];
$newId = fn(array $response) => preg_match('~/client/\?id=(\d+)$~', $response['location'], $m) ? (int)$m[1] : 0;
$ends = fn(array $response, string $path) => $response['code'] === 302 && str_ends_with($response['location'], "/admin/$path");

// Formular öffnen, einzelne Angaben ändern und abschicken ($values: Wert null = weglassen)
$submit = function(string $path, array $values, array $extra = []) use ( $form, $super ): array {
    $response = $super("client/$path");
    $post = $form($response['html'], 'submitForm');
    if( !$post ) {
        return $response;
    }
    $post['client'] = array_filter(array_replace($post['client'] ?? [], $values), fn($value) => $value !== null);
    return $super("client/$path", array_replace($post, $extra));
};
$edit = fn(int $id, array $values = [], array $extra = []) => $submit("?action=edit&id=$id", $values, $extra);
$new = fn(array $values = [], array $extra = []) => $submit('?action=new', $values, $extra);
$add = fn(string $name, array $extra = []) => tInsert($pdo, 'client', $extra + ['name' => $name, 'domain' => strtolower($name) .'.test', 'status' => 'active', 'valid' => 'permanent', 'created' => '2026-01-01 10:00:00', 'createdBy' => $superUgc]);
$active = fn() => (int)$one("SELECT `lastClient` FROM `cube_user` WHERE `id` = $superUser");

// Gültigen Formular-Hash selbst berechnen. Damit lassen sich Aktionen abschicken, für die es keinen Knopf gibt
$sign = function(string $action, ?int $id, int|string|null $ugcId = null) use ( $one, $superUgc ): array {
    $ugcId ??= $superUgc;
    $_SESSION['sessionId'] = $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = ". (int)$ugcId);
    return ['hash' => cbFormHash('settingsClient', $action, $id === null ? null : (string)$id, $ugcId)] + ( $id === null ? [] : ['id' => (string)$id] );
};
$delete = fn(string $action, int $id) => $super("client/?action=$action", ['submitForm' => '1'] + $sign($action, $id));
$recover = fn(int $id) => $super("client/?id=$id", ['recover' => '1'] + $sign('recover', $id));

/* 1. Anlegen */

$values = ['name' => 'Kunde <b> & Co', 'comment' => "Zeile 1\r\nZeile 2", 'protocol' => 'https', 'domain' => 'kunde.test', 'port' => '8443', 'status' => 'active'];
$response = $new($values);
$kunde = $newId($response);
$saved = $row($kunde) ?: [];
tCheck('Neuer Mandant: alle Angaben gespeichert', $kunde > 0 && array_intersect_key($saved, $values) == $values, $saved ?: $brief($response));
tCheck('Dauerhaft, Version 1, angelegt von', [$saved['valid'], $saved['validFrom'], $saved['validTill'], $saved['version'], $saved['createdBy'], $saved['changedBy'], $saved['deleted']] == ['permanent', null, null, 1, $superUgc, null, null] && $saved['created'] !== null, $saved);
tCheck('Aktiver Mandant bleibt', $active() === (int)$clientId, $active());
$id = $newId($new(['name' => 'Werte', 'domain' => 'werte.test', 'status' => 'unsinn', 'valid' => 'unsinn', 'validFrom' => ['date' => '2026-01-01', 'time' => '']]));
tCheck('Unbekannte Werte werden ersetzt', [$row($id)['status'], $row($id)['valid'], $row($id)['validFrom']] === ['inactive', 'permanent', null], $row($id));
$id = $newId($new(['name' => 'Befristet', 'domain' => 'befristet.test', 'valid' => 'limited', 'validFrom' => ['date' => '01.05.2020', 'time' => '08:30'], 'validTill' => ['date' => '2099-06-02', 'time' => '']]));
tCheck('Neu mit Frist', [$row($id)['valid'], $row($id)['validFrom'], $row($id)['validTill']] == ['limited', '2020-05-01 08:30:00', '2099-06-02 00:00:00'], $row($id));

$id = $newId($new(['name' => str_repeat('ä', 200), 'domain' => 'umlaute.test', 'port' => ['x'], 'comment' => ['x'], 'status' => ['x'], 'valid' => ['x']]));
tCheck('200 Umlaute erlaubt, Listen statt Text werden ignoriert', [$row($id)['name'] ?? null, $row($id)['port'] ?? null, $row($id)['status'] ?? null] === [str_repeat('ä', 200), '', 'inactive'], $row($id));

/* 2. Eingabefehler */

$text = ( function() use ( $site ) { include $site .'admin/lang/de-DE/language.php'; return $lang['client']['error']; } )();
$other = $add('Anderer');
$trashed = $add('Entsorgt', ['deleted' => 1]);
$before = $all();
foreach( [
    'Name leer'             => [['name' => ' '], $text[1]],
    'Name als Liste'        => [['name' => ['x']], $text[1]],
    'Name zu lang'          => [['name' => str_repeat('x', 201)], 'max. 200 Zeichen'],
    'Domain mit Protokoll'  => [['domain' => 'https://kunde.test'], $text[2]],
    'Domain mit Pfad'       => [['domain' => 'kunde.test/pfad'], $text[2]],
    'Protokoll unbekannt'   => [['protocol' => 'ftp'], $text[11]],
    'Port keine Zahl'       => [['port' => '80a'], $text[12]],
    'Port zu groß'          => [['port' => '65536'], $text[12]],
    'Domain zu lang'        => [['domain' => str_repeat('x', 201)], 'max. 200 Zeichen'],
    'Domain vergeben'       => [['domain' => 'ANDERER.test'], $text[4]],
    'Protokoll zu lang'     => [['protocol' => str_repeat('x', 51)], 'max. 50 Zeichen'],
    'Port zu lang'          => [['port' => str_repeat('1', 51)], 'max. 50 Zeichen'],
    'Befristet ohne Datum'  => [['valid' => 'limited'], $text[5]],
    'Ungültiges Startdatum' => [['valid' => 'limited', 'validFrom' => ['date' => '2026-02-31', 'time' => '']], $text[6]],
    'Ungültiges Enddatum'   => [['valid' => 'limited', 'validTill' => ['date' => 'x', 'time' => '']], $text[7]],
    'Ende vor Beginn'       => [['valid' => 'limited', 'validFrom' => ['date' => '2026-02-02', 'time' => ''], 'validTill' => ['date' => '2026-02-01', 'time' => '']], $text[8]],
] as $name => [$values, $error] ) {
    $response = $new($values + ['name' => 'Neu', 'domain' => 'neu.test']);
    tCheck("Neu: $name", $response['code'] === 200 && $shows($response, $error), $brief($response));
    $response = $edit($kunde, $values);
    tCheck("Bearbeiten: $name", $response['code'] === 200 && $shows($response, $error), $brief($response));
}
$new(['name' => 'Falsch', 'domain' => 'falsch.test'], ['hash' => 'x']);
$edit($kunde, ['name' => 'Falsch'], ['hash' => 'x']);
$edit($kunde, ['name' => 'Falsch'], ['id' => (string)$other]);
tCheck('Nichts davon gespeichert, auch nicht mit falschem Hash', $all() === $before);
tCheck('Domain aus dem Papierkorb ist frei', $newId($new(['name' => 'Neu', 'domain' => 'entsorgt.test'])) > 0);

$first = $newId($new(['name' => 'Ohne Domain 1', 'domain' => '']));
$second = $newId($new(['name' => 'Ohne Domain 2', 'domain' => ' ']));
tCheck('Domain ist freiwillig, auch für mehrere Mandanten', $first > 0 && $second > 0 && $row($second)['domain'] === '', [$first, $second]);
$delete('delete', $second);
$recover($second);
tCheck('Wiederherstellen ohne Domain', $row($second)['deleted'] === null);
$id = $newId($new(['name' => 'Schreibweise', 'protocol' => ' HTTPS ', 'domain' => ' WWW.Müller.test ', 'port' => ' 8443 ']));
tCheck('Leerzeichen und Großschreibung werden bereinigt', [$row($id)['protocol'] ?? null, $row($id)['domain'] ?? null, $row($id)['port'] ?? null] === ['https', 'www.müller.test', '8443'], $row($id));

/* 3. Bearbeiten */

// Cache: Nur eine andere Adresse leert ihn, und nur den des Mandanten
$cacheFile = fn(int $id) => $site ."cache/$id/noid/abc/def/". str_repeat('0', 26) .'.cache';
$fill = function(int $id) use ( $pdo, $cacheFile ): void {
    @mkdir(dirname($cacheFile($id)), 0777, true);
    file_put_contents($cacheFile($id), 'x');
    $pdo->exec("DELETE FROM `cube_cache` WHERE `clientId` = $id");
    tInsert($pdo, 'cache', ['clientId' => $id, 'path' => "$id/noid/abc/def", 'filename' => str_repeat('0', 26) .'.cache']);
};
$cached = function(int $id) use ( $one, $cacheFile ): array {
    clearstatcache();  # Gelöscht hat der Webserver, nicht dieser Prozess
    return [is_file($cacheFile($id)), (int)$one("SELECT COUNT(*) FROM `cube_cache` WHERE `clientId` = $id")];
};
$fill($first);
$fill($second);
$edit($first, ['name' => 'Anderer Name']);
tCheck('Cache bleibt ohne neue Adresse', $row($first)['name'] === 'Anderer Name' && $cached($first) === [true, 1], $cached($first));
foreach( ['protocol' => 'https', 'domain' => 'cache.test', 'port' => '8443'] as $field => $value ) {
    $fill($first);
    $edit($first, [$field => $value]);
    tCheck("Cache geleert: $field", $row($first)[$field] === $value && $cached($first) === [false, 0], $cached($first));
}
tCheck('Cache anderer Mandanten bleibt', $cached($second) === [true, 1] && is_dir($site .'cache'), $cached($second));

$edit($kunde);
tCheck('Unverändert gespeichert: Version bleibt, geändert von', $row($kunde)['version'] == 1 && $row($kunde)['changedBy'] == $superUgc && $row($kunde)['changed'] !== null);
foreach( ['name' => 'Umbenannt', 'comment' => '', 'protocol' => 'http', 'domain' => 'neue-domain.test', 'port' => '', 'status' => 'inactive'] as $field => $value ) {
    $version = $row($kunde)['version'];
    $response = $edit($kunde, [$field => $value]);
    tCheck("Geändert: $field", $row($kunde)[$field] === $value && $row($kunde)['version'] == $version + 1 && $ends($response, "client/?id=$kunde"), $row($kunde));
}
$version = $row($kunde)['version'];
$edit($kunde, ['valid' => 'limited', 'validFrom' => ['date' => '2020-05-01', 'time' => '08:30'], 'validTill' => ['date' => '', 'time' => '']]);
tCheck('Befristet, Ende offen', [$row($kunde)['valid'], $row($kunde)['validFrom'], $row($kunde)['validTill'], $row($kunde)['version']] == ['limited', '2020-05-01 08:30:00', null, $version + 1], $row($kunde));
$edit($kunde);
tCheck('Frist unverändert: Version bleibt', $row($kunde)['version'] == $version + 1 && $row($kunde)['validFrom'] === '2020-05-01 08:30:00');
$edit($kunde, ['valid' => 'permanent']);
tCheck('Frist aufgehoben', [$row($kunde)['valid'], $row($kunde)['validFrom'], $row($kunde)['version']] == ['permanent', null, $version + 2]);

$version = $row((int)$clientId)['version'];
$edit((int)$clientId, ['domain' => 'aktiv.test', 'status' => 'inactive']);
$edit((int)$clientId, ['status' => 'active']);
tCheck('Aktiver Mandant: Auch der Status erhöht die Version', $row((int)$clientId)['version'] == $version + 2 && $row((int)$clientId)['status'] === 'active', $row((int)$clientId));

/* 4. Rechte */

$before = $all();
foreach( ['', "?id=$kunde", '?action=new', "?action=edit&id=$kunde", '?action=trash'] as $query ) {
    tCheck("Admin ohne Zugriff: client/$query", $ends($request("client/$query"), 'dashboard/'));
}
$request('client/?action=clear', $sign('clear', null, $ugcId));
$request('client/?action=delete', $sign('delete', $kunde, $ugcId));
$super('client/?action=delete', ['id' => (string)$kunde, 'hash' => 'x']);
$super('client/?action=delete', ['id' => (string)$kunde] + $sign('delete', $other));
$super('client/?action=deleteFinal', $sign('delete', $trashed));
$super('client/?action=clear', ['hash' => 'x']);
$super("client/?id=$trashed", ['recover' => '1', 'id' => (string)$trashed, 'hash' => 'x']);
$delete('deleteFinal', $kunde);
$recover($kunde);
tCheck('Admin, falscher Hash, nicht im Papierkorb: nichts geändert', $all() === $before);

/* 5. Papierkorb */

$response = $delete('delete', $other);
tCheck('In den Papierkorb', $row($other)['deleted'] == 1 && $row($other)['changedBy'] == $superUgc && $ends($response, 'client/'), $brief($response));
tCheck('Im Papierkorb nicht bearbeitbar', $ends($super("client/?action=edit&id=$other"), 'client/'));
$pdo->exec("UPDATE `cube_client` SET `valid` = 'limited', `validFrom` = '2020-01-01', `domain` = 'neue-domain.test', `version` = 4 WHERE `id` = $other");
tCheck('Wiederherstellen: Domain inzwischen vergeben', $shows($recover($other), $text[9]) && $row($other)['deleted'] == 1);
$edit($kunde, ['domain' => 'kunde.test']);
$response = $recover($other);
tCheck('Wiederhergestellt, aber inaktiv und dauerhaft', [$row($other)['deleted'], $row($other)['status'], $row($other)['valid'], $row($other)['validFrom'], $row($other)['version'], $row($other)['changedBy']] == [null, 'inactive', 'permanent', null, 5, $superUgc] && $ends($response, 'client/'), $row($other));

// Aktiver Mandant im Papierkorb: Der zuletzt geänderte andere wird aktiv
$pdo->exec('UPDATE `cube_client` SET `changed` = \'2026-01-01 10:00:00\'');
$pdo->exec("UPDATE `cube_client` SET `changed` = '2026-02-01 10:00:00' WHERE `id` = $other");
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $kunde WHERE `id` = $superUser");
$delete('delete', $kunde);
tCheck('Aktiver Mandant gelöscht: ein anderer wird aktiv', $active() === $other && $super('client/')['code'] === 200, $active());

/* 6. Endgültig löschen */

// Mandant mit Gruppe, Feld, Dateien und zwei Benutzern, einer davon auch in einem anderen Mandanten
$prepare = function(int $id) use ( $pdo, $site, $clientId, $admin ): array {
    $group = tInsert($pdo, 'group', ['clientId' => $id, 'name' => 'Gruppe']);
    $workflow = tInsert($pdo, 'workflow', ['clientId' => $id, 'name' => 'Workflow']);
    tInsert($pdo, 'workflow_approval', ['workflowId' => $workflow, 'transition' => 'checkin', 'processId' => tInsert($pdo, 'approval_process', ['clientId' => $id, 'name' => 'Freigabe'])]);
    tInsert($pdo, 'fields', ['clientId' => $id, 'type' => 'text', 'fieldname' => 'feld']);
    foreach( ['nur', 'auch'] as $name ) {
        $users[$name] = tInsert($pdo, 'user', ['email' => "$name$id@example.test", 'password' => '', 'firstname' => $name, 'lastClient' => $id]);
        tInsert($pdo, 'user_group_client', ['userId' => $users[$name], 'groupId' => $group, 'clientId' => $id, 'type' => 'user']);
    }
    tInsert($pdo, 'user_group_client', ['userId' => $users['auch'], 'groupId' => $admin['groupId'], 'clientId' => $clientId, 'type' => 'user']);
    foreach( ['media', 'cache', 'templates', 'rules'] as $directory ) {
        mkdir("$site$directory/$id/unter", 0777, true);
        file_put_contents("$site$directory/$id/unter/datei.txt", 'x');
    }
    return $users;
};
$files = function(int $id) use ( $site ): int {
    clearstatcache();
    return count(array_filter(['media', 'cache', 'templates', 'rules'], fn($directory) => is_dir("$site$directory/$id")));
};
$left = fn(int $id) => array_map(fn($table) => (int)$one("SELECT COUNT(*) FROM `cube_$table` WHERE `clientId` = $id"), ['group' => 'group', 'fields' => 'fields', 'ugc' => 'user_group_client']);
$fields = (int)$one('SELECT COUNT(*) FROM `cube_fields`');
$users = $prepare($kunde);
$kept = $prepare($trashed);
$response = $delete('deleteFinal', $kunde);
tCheck('Endgültig gelöscht', $row($kunde) === false && $ends($response, 'client/?action=trash'), $brief($response));
tCheck('Gruppen, Felder und Zuordnungen gelöscht', array_sum($left($kunde)) === 0 && $one('SELECT COUNT(*) FROM `cube_fields`') == $fields + 1, $left($kunde));
tCheck('Dateien gelöscht, die anderer Mandanten bleiben', $files($kunde) === 0 && $files($trashed) === 4);
tCheck('Benutzer ohne anderen Mandanten gelöscht', $one("SELECT COUNT(*) FROM `cube_user` WHERE `id` = {$users['nur']}") == 0);
tCheck('Benutzer mit anderem Mandanten bleibt und wechselt', $one("SELECT `lastClient` FROM `cube_user` WHERE `id` = {$users['auch']}") == $other);
$second = $add('Zweiter', ['deleted' => 1]);
$response = $super('client/?action=clear', $sign('clear', null));
tCheck('Papierkorb geleert, andere bleiben', $row($trashed) === false && $row($second) === false && $row($other) !== false && $row((int)$clientId) !== false && $ends($response, 'client/'), $brief($response));
tCheck('Dabei Benutzer, Felder und Dateien gelöscht', $files($trashed) === 0 && array_sum($left($trashed)) === 0 && $one("SELECT GROUP_CONCAT(`id`) FROM `cube_user` WHERE `id` IN ({$kept['nur']}, {$kept['auch']})") == $kept['auch'], [$files($trashed), $left($trashed), $kept]);
$response = $super('client/?action=clear', $sign('clear', null));
tCheck('Leerer Papierkorb', $ends($response, 'client/') && $row($other) !== false);

// Scheitert das Löschen, bleibt alles stehen, auch die Dateien
$users = $prepare($third = $add('Dritter', ['deleted' => 1]));
$before = [$all(), $left($third)];
$pdo->exec("CREATE TRIGGER `testfehler` BEFORE DELETE ON `cube_client` FOR EACH ROW BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'; END");
$delete('deleteFinal', $third);
$pdo->exec('DROP TRIGGER `testfehler`');
tCheck('Löschen scheitert: nichts gelöscht', [$all(), $left($third)] === $before && $files($third) === 4);
$pdo->exec("CREATE TRIGGER `testfehler` BEFORE UPDATE ON `cube_client` FOR EACH ROW BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'; END");
tCheck('Speichern und Wiederherstellen scheitern: Meldung', $shows($edit($other, ['name' => 'Kaputt']), $text[10]) && $shows($recover($third), $text[10]));
$pdo->exec('DROP TRIGGER `testfehler`');
tCheck('Fehler stehen im Protokoll', count($log = tLog()) === 3 && count(preg_grep('/TESTFEHLER/', $log)) === 3, $log);
file_put_contents(T_WORK .'php.log', '');

/* 7. Erster Mandant nach dem Löschen aller */

$pdo->exec('DELETE FROM `cube_workflow_approval`');
$pdo->exec('DELETE FROM `cube_client`');
tCheck('Superadmin ohne Mandant', $active() === 0 && $super('client/')['code'] === 200);
$first = $newId($new(['name' => 'Erster', 'domain' => 'erster.test']));
tCheck('Erster Mandant wird aktiv', $first > 0 && $active() === $first, $active());

/* 8. Meldungen */

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
