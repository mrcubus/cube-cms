<?php

/* Anmeldung, Abmelden, Passwort-Link und Bestätigung einer E-Mail-Adresse: Seiten und Folgen, verglichen mit loginpages.txt */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\loginpages.php neu
// schreibt loginpages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Den Code der Zwei-Faktor-Anmeldung prüft twofactor.php.
include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';

/* Beispieldaten */

$time = ['created' => '2026-01-02 03:04:05'];
$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => '2026-01-01 00:00:00', 'firstname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'version' => 1];
$valid = ['status' => 'active', 'valid' => 'permanent'];
$expired = ['valid' => 'limited', 'validFrom' => '2020-01-01 00:00:00', 'validTill' => '2020-02-01 00:00:00'];
$running = ['valid' => 'limited', 'validFrom' => '2020-01-01 00:00:00', 'validTill' => '2099-01-01 00:00:00'];
$role = tInsert($pdo, 'role', ['clientId' => $clientId, 'name' => 'Rolle']);
$groups = [];
foreach( ['aktiv' => $valid, 'inaktiv' => ['status' => 'inactive'] + $valid, 'abgelaufen' => $expired + $valid, 'läuft' => $running + $valid, 'gelöscht' => ['deleted' => 1] + $valid] as $name => $data ) {
    $groups[$name] = tInsert($pdo, 'group', $data + ['clientId' => $clientId, 'name' => $name, 'roleId' => $role]);
}

// Konto mit einer Zuordnung, Rückgabe: user.id
$add = function(string $name, array $assignment = [], array $data = []) use ( $pdo, $account, $valid, $clientId, $groups ): int {
    $user = tInsert($pdo, 'user', $data + ['email' => "$name@example.test", 'lastname' => $name] + $account);
    tInsert($pdo, 'user_group_client', $assignment + $valid + ['userId' => $user, 'groupId' => $groups['aktiv'], 'clientId' => $clientId, 'type' => 'user']);
    return $user;
};

/* Aufrufe */

$note = fn(string $name, mixed $value) => $case($name, ['code' => 0, 'location' => '', 'html' => json_encode($value, JSON_UNESCAPED_UNICODE)]);
$show = function(string $name, array $response) use ( $case ): void {
    // Der Token des Formulars und der des Links sind zufällig
    $response['html'] = preg_replace(['~(name="\w+Token" value=")[0-9a-f]{64}"~', '~token=[0-9a-f]{64}~'], ['$1[token]"', 'token=[link]'], $response['html']);
    $case($name, $response);
};
$end = fn(string $location) => preg_replace('~^.*/admin/~', '', $location);

// Anmelden wie im Browser. $values: abweichende Eingaben, null = nicht mitschicken
$enter = function(callable $browse, array $values = [], string $path = '') use ( $form, $password, $email ): array {
    $values += ( $form($browse($path)['html'], 'loginToken') ?? [] );
    return $browse($path, array_filter(array_replace($values, ['email' => $values['email'] ?: $email, 'password' => ( $values['password'] ?? '' ) ?: $password]), fn($value) => $value !== null));
};
$message = fn(array $response) => preg_match('~<li>.*?<span>(.*?)</span></li>~s', $response['html'], $m) ? trim($m[1]) : null;
// Wer ist angemeldet und in welchem Mandanten?
$online = fn(callable $browse) => str_contains($browse('profile/')['html'], 'name="action" value="logout"');
$clearLocks = fn() => $pdo->exec('DELETE FROM `cube_login_attempts`');

// Versuch mit frischem Browser: Meldung oder Ziel, danach der geöffnete Mandant
$try = function(string $name, array $values) use ( $browser, $url, $enter, $message, $end, $online, $note, $pdo, $clearLocks, &$clientNames ): void {
    $browse = $browser($url);
    $response = $enter($browse, $values);
    $result = [$response['code'], $response['code'] === 302 ? $end($response['location']) : $message($response), $online($browse) ? 'angemeldet' : 'nicht angemeldet'];
    if( $result[2] === 'angemeldet' ) {
        $client = $pdo->prepare('SELECT `lastClient` FROM `cube_user` WHERE `email` = ?');
        $client->execute([trim($values['email'])]);
        $result[] = $clientNames[$client->fetchColumn()] ?? null;
    }
    $note("Anmelden: $name", $result);
    $clearLocks();
};
$clientNames = [$clientId => 'Testmandant'];

/* 1. Formular */

$guest = fn() => $browser($url);
$show('Formular', $guest()(''));
foreach( ['englisch' => 'lang=en-GB', 'unbekannte Sprache' => 'lang=xx-XX', 'ungültige Sprache' => 'lang=../../de-DE', 'Sprache als Liste' => 'lang[]=en-GB'] as $name => $query ) {
    $show("Formular: $name", $guest()("?$query"));
}
$show('Falsches Passwort', $enter($guest(), ['email' => 'A"b@example.test', 'password' => 'falsch']));
$show('Falsches Passwort, englisch', $enter($guest(), ['password' => 'falsch'], '?lang=en-GB'));
$show('Ohne Token', $guest()('', ['submitForm' => 1, 'email' => $email, 'password' => $password]));
$show('Falscher Token', $enter($guest(), ['loginToken' => str_repeat('a', 64)]));
$show('Token als Liste', $enter($guest(), ['loginToken' => ['a']]));
$show('E-Mail-Adresse und Passwort als Liste', $enter($guest(), ['email' => ['a'], 'password' => ['b'], 'clientId' => ['c']]));
$show('Leere Eingaben', $enter($guest(), ['email' => ' ', 'password' => ' ']));
$clearLocks();

/* 2. Anmelden, Abmelden */

$browse = $guest();
$response = $browse('content/?container=1');
$note('Seite ohne Anmeldung', [$response['code'], $end($response['location'])]);
$token = $form($browse('')['html'], 'loginToken')['loginToken'];
$response = $enter($browse);
$note('Anmeldung führt zur gewünschten Seite', [$response['code'], $end($response['location']), $online($browse)]);
$note('Cookies', preg_replace(['~cube_(\w+)_\w+=[^;]+~', '~expires=[^;]+~i', '~Max-Age=\d+~'], ['$1', '[ablauf]', '[dauer]'], preg_match_all('~^Set-Cookie: (.*?)\r?$~m', $response['headers'], $m) ? $m[1] : []));
$response = $browse('');
$note('Anmeldeseite, wenn man schon angemeldet ist', [$response['code'], $end($response['location'])]);
$response = $browse('', ['submitCode' => 1, 'code' => '123456']);
$note('Code abschicken, wenn man schon angemeldet ist', [$response['code'], $end($response['location'])]);
$response = $browse('', ['submitForm' => 1, 'email' => $email, 'password' => 'falsch', 'loginToken' => $token]);
$note('Falscher Versuch, während man angemeldet ist', [$response['code'], $message($response), $online($browse)]);
$logout = $form($browse('profile/')['html'], 'action');
foreach( ['ohne Hash' => ['action' => 'logout'], 'falscher Hash' => ['hash' => str_repeat('a', 64)] + $logout] as $name => $values ) {
    $response = $browse('', $values);
    $note("Abmelden $name", [$response['code'], $end($response['location']), $online($browse)]);
}
$before = $one("SELECT `session` IS NOT NULL AND `ip` IS NOT NULL FROM `cube_user_group_client` WHERE `id` = $ugcId");
$show('Abmelden', $browse('', $logout));
$note('Nach dem Abmelden', [$online($browse), $before, $one("SELECT `session` IS NULL AND `ip` IS NULL FROM `cube_user_group_client` WHERE `id` = $ugcId")]);
$note('Nochmal abmelden', [$browse('', $logout)['code'], $message($browse('', $logout))]);
$anna = $add('anna');
$other = $guest();
$token = $form($other('')['html'], 'loginToken')['loginToken'];
$enter($other, ['loginToken' => $token]);
$response = $other('', ['submitForm' => 1, 'email' => 'anna@example.test', 'password' => $password, 'loginToken' => $token]);
$note('Als jemand anderes anmelden, ohne sich abzumelden', [$response['code'], $end($response['location']), str_contains($other('profile/')['html'], 'anna@example.test')]);
$clearLocks();

/* 3. Wer sich anmelden darf */

$gone = tInsert($pdo, 'client', $time + ['name' => 'Gelöscht', 'deleted' => 1] + $valid);
$clientNames[$gone] = 'Gelöscht';
$people = [
    'aktiv'                  => [],
    'inaktiv'                => [['status' => 'inactive']],
    'abgelaufen'             => [$expired],
    'befristet'              => [$running],
    'inaktiv-abgelaufen'     => [['status' => 'inactive'] + $expired],
    'inaktiv-befristet'      => [['status' => 'inactive'] + $running],
    'papierkorb'             => [['deleted' => 1]],
    'unbestaetigt'           => [[], ['verified' => null]],
    'ohne-passwort'          => [[], ['password' => '']],
    'gruppe-inaktiv'         => [['groupId' => $groups['inaktiv']]],
    'gruppe-abgelaufen'      => [['groupId' => $groups['abgelaufen']]],
    'gruppe-befristet'       => [['groupId' => $groups['läuft']]],
    'gruppe-geloescht'       => [['groupId' => $groups['gelöscht']]],
    'verwalter'              => [['type' => 'admin']],
    'mandant-geloescht'      => [['clientId' => $gone]],
    'super-inaktiv'          => [['type' => 'superadmin', 'clientId' => null, 'groupId' => null, 'status' => 'inactive']],
    'super-neu'              => [['type' => 'superadmin', 'clientId' => null, 'groupId' => null]],
    'api'                    => [['type' => 'api']]
];
foreach( $people as $name => $data ) {
    $add($name, ...$data);
    $try($name, ['email' => "$name@example.test"]);
}
$try('Groß geschrieben', ['email' => 'AKTIV@example.test']);
$try('Leerzeichen am Ende', ['email' => 'aktiv@example.test ']);
$try('unbekannt', ['email' => 'niemand@example.test']);
$try('Nummer des Mandanten wird bei nur einem nicht beachtet', ['email' => 'aktiv@example.test', 'clientId' => '999']);

/* 4. Mehrere Mandanten */

$clients = [];
foreach( ['Zweiter' => $valid, 'Dritter' => $valid, 'Inaktiv' => ['status' => 'inactive'] + $valid, 'Abgelaufen' => $expired + $valid, 'Befristet' => $running + $valid] as $name => $data ) {
    $clients[$name] = tInsert($pdo, 'client', ['name' => $name, 'created' => '2026-0'. ( count($clients) + 1 ) .'-01 00:00:00'] + $data);
    $clientNames[$clients[$name]] = $name;
}
$in = function(int $user, string $client, array $data = []) use ( $pdo, $clients, $valid ): void {
    $role = tInsert($pdo, 'role', ['clientId' => $clients[$client], 'name' => 'Rolle']);
    $group = tInsert($pdo, 'group', ['clientId' => $clients[$client], 'name' => 'Gruppe', 'roleId' => $role] + $valid);
    tInsert($pdo, 'user_group_client', $data + ['userId' => $user, 'groupId' => $group, 'clientId' => $clients[$client], 'type' => 'user'] + $valid);
};
$show('Formular bei mehreren Mandanten', $guest()(''));
$show('Falsches Passwort bei mehreren Mandanten', $enter($guest(), ['password' => 'falsch', 'clientId' => '<1>']));
$clearLocks();

$multi = $add('mehrere');
$in($multi, 'Zweiter');
$in($multi, 'Dritter', ['status' => 'inactive']);
$in($multi, 'Inaktiv');
$in($multi, 'Abgelaufen');
$in($multi, 'Befristet');
$choose = fn(string $client) => ['email' => 'mehrere@example.test', 'clientId' => (string)( ['Testmandant' => $clientId] + $clients )[$client]];
$last = fn(string $email, ?int $client) => $pdo->prepare('UPDATE `cube_user` SET `lastClient` = ? WHERE `email` = ?')->execute([$client, $email]);
$try('mehrere, ohne Angabe', ['email' => 'mehrere@example.test']);
foreach( ['Testmandant', ...array_keys($clients)] as $name ) {
    $last('mehrere@example.test', null);
    $try("mehrere, Angabe $name", $choose($name));
}
foreach( ['Zweiter' => $clients['Zweiter'], 'Dritter (dort inaktiv)' => $clients['Dritter'], 'Inaktiv' => $clients['Inaktiv'], 'Gelöscht' => $gone] as $name => $id ) {
    $last('mehrere@example.test', $id);
    $try("mehrere, zuletzt $name", ['email' => 'mehrere@example.test']);
}
foreach( ['mit Leerzeichen' => " {$clients['Zweiter']} ", 'mit Buchstaben' => $clients['Zweiter'] .'abc', 'negativ' => '-1', 'null' => '0', 'unbekannt' => '99999', 'gelöscht' => (string)$gone, 'sehr groß' => str_repeat('9', 30)] as $name => $id ) {
    $last('mehrere@example.test', $clientId);
    $try("mehrere, Nummer $name", ['email' => 'mehrere@example.test', 'clientId' => $id]);
}
$try('mehrere, falsches Passwort', ['password' => 'falsch'] + $choose('Zweiter'));

// Gruppe gehört zu einem anderen Mandanten als die Zuordnung
$add('falsche-gruppe', ['clientId' => $clients['Zweiter']]);
$try('Gruppe aus einem anderen Mandanten', ['email' => 'falsche-gruppe@example.test']);

$super = 'super-neu@example.test';
foreach( ['nie angemeldet' => null, 'Zweiter' => $clients['Zweiter'], 'Inaktiv' => $clients['Inaktiv'], 'Gelöscht' => $gone] as $name => $id ) {
    $last($super, $id);
    $try("Superadmin, zuletzt $name", ['email' => $super]);
}
foreach( ['Dritter' => $clients['Dritter'], 'Inaktiv' => $clients['Inaktiv'], 'Gelöscht' => $gone, 'unbekannt' => 99999] as $name => $id ) {
    $last($super, null);
    $try("Superadmin, Angabe $name", ['email' => $super, 'clientId' => (string)$id]);
}

/* 5. Sperre nach Fehlversuchen */

$counters = fn() => $pdo->query("SELECT REPLACE(`identifier`, '127.0.0.1', '[ip]') `name`, `attempts`, `lockedUntil` IS NOT NULL `locked` FROM `cube_login_attempts` ORDER BY 1")->fetchAll(PDO::FETCH_NUM);
$wrong = fn(string $email, callable $browse) => $message($enter($browse, ['email' => $email, 'password' => 'falsch']));
$browse = $guest();
$wrong(' Aktiv@example.test', $browse);
$wrong('mehrere@example.test', $browse);
$note('Zähler nach zwei Fehlversuchen', $counters());
$enter($browse, ['email' => 'aktiv@example.test']);
$note('Zähler nach der Anmeldung: Konto gelöscht, Adresse bleibt', $counters());
$clearLocks();
$browse = $guest();
$tries = 0;
while( $tries++ < 20 && !$one('SELECT COUNT(*) FROM `cube_login_attempts` WHERE `lockedUntil` IS NOT NULL') ) {
    $wrong('aktiv@example.test', $browse);
}
$note('Versuche bis zur Sperre', $tries - 1);
$browse = $guest();
$response = $enter($browse, ['email' => 'aktiv@example.test']);
$note('Gesperrt: auch das richtige Passwort hilft nicht', [$response['code'], $message($response), $online($browse), $counters()]);
$note('Gesperrt: anderes Konto geht weiter', $enter($guest(), ['email' => 'mehrere@example.test'])['code']);
$pdo->exec('UPDATE `cube_login_attempts` SET `lockedUntil` = NOW() - INTERVAL 1 MINUTE');
$note('Nach Ablauf der Sperre', $enter($guest(), ['email' => 'aktiv@example.test'])['code']);

/* 6. Zwei-Faktor-Anmeldung: Seite für den Code */

tInsert($pdo, 'user_totp', ['userId' => $anna, 'secret' => 'x', 'lastStep' => 0, 'created' => '2026-01-01 00:00:00']);
$browse = $guest();
$browse('content/?container=1');
$response = $enter($browse, ['email' => 'anna@example.test']);
$note('Mit Zwei-Faktor-Anmeldung', [$response['code'], $end($response['location']), $online($browse)]);
$show('Abfrage des Codes', $browse(''));
$values = $form($browse('')['html'], 'loginToken');
$show('Leerer Code', $browse('', ['submitCode' => 1, 'code' => ' '] + $values));
$note('Code als Liste', $message($browse('', ['submitCode' => 1, 'code' => ['1']] + $values)));
$note('Code ohne Token', $message($browse('', ['submitCode' => 1, 'code' => '123456'])));
$note('Abbrechen ohne Token', $message($browse('', ['cancelCode' => 1])));
$response = $browse('', ['cancelCode' => 1] + $values);
$note('Abbrechen', [$response['code'], $end($response['location'])]);
$show('Code ohne Passwort', $browse('', ['submitCode' => 1, 'code' => '123456'] + $values));
$enter($browse, ['email' => 'anna@example.test']);
$pdo->exec('DELETE FROM `cube_user_totp`');
$show('Zwei-Faktor-Anmeldung inzwischen ausgeschaltet', $browse('', ['submitCode' => 1, 'code' => '123456'] + $form($browse('')['html'], 'loginToken')));

/* 7. Passwort-Link und Einladung */

$link = function(string $type, int $user, array $data = []) use ( $pdo ): string {
    $token = bin2hex(random_bytes(32));
    tInsert($pdo, 'user_token', $data + ['userId' => $user, 'type' => $type, 'tokenHash' => hash('sha256', $token), 'expires' => date('Y-m-d H:i:s', time() + 3600), 'created' => date('Y-m-d H:i:s')]);
    return ( $type === 'emailConfirm' ? 'emailConfirm' : 'password' ) ."/?token=$token";
};
$user = fn(int $id) => $pdo->query("SELECT * FROM `cube_user` WHERE `id` = $id")->fetch();
$tokens = fn(int $id) => $pdo->query("SELECT `type` FROM `cube_user_token` WHERE `userId` = $id ORDER BY `type`")->fetchAll(PDO::FETCH_COLUMN);
$ugcOf = fn(int $id) => (int)$one("SELECT `id` FROM `cube_user_group_client` WHERE `userId` = $id LIMIT 1");
$submit = fn(callable $browse, string $path, array $values = []) => $browse($path, $values + ( $form($browse($path)['html'], 'submitForm') ?? ['submitForm' => 1] ));
$strong = 'Neues-Passwort-2026!';
$new = ['password' => $strong, 'passwordRepeat' => $strong];

foreach( ['ohne Token' => 'password/', 'Token als Liste' => 'password/?token[]=a', 'ungültiger Token' => 'password/?token=abc', 'englisch' => 'password/?lang=en-GB', 'unbekannter Token' => 'password/?token='. str_repeat('a', 64)] as $name => $path ) {
    $show("Passwort: $name", $guest()($path));
}
$path = $link('passwordReset', $anna);
$response = $guest()($path);
$show('Passwort: Formular', $response);
$note('Passwort: Adresse geht nicht an andere Seiten', preg_match('~^Referrer-Policy: (\S+)~mi', $response['headers'], $m) ? $m[1] : null);
$note('Passwort: Link gilt nicht als Bestätigung einer Adresse', $message($guest()(str_replace('password/', 'emailConfirm/', $path))));
$show('Passwort: abgelaufen', $guest()($link('passwordReset', $anna, ['expires' => '2026-01-01 00:00:00'])));
$browse = $guest();
$show('Passwort: ohne Token des Formulars', $browse($path, ['submitForm' => 1] + $new));
foreach( [
    'leer'                   => ['', ''],
    'nicht gleich'           => [$strong, 'x'],
    'zu kurz'                => ['Ab1!', 'Ab1!'],
    'ohne Großbuchstaben'    => ['neues-passwort-2026!', 'neues-passwort-2026!'],
    'als Liste'              => [['a'], ['a']]
] as $name => [$first, $second] ) {
    $note("Passwort: $name", $message($submit($browse, $path, ['password' => $first, 'passwordRepeat' => $second])));
}
$note('Passwort: bis hierher unverändert', [password_verify($password, $user($anna)['password']), $tokens($anna)]);

// Ein Fehler beim Speichern lässt alles, wie es war
$pdo->exec("CREATE TRIGGER `testfehler` BEFORE UPDATE ON `cube_user_group_client` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'");
$response = $submit($browse, $path, $new);
$pdo->exec('DROP TRIGGER `testfehler`');
$note('Passwort: Fehler beim Speichern', [$message($response), password_verify($password, $user($anna)['password']), $tokens($anna)]);

// Alle Folgen: andere Links ungültig, Anmeldungen beendet, Sperre aufgehoben
$signedIn = $guest();
$enter($signedIn, ['email' => 'anna@example.test']);
$wasOnline = $online($signedIn);
$link('invite', $anna);
$link('emailConfirm', $anna, ['createdBy' => $ugcOf($anna)]);
$pdo->exec("UPDATE `cube_user` SET `emailPending` = 'anna.neu@example.test', `verified` = NULL WHERE `id` = $anna");
$clearLocks();
$wrong('anna@example.test', $guest());
$wrong('mehrere@example.test', $guest());
$response = $submit($browse, $path, $new);
$show('Passwort: geändert', $response);
$row = $user($anna);
$note('Passwort: Folgen', [
    'neu' => password_verify($strong, $row['password']), 'bestätigt' => $row['verified'], 'vorgemerkt' => $row['emailPending'], 'heute' => str_starts_with($row['passwordLastUpdate'], date('Y-m-d')),
    'Links' => $tokens($anna), 'Anmeldung vorher und nachher' => [$wasOnline, $online($signedIn)], 'Zähler' => $counters()
]);
$show('Passwort: Link ein zweites Mal', $browse($path));
$show('Passwort: zweites Absenden', $browse($path, ['submitForm' => 1, 'passwordToken' => 'x'] + $new));
$note('Passwort: Anmeldung damit', $enter($guest(), ['email' => 'anna@example.test', 'password' => $strong])['code']);
$clearLocks();

// Vorgemerkte Adresse: bleibt, wenn ein Admin sie eingetragen hat
foreach( ['von einem Admin' => $ugcId, 'unbekannt' => null] as $name => $createdBy ) {
    $pdo->exec("DELETE FROM `cube_user_token`");
    $pdo->exec("UPDATE `cube_user` SET `emailPending` = 'anna.neu@example.test' WHERE `id` = $anna");
    $link('emailConfirm', $anna, ['createdBy' => $createdBy]);
    $submit($guest(), $link('passwordReset', $anna), $new);
    $note("Passwort: vorgemerkte Adresse $name", [$user($anna)['emailPending'], $tokens($anna)]);
}

// Einladung: Der Hinweis danach hängt davon ab, ob man sich schon anmelden kann
$path = $link('invite', $anna);
$show('Einladung: Formular', $guest()($path));
$show('Einladung: angenommen', $submit($guest(), $path, $new));
foreach( ['inaktiv', 'abgelaufen', 'inaktiv-abgelaufen', 'papierkorb', 'unbestaetigt', 'gruppe-inaktiv', 'gruppe-geloescht', 'mandant-geloescht', 'super-neu', 'super-inaktiv'] as $name ) {
    $id = (int)$one("SELECT `id` FROM `cube_user` WHERE `email` = '$name@example.test'");
    $note("Einladung: $name", $message($submit($guest(), $link('invite', $id), $new)));
}
$pdo->exec("UPDATE `cube_user` SET `language` = ( SELECT `id` FROM `cube_languages` WHERE `htmlLang` = 'en-GB' LIMIT 1 ) WHERE `id` = $anna");
$show('Einladung: in der Sprache des Kontos', $guest()($link('invite', $anna) .'&lang=de-DE'));
$pdo->exec("UPDATE `cube_user` SET `language` = 1 WHERE `id` = $anna");

/* 8. Neue E-Mail-Adresse bestätigen */

$mailLog = T_WORK .'mail.log';
$config = $site .'admin/include/config.php';
file_put_contents($config, str_replace("define('C_MAIL_LOG', '')", "define('C_MAIL_LOG', '$mailLog')", file_get_contents($config)));
$mails = function() use ( $mailLog ): array {
    preg_match_all('~^An: (.*?)\r?\nBetreff: (.*?)\r?$~m', is_file($mailLog) ? file_get_contents($mailLog) : '', $m);
    @unlink($mailLog);
    return array_map(fn($to, $subject) => "$to: $subject", $m[1], $m[2]);
};
$pending = fn(int $id, ?string $email) => $pdo->prepare('UPDATE `cube_user` SET `emailPending` = ? WHERE `id` = ?')->execute([$email, $id]);

foreach( ['ohne Token' => 'emailConfirm/', 'englisch' => 'emailConfirm/?lang=en-GB', 'unbekannter Token' => 'emailConfirm/?token='. str_repeat('a', 64)] as $name => $path ) {
    $show("E-Mail-Adresse: $name", $guest()($path));
}
$pdo->exec('DELETE FROM `cube_user_token`');
$pending($anna, 'anna<neu>@example.test');
$path = $link('emailConfirm', $anna);
$browse = $guest();
$response = $browse($path);
$show('E-Mail-Adresse: Formular', $response);
$note('E-Mail-Adresse: Adresse geht nicht an andere Seiten', preg_match('~^Referrer-Policy: (\S+)~mi', $response['headers'], $m) ? $m[1] : null);
$show('E-Mail-Adresse: ohne Token des Formulars', $browse($path, ['submitForm' => 1]));
$note('E-Mail-Adresse: Link gilt nicht für ein Passwort', $message($guest()(str_replace('emailConfirm/', 'password/', $path))));

$pdo->exec("CREATE TRIGGER `testfehler` BEFORE UPDATE ON `cube_user` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'");
$response = $submit($browse, $path);
$pdo->exec('DROP TRIGGER `testfehler`');
$note('E-Mail-Adresse: Fehler beim Speichern', [$message($response), $user($anna)['email'], $tokens($anna), $mails()]);

$link('passwordReset', $anna);
$link('invite', $anna);
$version = (int)$user($anna)['version'];
$pdo->exec("UPDATE `cube_user` SET `verified` = NULL WHERE `id` = $anna");
$show('E-Mail-Adresse: übernommen', $submit($browse, $path));
$row = $user($anna);
$note('E-Mail-Adresse: Folgen', ['Adresse' => $row['email'], 'vorgemerkt' => $row['emailPending'], 'bestätigt' => $row['verified'], 'Version' => (int)$row['version'] - $version, 'Links' => $tokens($anna), 'Mails' => $mails()]);
$show('E-Mail-Adresse: Link ein zweites Mal', $browse($path));

$pending($anna, 'ANNA<neu>@example.test');
$submit($browse, $link('emailConfirm', $anna));
$note('E-Mail-Adresse: nur andere Schreibweise', [$user($anna)['email'], $mails()]);

$pending($anna, 'aktiv@example.test');
$show('E-Mail-Adresse: inzwischen vergeben', $submit($browse, $link('emailConfirm', $anna)));
$note('E-Mail-Adresse: vergeben, Folgen', [$user($anna)['email'], $user($anna)['emailPending'], $tokens($anna), $mails()]);

$path = $link('emailConfirm', $anna);
$show('E-Mail-Adresse: Änderung abgebrochen', $browse($path));
$pending($anna, 'anna.neu@example.test');
$values = $form($browse($path)['html'], 'submitForm');
$pending($anna, null);
$note('E-Mail-Adresse: während des Ausfüllens abgebrochen', [$message($browse($path, $values)), $user($anna)['email']]);

/* Absichtlich ausgelöste Fehler gehören nicht zu den PHP-Meldungen */

$log = file(T_WORK .'php.log');
tCheck('Fehler beim Speichern stehen im Protokoll', count(preg_grep('/TESTFEHLER/', $log)) === 2, $log);
file_put_contents(T_WORK .'php.log', implode('', preg_grep('/TESTFEHLER/', $log, PREG_GREP_INVERT)));

$compare('loginpages');
