<?php

/* API-Zugänge: anlegen mit Schlüsselpaar, Anmeldung an der API, Private Key abholen, bearbeiten, Papierkorb, Rechte */

// Unter Windows findet OpenSSL seine Einstellungen nur über diese Angabe
if( DIRECTORY_SEPARATOR === '\\' ) {
    putenv('OPENSSL_CONF='. dirname(PHP_BINARY) .'\\extras\\ssl\\openssl.cnf');
}

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include $site .'admin/function/function.cbFormHash.php';

/* Hilfen */

$row = fn(int $id) => $pdo->query("SELECT * FROM `cube_api` WHERE `id` = $id")->fetch();
$groupsOf = fn(int $id) => array_map(intval(...), $pdo->query("SELECT `groupId` FROM `cube_api_group` WHERE `apiId` = $id ORDER BY `groupId`")->fetchAll(PDO::FETCH_COLUMN));
$all = fn() => [$pdo->query('SELECT * FROM `cube_api` ORDER BY `id`')->fetchAll(), $pdo->query('SELECT * FROM `cube_api_group` ORDER BY `id`')->fetchAll()];
$newId = fn(array $response) => preg_match('~/apis/\?id=(\d+)$~', $response['location'], $m) ? (int)$m[1] : 0;
$ends = fn(array $response, string $path) => $response['code'] === 302 && str_ends_with($response['location'], "/admin/$path");

// Formular öffnen, einzelne Angaben ändern und abschicken ($values: Wert null = weglassen)
$submit = function(string $path, array $values, array $extra = []) use ( $form, $request ): array {
    $response = $request("apis/$path");
    $post = $form($response['html'], 'submitForm');
    if( !$post || !isset($post['api']) ) {
        return $response;
    }
    $post['api'] = array_filter(array_replace($post['api'], $values), fn($value) => $value !== null);
    return $request("apis/$path", array_replace($post, $extra));
};
$edit = fn(int $id, array $values = [], array $extra = []) => $submit("?action=edit&id=$id", $values, $extra);
$new = fn(array $values = [], array $extra = []) => $submit('?action=new', $values, $extra);

$count = 0;
$issuer = function() use ( &$count ): string { return sprintf('TestIssuer%010d', ++$count); };
$add = fn(string $name, array $extra = []) => tInsert($pdo, 'api', $extra + ['clientId' => $clientId, 'name' => $name, 'issuer' => $issuer(), 'kid' => 'kid', 'publicKey' => 'key', 'status' => 'active', 'valid' => 'permanent', 'created' => '2026-01-01 10:00:00', 'createdBy' => $ugcId]);

// Gültigen Formular-Hash selbst berechnen. Damit lassen sich Aktionen abschicken, für die es keinen Knopf gibt
$sign = function(string $action, ?int $id, int|string|null $by = null) use ( $one, $ugcId ): array {
    $by = (int)( $by ?? $ugcId );
    $_SESSION['sessionId'] = $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = $by");
    return ['hash' => cbFormHash('settingsApi', $action, $id === null ? null : (string)$id, $by)] + ( $id === null ? [] : ['id' => (string)$id] );
};
$delete = fn(string $action, int $id) => $request("apis/?action=$action", ['submitForm' => '1'] + $sign($action, $id));
$recover = fn(int $id) => $request("apis/?id=$id", ['recover' => '1'] + $sign('recover', $id));

$group = fn(string $name, array $extra = []) => tInsert($pdo, 'group', $extra + ['clientId' => $clientId, 'name' => $name, 'status' => 'active', 'valid' => 'permanent']);
$groupA = (int)$admin['groupId'];
$groupB = $group('Redaktion');
$groupTrash = $group('Entsorgte Gruppe', ['deleted' => 1]);

$otherClient = tInsert($pdo, 'client', ['name' => 'Fremd', 'domain' => 'fremd.test', 'status' => 'active', 'valid' => 'permanent']);
$otherGroup = $group('Fremde Gruppe', ['clientId' => $otherClient]);

/* 1. Anlegen */

$values = ['name' => ' Zugang <b> & Co ', 'comment' => "Zeile 1\r\nZeile 2", 'issuer' => ' '. ( $firstIssuer = $issuer() ) .' ', 'groups' => [(string)$groupA], 'status' => 'active'];
$response = $new($values);
$access = $newId($response);
$saved = $row($access) ?: [];
tCheck('Neuer Zugang: Angaben ohne Leerzeichen am Rand gespeichert', $access > 0 && [$saved['name'], $saved['comment'], $saved['issuer'], $saved['status'], $saved['clientId']] == ['Zugang <b> & Co', "Zeile 1\r\nZeile 2", $firstIssuer, 'active', $clientId], $saved ?: $brief($response));
tCheck('Dauerhaft, angelegt von', [$saved['valid'], $saved['validFrom'], $saved['validTill'], $saved['createdBy'], $saved['changed'], $saved['changedBy'], $saved['deleted']] == ['permanent', null, null, $ugcId, null, null, null] && $saved['created'] !== null, $saved);
tCheck('Gruppe zugeordnet', $groupsOf($access) === [$groupA], $groupsOf($access));
tCheck('Key ID ist eine UUID der Version 4', preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $saved['kid']) === 1, $saved['kid']);

/* 2. Private Key: einmal anzeigen und abholen */

$response = $request("apis/?id=$access");
preg_match('/-----BEGIN (?:RSA )?PRIVATE KEY-----.*?-----END (?:RSA )?PRIVATE KEY-----/s', $response['html'], $m);
$privateKey = $m[0] ?? '';
$signature = '';
tCheck('Private Key steht auf der Seite und passt zum gespeicherten Public Key', $privateKey !== '' && openssl_sign('Probe', $signature, $privateKey, 'sha256') && openssl_verify('Probe', $signature, $saved['publicKey'], 'sha256') === 1, $brief($response));
tCheck('Schlüssel mit 2048 Bit', ( openssl_pkey_get_details(openssl_pkey_get_public($saved['publicKey']))['bits'] ?? 0 ) === 2048);
tCheck('Seite mit Private Key wird nicht zwischengespeichert', str_contains($response['headers'], 'no-store'));
tCheck('Private Key steht nicht in der Datenbank', !str_contains(json_encode($all()), 'PRIVATE KEY'));
tCheck('Tab Einstellungen ist offen', preg_match('/data-tab="2" class="a"/', $response['html']) === 1);
$second = $add('Zweiter');
tCheck('Andere Zugänge zeigen ihn nicht', !str_contains($request("apis/?id=$second")['html'], 'PRIVATE KEY'));
$download = $request('downloadPrivateKey/');
tCheck('Private Key als Datei', $download['code'] === 200 && trim(str_replace("\r", '', $download['html'])) === trim(str_replace("\r", '', $privateKey)) && str_contains($download['headers'], "private_key_api$access.pem") && str_contains($download['headers'], 'no-store'), $brief($download));
tCheck('Danach nicht mehr', $ends($request('downloadPrivateKey/'), 'apis/') && !str_contains($request("apis/?id=$access")['html'], 'PRIVATE KEY'));

// Abgelaufen: Zeitpunkt in der Session zurückdrehen
$expired = $newId($new(['name' => 'Abgelaufen', 'issuer' => $issuer()]));
$sessions = array_filter(glob(T_WORK .'tmp/sess_*'), fn($file) => str_contains(file_get_contents($file), 'PRIVATE KEY'));
foreach( $sessions as $file ) {
    file_put_contents($file, preg_replace_callback('/(s:7:"created";i:)(\d+)/', fn($m) => $m[1] . ( $m[2] - 901 ), file_get_contents($file)));
}
tCheck('Nach 15 Minuten nicht mehr angezeigt', count($sessions) === 1 && !str_contains($request("apis/?id=$expired")['html'], 'PRIVATE KEY'), count($sessions));
tCheck('Und nicht mehr abzuholen', $ends($request('downloadPrivateKey/'), 'apis/'));

/* 3. Anmeldung an der API mit dem erzeugten Schlüssel */

copy(T_ROOT .'admin/api/v2/auth.php', $site .'admin/api/v2/auth.php');
$encode = fn(string $text) => rtrim(strtr(base64_encode($text), '+/', '-_'), '=');
$audience = preg_match("/'C_API_AUD', '([^']*)'/", file_get_contents($site .'admin/include/config.php'), $m) ? $m[1] : '';
$call = function(array $data = [], ?string $kid = null) use ( &$row, $access, $encode, $audience, $privateKey, $userId, $url, $article ): int
{
    $api = $row($access);
    $token = $encode(json_encode(['typ' => 'JWT', 'alg' => 'RS256', 'kid' => $kid ?? $api['kid']])) .'.'. $encode(json_encode(['iss' => $api['issuer'], 'aud' => $audience, 'iat' => time() - 5, 'exp' => time() + 60, 'data' => $data + ['userId' => (int)$userId]]));
    openssl_sign($token, $signature, $privateKey, 'sha256');
    @file_get_contents("{$url}admin/api/v2/post.php?id=$article", false, stream_context_create(['http' => ['ignore_errors' => true, 'header' => "Authorization: Bearer $token.". $encode($signature)]]));
    $headers = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : $http_response_header;
    return (int)substr($headers[0], 9, 3);
};
tCheck('Anmeldung mit dem Private Key gelingt', ( $code = $call() ) === 200, $code);
tCheck('Falsche Key ID wird abgewiesen', $call([], 'falsch') === 401);
$edit($access, ['status' => 'inactive']);
tCheck('Inaktiver Zugang wird abgewiesen', $row($access)['status'] === 'inactive' && $call() === 401);
$edit($access, ['status' => 'active', 'groups' => [(string)$groupB]]);
tCheck('Zugang ohne die Gruppe des Benutzers wird abgewiesen', $groupsOf($access) === [$groupB] && $call() === 401);
$edit($access, ['valid' => 'limited', 'validTill' => ['date' => '2020-01-01', 'time' => ''], 'groups' => [(string)$groupA, (string)$groupB]]);
tCheck('Abgelaufener Zugang wird abgewiesen', $groupsOf($access) === [$groupA, $groupB] && $call() === 401);
$edit($access, ['valid' => 'permanent']);
tCheck('Danach gelingt die Anmeldung wieder', $call() === 200);
// Doppelt zugeordnete Gruppen: Die API könnte die Gruppe des Benutzers sonst nicht mehr eindeutig bestimmen
$edit($access, ['groups' => [(string)$groupA, (string)$groupA]]);
tCheck('Doppelt abgeschickte Gruppe wird einmal zugeordnet', $groupsOf($access) === [$groupA] && $call() === 200, $groupsOf($access));
$edit($access, ['groups' => [(string)$groupA, (string)$groupB]]);

/* 4. Weitere Angaben */

$id = $newId($new(['name' => 'Werte', 'issuer' => $issuer(), 'status' => 'unsinn', 'valid' => 'unsinn', 'validFrom' => ['date' => '2026-01-01', 'time' => '']]));
tCheck('Unbekannte Werte werden ersetzt', [$row($id)['status'], $row($id)['valid'], $row($id)['validFrom']] === ['inactive', 'permanent', null], $row($id));
$id = $newId($new(['name' => str_repeat('ä', 200), 'issuer' => $issuer(), 'comment' => ['x'], 'status' => ['x'], 'valid' => ['x'], 'groups' => 'x']));
tCheck('200 Umlaute erlaubt, falsche Typen werden ignoriert', [$row($id)['name'] ?? null, $row($id)['comment'], $row($id)['status']] === [str_repeat('ä', 200), '', 'inactive'] && $groupsOf($id) === [], $row($id));
$id = $newId($new(['name' => 'Befristet', 'issuer' => $issuer(), 'valid' => 'limited', 'validFrom' => ['date' => '01.05.2020', 'time' => '08:30'], 'validTill' => ['date' => '2099-06-02', 'time' => '']]));
tCheck('Neu mit Frist', [$row($id)['valid'], $row($id)['validFrom'], $row($id)['validTill']] == ['limited', '2020-05-01 08:30:00', '2099-06-02 00:00:00'], $row($id));
$id = $newId($new(['name' => 'Gruppen', 'issuer' => $issuer(), 'groups' => [(string)$groupB, (string)$groupTrash, (string)$otherGroup, '999999', 'x', ['x']]]));
tCheck('Nur Gruppen des Mandanten außerhalb des Papierkorbs', $groupsOf($id) === [$groupB], $groupsOf($id));

/* 5. Eingabefehler */

$text = ( function() use ( $site ) { include $site .'admin/lang/de-DE/language.php'; return $lang['api']['error']; } )();
$other = $add('Anderer', ['issuer' => 'AndererIssuer1234567890']);
$foreign = $add('Fremder', ['clientId' => $otherClient, 'issuer' => 'FremderIssuer1234567890']);
$trashed = $add('Entsorgt', ['deleted' => 1, 'issuer' => 'EntsorgterIssuer123456']);
$before = $all();
foreach( [
    'Name leer'               => [['name' => ' '], $text[1]],
    'Name als Liste'          => [['name' => ['x']], $text[1]],
    'Name zu lang'            => [['name' => str_repeat('x', 201)], 'max. 200 Zeichen'],
    'Name vergeben'           => [['name' => 'ANDERER'], $text[3]],
    'Kommentar zu lang'       => [['comment' => str_repeat('x', 2001)], 'max. 2000 Zeichen'],
    'Issuer leer'             => [['issuer' => ' '], $text[9]],
    'Issuer zu kurz'          => [['issuer' => 'Kurz1'], 'mind. 20 Zeichen'],
    'Issuer zu lang'          => [['issuer' => 'Lang1'. str_repeat('x', 96)], 'max. 100 Zeichen'],
    'Issuer ohne Ziffer'      => [['issuer' => 'OhneZifferOhneZiffer'], $text[11]],
    'Issuer mit Sonderzeichen' => [['issuer' => 'Mit-Sonderzeichen-1234'], $text[12]],
    'Issuer vergeben'         => [['issuer' => 'AndererIssuer1234567890'], $text[4]],
    'Befristet ohne Datum'    => [['valid' => 'limited'], $text[5]],
    'Ungültiges Startdatum'   => [['valid' => 'limited', 'validFrom' => ['date' => '2026-02-31', 'time' => '']], $text[6]],
    'Ungültiges Enddatum'     => [['valid' => 'limited', 'validTill' => ['date' => 'x', 'time' => '']], $text[7]],
    'Ende vor Beginn'         => [['valid' => 'limited', 'validFrom' => ['date' => '2026-02-02', 'time' => ''], 'validTill' => ['date' => '2026-02-01', 'time' => '']], $text[8]],
] as $name => [$values, $error] ) {
    $response = $new($values + ['name' => 'Neu', 'issuer' => 'NeuerIssuer123456789012']);
    tCheck("Neu: $name", $response['code'] === 200 && $shows($response, $error), $brief($response));
    $response = $edit($access, $values);
    tCheck("Bearbeiten: $name", $response['code'] === 200 && $shows($response, $error), $brief($response));
}
$response = $new(['name' => '', 'groups' => [(string)$groupB]]);
tCheck('Ausgewählte Gruppen bleiben nach einem Fehler angehakt', ( $form($response['html'], 'submitForm')['api']['groups'] ?? null ) === [(string)$groupB]);
$new(['name' => 'Falsch', 'issuer' => $issuer()], ['hash' => 'x']);
$edit($access, ['name' => 'Falsch'], ['hash' => 'x']);
$edit($access, ['name' => 'Falsch'], $sign('edit', $other));
tCheck('Nichts davon gespeichert, auch nicht mit falschem Hash', $all() === $before);

$response = $new(['name' => 'Fremder', 'issuer' => 'EntsorgterIssuer123456']);
tCheck('Name eines anderen Mandanten und Issuer aus dem Papierkorb sind frei', $newId($response) > 0, $brief($response));
$pdo->exec('DELETE FROM `cube_api` WHERE `id` = '. $newId($response));

/* 6. Bearbeiten */

$before = $row($access);
$edit($access, ['name' => 'Umbenannt', 'comment' => '']);
$saved = $row($access);
tCheck('Bearbeiten: geändert von, Schlüssel bleiben', $saved['name'] === 'Umbenannt' && $saved['changedBy'] == $ugcId && $saved['changed'] !== null && [$saved['kid'], $saved['publicKey'], $saved['issuer'], $saved['created']] === [$before['kid'], $before['publicKey'], $before['issuer'], $before['created']], $saved);
tCheck('Unverändert speichern: Gruppen bleiben', $newId($edit($access)) === $access && $groupsOf($access) === [$groupA, $groupB]);
$edit($access, ['groups' => null]);
tCheck('Alle Gruppen abgewählt', $groupsOf($access) === []);
$edit($access, ['groups' => [(string)$groupA]]);

/* 7. Rechte */

$before = $all();
$super = $browser($url);
$signIn($super, 'super@example.test');
$member = tInsert($pdo, 'user', ['verified' => 1, 'email' => 'benutzer@example.test', 'password' => $one("SELECT `password` FROM `cube_user` WHERE `id` = $userId"), 'firstname' => 'Nur', 'lastname' => 'Benutzer', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'version' => 1]);
$memberUgc = tInsert($pdo, 'user_group_client', ['userId' => $member, 'clientId' => $clientId, 'groupId' => $groupB, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
$user = $browser($url);
tCheck('Anmeldung als Benutzer', $signIn($user, 'benutzer@example.test')['code'] === 302);
foreach( ['Superadmin' => [$super, $one("SELECT `id` FROM `cube_user_group_client` WHERE `type` = 'superadmin'")], 'Benutzer' => [$user, $memberUgc]] as $who => [$browse, $by] )
{
    foreach( ['', '?action=new', "?id=$access", "?action=edit&id=$access", '?action=search', '?action=trash'] as $path ) {
        $response = $browse("apis/$path");
        tCheck("$who: kein Zugriff auf apis/$path", $response['code'] === 302 && !str_contains($response['location'], '/apis/'), $brief($response));
    }
    $browse('apis/?action=delete', ['submitForm' => '1'] + $sign('delete', $access, $by));
    $browse('apis/?action=clear', ['submitForm' => '1'] + $sign('clear', null, $by));
    $browse("apis/?id=$trashed", ['recover' => '1'] + $sign('recover', $trashed, $by));
}
tCheck('Zugang eines anderen Mandanten: nicht lesbar', $ends($request("apis/?id=$foreign"), 'dashboard/') && $ends($request("apis/?action=edit&id=$foreign"), 'dashboard/'));
$delete('delete', $foreign);
$delete('deleteFinal', $access);
$recover($access);
$request('apis/?action=delete', ['hash' => 'x'] + $sign('delete', $access));
$request('apis/?action=deleteFinal', ['id' => (string)$trashed] + $sign('delete', $trashed));
$request('apis/?action=clear', ['hash' => 'x']);
$request("apis/?id=$trashed", ['recover' => '1', 'id' => (string)$trashed, 'hash' => 'x']);
tCheck('Fremder Mandant, falscher Hash, nicht im Papierkorb: nichts geändert', $all() === $before);

/* 8. Papierkorb */

$response = $delete('delete', $access);
tCheck('In den Papierkorb', $row($access)['deleted'] == 1 && $row($access)['changedBy'] == $ugcId && $groupsOf($access) === [$groupA] && $ends($response, 'apis/'), $brief($response));
tCheck('Im Papierkorb: keine Anmeldung, nicht bearbeitbar', $call() === 401 && $ends($request("apis/?action=edit&id=$access"), 'apis/'));
$blocking = $add('umbenannt');
tCheck('Wiederherstellen: Name inzwischen vergeben', $shows($recover($access), $text[3]) && $row($access)['deleted'] == 1);
$pdo->exec("UPDATE `cube_api` SET `name` = 'Blockade', `issuer` = '$firstIssuer' WHERE `id` = $blocking");
tCheck('Wiederherstellen: Issuer inzwischen vergeben', $shows($recover($access), $text[4]) && $row($access)['deleted'] == 1);
$pdo->exec("DELETE FROM `cube_api` WHERE `id` = $blocking");
$response = $recover($access);
tCheck('Wiederhergestellt, Anmeldung gelingt wieder', $row($access)['deleted'] === null && $ends($response, 'apis/') && $call() === 200, $brief($response));
$delete('delete', $access);
$response = $delete('deleteFinal', $access);
tCheck('Endgültig gelöscht samt Zuordnung der Gruppen', $row($access) === false && $groupsOf($access) === [] && $ends($response, 'apis/?action=trash'), $brief($response));
$foreignTrash = $add('Fremder Papierkorb', ['clientId' => $otherClient, 'deleted' => 1]);
$response = $request('apis/?action=clear', ['submitForm' => '1'] + $sign('clear', null));
tCheck('Papierkorb geleert, andere Mandanten bleiben', $row($trashed) === false && $row($other) !== false && $row($foreignTrash) !== false && $ends($response, 'apis/'), $brief($response));

/* 9. Technische Fehler */

$response = $request('apis/?action=new');
$pending = $form($response['html'], 'submitForm');
$pending['api'] = array_replace($pending['api'], ['name' => 'Halb', 'issuer' => $issuer(), 'groups' => [(string)$groupA]]);
$request('downloadPrivateKey/');  # Noch wartenden Schlüssel verwerfen
$before = $all();
$pdo->exec("CREATE TRIGGER `testfehler` BEFORE INSERT ON `cube_api_group` FOR EACH ROW BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'; END");
tCheck('Zuordnen scheitert beim Anlegen: Meldung', $shows($request('apis/?action=new', $pending), $text[13]));
tCheck('Zuordnen scheitert beim Bearbeiten: Meldung', $shows($edit($other, ['name' => 'Kaputt', 'groups' => [(string)$groupA]]), $text[13]));
$pdo->exec('DROP TRIGGER `testfehler`');
tCheck('Nichts gespeichert, kein Private Key angeboten', $all() === $before && $ends($request('downloadPrivateKey/'), 'apis/'));

$trashed = $add('Wieder da', ['deleted' => 1]);
$pdo->exec("CREATE TRIGGER `testfehler` BEFORE UPDATE ON `cube_api` FOR EACH ROW BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'; END");
tCheck('Wiederherstellen scheitert: Meldung', $shows($recover($trashed), $text[13]) && $row($trashed)['deleted'] == 1);
$pdo->exec('DROP TRIGGER `testfehler`');

$log = tLog('/TESTFEHLER/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
