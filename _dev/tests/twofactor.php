<?php

/* Zwei-Faktor-Anmeldung: Codes, Anmeldung in zwei Schritten, Sperre, Profil, Zurücksetzen, Pflicht, Datenbank-Update */

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';

define('C_SALT', str_repeat('Testsalz', 4));
include $site .'admin/function/function.cbTotp.php';
include $site .'admin/function/function.cbTotpEncrypt.php';

/* 1. Berechnung */

$key = '12345678901234567890';
$rfc = [59 => '94287082', 1111111109 => '07081804', 1111111111 => '14050471', 1234567890 => '89005924', 2000000000 => '69279037', 20000000000 => '65353130'];
tCheck('Codes wie in RFC 6238', array_map(fn($time) => cbTotpCode($key, intdiv($time, 30), 8), array_keys($rfc)) === array_values($rfc));
tCheck('Base32 wie in RFC 4648', array_map('cbTotpBase32', ['f', 'fo', 'foo', 'foob', 'fooba', 'foobar']) === ['MY', 'MZXQ', 'MZXW6', 'MZXW6YQ', 'MZXW6YTB', 'MZXW6YTBOI']);
$at = fn(int $offset) => cbTotpMatch($key, cbTotpCode($key, 1000 + $offset), 30000);
tCheck('Ein Abschnitt Abweichung erlaubt, zwei nicht', [$at(-2), $at(-1), $at(0), $at(1), $at(2)] === [null, 999, 1000, 1001, null]);

$encrypted = cbTotpEncrypt($key, 5);
tCheck('Schlüssel verschlüsselt und nur für dieses Konto lesbar', !str_contains(base64_decode($encrypted), $key) && cbTotpDecrypt($encrypted, 5) === $key && cbTotpDecrypt($encrypted, 6) === null);
$changed = base64_decode($encrypted);
$changed[30] = chr(ord($changed[30]) ^ 1);
tCheck('Veränderte Daten werden abgelehnt', cbTotpDecrypt(base64_encode($changed), 5) === null && cbTotpDecrypt('', 5) === null && cbTotpDecrypt('Unsinn', 5) === null);
tCheck('Notfall-Code: nur genau zehn gültige Zeichen', array_filter(['ABCDE-FGH230', 'ABCDE-FGH231', '0ABCDE-FGH23', 'ABCDE-FGH23!', 'ABCDE-FGH23ä', 'ABCDE-FGH234', 'ABCDE-FGH2', 'ABCDE.FGH23', ''], fn($value) => !is_null(cbRecoveryHash($value, 5))) === []);
tCheck('Notfall-Code: Schreibweise egal, Konto nicht', cbRecoveryHash('abcde-fgh23', 5) === cbRecoveryHash('ABCDE FGH23', 5) && cbRecoveryHash('ABCDEFGH23', 5) !== cbRecoveryHash('ABCDEFGH23', 6));

/* Hilfen */

// E-Mails in eine Datei schreiben
$mailLog = T_WORK .'mail.log';
$config = file_get_contents($site .'admin/include/config.php');
file_put_contents($site .'admin/include/config.php', str_replace("define('C_MAIL_LOG', '')", "define('C_MAIL_LOG', '$mailLog')", $config, $replaced));
$mails = function(string $text) use ( $mailLog ): int {
    return substr_count(is_file($mailLog) ? quoted_printable_decode(file_get_contents($mailLog)) : '', $text);
};
$mailLocked = 'mehrfach ein falscher Code';
tCheck('E-Mails werden mitgeschrieben', $replaced === 1);

$page = 'profile/?action=twoFactor'; # Formular abschicken
$tab = 'profile/'; # Reiter im Profil
$secrets = [];
// Aktueller Code der App. $fresh: vergessen, dass er schon benutzt wurde (sonst müsste der Test 30 Sekunden warten)
$app = function(int $userId, bool $fresh = true) use ( &$secrets, $pdo ): string {
    if( $fresh ) {
        $pdo->exec("UPDATE `cube_user_totp` SET `lastStep` = 0 WHERE `userId` = $userId");
    }
    return cbTotpCode($secrets[$userId], intdiv(time(), 30));
};
$wrong = fn(int $userId) => str_pad((string)( ( (int)$app($userId, false) + 500000 ) % 1000000 ), 6, '0', STR_PAD_LEFT);
$submit = function(callable $person, string $step, array $values) use ( $page, $tab, $forms ): array {
    // Das Formular ohne 'action' (die andere hat das Abmelden)
    $own = array_filter($forms($person($tab)['html']), fn($form) => isset($form['hash']) && !isset($form['action']));
    return $person($page, ['step' => $step] + $values + ( reset($own) ?: [] ));
};
$base32 = function(string $text): string {
    $bits = '';
    foreach( str_split($text) as $char ) {
        $bits .= str_pad(decbin(strpos('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567', $char)), 5, '0', STR_PAD_LEFT);
    }
    return implode('', array_map(fn($byte) => chr(bindec($byte)), array_filter(str_split($bits, 8), fn($byte) => strlen($byte) === 8)));
};
// Einrichten wie im Browser. Rückgabe: Notfall-Codes
$enable = function(callable $person, int $userId) use ( &$secrets, $submit, $tab, $password, $base32, $app ): array {
    $submit($person, 'start', ['password' => $password]);
    preg_match('/<code[^>]*>([A-Z2-7 ]+)</', $person($tab)['html'], $m);
    $secrets[$userId] = $base32(str_replace(' ', '', $m[1] ?? ''));
    $response = $submit($person, 'confirm', ['code' => $app($userId)]);
    preg_match_all('/\b[A-Z2-7]{5}-[A-Z2-7]{5}\b/', $response['html'], $m);
    return $m[0];
};
$code = function(callable $person, string $value, array $extra = ['submitCode' => 1]) use ( $form ): array {
    return $person('', ['code' => $value] + $extra + ( $form($person('')['html'], 'loginToken') ?? [] ));
};
$loggedIn = fn(callable $person) => $person('dashboard/')['code'] === 200;
$asksCode = fn(callable $person) => str_contains($person('')['html'], 'name="submitCode"');
$counter = fn() => (int)$one("SELECT COALESCE(MAX(`attempts`), 0) FROM `cube_login_attempts` WHERE `identifier` LIKE 'totp:%'");
$unlock = fn() => $pdo->exec('DELETE FROM `cube_login_attempts`');

/* 2. Einrichten im Profil */

$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);
$secondUgc = tInsert($pdo, 'user_group_client', ['userId' => $userId, 'clientId' => $second, 'type' => 'admin', 'status' => 'active', 'valid' => 'permanent', 'session' => 'alt']);

tCheck('Profil: ausgeschaltet', $shows($request('profile/'), 'Ausgeschaltet') && $shows($request($tab), 'Aktuelles Passwort'));
$response = $request('profile/?action=edit');
tCheck('Beim Bearbeiten: Reiter mit Status und Link', $shows($response, 'Zwei-Faktor-Anmeldung einrichten') && str_contains($response['html'], 'action=twoFactor"') && !str_contains($response['html'], 'name="step"'));
$response = $request($page);
tCheck('Link öffnet den Reiter im Profil', str_ends_with($response['location'], 'profile/') && str_contains($request($tab)['html'], 'data-tab="5" class="a"'), $response['location']);
$response = $submit($request, 'start', ['password' => 'falsch']);
tCheck('Einrichten nur mit richtigem Passwort', $shows($response, 'aktuelle Passwort ist nicht korrekt') && !str_contains($response['html'], 'otpauth'), $brief($response));
$response = $request($page, ['step' => 'start', 'password' => $password, 'hash' => 'x']);
tCheck('Einrichten ohne gültigen Formular-Hash abgelehnt', $shows($response, 'Formular ist abgelaufen') && !str_contains($request($tab)['html'], 'otpauth'));
$submit($request, 'start', ['password' => $password]);
$html = html_entity_decode($request($tab)['html']);
preg_match('/<code[^>]*>([A-Z2-7 ]+)</', $html, $m);
$shown = str_replace(' ', '', $m[1] ?? '');
tCheck('Schlüssel und Adresse für den QR-Code', strlen($shown) === 32 && preg_match('/"uri":"otpauth:\/\/totp\/[^"?]+\?secret='. $shown .'&issuer=[^"&]+"/', $html) === 1, $html);
$secrets[$userId] = $base32($shown);
tCheck('Einrichtung im Profil: Reiter bleiben stehen', $shows(['html' => $html], 'Mein Profil') && str_contains($html, 'data-tab="1"'));
$submit($request, 'cancel', []);
tCheck('Einrichtung abbrechen', !str_contains($request($tab)['html'], 'otpauth'));
$submit($request, 'start', ['password' => $password]);
preg_match('/<code[^>]*>([A-Z2-7 ]+)</', $request($tab)['html'], $m);
$secrets[$userId] = $base32(str_replace(' ', '', $m[1] ?? ''));
$response = $submit($request, 'confirm', ['code' => $wrong($userId)]);
tCheck('Falscher Code schaltet nicht ein', $shows($response, 'Der Code ist falsch') && $one('SELECT COUNT(*) FROM `cube_user_totp`') == 0, $brief($response));
$person = $browser($url);
$signIn($person, 'super@example.test');
tCheck('Vor der Bestätigung: Anmeldung ohne Code', $loggedIn($person));

$codes = $enable($request, $userId);
$row = $pdo->query('SELECT * FROM `cube_user_totp`')->fetch();
tCheck('Eingeschaltet, zehn Notfall-Codes werden angezeigt', $row && $row['userId'] == $userId && count(array_unique($codes)) === 10, $codes);
tCheck('Datenbank enthält weder Schlüssel noch Notfall-Codes im Klartext', !str_contains(base64_decode($row['secret'] ?? ''), $secrets[$userId]) && $one("SELECT COUNT(*) FROM `cube_user_recovery` WHERE `codeHash` LIKE '". $codes[0] ."%' OR LENGTH(`codeHash`) != 64") == 0);
tCheck('Andere Anmeldungen des Kontos beendet, diese bleibt', $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = $secondUgc") === null && $loggedIn($request));
tCheck('E-Mail über das Einschalten', $mails('wurde eingeschaltet') > 0);
$response = $request($tab);
tCheck('Notfall-Codes werden kein zweites Mal angezeigt', !preg_match('/[A-Z2-7]{5}-[A-Z2-7]{5}/', $response['html']) && $shows($response, 'Unbenutzte Notfall-Codes: 10') && $shows($request('profile/'), 'Eingeschaltet seit '. date('d.m.Y')), $brief($request('profile/')));

/* 3. Anmelden mit Code */

$login = function() use ( $browser, $url, $signIn, $email, $clientId, $password, $form ): callable {
    $person = $browser($url);
    $values = $form($person('')['html'], 'loginToken');
    $person('', ['email' => $email, 'password' => $password, 'clientId' => $clientId] + $values);
    return $person;
};
$person = $login();
tCheck('Nach dem Passwort: Abfrage des Codes', $asksCode($person));
$codesSeen = array_map(fn($path) => $person($path)['code'], ['dashboard/', 'content/?container=1', $page, 'ajax/ajax.php?action=tab&area=profile&tab=2']);
tCheck('Nur mit Passwort: Backend und Ajax nicht erreichbar', $codesSeen === [302, 302, 302, 401], $codesSeen);
tCheck('Nur mit Passwort: Datenbank kennt keine neue Sitzung', $loggedIn($request));
$response = $code($person, '');
tCheck('Leerer Code zählt nicht als Versuch', $shows($response, 'Bitte geben Sie einen Code ein') && $counter() === 0, $brief($response));
$response = $code($person, $wrong($userId));
tCheck('Falscher Code', $response['code'] === 200 && $shows($response, 'falsch oder wurde schon benutzt') && !$loggedIn($person), $brief($response));
$response = $person('', ['submitCode' => 1, 'code' => $app($userId), 'loginToken' => 'x']);
tCheck('Code ohne gültiges Login-Token abgelehnt', $response['code'] === 200 && !$loggedIn($person));
$current = $app($userId);
$response = $code($person, substr($current, 0, 3) .' '. substr($current, 3));
tCheck('Richtiger Code meldet an', $response['code'] === 302 && str_contains($response['location'], 'dashboard') && $loggedIn($person), $brief($response));
tCheck('Zähler danach gelöscht', $counter() === 0);

$person = $login();
$response = $code($person, $current);
tCheck('Derselbe Code gilt kein zweites Mal', $shows($response, 'schon benutzt') && !$loggedIn($person), $brief($response));
$app($userId);
$response = $code($person, cbTotpCode($secrets[$userId], intdiv(time(), 30) - 3));
tCheck('Abgelaufener Code', $shows($response, 'falsch oder wurde schon benutzt') && !$loggedIn($person));

// Gleichzeitig: zwei Webserver, gleicher Code
$otherUrl = tServer($site, [], __DIR__ .'/site_router.php');
$results = [];
foreach( ['App-Code' => fn() => $app($userId), 'Notfall-Code' => fn() => $codes[9]] as $label => $value )
{
    $unlock();
    $people = [$login(), $login()];
    $second = $browser($otherUrl);
    $second('', ['email' => $email, 'password' => $password, 'clientId' => $clientId] + $form($second('')['html'], 'loginToken'));
    $people[1] = $second;
    $tokens = array_map(fn($person) => $form($person('')['html'], 'loginToken'), $people);
    $value = $value();
    $multi = curl_multi_init();
    $handles = array_map(fn($person, $token) => $person('', ['submitCode' => 1, 'code' => $value] + $token, null, 'GET', true), $people, $tokens);
    foreach( $handles as $handle ) {
        curl_multi_add_handle($multi, $handle);
    }
    do {
        curl_multi_exec($multi, $active);
        curl_multi_select($multi, 0.1);
    } while( $active );
    $status = array_map(fn($handle) => curl_getinfo($handle, CURLINFO_RESPONSE_CODE), $handles);
    foreach( $handles as $handle ) {
        curl_multi_remove_handle($multi, $handle);
    }
    sort($status);
    tCheck("Gleichzeitig: $label gilt nur einmal", $status === [200, 302], $status);
}

/* 4. Notfall-Codes, Abbrechen, Ablauf */

$unlock();
$person = $login();
$response = $code($person, strtolower($codes[0]));
tCheck('Notfall-Code meldet an', $response['code'] === 302 && $loggedIn($person), $brief($response));
$person = $login();
tCheck('Notfall-Code gilt nur einmal', $shows($code($person, $codes[0]), 'schon benutzt') && !$loggedIn($person) && $one('SELECT COUNT(*) FROM `cube_user_recovery`') == 8);

$code($person, '', ['cancelCode' => 1]);
tCheck('Abbrechen führt zurück zum Login', !$asksCode($person) && $shows($person(''), 'Passwort'));
$response = $person('', ['submitCode' => 1, 'code' => $app($userId), 'loginToken' => $form($person('')['html'], 'loginToken')['loginToken']]);
tCheck('Code ohne vorheriges Passwort', $response['code'] === 200 && !$loggedIn($person) && $shows($response, 'Bitte beginnen Sie von vorn'), $brief($response));

$age = function(): void {
    foreach( glob(T_WORK .'tmp/sess_*') as $file ) {
        file_put_contents($file, preg_replace('/("password";s:64:"[0-9a-f]+";s:7:"expires";i:)\d+/', '${1}1000000000', file_get_contents($file)));
    }
};
$person = $login();
$age();
$response = $person('', ['submitCode' => 1, 'code' => $app($userId)]);
tCheck('Nach zehn Minuten beginnt die Anmeldung von vorn', $shows($response, 'Bitte beginnen Sie von vorn') && !$asksCode($person) && !$loggedIn($person), $brief($response));

$person = $login();
$pdo->prepare('UPDATE `cube_user` SET `password` = ? WHERE `id` = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
tCheck('Passwort inzwischen geändert: von vorn', !$asksCode($person));

/* 5. Sperre */

$unlock();
$before = $mails($mailLocked);
$person = $login();
for( $i = 1; $i <= 4; $i++ ) {
    $code($person, $wrong($userId));
}
$person = $login();
tCheck('Neues Passwort setzt den Zähler nicht zurück', $counter() === 4 && $mails($mailLocked) === $before, $counter());
$response = $code($person, $wrong($userId));
tCheck('Fünfter Fehlversuch sperrt', $shows($response, 'Zu viele Fehlversuche'), $brief($response));
$sent = $mails($mailLocked) - $before;
$person = $login();
$response = $code($person, $app($userId));
tCheck('Gesperrt: auch der richtige Code hilft nicht', $shows($response, 'Zu viele Fehlversuche') && !$loggedIn($person), $brief($response));
$response = $code($person, $codes[1]);
tCheck('Gesperrt: Notfall-Code wird nicht verbraucht', $shows($response, 'Zu viele Fehlversuche') && $one('SELECT COUNT(*) FROM `cube_user_recovery`') == 8);
tCheck('Genau eine E-Mail über die Sperre', $sent > 0 && $mails($mailLocked) - $before === $sent, [$sent, $mails($mailLocked) - $before]);
$pdo->exec("UPDATE `cube_login_attempts` SET `lockedUntil` = NOW() - INTERVAL 1 SECOND WHERE `identifier` LIKE 'totp:%'");
tCheck('Nach der Sperre wieder möglich', $code($person, $app($userId))['code'] === 302 && $loggedIn($person));
$request = $person;

/* 6. Neues Passwort per Link lässt den zweiten Faktor eingeschaltet */

$token = bin2hex(random_bytes(32));
tInsert($pdo, 'user_token', ['userId' => $userId, 'type' => 'passwordReset', 'tokenHash' => hash('sha256', $token), 'expires' => date('Y-m-d H:i:s', time() + 86400), 'created' => date('Y-m-d H:i:s')]);
$person = $browser($url);
$newPassword = 'Neu-'. bin2hex(random_bytes(8)) .'!A';
$response = $person("password/?token=$token", ['password' => $newPassword, 'passwordRepeat' => $newPassword] + ( $form($person("password/?token=$token")['html'], 'passwordToken') ?? [] ));
$changed = password_verify($newPassword, $one("SELECT `password` FROM `cube_user` WHERE `id` = $userId"));
$pdo->prepare('UPDATE `cube_user` SET `password` = ? WHERE `id` = ?')->execute([$hash, $userId]);
$person = $login();
tCheck('Passwort-Link ändert das Passwort, der Code bleibt nötig', $changed && $asksCode($person) && !$loggedIn($person), $brief($response));
$code($person, $app($userId));
$request = $person;

/* 7. Neue Notfall-Codes und Ausschalten */

$response = $submit($request, 'codes', ['password' => $password, 'code' => $wrong($userId)]);
tCheck('Neue Notfall-Codes nur mit richtigem Code', $shows($response, 'falsch oder wurde schon benutzt') && $one('SELECT COUNT(*) FROM `cube_user_recovery`') == 8, $brief($response));
$response = $submit($request, 'codes', ['password' => $password, 'code' => $codes[1] .'0']);
tCheck('Notfall-Code mit angehängter 0 wird abgelehnt und nicht verbraucht', $shows($response, 'falsch oder wurde schon benutzt') && $one('SELECT COUNT(*) FROM `cube_user_recovery`') == 8, $brief($response));
$lastStep = $app($userId);
$submit($request, 'codes', ['password' => 'falsch', 'code' => $lastStep]);
tCheck('Falsches Passwort verbraucht den Code nicht', $one("SELECT `lastStep` FROM `cube_user_totp` WHERE `userId` = $userId") == 0);
$response = $submit($request, 'codes', ['password' => $password, 'code' => $app($userId)]);
preg_match_all('/\b[A-Z2-7]{5}-[A-Z2-7]{5}\b/', $response['html'], $m);
$person = $login();
tCheck('Neue Notfall-Codes ersetzen die alten', count($m[0]) === 10 && $shows($code($person, $codes[1]), 'schon benutzt') && $code($person, $m[0][0])['code'] === 302, $m[0]);
$request = $person;

$response = $submit($request, 'disable', ['password' => $password, 'code' => $wrong($userId)]);
tCheck('Ausschalten nur mit richtigem Code', $one('SELECT COUNT(*) FROM `cube_user_totp`') == 1);
$response = $submit($request, 'disable', ['password' => $password, 'code' => $app($userId)]);
tCheck('Ausgeschaltet', $response['code'] === 302 && $one('SELECT COUNT(*) FROM `cube_user_totp`') == 0 && $one('SELECT COUNT(*) FROM `cube_user_recovery`') == 0 && $shows($request('profile/'), 'wurde ausgeschaltet') && $mails('wurde ausgeschaltet') > 0, $brief($response));
$request = $login();
tCheck('Danach Anmeldung wieder ohne Code', $loggedIn($request));

/* 8. Zurücksetzen durch andere */

$user = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$anna = tInsert($pdo, 'user', $user + ['email' => 'anna@example.test', 'firstname' => 'Anna', 'lastname' => 'Test']);
$annaUgc = tInsert($pdo, 'user_group_client', ['userId' => $anna, 'groupId' => $admin['groupId'], 'clientId' => $clientId, 'type' => 'admin', 'status' => 'active', 'valid' => 'permanent']);
$ben = tInsert($pdo, 'user', $user + ['email' => 'ben@example.test', 'firstname' => 'Ben', 'lastname' => 'Test']);
$role = tInsert($pdo, 'role', ['clientId' => $clientId, 'name' => 'Personal', 'groupView' => json_encode([(string)$admin['groupId']]), 'groupEdit' => json_encode([(string)$admin['groupId']])]);
$group = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => 'Personal', 'roleId' => $role]);
$benUgc = tInsert($pdo, 'user_group_client', ['userId' => $ben, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);

$switchOn = function(int $userId) use ( $pdo ): void {
    $pdo->prepare('INSERT INTO `cube_user_totp` SET `userId` = ?, `secret` = ?, `lastStep` = 0, `created` = NOW()')->execute([$userId, 'x']);
};
$isOn = fn(int $userId) => $one("SELECT COUNT(*) FROM `cube_user_totp` WHERE `userId` = $userId") == 1;
$button = fn(callable $person, string $path) => $form($person($path)['html'], 'twoFactorReset');

tCheck('Kein Knopf, wenn ausgeschaltet', $button($request, "user/?id=$annaUgc") === null && $shows($request("user/?id=$annaUgc"), 'Anna'));
$switchOn($anna);
$values = $button($request, "user/?id=$annaUgc");
$request("user/?action=twoFactorReset&id=$annaUgc", ['hash' => 'x'] + ( $values ?? [] ));
tCheck('Zurücksetzen ohne gültigen Hash abgelehnt', $values !== null && $isOn($anna));

tInsert($pdo, 'user_group_client', ['userId' => $anna, 'clientId' => $secondUgc ? $one("SELECT `clientId` FROM `cube_user_group_client` WHERE `id` = $secondUgc") : 0, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
$request("user/?action=twoFactorReset&id=$annaUgc", $values);
tCheck('Konto in zwei Mandanten: Admin darf nicht zurücksetzen', $button($request, "user/?id=$annaUgc") === null && $isOn($anna));

$reader = $browser($url);
$reader('', ['email' => 'ben@example.test', 'password' => $password, 'clientId' => $clientId] + $form($reader('')['html'], 'loginToken'));
$carl = tInsert($pdo, 'user', $user + ['email' => 'carl@example.test', 'firstname' => 'Carl', 'lastname' => 'Test']);
$carlUgc = tInsert($pdo, 'user_group_client', ['userId' => $carl, 'groupId' => $admin['groupId'], 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
$switchOn($carl);
$response = $reader("user/?id=$carlUgc");
tCheck('Benutzer mit Bearbeiten-Recht darf nicht zurücksetzen', $shows($response, 'Carl') && $form($response['html'], 'twoFactorReset') === null, $brief($response));
$response = $request("user/?action=twoFactorReset&id=$carlUgc", $button($request, "user/?id=$carlUgc") ?? []);
tCheck('Admin setzt zurück, das Konto erhält eine E-Mail', $response['code'] === 302 && !$isOn($carl) && $mails('ein Administrator hat') > 0 && $shows($request("user/?id=$carlUgc"), 'wurde zurückgesetzt'), $brief($response));

$super = $browser($url);
$super('', ['email' => 'super@example.test', 'password' => $password, 'clientId' => $clientId] + $form($super('')['html'], 'loginToken'));
$request2 = $super("user/?action=twoFactorReset&id=$annaUgc", $button($super, "user/?id=$annaUgc") ?? []);
tCheck('Superadmin darf es auch bei zwei Mandanten', !$isOn($anna), $brief($request2));

$dora = tInsert($pdo, 'user', $user + ['email' => 'dora@example.test', 'firstname' => 'Dora', 'lastname' => 'Test']);
$doraUgc = tInsert($pdo, 'user_group_client', ['userId' => $dora, 'type' => 'superadmin', 'status' => 'active', 'valid' => 'permanent']);
$switchOn($dora);
$response = $super("superadmin/?id=$doraUgc", $button($super, "superadmin/?id=$doraUgc") ?? []);
tCheck('Superadmin setzt anderen Superadmin zurück', !$isOn($dora) && $shows($super("superadmin/?id=$doraUgc"), 'wurde zurückgesetzt'), $brief($response));
$superId = (int)$one("SELECT `id` FROM `cube_user` WHERE `email` = 'super@example.test'");
$superUgc = $one("SELECT `id` FROM `cube_user_group_client` WHERE `userId` = $superId");
$switchOn($superId);
tCheck('Eigenes Konto: kein Knopf', $button($super, "superadmin/?id=$superUgc") === null);

/* 9. Pflicht zur Zwei-Faktor-Anmeldung */

$policy = fn() => $one("SELECT `value` FROM `cube_system` WHERE `name` = 'twoFactorRequired'");
$setPolicy = fn(callable $person, string $value, array $extra = []) => $person('security/', $extra + ['policy' => $value] + ( $form($person('security/')['html'], 'submitForm') ?? [] ));
$signInAs = function(string $email) use ( $browser, $url, $form, $password, $clientId ): callable {
    $person = $browser($url);
    $person('', ['email' => $email, 'password' => $password, 'clientId' => $clientId] + $form($person('')['html'], 'loginToken'));
    return $person;
};
$ends = fn(array $response, string $path) => $response['code'] === 302 && str_ends_with($response['location'], '/admin/'. $path);

$response = $request('security/');
tCheck('Seite "Sicherheit" nur für Superadmins', $ends($response, 'dashboard/') && !str_contains($request('settings/')['html'], 'security/') && str_contains($super('settings/')['html'], 'security/'), $brief($response));

$pdo->exec("DELETE FROM `cube_user_totp`");
$response = $setPolicy($super, 'all');
tCheck('Ohne eigene Zwei-Faktor-Anmeldung keine Pflicht', $shows($response, 'richten Sie die Zwei-Faktor-Anmeldung zuerst') && $policy() === false, $brief($response));
$switchOn($superId);
$setPolicy($super, 'all', ['hash' => 'x']);
tCheck('Pflicht ohne gültigen Formular-Hash abgelehnt', $policy() === false);
$setPolicy($super, 'jeder');
tCheck('Unbekannte Stufe abgelehnt', $policy() === false);

$emails = function(array $response): array {
    preg_match_all('/<td>([a-z]+)@example\.test<\/td>/', $response['html'], $m);
    return $m[1];
};
$pdo->exec("UPDATE `cube_user_group_client` SET `status` = 'inactive' WHERE `id` = $carlUgc");
tInsert($pdo, 'user_group_client', ['userId' => tInsert($pdo, 'user', ['email' => 'neu@example.test', 'verified' => null] + $user), 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
$response = $super('security/');
tCheck('Übersicht: Superadmins, Admins, andere; ohne inaktive und nur eingeladene Konten', $emails($response) === ['dora', 'admin', 'anna', 'ben'] || $emails($response) === ['dora', 'anna', 'admin', 'ben'], $emails($response));
tCheck('Übersicht zählt die Konten', $shows($response, '4 von 5 aktiven Konten') && !$shows($response, 'orange'), $brief($response));

// Pflicht für Admins: $request ist angemeldet, bevor sie gilt
$reader = $signInAs('ben@example.test');
$before = $loggedIn($request);
$response = $setPolicy($super, 'admin');
tCheck('Pflicht für Admins gespeichert', $ends($response, 'security/') && $policy() === 'admin' && $shows($super('security/'), 'Einstellung wurde gespeichert') && substr_count($super('security/')['html'], 'badge-orange') === 3, $brief($response));
$response = $request('content/?container=1');
tCheck('Angemeldeter Admin landet bei der Einrichtung', $before && $ends($response, 'profile/'), $response['location']);
$seen = [$request('ajax/ajax.php?action=tab&area=profile&tab=2')['code'], $ends($request('profile/?action=edit'), 'profile/'), $ends($request('user/?action=new', ['submitForm' => 1]), 'profile/'), $ends($request('changeClient/?id=1'), 'profile/')];
tCheck('Bis dahin sind Ajax, Bearbeiten, Absenden und Mandantenwechsel gesperrt', $seen === [401, true, true, true], $seen);
$response = $request('profile/');
tCheck('Einrichtung ohne andere Reiter und Navigation, Abmelden bleibt', $shows($response, 'ist die Zwei-Faktor-Anmeldung vorgeschrieben') && !str_contains($response['html'], 'data-tab="1"') && !str_contains($response['html'], 'dashboard/"><span') && !str_contains($response['html'], 'globalSearch" name') && !str_contains($response['html'], 'action=edit') && str_contains($response['html'], 'formLogout'), $brief($response));
tCheck('Benutzer ohne Admin-Rechte arbeiten weiter', $loggedIn($reader));

$pdo->exec("UPDATE `cube_user_group_client` SET `type` = 'user' WHERE `id` = $ugcId");
tCheck('Admin in einem anderen Mandanten: auch hier Pflicht', $ends($request('dashboard/'), 'profile/'));
$pdo->exec("UPDATE `cube_user_group_client` SET `type` = 'admin' WHERE `id` = $ugcId");

$request('content/?container=1');
$submit($request, 'start', ['password' => $password]);
preg_match('/<code[^>]*>([A-Z2-7 ]+)</', $request('profile/')['html'], $m);
$secrets[$userId] = $base32(str_replace(' ', '', $m[1] ?? ''));
$response = $submit($request, 'confirm', ['code' => $app($userId)]);
tCheck('Nach der Einrichtung geht es zur gewünschten Seite', preg_match('/href="[^"]*content\/\?container=1"[^>]*>Ich habe die Codes gesichert/', $response['html']) === 1 && $request('content/?container=1')['code'] === 200, $brief($response));
$response = $request('profile/');
tCheck('Kein Knopf zum Ausschalten', $shows($response, 'lässt sich nicht ausschalten') && !str_contains($response['html'], 'value="disable"') && str_contains($response['html'], 'value="codes"') && str_contains($response['html'], 'data-tab="1"'));
$response = $submit($request, 'disable', ['password' => $password, 'code' => $app($userId)]);
tCheck('Ausschalten auch direkt abgelehnt', $shows($response, 'lässt sich nicht ausschalten') && $isOn($userId), $brief($response));

$setPolicy($super, 'all');
tCheck('Pflicht für alle', $ends($reader('dashboard/'), 'profile/') && $ends($signInAs('dora@example.test')('dashboard/'), 'profile/'));
$enable($reader, $ben);
tCheck('Benutzer richtet ein und arbeitet weiter', $isOn($ben) && $loggedIn($reader));
$response = $request("user/?action=twoFactorReset&id=$benUgc", $button($request, "user/?id=$benUgc") ?? []);
tCheck('Zurückgesetzt: neue Einrichtung nötig', !$isOn($ben) && $ends($reader('dashboard/'), 'profile/'), $brief($response));

$pdo->exec('RENAME TABLE `cube_system` TO `cube_system_weg`, `cube_user_totp` TO `cube_totp_weg`');
$pdo->exec('CREATE TABLE `cube_system` AS SELECT * FROM `cube_system_weg`');
$response = $reader('dashboard/');
tCheck('Zwei-Faktor-Anmeldung nicht lesbar: kein Zugang', $response['code'] === 503, $response['code']);
$pdo->exec('DROP TABLE `cube_system`');
$pdo->exec('RENAME TABLE `cube_system_weg` TO `cube_system`, `cube_totp_weg` TO `cube_user_totp`');

$setPolicy($super, 'none');
tCheck('Wieder freiwillig', $policy() === 'none' && $loggedIn($reader) && str_contains($request('profile/')['html'], 'value="disable"'));
$pdo->exec("DELETE FROM `cube_user_totp` WHERE `userId` != $superId");

/* 10. Fremder Schlüssel, fehlende Tabellen, Datenbank-Update */

$superIn = function() use ( $browser, $url, $form, $password, $clientId ): array {
    $person = $browser($url);
    $response = $person('', ['email' => 'super@example.test', 'password' => $password, 'clientId' => $clientId] + $form($person('')['html'], 'loginToken'));
    return [$person, $response];
};
[$person] = $superIn();
tCheck('Schlüssel nicht lesbar (andere config.php): keine Anmeldung', $asksCode($person) && $shows($code($person, '123456'), 'Der Code ist falsch') && !$loggedIn($person));
$pdo->exec('DELETE FROM `cube_user_totp`');

$pdo->exec('DROP TABLE `cube_user_totp`, `cube_user_recovery`');
[$person, $response] = $superIn();
tCheck('Tabellen fehlen trotz aktuellem Stand: keine Anmeldung', !$loggedIn($person) && $shows($response, 'Login nicht möglich'), $brief($response));

foreach( [15 => null, 16 => '016_user_totp'] as $version => $file ) {
    $pdo->exec("UPDATE `cube_system` SET `value` = '$version' WHERE `name` = 'schemaVersion'");
    if( $file ) {
        $pdo->exec(str_replace('{PREFIX}', 'cube_', file_get_contents(T_ROOT ."admin/migrations/$file.sql")));
    }
    [$person, $response] = $superIn();
    $update = $form($person('update/')['html'], 'hash');
    tCheck("Vor dem Datenbank-Update (Stand $version) kommt der Superadmin zur Update-Seite", $response['code'] === 302 && ( $update['action'] ?? '' ) === 'run', $brief($response));
}
$person('update/', $update ?? []);
tCheck('Update legt die Tabellen an', $one("SELECT `value` FROM `cube_system` WHERE `name` = 'schemaVersion'") >= 17 && $one('SELECT COUNT(*) FROM `cube_user_totp`') == 0 && $one('SELECT COUNT(*) FROM `cube_user_recovery`') == 0);

$log = tLog("/cbTwoFactorRead #01.*(user_totp|user_recovery)' doesn't exist/");
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
