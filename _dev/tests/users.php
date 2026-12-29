<?php

/* Benutzer: anlegen, einladen, bearbeiten, Konten in mehreren Mandanten, Rechte, Papierkorb */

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

$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);
$secondGroup = tInsert($pdo, 'group', ['clientId' => $second, 'name' => 'Fremde Gruppe']);
$addGroup = fn(string $name, array $extra = []) => tInsert($pdo, 'group', $extra + ['clientId' => $clientId, 'name' => $name, 'itemsPerPage' => 25, 'sort' => 'id', 'trash' => 'enabled', 'recoverable' => 30]);
$team = $addGroup('Team');
$guests = $addGroup('Gäste');
$noTrash = $addGroup('Ohne Papierkorb', ['trash' => 'disabled', 'recoverable' => null]);

$byMail = fn(string $email) => $pdo->query('SELECT * FROM `cube_user` WHERE `email` = '. $pdo->quote($email))->fetch();
$row = fn(int $id) => $pdo->query("SELECT u.*, ugc.*, u.`id` AS `userId`, u.`version` AS `version` FROM `cube_user_group_client` ugc JOIN `cube_user` u ON u.`id` = ugc.`userId` WHERE ugc.`id` = $id")->fetch();
// Alle Konten, Zuordnungen und Links, ohne Angaben zur Anmeldung
$all = fn() => [
    $pdo->query('SELECT * FROM `cube_user` ORDER BY `id`')->fetchAll(),
    array_map(fn($row) => array_diff_key($row, array_flip(['ip', 'session', 'lastLogin', 'lastAction'])), $pdo->query('SELECT * FROM `cube_user_group_client` ORDER BY `id`')->fetchAll()),
    $pdo->query('SELECT * FROM `cube_user_token` ORDER BY `id`')->fetchAll(),
];
$newId = fn(array $response) => preg_match('~/user/\?id=(\d+)$~', $response['location'], $m) ? (int)$m[1] : 0;
$ends = fn(array $response, string $path) => $response['code'] === 302 && str_ends_with($response['location'], "/admin/$path");
$update = function(string $table, int $id, array $data) use ( $pdo ): void {
    $pdo->prepare("UPDATE `cube_$table` SET ". implode(', ', array_map(fn($column) => "`$column` = ?", array_keys($data))) .' WHERE `id` = ?')->execute([...array_values($data), $id]);
};

// Formular öffnen, einzelne Angaben ändern und abschicken ($values: Wert null = weglassen)
$submit = function(callable $person, string $path, array $values, array $extra = []) use ( $form ): array {
    $response = $person($path);
    $post = $form($response['html'], 'submitForm');
    if( !$post ) {
        return $response;
    }
    $post['user'] = array_filter(array_replace($post['user'] ?? [], $values), fn($value) => $value !== null);
    return $person($path, array_replace($post, $extra));
};
$edit = fn(callable $person, int $id, array $values = [], array $extra = []) => $submit($person, "user/?action=edit&id=$id", $values, $extra);
$new = fn(callable $person, int $group, string $email, array $values = [], array $extra = []) => $submit($person, "user/?action=new&group=$group",
    $values + ['firstname' => 'Vorname', 'lastname' => 'Nachname', 'email' => $email, 'emailRepeat' => $email, 'status' => 'active'], $extra);

// Konto direkt in der Datenbank anlegen. Rückgabe: ID der Zuordnung
$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'version' => 1];
$add = function(string $name, int $group, array $extra = [], array $user = []) use ( $pdo, $account, $clientId ): int {
    $userId = tInsert($pdo, 'user', $user + $account + ['email' => "$name@example.test", 'firstname' => ucfirst($name), 'lastClient' => $clientId]);
    return tInsert($pdo, 'user_group_client', $extra + ['userId' => $userId, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
};
$signedIn = function(string $email) use ( $browser, $url, $signIn ): callable {
    $person = $browser($url);
    $signIn($person, $email);
    return $person;
};
$canSignIn = fn(string $email) => $signedIn($email)('dashboard/')['code'] === 200;

// Gültigen Formular-Hash selbst berechnen. Damit lassen sich Aktionen abschicken, für die es keinen Knopf gibt
$sign = function(int|string $ugcId, string $action, int $id) use ( $one ): array {
    $_SESSION['sessionId'] = $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = ". (int)$ugcId);
    return ['id' => (string)$id, 'hash' => cbFormHash('user', $action, (string)$id, $ugcId), 'submitForm' => '1'];
};
$act = fn(callable $person, int|string $ugcId, string $action, int $id) => $person("user/?action=$action&". ( $action === 'clear' ? 'group' : 'id' ) ."=$id", $sign($ugcId, $action, $id));
$recover = fn(callable $person, int|string $ugcId, int $id) => $person("user/?id=$id", $sign($ugcId, 'recover', $id));

/* 1. Benutzer anlegen und Einladung annehmen */

$profile = ['firstname' => 'Zoë', 'lastname' => 'O\'Neil <b>', 'organization' => 'Firma & Co', 'department' => 'Abteilung', 'position' => 'Leitung', 'street' => 'Straße', 'hnr' => '5a', 'postalCode' => '01234', 'city' => 'Köln', 'phone' => '+49 1', 'language' => '1', 'dateFormat' => 'm/d/Y', 'timeFormat' => '12h'];
$response = $new($request, $team, '  Zoe@Example.TEST ', $profile);
$zoe = $newId($response);
$saved = $row($zoe) ?: [];
$wrong = array_filter(array_keys($profile), fn($key) => ( $saved[$key] ?? null ) != $profile[$key]);
tCheck('Neuer Benutzer: alle Angaben gespeichert', $zoe > 0 && !$wrong, $wrong ?: $brief($response));
tCheck('E-Mail-Adresse klein und ohne Leerzeichen', ( $saved['email'] ?? '' ) === 'zoe@example.test');
tCheck('Zuordnung: Gruppe, Mandant, Typ, Status, angelegt von', [$saved['groupId'], $saved['clientId'], $saved['type'], $saved['status'], $saved['valid'], $saved['createdBy'], $saved['deleted']] == [$team, $clientId, 'user', 'active', 'permanent', $ugcId, null], $saved);
tCheck('Noch nicht bestätigt, Version 1, eigener Vorschau-Schlüssel', $saved['verified'] === null && $saved['version'] == 1 && strlen($saved['previewKey']) === 100);
$mail = $newMails();
tCheck('Einladung verschickt', $one("SELECT COUNT(*) FROM `cube_user_token` WHERE `type` = 'invite' AND `userId` = {$saved['userId']}") == 1 && preg_match('~password/\?token=(\w+)~', $mail, $m) === 1, $mail);
$response = $request("user/?id=$zoe");
tCheck('Hinweis zur Einladung und Benutzer in der Übersicht', $shows($response, 'Die Einladung wurde an zoe@example.test verschickt.') && $shows($request("user/?group=$team"), 'O\'Neil <b>'), $brief($response));
tCheck('Vor dem Annehmen keine Anmeldung', !$canSignIn('zoe@example.test'));
tCheck('Leeres Passwort hilft nicht', ( function() use ( $browser, $url, $form ) {
    $person = $browser($url);
    $person('', ['email' => 'zoe@example.test', 'password' => ''] + $form($person('')['html'], 'loginToken'));
    return $person('dashboard/')['code'] === 302;
} )());

$old = $m[1];
$act($request, $ugcId, 'invite', $zoe);
preg_match('~password/\?token=(\w+)~', $newMails(), $m);
$guest = $browser($url);
tCheck('Einladung erneut senden: neuer Link, alter ungültig', ( $m[1] ?? $old ) !== $old && $form($guest("password/?token=$old")['html'], 'passwordToken') === null && $one("SELECT COUNT(*) FROM `cube_user_token` WHERE `userId` = {$saved['userId']}") == 1);
$path = 'password/?token='. $m[1];
$newPassword = 'Neu-'. bin2hex(random_bytes(8)) .'!A';
$guest($path, ['password' => $newPassword, 'passwordRepeat' => $newPassword] + ( $form($guest($path)['html'], 'passwordToken') ?? [] ));
tCheck('Einladung angenommen: bestätigt, Passwort gesetzt, Link verbraucht', $row($zoe)['verified'] == 1 && password_verify($newPassword, $row($zoe)['password']) && $one("SELECT COUNT(*) FROM `cube_user_token` WHERE `userId` = {$saved['userId']}") == 0);
$update('user', $saved['userId'], ['password' => $hash]);
tCheck('Danach Anmeldung möglich', $canSignIn('zoe@example.test'));
$before = $all();
$act($request, $ugcId, 'invite', $zoe);
tCheck('Bestätigter Benutzer erhält keine Einladung', $all() === $before && $newMails() === '');

$id = $newId($new($request, $team, 'admin2@example.test', ['type' => 'admin', 'status' => 'inactive']));
tCheck('Admin legt Admin an, Status inaktiv', $row($id)['type'] === 'admin' && $row($id)['status'] === 'inactive');
$id = $newId($new($request, $team, 'super2@example.test', ['type' => 'superadmin', 'status' => 'unsinn', 'language' => '999', 'dateFormat' => 'x', 'timeFormat' => 'x']));
tCheck('Typ Superadmin und unbekannte Werte werden ersetzt', array_intersect_key($row($id), array_flip(['type', 'status', 'language', 'dateFormat', 'timeFormat'])) == ['type' => 'user', 'status' => 'inactive', 'language' => 1, 'dateFormat' => 'Y-m-d', 'timeFormat' => '12h'], $row($id));

/* 2. Eingabefehler */

$long = fn(int $length) => str_repeat('ä', $length);
$common = [
    'Vorname leer'            => [['firstname' => ''], 'Der Vorname darf nicht leer sein.'],
    'Vorname nur Leerzeichen' => [['firstname' => '  '], 'Der Vorname darf nicht leer sein.'],
    'Vorname als Liste'       => [['firstname' => ['x']], 'Der Vorname darf nicht leer sein.'],
    'Nachname leer'           => [['lastname' => ''], 'Der Nachname darf nicht leer sein.'],
    'Befristet ohne Datum'    => [['valid' => 'limited'], 'Bitte geben Sie ein Start- und/oder Enddatum'],
    'Falsches Startdatum'     => [['valid' => 'limited', 'validFrom' => ['date' => '2026-02-31', 'time' => '']], 'ab wann der Status gültig ist.'],
    'Falsches Enddatum'       => [['valid' => 'limited', 'validTill' => ['date' => 'morgen', 'time' => '']], 'bis wann der Status gültig ist.'],
    'Ende vor Anfang'         => [['valid' => 'limited', 'validFrom' => ['date' => '2026-05-02', 'time' => '10:00'], 'validTill' => ['date' => '2026-05-02', 'time' => '09:59']], 'Das Ablaufdatum des Status darf nicht vor dem Startdatum liegen.'],
];
$limits = ['firstname' => 200, 'lastname' => 200, 'organization' => 200, 'department' => 200, 'position' => 200, 'street' => 200, 'hnr' => 20, 'postalCode' => 20, 'city' => 200, 'phone' => 100];
foreach( $limits as $name => $limit ) {
    $common["$name zu lang"] = [[$name => $long($limit + 1)], "darf max. $limit Zeichen haben."];
}
$emails = [
    'E-Mail leer'              => [['email' => ' '], 'Bitte geben Sie eine E-Mail-Adresse ein.'],
    'Wiederholung falsch'      => [['emailRepeat' => 'neu2@example.test'], 'Ihre E-Mail-Adresse stimmt nicht mit der Wiederholung überein.'],
    'E-Mail ungültig'          => [['email' => 'neu@', 'emailRepeat' => 'neu@'], 'Die E-Mail-Adresse in ungültig.'],
    'E-Mail zu lang'           => [['email' => str_repeat('a', 190) .'@example.test', 'emailRepeat' => str_repeat('a', 190) .'@example.test'], 'darf max. 200 Zeichen haben.'],
    'E-Mail schon vergeben'    => [['email' => 'ZOE@example.test', 'emailRepeat' => 'zoe@example.test'], 'Die E-Mail-Adresse wird bereits verwendet.'],
    'Adresse eines Superadmins' => [['email' => 'super@example.test', 'emailRepeat' => 'super@example.test'], 'Die E-Mail-Adresse wird bereits verwendet.'],
];
foreach( $common + $emails as $label => [$values, $message] )
{
    $before = $all();
    $response = $new($request, $team, 'neu@example.test', $values + ['city' => 'Eingabe bleibt']);
    $kept = $form($response['html'], 'submitForm')['user'] ?? [];
    tCheck("Neu, $label: Meldung, nichts gespeichert", $response['code'] === 200 && $shows($response, $message) && $all() === $before && ( isset($values['city']) || ( $kept['city'] ?? '' ) === 'Eingabe bleibt' ), $brief($response));
}
foreach( $common as $label => [$values, $message] )
{
    $before = $all();
    $response = $edit($request, $zoe, $values);
    tCheck("Bearbeiten, $label: Meldung, nichts gespeichert", $response['code'] === 200 && $shows($response, $message) && $all() === $before, $brief($response));
}
$maximum = array_map($long, $limits);
$id = $newId($response = $new($request, $team, 'lang@example.test', $maximum));
tCheck('Längste erlaubte Angaben (Umlaute zählen einfach)', $id > 0 && array_intersect_key($row($id), $maximum) == $maximum, $brief($response));

$limited = ['valid' => 'limited', 'validFrom' => ['date' => '2026-05-02', 'time' => '10:15'], 'validTill' => ['date' => '2099-05-03', 'time' => '']];
$id = $newId($new($request, $team, 'frist@example.test', $limited));
tCheck('Befristeter Zugang gespeichert', [$row($id)['valid'], $row($id)['validFrom'], $row($id)['validTill']] === ['limited', '2026-05-02 10:15:00', '2099-05-03 00:00:00'], $row($id));
$edit($request, $id);
tCheck('Unverändert speichern: Frist bleibt', [$row($id)['valid'], $row($id)['validFrom'], $row($id)['validTill']] === ['limited', '2026-05-02 10:15:00', '2099-05-03 00:00:00'], $row($id));
$edit($request, $id, ['valid' => 'permanent']);
tCheck('Wieder dauerhaft: Frist entfernt', [$row($id)['valid'], $row($id)['validFrom'], $row($id)['validTill']] === ['permanent', null, null]);

/* 3. Bearbeiten */

$before = $row($zoe);
$response = $edit($request, $zoe);
$same = array_diff_key($before, array_flip(['changed', 'changedBy', 'ip', 'session', 'lastLogin', 'lastAction']));
tCheck('Unverändert speichern: Angaben und Version bleiben', $newId($response) === $zoe && array_intersect_key($row($zoe), $same) === $same && $row($zoe)['changedBy'] == $ugcId, $brief($response));
$edit($request, $zoe, ['city' => 'Bonn', 'phone' => '', 'status' => 'inactive', 'type' => 'admin', 'group' => (string)$guests]);
tCheck('Angaben, Status, Typ und Gruppe ändern', array_intersect_key($row($zoe), array_flip(['city', 'phone', 'status', 'type', 'groupId'])) == ['city' => 'Bonn', 'phone' => null, 'status' => 'inactive', 'type' => 'admin', 'groupId' => $guests], $row($zoe));
tCheck('Änderung am Konto erhöht die Version', $row($zoe)['version'] == $before['version'] + 1);
tCheck('Inaktiv: keine Anmeldung', !$canSignIn('zoe@example.test'));
$edit($request, $zoe, ['status' => 'active', 'type' => 'superadmin', 'group' => (string)$secondGroup]);
tCheck('Kein Superadmin, keine fremde Gruppe', $row($zoe)['type'] === 'user' && $row($zoe)['groupId'] == $guests);
$edit($request, $zoe, ['group' => (string)$team]);

$newMails();
$before = $row((int)$ugcId);
$edit($request, (int)$ugcId, ['firstname' => 'Ada', 'status' => 'inactive', 'type' => 'user', 'group' => (string)$guests, 'emailNew' => 'ich@example.test', 'emailNewRepeat' => 'ich@example.test', 'sendNewPassword' => '1']);
$after = $row((int)$ugcId);
tCheck('Eigenes Konto: Name änderbar, Status, Typ, Gruppe und E-Mail nicht', $after['firstname'] === 'Ada' && [$after['status'], $after['type'], $after['groupId'], $after['email'], $after['emailPending']] === [$before['status'], $before['type'], $before['groupId'], $before['email'], null] && $newMails() === '', $after);

$before = $all();
$edit($request, $zoe, ['city' => 'Hash'], ['hash' => 'x']);
$edit($request, $zoe, ['city' => 'Hash'], ['hash' => ['x']]);
$edit($request, $zoe, ['city' => 'Hash'], ['id' => (string)$id]);
$response = $new($request, $team, 'hash@example.test', ['city' => 'Eingabe bleibt'], ['hash' => 'x']);
tCheck('Falscher Hash oder andere ID: nichts gespeichert, Eingaben bleiben', $all() === $before && $shows($response, 'Formular ist abgelaufen') && str_contains($response['html'], 'Eingabe bleibt'), $brief($response));

/* 4. E-Mail-Adresse und Passwort durch den Admin */

foreach( [
    'Wiederholung falsch' => [['emailNew' => 'a@example.test', 'emailNewRepeat' => 'b@example.test'], 'Ihre neue E-Mail-Adresse stimmt nicht mit der Wiederholung überein.'],
    'nur Wiederholung'    => [['emailNewRepeat' => 'b@example.test'], 'Ihre neue E-Mail-Adresse stimmt nicht mit der Wiederholung überein.'],
    'ungültig'            => [['emailNew' => 'a@', 'emailNewRepeat' => 'a@'], 'Die neue E-Mail-Adresse in ungültig.'],
    'vergeben'            => [['emailNew' => 'LANG@example.test', 'emailNewRepeat' => 'lang@example.test'], 'Die neue E-Mail-Adresse wird bereits verwendet.'],
] as $label => [$values, $message] )
{
    $before = $all();
    $response = $edit($request, $zoe, $values);
    tCheck("Neue E-Mail, $label: abgelehnt", $shows($response, $message) && $all() === $before, $brief($response));
}
$newMails();
$edit($request, $zoe, ['emailNew' => ' Zoe.Neu@example.test ', 'emailNewRepeat' => 'zoe.neu@example.test']);
$mail = $newMails();
tCheck('Bestätigtes Konto: neue Adresse nur vorgemerkt, Link verschickt', [$row($zoe)['email'], $row($zoe)['emailPending']] === ['zoe@example.test', 'zoe.neu@example.test'] && $one("SELECT COUNT(*) FROM `cube_user_token` WHERE `type` = 'emailConfirm' AND `userId` = {$saved['userId']}") == 1 && str_contains($mail, 'zoe.neu@example.test'), $mail);
$before = $all();
tCheck('Vorgemerkte Adresse gilt als vergeben', $shows($new($request, $team, 'zoe.neu@example.test'), 'Die E-Mail-Adresse wird bereits verwendet.') && $shows($edit($request, $id, ['emailNew' => 'zoe.neu@example.test', 'emailNewRepeat' => 'zoe.neu@example.test']), 'Die neue E-Mail-Adresse wird bereits verwendet.') && $all() === $before);
$edit($request, $zoe, ['removePendingEmail' => '1']);
tCheck('Änderung abbrechen: Vormerkung und Link entfernt', $row($zoe)['emailPending'] === null && $one("SELECT COUNT(*) FROM `cube_user_token` WHERE `userId` = {$saved['userId']}") == 0);

$newMails();
$edit($request, $id, ['emailNew' => 'frist.neu@example.test', 'emailNewRepeat' => 'frist.neu@example.test']);
$mail = $newMails();
tCheck('Unbestätigtes Konto: Adresse sofort ersetzt, neue Einladung', [$row($id)['email'], $row($id)['emailPending']] === ['frist.neu@example.test', null] && str_contains($mail, 'frist.neu@example.test') && str_contains($mail, 'password/?token='), $mail);

$edit($request, $zoe, ['sendNewPassword' => '1']);
$mail = $newMails();
tCheck('Neues Passwort schicken: Link, altes Passwort bleibt gültig', $one("SELECT COUNT(*) FROM `cube_user_token` WHERE `type` = 'passwordReset' AND `userId` = {$saved['userId']}") == 1 && str_contains($mail, 'password/?token=') && $canSignIn('zoe@example.test'), $mail);

/* 5. Konto in mehreren Mandanten */

$userOther = tInsert($pdo, 'user', $account + ['email' => 'olga@example.test', 'firstname' => 'Olga', 'city' => 'Ulm']);
$foreignUgc = tInsert($pdo, 'user_group_client', ['userId' => $userOther, 'groupId' => $secondGroup, 'clientId' => $second, 'type' => 'admin', 'status' => 'active', 'valid' => 'permanent']);
$update('user', $userOther, ['emailPending' => 'fremd@example.test']);
tInsert($pdo, 'user_token', ['userId' => $userOther, 'type' => 'emailConfirm', 'tokenHash' => hash('sha256', 'x'), 'expires' => date('Y-m-d H:i:s', time() + 86400), 'created' => date('Y-m-d H:i:s'), 'createdBy' => $ugcId]);
$foreignRow = $row($foreignUgc);

tCheck('Benutzer eines anderen Mandanten nicht erreichbar', $ends($request("user/?id=$foreignUgc"), 'dashboard/') && $ends($request("user/?action=edit&id=$foreignUgc"), 'dashboard/') && $ends($request("user/?group=$secondGroup"), 'dashboard/'));
$olga = $newId($response = $new($request, $team, 'olga@example.test', ['firstname' => 'Falsch', 'city' => 'Falsch']));
$mail = $newMails();
tCheck('Vorhandenes Konto wird verknüpft, nicht verändert', $olga > 0 && $row($olga)['userId'] == $userOther && [$row($olga)['firstname'], $row($olga)['city'], $row($olga)['password']] === ['Olga', 'Ulm', $hash] && $one("SELECT COUNT(*) FROM `cube_user` WHERE `email` = 'olga@example.test'") == 1, $brief($response));
tCheck('Hinweis statt Einladung', str_contains($mail, 'weiteren Mandanten') && !str_contains($mail, 'password/?token='), $mail);
tCheck('Fremd angestoßene E-Mail-Änderung wird verworfen', $row($olga)['emailPending'] === null && $one("SELECT COUNT(*) FROM `cube_user_token` WHERE `userId` = $userOther") == 0);

$response = $request("user/?action=edit&id=$olga");
tCheck('Formular sperrt Profil und E-Mail', $shows($response, 'Dieses Konto wird auch in einem anderen Mandanten verwendet.') && !str_contains($response['html'], 'name="user[emailNew]"') && !isset($form($response['html'], 'submitForm')['user']['firstname']));
$before = $row($olga);
$edit($request, $olga, ['firstname' => 'Falsch', 'city' => 'Falsch', 'emailNew' => 'dieb@example.test', 'emailNewRepeat' => 'dieb@example.test', 'removePendingEmail' => '1', 'status' => 'inactive', 'type' => 'admin', 'group' => (string)$guests]);
$after = $row($olga);
tCheck('Direkt geschickt: Konto bleibt, Status, Typ und Gruppe sind änderbar', [$after['firstname'], $after['city'], $after['email'], $after['emailPending'], $after['version']] === [$before['firstname'], $before['city'], $before['email'], null, $before['version']] && [$after['status'], $after['type'], $after['groupId']] == ['inactive', 'admin', $guests], $after);
tCheck('Zuordnung im anderen Mandanten unverändert', array_intersect_key($row($foreignUgc), array_flip(['status', 'type', 'groupId', 'changed', 'deleted'])) === array_intersect_key($foreignRow, array_flip(['status', 'type', 'groupId', 'changed', 'deleted'])));

$super = $signedIn('super@example.test');
$edit($super, $olga, ['firstname' => 'Olga Neu', 'status' => 'active']);
tCheck('Superadmin ändert auch das Profil', $row($olga)['firstname'] === 'Olga Neu' && $row($olga)['status'] === 'active', $row($olga));

$superUgc = (int)$one("SELECT `id` FROM `cube_user_group_client` WHERE `type` = 'superadmin'");
$before = $all();
$request("user/?id=$superUgc");
$edit($request, $superUgc, ['firstname' => 'Falsch']);
foreach( ['delete', 'deleteFinal'] as $action ) {
    $act($request, $ugcId, $action, $superUgc);
}
tCheck('Superadmin für Admins nicht erreichbar', $ends($request("user/?id=$superUgc"), 'dashboard/') && $all() === $before);

/* 6. Löschen, wiederherstellen, endgültig löschen */

$zoeUser = (int)$row($zoe)['userId'];
$before = $all();
$request("user/?action=delete&id=$zoe", ['id' => (string)$zoe, 'hash' => 'x']);
$request("user/?action=delete&id=$zoe", $sign($ugcId, 'edit', $zoe));
$request("user/?action=delete&id=$zoe", $sign($ugcId, 'delete', $olga));
$act($request, $ugcId, 'deleteFinal', $zoe);
$act($request, $ugcId, 'delete', (int)$ugcId);
$act($request, $ugcId, 'delete', $foreignUgc);
tCheck('Falscher Hash, falsche ID, eigenes und fremdes Konto: nichts gelöscht', $all() === $before);

$member = $signedIn('zoe@example.test');
$response = $act($request, $ugcId, 'delete', $zoe);
tCheck('In den Papierkorb', $row($zoe)['deleted'] == 1 && $ends($response, "user/?group=$team") && !$shows($request("user/?group=$team"), 'Zoë') && $shows($request("user/?action=trash&group=$team"), 'Zoë'), $brief($response));
tCheck('Sofort abgemeldet, keine neue Anmeldung', $member('dashboard/')['code'] === 302 && !$canSignIn('zoe@example.test'));
tCheck('Im Papierkorb nicht bearbeitbar', $ends($request("user/?action=edit&id=$zoe"), 'user/'));
tCheck('Neu anlegen verweist auf den Papierkorb', $shows($new($request, $team, 'zoe@example.test'), 'liegt im Papierkorb'));
$version = $row($zoe)['version'];
$response = $recover($request, $ugcId, $zoe);
tCheck('Wiederhergestellt, aber inaktiv', [$row($zoe)['deleted'], $row($zoe)['status'], $row($zoe)['valid']] === [null, 'inactive', 'permanent'] && $row($zoe)['version'] == $version + 1 && $ends($response, "user/?group=$team"), $brief($response));

$act($request, $ugcId, 'delete', $zoe);
$act($request, $ugcId, 'deleteFinal', $zoe);
tCheck('Endgültig gelöscht: Zuordnung und Konto', $row($zoe) === false && $one("SELECT COUNT(*) FROM `cube_user` WHERE `id` = $zoeUser") == 0);
$act($request, $ugcId, 'delete', $olga);
$act($request, $ugcId, 'deleteFinal', $olga);
tCheck('Konto mit anderem Mandanten bleibt bestehen', $row($olga) === false && ( $row($foreignUgc)['email'] ?? '' ) === 'olga@example.test');

$direct = $add('direkt', $noTrash);
$act($request, $ugcId, 'delete', $direct);
tCheck('Gruppe ohne Papierkorb: sofort gelöscht', $row($direct) === false && $byMail('direkt@example.test') === false);

$trashedAdmin = $add('altadmin', $team, ['deleted' => 1, 'type' => 'admin']);
$trashedUser = $add('altuser', $team, ['deleted' => 1]);
$otherGroup = $add('altgast', $guests, ['deleted' => 1]);
$shared = tInsert($pdo, 'user_group_client', ['userId' => $userOther, 'groupId' => $team, 'clientId' => $clientId, 'type' => 'user', 'deleted' => 1]);

/* 7. Benutzer ohne Admin-Status: nur mit Recht für die Gruppe */

$member = function(string $name, array $rights) use ( $pdo, $clientId, $add, $signedIn, $team ): array {
    $role = tInsert($pdo, 'role', ['clientId' => $clientId, 'name' => "Rolle $name"] + array_map(fn($groups) => json_encode(array_map('strval', $groups)), $rights));
    $group = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => "Gruppe $name", 'roleId' => $role]);
    $id = $add($name, $group);
    return [$signedIn("$name@example.test"), $id];
};
// Was gelingt? Alles wird direkt mit gültigem Hash abgeschickt, auch wenn es keinen Knopf gibt
$attempts = function(callable $person, int $ugc, string $name, array $target = []) use ( $add, $team, $row, $act, $recover, $sign, $edit, $byMail, $request, $update, $brief ): array {
    $id = $add("ziel-$name", $team, $target);
    $done = [];
    if( $person("user/?id=$id")['code'] === 200 ) {
        $done[] = 'ansehen';
    }
    $person("user/?action=edit&id=$id", $sign($ugc, 'edit', $id) + ['user' => ['firstname' => 'Geändert', 'lastname' => 'x', 'status' => 'active', 'language' => '1', 'type' => 'admin']]);
    if( $row($id)['firstname'] === 'Geändert' ) {
        $done[] = 'bearbeiten';
    }
    if( $row($id)['type'] !== ( $target['type'] ?? 'user' ) ) {
        $done[] = 'TYP GEÄNDERT';
    }
    if( !isset($target['type']) ) {
        $person("user/?action=new&group=$team", $sign($ugc, 'new', $team) + ['user' => ['firstname' => 'x', 'lastname' => 'x', 'language' => '1', 'email' => "von-$name@example.test", 'emailRepeat' => "von-$name@example.test", 'type' => 'admin']]);
        if( $created = $byMail("von-$name@example.test") ) {
            $done[] = 'anlegen';
        }
    }
    $act($person, $ugc, 'delete', $id);
    if( $row($id)['deleted'] == 1 ) {
        $done[] = 'löschen';
    }
    $update('user_group_client', $id, ['deleted' => 1]);
    $recover($person, $ugc, $id);
    if( $row($id)['deleted'] === null ) {
        $done[] = 'wiederherstellen';
    }
    $update('user_group_client', $id, ['deleted' => 1]);
    $act($person, $ugc, 'deleteFinal', $id);
    if( $row($id) === false ) {
        $done[] = 'endgültig löschen';
    }
    return $done;
};
$everything = ['groupView' => [$team], 'groupEdit' => [$team], 'groupNew' => [$team], 'groupDelete' => [$team], 'groupDeleteOwn' => [$team]];
foreach( [
    'keine'      => [[], []],
    'ohnesehen'  => [array_diff_key($everything, ['groupView' => 0]), []],
    'nurandere'  => [array_map(fn() => [$guests], $everything), []],
    'sehen'      => [['groupView' => [$team]], ['ansehen']],
    'bearbeiten' => [['groupView' => [$team], 'groupEdit' => [$team]], ['ansehen', 'bearbeiten']],
    'anlegen'    => [['groupView' => [$team], 'groupNew' => [$team]], ['ansehen', 'anlegen', 'wiederherstellen']],
    'loeschen'   => [['groupView' => [$team], 'groupDelete' => [$team]], ['ansehen', 'löschen', 'endgültig löschen']],
    'eigene'     => [['groupView' => [$team], 'groupDeleteOwn' => [$team]], ['ansehen']],
    'alles'      => [$everything, ['ansehen', 'bearbeiten', 'anlegen', 'löschen', 'wiederherstellen', 'endgültig löschen']],
] as $name => [$rights, $expected] )
{
    [$person, $personUgc] = $member($name, $rights);
    $done = $attempts($person, $personUgc, $name);
    tCheck("Rechte „{$name}“: ". ( implode(', ', $expected) ?: 'kein Zugriff' ), $done === $expected, $done);
    if( $name === 'eigene' ) {
        $done = $attempts($person, $personUgc, 'selbst', ['createdBy' => $personUgc]);
        tCheck('Selbst angelegte Benutzer löschen', $done === ['ansehen', 'löschen', 'endgültig löschen'], $done);
    }
    if( in_array($name, ['anlegen', 'alles']) ) {
        $type = $one("SELECT ugc.`type` FROM `cube_user_group_client` ugc JOIN `cube_user` u ON u.`id` = ugc.`userId` WHERE u.`email` = 'von-$name@example.test'");
        tCheck("Rechte „{$name}“: legt nur Benutzer an, keine Admins", $type === 'user', $type);
    }
}
// $person hat jetzt alle Rechte für die Gruppe
$done = $attempts($person, $personUgc, 'chef', ['type' => 'admin']);
tCheck('Admins in der Gruppe sind auch mit allen Rechten geschützt', $done === ['ansehen'], $done);

$moved = $add('umzug', $team);
$edit($person, $moved, ['group' => (string)$guests]);
$stays = $row($moved)['groupId'] == $team;
$pdo->exec("UPDATE `cube_role` SET `groupNew` = '[\"$team\",\"$guests\"]' WHERE `name` = 'Rolle alles'");
$edit($person, $moved, ['group' => (string)$guests]);
tCheck('Nicht in eine Gruppe verschieben, die man nicht sehen darf', $row($moved)['groupId'] == $team, $row($moved)['groupId']);
$pdo->exec("UPDATE `cube_role` SET `groupView` = '[\"$team\",\"$guests\"]' WHERE `name` = 'Rolle alles'");
$edit($person, $moved, ['group' => (string)$guests]);
tCheck('In andere Gruppe verschieben nur mit dem Recht, dort Benutzer anzulegen', $stays && $row($moved)['groupId'] == $guests, $row($moved)['groupId']);

$act($person, $personUgc, 'clear', $guests);
$kept = $row($otherGroup) !== false;
$act($person, $personUgc, 'clear', $team);
tCheck('Papierkorb leeren: nur in der erlaubten Gruppe, Admins bleiben', $kept && $row($trashedUser) === false && $byMail('altuser@example.test') === false && $row($trashedAdmin) !== false && $row($otherGroup) !== false);
tCheck('Papierkorb leeren: Konto mit anderem Mandanten bleibt', $row($shared) === false && ( $row($foreignUgc)['email'] ?? '' ) === 'olga@example.test');
$act($request, $ugcId, 'clear', $team);
tCheck('Admin leert den Papierkorb ganz', $row($trashedAdmin) === false && $byMail('altadmin@example.test') === false);

/* 8. Datenbankfehler: alles oder nichts */

$broken = function(string $label, string $table, string $event, callable $action) use ( $pdo, $all, $shows, $brief ): void {
    $before = $all();
    $pdo->exec("CREATE TRIGGER `testfehler` BEFORE $event ON `cube_$table` FOR EACH ROW BEGIN IF ". ( $event === 'UPDATE' && $table === 'user_group_client' ? 'NEW.`status` != OLD.`status`' : 'TRUE' ) ." THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'; END IF; END");
    $response = $action();
    $pdo->exec('DROP TRIGGER `testfehler`');
    tCheck("$label: Meldung, nichts gespeichert", $shows($response, 'Ein technischer Fehler ist aufgetreten.') && $all() === $before, $brief($response));
};
$broken('Anlegen, Konto scheitert', 'user', 'INSERT', fn() => $new($request, $team, 'kaputt@example.test'));
$broken('Anlegen, Zuordnung scheitert', 'user_group_client', 'INSERT', fn() => $new($request, $team, 'kaputt@example.test'));
$broken('Bearbeiten, Konto scheitert', 'user', 'UPDATE', fn() => $edit($request, $moved, ['firstname' => 'Kaputt', 'status' => 'inactive']));
$broken('Bearbeiten, Zuordnung scheitert', 'user_group_client', 'UPDATE', fn() => $edit($request, $moved, ['firstname' => 'Kaputt', 'status' => 'inactive']));

/* 9. Auswahl der Gruppen beim Verschieben */

$child = $addGroup('Untergruppe', ['parentId' => $team, 'depth' => 2]);
$other = $addGroup('Andere Gruppe');
$mayMove = fn(int ...$groups) => $pdo->prepare("UPDATE `cube_role` SET `groupView` = ?, `groupNew` = ? WHERE `name` = 'Rolle alles'")->execute([json_encode(array_map('strval', [$team, $guests, $child, $other])), json_encode(array_map('strval', $groups))]);
$offered = function(int $id) use ( $person ): array {
    preg_match('~<select[^>]*name="user\[group\]"[^>]*>(.*?)</select>~s', $person("user/?action=edit&id=$id")['html'], $m);
    preg_match_all('/value="(\d+)"/', $m[1] ?? '', $options);
    preg_match('/value="(\d+)" selected/', $m[1] ?? '', $selected);
    sort($options[1]);
    return [array_map('intval', $options[1]), (int)( $selected[1] ?? 0 )];
};
$id = $add('untergruppe', $team);
$mayMove($team, $guests);
tCheck('Nicht erlaubte Untergruppe fehlt in der Auswahl', $offered($id) === [[$team, $guests], $team], $offered($id));
$mayMove($child);
tCheck('Erlaubte Untergruppe steht zur Auswahl, die bisherige ist gewählt', $offered($id) === [[$team, $child], $team], $offered($id));
$mayMove($guests, $other);
$edit($person, $id, ['city' => 'Trier']);
tCheck('Nur andere Gruppen erlaubt: Speichern verschiebt nicht', $offered($id) === [[$team, $guests, $other], $team] && $row($id)['groupId'] == $team && $row($id)['city'] === 'Trier', $offered($id));
$mayMove($child);
$edit($person, $id, ['group' => (string)$child]);
tCheck('In die Untergruppe verschieben', $row($id)['groupId'] == $child);

/* 10. Datum in anderer Schreibweise */

$german = ['valid' => 'limited', 'validFrom' => ['date' => '01.05.2026', 'time' => '08:30'], 'validTill' => ['date' => '2.6.2099', 'time' => '']];
$expected = ['2026-05-01 08:30:00', '2099-06-02 00:00:00'];
$edit($request, $id, $german);
tCheck('Benutzer bearbeiten mit Datum in deutscher Schreibweise', [$row($id)['validFrom'], $row($id)['validTill']] === $expected, $row($id));
$id = $newId($new($request, $team, 'datum@example.test', $german));
tCheck('Benutzer anlegen mit Datum in deutscher Schreibweise', [$row($id)['validFrom'] ?? null, $row($id)['validTill'] ?? null] === $expected);
$signIn($super, 'super@example.test');
// API-Zugang nur bearbeiten: Ein neuer braucht ein Schlüsselpaar, dafür fehlt im Test die openssl.cnf
$apiId = tInsert($pdo, 'api', ['clientId' => $clientId, 'name' => 'Zugang', 'issuer' => 'Testschluessel1234567890AB']);
foreach( ['API-Zugang' => ["apis/?action=edit&id=$apiId", 'api', 'api', []], 'Mandant' => ['client/?action=new', 'client', 'client', ['name' => 'Befristet', 'domain' => 'befristet.test']], 'Superadmin' => ['superadmin/?action=new', 'superadmin', 'user_group_client', ['firstname' => 'S', 'lastname' => 'S', 'email' => 's@example.test', 'emailRepeat' => 's@example.test']]] as $label => [$path, $key, $table, $values] )
{
    $who = $label === 'API-Zugang' ? $request : $super;
    $post = $form($who($path)['html'], 'submitForm') ?? [];
    $post[$key] = array_replace($post[$key] ?? [], $values, $german);
    $response = $who($path, $post);
    $saved = $pdo->query("SELECT `validFrom`, `validTill` FROM `cube_$table` ORDER BY `id` DESC LIMIT 1")->fetch(PDO::FETCH_NUM);
    tCheck("$label mit Datum in deutscher Schreibweise", $response['code'] === 302 && $saved === $expected, [$saved, $brief($response)]);
}

/* 11. Meldungen */

$log = tLog('/TESTFEHLER/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
