<?php

/* Profil: eigene Angaben, neue E-Mail-Adresse, neues Passwort */

// Die Zwei-Faktor-Anmeldung im Profil prüft twofactor.php

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';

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

$text = ( function() use ( $site ) { include $site .'admin/lang/de-DE/language.php'; return $lang['user']['error']; } )();
$user = fn(): array => $pdo->query("SELECT * FROM `cube_user` WHERE `id` = $userId")->fetch();
$assignment = fn(int $id): array => $pdo->query("SELECT * FROM `cube_user_group_client` WHERE `id` = $id")->fetch();
$tokens = fn(string $type) => (int)$one("SELECT COUNT(*) FROM `cube_user_token` WHERE `userId` = $userId AND `type` = '$type'");
$unlock = fn() => $pdo->exec('DELETE FROM `cube_login_attempts`');
// Alle Konten, Zuordnungen und Links, ohne Angaben zur Anmeldung
$all = fn() => [
    $pdo->query('SELECT * FROM `cube_user` ORDER BY `id`')->fetchAll(),
    array_map(fn($row) => array_diff_key($row, array_flip(['ip', 'session', 'lastLogin', 'lastAction'])), $pdo->query('SELECT * FROM `cube_user_group_client` ORDER BY `id`')->fetchAll()),
    $pdo->query('SELECT * FROM `cube_user_token` ORDER BY `id`')->fetchAll(),
];

// Formular öffnen, einzelne Angaben ändern und abschicken ($values: Wert null = weglassen)
$submit = function(callable $person, array $values = [], array $extra = []) use ( $form ): array {
    $post = $form($person('profile/?action=edit')['html'], 'submitForm') ?? [];
    $post['profile'] = array_filter(array_replace($post['profile'] ?? [], $values), fn($value) => $value !== null);
    return $person('profile/?action=edit', array_replace($post, $extra));
};
$edit = fn(array $values = [], array $extra = []) => $submit($request, $values, $extra);
$saved = fn(array $response) => $response['code'] === 302 && str_ends_with($response['location'], '/admin/profile/');
$newEmail = fn(string $address, ?string $repeat = null, ?string $current = null) => ['emailNew' => $address, 'emailNewRepeat' => $repeat ?? $address, 'emailPassword' => $current ?? $password];
$newPassword = fn(string $new, ?string $repeat = null, ?string $current = null) => ['passwordNew' => $new, 'passwordNewRepeat' => $repeat ?? $new, 'passwordCurrent' => $current ?? $password];
$canSignIn = function(string $with, string $address) use ( $browser, $url, $form, $clientId ): bool {
    $person = $browser($url);
    $person('', ['email' => $address, 'password' => $with, 'clientId' => $clientId] + $form($person('')['html'], 'loginToken'));
    return $person('dashboard/')['code'] === 200;
};

$other = tInsert($pdo, 'user', ['email' => 'anna@example.test', 'password' => '', 'verified' => 1, 'emailPending' => 'bald@example.test', 'firstname' => 'Anna', 'lastname' => 'Test', 'language' => 1]);
$otherUgc = tInsert($pdo, 'user_group_client', ['userId' => $other, 'clientId' => $clientId, 'type' => 'admin', 'status' => 'active', 'valid' => 'permanent']);
tInsert($pdo, 'user', ['email' => 'entsorgt@example.test', 'password' => '', 'firstname' => 'Weg', 'lastname' => 'Test', 'language' => 1]);

/* 1. Angaben speichern */

$profile = ['firstname' => 'Zoë', 'lastname' => 'O\'Neil <b>', 'organization' => 'Firma & Co', 'department' => 'Abteilung', 'position' => 'Leitung', 'street' => 'Straße', 'hnr' => '5a', 'postalCode' => '01234', 'city' => 'Köln', 'phone' => '+49 1', 'language' => '1', 'dateFormat' => 'm/d/Y', 'timeFormat' => '12h'];
$before = [$user(), $assignment($ugcId)];
$response = $edit($profile + ['email' => 'dieb@example.test', 'verified' => '0', 'status' => 'inactive', 'type' => 'user', 'group' => '999']);
$wrong = array_filter(array_keys($profile), fn($key) => $user()[$key] != $profile[$key]);
tCheck('Alle Angaben gespeichert', $saved($response) && !$wrong, $wrong ?: $brief($response));
tCheck('Sonst am Konto nichts geändert', array_diff_key($user(), $profile) === array_diff_key($before[0], $profile));
$changing = array_flip(['lastAction', 'changed', 'changedBy']);
tCheck('Zuordnung unverändert, geändert von sich selbst', array_diff_key($assignment($ugcId), $changing) === array_diff_key($before[1], $changing) && $assignment($ugcId)['changedBy'] == $ugcId && $assignment($ugcId)['changed'] !== null, $assignment($ugcId));
tCheck('Angaben erscheinen auf der Seite', $shows($request('profile/'), 'O\'Neil <b>') && $shows($request('profile/'), 'Firma & Co') && $shows($request('profile/?action=edit'), 'O\'Neil <b>'));

$optional = ['organization', 'department', 'position', 'street', 'hnr', 'postalCode', 'city', 'phone'];
$edit(array_fill_keys($optional, ''));
tCheck('Leere Angaben werden entfernt', array_filter(array_intersect_key($user(), array_flip($optional)), fn($value) => $value !== null) === []);
$edit(['city' => ['Ulm'], 'phone' => str_repeat('1', 100)]);
tCheck('Liste statt Text wird ignoriert, höchste Länge ist erlaubt', $user()['city'] === null && strlen((string)$user()['phone']) === 100);
$edit(['dateFormat' => 'x', 'timeFormat' => 'x']);
tCheck('Unbekannte Formate werden ersetzt', [$user()['dateFormat'], $user()['timeFormat']] === ['Y-m-d', '12h'], $user());
$english = (int)$one("SELECT `id` FROM `cube_languages` WHERE `id` != 1 AND `status` = 1 LIMIT 1");
$edit(['language' => (string)$english]);
$switched = $user()['language'] == $english;
$edit(['language' => null, 'city' => 'Ulm']);
tCheck('Sprache wechseln, ohne Angabe bleibt sie', $switched && $user()['language'] == $english && $user()['city'] === 'Ulm', $user());
$edit(['language' => '1', 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'firstname' => 'Admin', 'lastname' => 'Test']);

/* 2. Eingabefehler */

$newMails();
$unlock();
$before = $all();
$long = fn(int $length) => str_repeat('ä', $length);
$strong = 'Neu-'. bin2hex(random_bytes(8)) .'!A';
$cases = [
    'Vorname leer'         => [['firstname' => ' '], '#12'],
    'Vorname als Liste'    => [['firstname' => ['x']], '#12'],
    'Nachname leer'        => [['lastname' => ''], '#13'],
    'Vorname zu lang'      => [['firstname' => $long(201)], 'Vorname darf max. 200 Zeichen'],
    'Hausnummer zu lang'   => [['hnr' => $long(21)], '20 Zeichen'],
    'Telefon zu lang'      => [['phone' => $long(101)], '100 Zeichen'],
    'E-Mail ohne Passwort' => [$newEmail('neu@example.test', null, ''), '#23'],
    'E-Mail mit falschem Passwort' => [$newEmail('neu@example.test', null, 'falsch'), '#24'],
    'E-Mail: Wiederholung falsch'  => [$newEmail('neu@example.test', 'neu2@example.test'), '#15'],
    'E-Mail: nur Wiederholung'     => [$newEmail('', 'neu@example.test'), '#15'],
    'E-Mail: bisherige Adresse'    => [$newEmail('ADMIN@example.test'), '#29'],
    'E-Mail ungültig'              => [$newEmail('keine-adresse'), '#16'],
    'E-Mail zu lang'               => [$newEmail(str_repeat('a', 190) .'@example.test'), '200 Zeichen'],
    'E-Mail vergeben'              => [$newEmail('ANNA@example.test'), '#17'],
    'E-Mail schon vorgemerkt'      => [$newEmail('bald@example.test'), '#17'],
    'E-Mail eines Kontos ohne Mandant' => [$newEmail('entsorgt@example.test'), '#17'],
    'Passwort ohne das aktuelle'   => [$newPassword($strong, null, ''), '#23'],
    'Passwort, aktuelles falsch'   => [$newPassword($strong, null, 'falsch'), '#24'],
    'Passwort: Wiederholung falsch' => [$newPassword($strong, $strong .'x'), '#3'],
    'Passwort: nur Wiederholung'   => [$newPassword('', $strong), '#3'],
    'Passwort zu kurz'             => [$newPassword('Aa1!'), 'mindestens 8 Zeichen'],
    'Passwort ohne Großbuchstaben' => [$newPassword('abcdefgh1!'), '#5'],
    'Passwort ohne Kleinbuchstaben' => [$newPassword('ABCDEFGH1!'), '#6'],
    'Passwort ohne Zahl'           => [$newPassword('Abcdefghi!'), '#7'],
    'Passwort ohne Sonderzeichen'  => [$newPassword('Abcdefghi1'), '#8'],
];
foreach( $cases as $name => [$values, $error] ) {
    $response = $edit($values + ['organization' => 'Bleibt stehen']);
    tCheck($name, $response['code'] === 200 && $shows($response, $error[0] === '#' ? $text[(int)substr($error, 1)] : $error) && $shows($response, 'value="Bleibt stehen"'), $brief($response));
    $unlock();
}
$response = $edit($newEmail('neu@example.test', null, 'falsch') + $newPassword($strong, null, 'falsch'));
tCheck('Falsches Passwort nur einmal gemeldet', substr_count(html_entity_decode($response['html']), $text[24]) === 1 && $shows($response, 'value="neu@example.test"'));
tCheck('Passwörter stehen nie im Formular', !str_contains($response['html'], $strong) && !str_contains($response['html'], 'falsch"'));
$response = $edit(['firstname' => 'Falsch'] + $newEmail('dieb@example.test') + $newPassword($strong), ['hash' => 'x']);
tCheck('Falscher Hash: Angaben bleiben, E-Mail-Adresse nicht', $shows($response, 'Formular ist abgelaufen') && $shows($response, 'value="Falsch"') && !str_contains($response['html'], 'dieb@example.test'), $brief($response));
tCheck('Nichts davon gespeichert oder verschickt', $all() === $before && $newMails() === '');

$unlock();
for( $i = 0; $i < 20 && !$shows($response = $edit($newPassword($strong, null, 'falsch')), 'Zu viele Fehlversuche'); $i++ );
tCheck('Zu viele falsche Passwörter: gesperrt, auch mit dem richtigen', $i > 1 && $i < 20 && $shows($edit($newPassword($strong)), 'Zu viele Fehlversuche') && $all() === $before, $i);
tCheck('Andere Angaben lassen sich trotzdem speichern', $saved($edit(['city' => 'Bonn'])) && $user()['city'] === 'Bonn');
$unlock();

/* 3. Neue E-Mail-Adresse */

$response = $edit($newEmail(' neu@example.test '));
$mail = $newMails();
tCheck('Neue Adresse vorgemerkt, bisherige gilt weiter', $saved($response) && [$user()['email'], $user()['emailPending']] === [$email, 'neu@example.test'] && $tokens('emailConfirm') === 1, $brief($response));
tCheck('Link geht an die neue Adresse', str_contains($mail, 'neu@example.test') && preg_match('~emailConfirm/\?token=(\w+)~', $mail, $m) === 1, $mail);
$old = $m[1] ?? '';
tCheck('Hinweis erscheint einmal', $shows($request('profile/'), 'An neu@example.test wurde ein Link') && !$shows($request('profile/'), 'wurde ein Link'));
tCheck('Vorgemerkte Adresse wird angezeigt', $shows($request('profile/'), 'neu@example.test') && str_contains($request('profile/?action=edit')['html'], 'removePendingEmail'));
$edit(['city' => 'Köln']);
tCheck('Anderes ändern: Adresse bleibt vorgemerkt', $user()['emailPending'] === 'neu@example.test' && $tokens('emailConfirm') === 1 && $newMails() === '');
$edit(['removePendingEmail' => '1']);
tCheck('Änderung abgebrochen: Link ungültig', $user()['emailPending'] === null && $tokens('emailConfirm') === 0);
$edit($newEmail('Neu@Example.TEST'));
tCheck('Adresse wird klein geschrieben gespeichert', $user()['emailPending'] === 'neu@example.test', $user()['emailPending']);
$edit($newEmail('neu2@example.test') + ['removePendingEmail' => '1']);
preg_match_all('~emailConfirm/\?token=(\w+)~', $newMails(), $m);
tCheck('Zweite neue Adresse ersetzt die erste, auch mit "abbrechen"', $user()['emailPending'] === 'neu2@example.test' && $tokens('emailConfirm') === 1 && count($m[1]) === 2);
$guest = $browser($url);
$confirm = 'emailConfirm/?token='. end($m[1]);
$page = $guest($confirm);
$guest($confirm, $forms($page['html'])[0] ?? []);
tCheck('Bestätigt: neue Adresse gilt', [$user()['email'], $user()['emailPending']] === ['neu2@example.test', null], $brief($page));
$pdo->exec("UPDATE `cube_user` SET `email` = '$email' WHERE `id` = $userId");
$signIn($request, $email);

/* 4. Neues Passwort */

$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);
$secondUgc = tInsert($pdo, 'user_group_client', ['userId' => $userId, 'clientId' => $second, 'type' => 'admin', 'status' => 'active', 'valid' => 'permanent', 'session' => 'alt']);
$token = fn(string $type, ?int $createdBy) => tInsert($pdo, 'user_token', ['userId' => $userId, 'type' => $type, 'tokenHash' => hash('sha256', random_bytes(8)), 'expires' => '2099-01-01 00:00:00', 'created' => date('Y-m-d H:i:s'), 'createdBy' => $createdBy]);
$token('passwordReset', null);
$token('invite', $otherUgc);
$token('emailConfirm', $otherUgc);
$pdo->exec("UPDATE `cube_user` SET `emailPending` = 'vom-admin@example.test', `passwordLastUpdate` = '2020-01-01 00:00:00' WHERE `id` = $userId");
$newMails();
$response = $edit($newPassword($strong));
tCheck('Neues Passwort gespeichert', $saved($response) && password_verify($strong, $user()['password']) && $user()['passwordLastUpdate'] > '2021' && $newMails() === '', $brief($response));
tCheck('Offene Links ungültig, Adresse vom Admin bleibt vorgemerkt', [$tokens('passwordReset'), $tokens('invite'), $tokens('emailConfirm'), $user()['emailPending']] === [0, 0, 1, 'vom-admin@example.test'], $user());
tCheck('Anmeldung in anderen Mandanten beendet, diese bleibt', $assignment($secondUgc)['session'] === null && $request('dashboard/')['code'] === 200);
tCheck('Hinweis erscheint einmal', $shows($request('profile/'), 'Ihr Passwort wurde geändert.') && !$shows($request('profile/'), 'Ihr Passwort wurde geändert.'));

$pdo->exec("DELETE FROM `cube_user_token` WHERE `userId` = $userId");
foreach( ['selbst angestoßen' => $ugcId, 'im anderen Mandanten angestoßen' => $secondUgc, 'ohne Angabe' => null] as $name => $createdBy )
{
    $token('emailConfirm', $createdBy);
    $pdo->exec("UPDATE `cube_user` SET `emailPending` = 'eigene@example.test', `password` = '$hash' WHERE `id` = $userId");
    $edit($newPassword($strong));
    tCheck("Vorgemerkte Adresse verworfen: $name", $tokens('emailConfirm') === 0 && $user()['emailPending'] === null);
}
$pdo->exec("UPDATE `cube_user` SET `password` = '$hash' WHERE `id` = $userId");
$request('profile/');
$newMails();
$response = $edit($newPassword($strong) + $newEmail('beides@example.test') + ['city' => 'Essen']);
tCheck('Passwort und E-Mail-Adresse zusammen', $saved($response) && password_verify($strong, $user()['password']) && $user()['emailPending'] === 'beides@example.test' && $user()['city'] === 'Essen' && $tokens('emailConfirm') === 1, $brief($response));
$response = $request('profile/');
tCheck('Beide Hinweise', $shows($response, 'Ihr Passwort wurde geändert.') && $shows($response, 'An beides@example.test wurde ein Link'));
tCheck('Anmeldung nur mit dem neuen Passwort', !$canSignIn($password, $email) && $canSignIn($strong, $email));
$pdo->exec("UPDATE `cube_user` SET `password` = '$hash', `emailPending` = NULL WHERE `id` = $userId");
$pdo->exec('DELETE FROM `cube_user_token`');
$signIn($request, $email);
$newMails();

/* 5. Andere Personen */

$super = $browser($url);
$signIn($super, 'super@example.test');
$before = $user();
tCheck('Superadmin ändert sein eigenes Profil', $saved($submit($super, ['city' => 'Rom'])) && $one("SELECT `city` FROM `cube_user` WHERE `email` = 'super@example.test'") === 'Rom' && $one("SELECT `changedBy` = `id` FROM `cube_user_group_client` WHERE `type` = 'superadmin'") == 1);
$submit($super, ['city' => 'Oslo', 'id' => (string)$userId, 'userId' => (string)$userId], ['id' => (string)$ugcId]);
$super("profile/?id=$ugcId&action=edit", ( $form($super('profile/?action=edit')['html'], 'submitForm') ?? [] ));
tCheck('Fremdes Profil lässt sich nicht ändern', $user() === $before);
tCheck('Nur angemeldet', $browser($url)('profile/')['code'] === 302 && $browser($url)('profile/?action=edit')['code'] === 302);

/* 6. Datenbankfehler */

$errors = count(preg_grep('/TESTFEHLER/', tLog()));
$fails = function(string $name, string $table, string $event, array $values) use ( $pdo, $all, $edit, $shows, $brief, $newMails ): void
{
    $before = $all();
    $pdo->exec("CREATE TRIGGER `testfehler` BEFORE $event ON `cube_$table` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'");
    $response = $edit($values + ['city' => 'Fehlerstadt']);
    $pdo->exec('DROP TRIGGER `testfehler`');
    tCheck("$name: Fehler gemeldet, Eingaben bleiben", $response['code'] === 200 && $shows($response, 'technischer Fehler') && $shows($response, 'value="Fehlerstadt"'), $brief($response));
    tCheck("$name: nichts gespeichert oder verschickt", $all() === $before && $newMails() === '');
};
$fails('Konto nicht schreibbar', 'user', 'UPDATE', []);
$token('passwordReset', null);
$fails('Links nicht löschbar', 'user_token', 'DELETE', $newPassword($strong));
$pdo->exec('RENAME TABLE `cube_languages` TO `cube_languages_weg`');
$pdo->exec('CREATE TABLE `cube_languages` AS SELECT * FROM `cube_languages_weg`');
$pdo->exec('UPDATE `cube_languages` SET `status` = 0');
$response = $edit(['city' => 'Ohne Sprache']);
tCheck('Keine Sprache wählbar: nichts gespeichert', $response['code'] === 200 && $user()['city'] !== 'Ohne Sprache' && $user()['language'] == 1, $brief($response));
$pdo->exec('DROP TABLE `cube_languages`');
$pdo->exec('RENAME TABLE `cube_languages_weg` TO `cube_languages`');
tCheck('Danach wieder speicherbar', $saved($edit(['city' => 'Wieder da'])) && $user()['city'] === 'Wieder da');

$log = array_values(preg_grep('/TESTFEHLER/', tLog(), PREG_GREP_INVERT));
tCheck('Datenbankfehler protokolliert, sonst keine Meldungen', count(preg_grep('/TESTFEHLER/', tLog())) > $errors && !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
