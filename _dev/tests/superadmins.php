<?php

/* Superadmins: anlegen, einladen, bearbeiten, Rechte, Papierkorb */

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include $site .'admin/function/function.cbFormHash.php';

/* Beispieldaten und Hilfen */

$mailLog = T_WORK .'mail.log';
$config = file_get_contents($site .'admin/include/config.php');
file_put_contents($site .'admin/include/config.php', str_replace("define('C_MAIL_LOG', '')", "define('C_MAIL_LOG', '$mailLog')", $config, $replaced));
tCheck('E-Mails werden mitgeschrieben', $replaced === 1);
// Text aller E-Mails, die seit dem letzten Aufruf verschickt wurden
$mailPosition = 0;
$newMails = function() use ( $mailLog, &$mailPosition ): string {
    clearstatcache();
    $text = is_file($mailLog) ? file_get_contents($mailLog, false, null, $mailPosition) : '';
    $mailPosition += strlen($text);
    return $text;
};

// Domains nicht per DNS prüfen: Der Test läuft ohne Internet, nur .test gilt als erreichbar
$file = $site .'admin/function/function.cbValidateEmail.php';
file_put_contents($file, preg_replace('/return checkdnsrr.*;/', "return str_ends_with(\$fqdn, '.test.');", file_get_contents($file), -1, $replaced));
tCheck('DNS-Abfrage ersetzt', $replaced === 1);

$super = $browser($url);
tCheck('Anmeldung als Superadmin', $signIn($super, 'super@example.test')['code'] === 302);
$superUgc = (int)$one("SELECT `id` FROM `cube_user_group_client` WHERE `type` = 'superadmin'");

$row = fn(int $id) => $pdo->query("SELECT u.*, ugc.*, u.`version` AS `version` FROM `cube_user_group_client` ugc JOIN `cube_user` u ON u.`id` = ugc.`userId` WHERE ugc.`id` = $id")->fetch();
// Alle Konten, Zuordnungen und Links, ohne Angaben zur Anmeldung
$all = fn() => [
    $pdo->query('SELECT * FROM `cube_user` ORDER BY `id`')->fetchAll(),
    array_map(fn($row) => array_diff_key($row, array_flip(['ip', 'session', 'lastLogin', 'lastAction'])), $pdo->query('SELECT * FROM `cube_user_group_client` ORDER BY `id`')->fetchAll()),
    $pdo->query('SELECT * FROM `cube_user_token` ORDER BY `id`')->fetchAll(),
];
$tokens = fn(int $id, string $type) => (int)$one("SELECT COUNT(*) FROM `cube_user_token` t JOIN `cube_user_group_client` ugc ON ugc.`userId` = t.`userId` WHERE ugc.`id` = $id AND t.`type` = '$type'");
$newId = fn(array $response) => preg_match('~/superadmin/\?id=(\d+)$~', $response['location'], $m) ? (int)$m[1] : 0;
$ends = fn(array $response, string $path) => $response['code'] === 302 && str_ends_with($response['location'], "/admin/$path");

// Formular öffnen, einzelne Angaben ändern und abschicken ($values: Wert null = weglassen)
$submit = function(string $path, array $values, array $extra = []) use ( $form, $super ): array {
    $response = $super("superadmin/$path");
    $post = $form($response['html'], 'submitForm');
    if( !$post ) {
        return $response;
    }
    $post['superadmin'] = array_filter(array_replace($post['superadmin'] ?? [], $values), fn($value) => $value !== null);
    return $super("superadmin/$path", array_replace($post, $extra));
};
$edit = fn(int $id, array $values = [], array $extra = []) => $submit("?action=edit&id=$id", $values, $extra);
$new = fn(string $email, array $values = [], array $extra = []) => $submit('?action=new', $values + ['firstname' => 'Vorname', 'lastname' => 'Nachname', 'email' => $email, 'emailRepeat' => $email, 'status' => 'active'], $extra);

// Konto direkt in der Datenbank anlegen. Rückgabe: ID der Zuordnung
$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'version' => 1];
$add = function(string $name, array $extra = [], array $user = []) use ( $pdo, $account ): int {
    $userId = tInsert($pdo, 'user', $user + $account + ['email' => "$name@example.test", 'firstname' => ucfirst($name)]);
    return tInsert($pdo, 'user_group_client', $extra + ['userId' => $userId, 'type' => 'superadmin', 'status' => 'active', 'valid' => 'permanent']);
};
$canSignIn = function(string $email) use ( $browser, $url, $signIn ): bool {
    $person = $browser($url);
    $signIn($person, $email);
    return $person('dashboard/')['code'] === 200;
};

// Gültigen Formular-Hash selbst berechnen. Damit lassen sich Aktionen abschicken, für die es keinen Knopf gibt
$sign = function(string $action, ?int $id, int|string|null $ugcId = null) use ( $one, $superUgc ): array {
    $ugcId ??= $superUgc;
    $_SESSION['sessionId'] = $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = ". (int)$ugcId);
    return ['hash' => cbFormHash('settingsSuperadmin', $action, $id === null ? null : (string)$id, $ugcId)] + ( $id === null ? [] : ['id' => (string)$id] );
};
$delete = fn(string $action, int $id) => $super("superadmin/?action=$action", ['submitForm' => '1'] + $sign($action, $id));
$press = fn(string $action, int $id) => $super("superadmin/?id=$id", [$action => '1'] + $sign($action, $id));

/* 1. Anlegen und Einladung */

$profile = ['firstname' => 'Zoë', 'lastname' => 'O\'Neil <b>', 'organization' => 'Firma & Co', 'department' => 'Abteilung', 'position' => 'Leitung', 'street' => 'Straße', 'hnr' => '5a', 'postalCode' => '01234', 'city' => 'Köln', 'phone' => '+49 1', 'language' => '1', 'dateFormat' => 'm/d/Y', 'timeFormat' => '12h'];
$response = $new('  Zoe@Example.TEST ', $profile);
$zoe = $newId($response);
$saved = $row($zoe) ?: [];
$wrong = array_filter(array_keys($profile), fn($key) => ( $saved[$key] ?? null ) != $profile[$key]);
tCheck('Neuer Superadmin: alle Angaben gespeichert', $zoe > 0 && !$wrong, $wrong ?: $brief($response));
tCheck('Zuordnung: Typ, Status, angelegt von, ohne Gruppe und Mandant', [$saved['email'], $saved['type'], $saved['status'], $saved['valid'], $saved['createdBy'], $saved['groupId'], $saved['clientId'], $saved['deleted'], $saved['verified']] == ['zoe@example.test', 'superadmin', 'active', 'permanent', $superUgc, null, null, null, null], $saved);
tCheck('Version 1, eigener Vorschau-Schlüssel', $saved['version'] == 1 && strlen((string)$saved['previewKey']) === 100);
$mail = $newMails();
tCheck('Einladung verschickt', $tokens($zoe, 'invite') === 1 && preg_match('~password/\?token=(\w+)~', $mail, $m) === 1, $mail);
tCheck('Hinweis erscheint einmal', $shows($super("superadmin/?id=$zoe"), 'Die Einladung wurde an zoe@example.test verschickt.') && !$shows($super("superadmin/?id=$zoe"), 'Die Einladung wurde an'));
$old = $m[1] ?? '';
$response = $press('invite', $zoe);
preg_match('~password/\?token=(\w+)~', $newMails(), $m);
tCheck('Einladung erneut senden: neuer Link', ( $m[1] ?? $old ) !== $old && $tokens($zoe, 'invite') === 1 && $ends($response, "superadmin/?id=$zoe"), $brief($response));
$path = 'password/?token='. ( $m[1] ?? '' );
$guest = $browser($url);
$newPassword = 'Neu-'. bin2hex(random_bytes(8)) .'!A';
$guest($path, ['password' => $newPassword, 'passwordRepeat' => $newPassword] + ( $form($guest($path)['html'], 'passwordToken') ?? [] ));
$accepted = $row($zoe)['verified'] == 1 && password_verify($newPassword, $row($zoe)['password']);
$pdo->exec("UPDATE `cube_user` SET `password` = '$hash' WHERE `email` = 'zoe@example.test'");
tCheck('Einladung angenommen, Anmeldung möglich', $accepted && $canSignIn('zoe@example.test'));
$before = $all();
$press('invite', $zoe);
tCheck('Bestätigter Superadmin erhält keine Einladung', $all() === $before && $newMails() === '');

$id = $newId($new('werte@example.test', ['status' => 'unsinn', 'language' => '999', 'dateFormat' => 'x', 'timeFormat' => 'x', 'type' => 'user', 'group' => '1']));
tCheck('Unbekannte Werte werden ersetzt', array_intersect_key($row($id) ?: [], array_flip(['type', 'status', 'language', 'dateFormat', 'timeFormat', 'groupId'])) == ['type' => 'superadmin', 'status' => 'inactive', 'language' => 1, 'dateFormat' => 'Y-m-d', 'timeFormat' => '12h', 'groupId' => null], $row($id));

/* 2. Eingabefehler */

$bert = $add('bert');
$pending = $add('vorgemerkt', [], ['emailPending' => 'bald@example.test']);
$trashed = $add('entsorgt', ['deleted' => 1]);
$newMails();
$before = $all();
$long = fn(int $length) => str_repeat('ä', $length);
$common = [
    'Vorname leer'          => [['firstname' => ' '], 'Der Vorname darf nicht leer sein.'],
    'Vorname als Liste'     => [['firstname' => ['x']], 'Der Vorname darf nicht leer sein.'],
    'Nachname leer'         => [['lastname' => ''], 'Der Nachname darf nicht leer sein.'],
    'Ort zu lang'           => [['city' => $long(201)], '200 Zeichen'],
    'Hausnummer zu lang'    => [['hnr' => $long(21)], '20 Zeichen'],
    'Befristet ohne Datum'  => [['valid' => 'limited'], 'Start- und/oder Enddatum'],
    'Ungültiges Startdatum' => [['valid' => 'limited', 'validFrom' => ['date' => '2026-02-31', 'time' => '']], '#19'],
    'Ungültiges Enddatum'   => [['valid' => 'limited', 'validTill' => ['date' => 'x', 'time' => '']], '#20'],
    'Ende vor Beginn'       => [['valid' => 'limited', 'validFrom' => ['date' => '2026-02-02', 'time' => ''], 'validTill' => ['date' => '2026-02-01', 'time' => '']], '#21'],
];
$mails = fn(string $email, ?string $repeat = null) => ['email' => $email, 'emailRepeat' => $repeat ?? $email];
$text = ( function() use ( $site ) { include $site .'admin/lang/de-DE/language.php'; return $lang['user']['error']; } )();
$found = fn(array $response, string $error) => $response['code'] === 200 && $shows($response, $error[0] === '#' ? $text[(int)substr($error, 1)] : $error);
foreach( $common + [
    'E-Mail leer'                  => [$mails(''), '#10'],
    'Wiederholung falsch'          => [$mails('a@example.test', 'b@example.test'), '#1'],
    'E-Mail ungültig'              => [$mails('keine-adresse'), '#2'],
    'E-Mail zu lang'               => [$mails(str_repeat('a', 190) .'@example.test'), '200 Zeichen'],
    'E-Mail eines Superadmins'     => [$mails('BERT@example.test'), '#11'],
    'E-Mail eines Benutzers'       => [$mails('admin@example.test'), '#11'],
    'E-Mail im Papierkorb'         => [$mails('entsorgt@example.test'), '#11'],
    'E-Mail schon vorgemerkt'      => [$mails('bald@example.test'), '#11'],
] as $name => [$values, $error] ) {
    tCheck("Neu: $name", $found($response = $new('neu@example.test', $values), $error), $brief($response));
}
$mails = fn(string $email, ?string $repeat = null) => ['emailNew' => $email, 'emailNewRepeat' => $repeat ?? $email];
foreach( $common + [
    'Wiederholung falsch'     => [$mails('a@example.test', ''), '#15'],
    'E-Mail ungültig'         => [$mails('keine-adresse'), '#16'],
    'E-Mail eines Benutzers'  => [$mails('admin@example.test'), '#17'],
    'E-Mail schon vorgemerkt' => [$mails('bald@example.test'), '#17'],
] as $name => [$values, $error] ) {
    tCheck("Bearbeiten: $name", $found($response = $edit($bert, $values), $error), $brief($response));
}
tCheck('Falscher Hash speichert nicht', $shows($edit($bert, ['firstname' => 'Falsch'], ['hash' => 'x']), 'value="Falsch"') && $shows($new('neu@example.test', [], ['hash' => 'x']), 'value="neu@example.test"'));
tCheck('Falscher Hash: neue E-Mail-Adresse nicht übernehmen', !str_contains($edit($bert, $mails('dieb@example.test'), ['hash' => 'x'])['html'], 'dieb@example.test'));
$edit($bert, ['firstname' => 'Falsch'], ['id' => (string)$zoe]);
tCheck('Nichts davon gespeichert oder verschickt', $all() === $before && $newMails() === '');

/* 3. Bearbeiten */

$version = $row($bert)['version'];
$edit($bert);
tCheck('Unverändert gespeichert: Version bleibt, geändert von', $row($bert)['version'] == $version && $row($bert)['changedBy'] == $superUgc && $row($bert)['changed'] !== null);
$response = $edit($bert, ['city' => 'Ulm']);
tCheck('Profil geändert: Version steigt', $row($bert)['city'] === 'Ulm' && $row($bert)['version'] == $version + 1 && $ends($response, "superadmin/?id=$bert"), $brief($response));
$edit($bert, ['status' => 'inactive']);
tCheck('Status geändert: Version steigt, keine Anmeldung mehr', $row($bert)['status'] === 'inactive' && $row($bert)['version'] == $version + 2 && !$canSignIn('bert@example.test'));
$edit($bert, ['status' => 'active', 'valid' => 'limited', 'validFrom' => ['date' => '01.05.2020', 'time' => '08:30'], 'validTill' => ['date' => '2099-06-02', 'time' => '']]);
tCheck('Befristet', [$row($bert)['valid'], $row($bert)['validFrom'], $row($bert)['validTill'], $row($bert)['version']] == ['limited', '2020-05-01 08:30:00', '2099-06-02 00:00:00', $version + 3], $row($bert));
$edit($bert);
tCheck('Frist unverändert: Version bleibt', $row($bert)['version'] == $version + 3 && $row($bert)['validFrom'] === '2020-05-01 08:30:00');
$edit($bert, ['valid' => 'permanent']);
tCheck('Frist aufgehoben', [$row($bert)['valid'], $row($bert)['validFrom'], $row($bert)['validTill']] === ['permanent', null, null]);

$newMails();
$edit($bert, $mails(' bert2@example.test '));
$mail = $newMails();
tCheck('Neue E-Mail-Adresse nur vorgemerkt, Link verschickt', $row($bert)['email'] === 'bert@example.test' && $row($bert)['emailPending'] === 'bert2@example.test' && $tokens($bert, 'emailConfirm') === 1 && str_contains($mail, 'bert2@example.test'), $mail);
tCheck('Hinweis zur neuen Adresse', $shows($super("superadmin/?id=$bert"), 'bert2@example.test'));
$edit($bert, $mails('bert2@example.test'));
tCheck('Vorgemerkte Adresse nochmal eingetragen: neuer Link', $row($bert)['emailPending'] === 'bert2@example.test' && $tokens($bert, 'emailConfirm') === 1 && str_contains($newMails(), 'bert2@example.test'));
$edit($bert, ['removePendingEmail' => '1']);
tCheck('Vorgemerkte Adresse verworfen, Link ungültig', $row($bert)['emailPending'] === null && $tokens($bert, 'emailConfirm') === 0);
$newMails();
$edit($bert, ['sendNewPassword' => '1']);
tCheck('Link für neues Passwort', $tokens($bert, 'passwordReset') === 1 && str_contains($newMails(), 'bert@example.test') && $shows($super("superadmin/?id=$bert"), 'bert@example.test'));

$open = $newId($new('offen@example.test'));
$newMails();
$edit($open, ['sendNewPassword' => '1']);
tCheck('Unbestätigt: Einladung statt Passwort', $tokens($open, 'invite') === 1 && $tokens($open, 'passwordReset') === 0 && substr_count($newMails(), 'password/?token=') >= 1);
$edit($open, $mails('offen2@example.test') + ['sendNewPassword' => '1']);
$mail = $newMails();
tCheck('Unbestätigt: neue Adresse gilt sofort, eine Einladung dorthin', $row($open)['email'] === 'offen2@example.test' && $row($open)['emailPending'] === null && $tokens($open, 'invite') === 1 && count(array_unique(preg_match_all('~token=(\w+)~', $mail, $m) ? $m[1] : [])) === 1 && !str_contains($mail, 'offen@example.test'), $mail);

$pdo->exec("UPDATE `cube_user` SET `version` = NULL WHERE `email` = 'bert@example.test'");
$edit($bert, ['city' => 'Bonn']);
tCheck('Früher angelegtes Konto ohne Version: zählt ab 1', $row($bert)['version'] == 1, $row($bert)['version']);

/* 4. Eigenes Konto und Rechte */

$before = $all();
tCheck('Eigenes Konto nicht bearbeitbar', $ends($super("superadmin/?action=edit&id=$superUgc"), 'dashboard/'));
foreach( ['delete', 'deleteFinal'] as $action ) {
    $delete($action, $superUgc);
    $delete($action, (int)$ugcId);
}
$super('superadmin/?action=delete', ['id' => (string)$bert, 'hash' => 'x', 'submitForm' => '1']);
$super('superadmin/?action=delete', ['id' => (string)$bert] + $sign('delete', $zoe));
$delete('deleteFinal', $bert);
$super('superadmin/?action=clear', ['hash' => 'x']);
tCheck('Eigenes Konto, Benutzer, falscher Hash, nicht im Papierkorb: nichts gelöscht', $all() === $before);
$press('recover', $bert);
$super("superadmin/?id=$bert", ['invite' => '1', 'id' => (string)$bert, 'hash' => 'x']);
tCheck('Aktiven nicht wiederherstellen', $all() === $before);
foreach( ['', "?id=$bert", '?action=new', "?action=edit&id=$bert", '?action=trash'] as $query ) {
    tCheck("Admin ohne Zugriff: superadmin/$query", $ends($request("superadmin/$query"), 'dashboard/'));
}
$request('superadmin/?action=clear', $sign('clear', null, $ugcId));
$request('superadmin/?action=delete', $sign('delete', $bert, $ugcId));
tCheck('Admin löscht nichts', $all() === $before);

/* 5. Papierkorb */

$response = $delete('delete', $zoe);
tCheck('In den Papierkorb', $row($zoe)['deleted'] == 1 && $row($zoe)['changedBy'] == $superUgc && $ends($response, 'superadmin/') && !$canSignIn('zoe@example.test'), $brief($response));
tCheck('Im Papierkorb nicht bearbeitbar', $ends($super("superadmin/?action=edit&id=$zoe"), 'dashboard/'));
$version = (int)$row($bert)['version'];
$delete('delete', $bert);
$response = $press('recover', $bert);
tCheck('Wiederhergestellt, aber inaktiv', [$row($bert)['deleted'], $row($bert)['status']] === [null, 'inactive'] && $row($bert)['version'] == $version + 1 && $ends($response, 'superadmin/'), $brief($response));
$pdo->exec("UPDATE `cube_user` SET `emailPending` = 'zoe@example.test' WHERE `email` = 'vorgemerkt@example.test'");
tCheck('Wiederherstellen: Adresse inzwischen vorgemerkt', $shows($super("superadmin/?id=$zoe", ['recover' => '1'] + $sign('recover', $zoe)), $text[22]) && $row($zoe)['deleted'] == 1);
$userOf = (int)$row($zoe)['userId'];
$response = $delete('deleteFinal', $zoe);
tCheck('Endgültig gelöscht: Zuordnung und Konto', $row($zoe) === false && $one("SELECT COUNT(*) FROM `cube_user` WHERE `id` = $userOf") == 0 && $ends($response, 'superadmin/?action=trash'), $brief($response));

$both = $add('beides', ['deleted' => 1]);
$userOf = (int)$row($both)['userId'];
tInsert($pdo, 'user_group_client', ['userId' => $userOf, 'clientId' => $clientId, 'groupId' => $one("SELECT `groupId` FROM `cube_user_group_client` WHERE `id` = $ugcId"), 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
$deletedUser = tInsert($pdo, 'user_group_client', ['userId' => $row($bert)['userId'], 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent', 'deleted' => 1]);
$response = $super('superadmin/?action=clear', $sign('clear', null));
tCheck('Papierkorb geleert, andere bleiben', $row($trashed) === false && $row($both) === false && $row($bert) !== false && $row($deletedUser) !== false && $ends($response, 'superadmin/'), $brief($response));
tCheck('Konto mit Mandant bleibt, Konto ohne verschwindet', $one("SELECT COUNT(*) FROM `cube_user` WHERE `id` = $userOf") == 1 && $one("SELECT COUNT(*) FROM `cube_user` WHERE `email` = 'entsorgt@example.test'") == 0);

/* 6. Meldungen */

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
