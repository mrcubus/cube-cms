<?php

/* Profil: HTML und Weiterleitungen jeder Seite, Zeichen für Zeichen mit profilepages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\profilepages.php neu
// schreibt profilepages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Was gespeichert wird, prüfen profile.php und twofactor.php. Hier geht es nur darum, was die Seiten anzeigen.

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';

define('C_SALT', str_repeat('Testsalz', 4));
include $site .'admin/function/function.cbTotp.php';

/* Hilfen */

// Schlüssel und Notfall-Codes sind jedes Mal andere
$hide = function(array $response): array {
    $response['html'] = preg_replace(['~(<code[^>]*>)[A-Z2-7 ]+<~', '~(secret=)[A-Z2-7]{32}~', '~\b[A-Z2-7]{5}-[A-Z2-7]{5}\b~'], ['$1[Schlüssel]<', '$1[Schlüssel]', '[Code]'], $response['html']);
    return $response;
};
$get = fn(string $name, string $query = '', ?array $post = null) => $case($name, $hide($request('profile/'. $query, $post)));

// Formular öffnen, Angaben ändern, abschicken
$send = function(string $name, array $values, array $extra = []) use ( $form, $get, $request ): void {
    $post = $form($request('profile/?action=edit')['html'], 'submitForm') ?? [];
    $post['profile'] = array_replace($post['profile'] ?? [], $values);
    $get($name, '?action=edit', array_replace($post, $extra));
};
// Schritt der Zwei-Faktor-Anmeldung abschicken
$step = function(string $name, string $step, array $values = []) use ( $forms, $get, $request ): void {
    $own = array_values(array_filter($forms($request('profile/')['html']), fn($form) => isset($form['hash']) && !isset($form['action'])));
    $get($name, '?action=twoFactor', $values + ['step' => $step] + ( $own[0] ?? [] ));
};
$tab = fn(int $number) => $request("ajax/ajax.php?action=tab&area=profile&tab=$number");

/* 1. Lesen und bearbeiten */

$get('Lesen: wenige Angaben');
$pdo->exec("UPDATE `cube_user` SET `organization` = 'Firma & Co', `department` = 'Abteilung <b>', `position` = 'Leitung', `street` = 'Straße', `hnr` = '5a', `postalCode` = '01234', `city` = 'Köln', `phone` = '+49 1', `emailPending` = 'neu@example.test' WHERE `id` = $userId");
$get('Lesen: alle Angaben');
$get('Bearbeiten: alle Angaben', '?action=edit');
foreach( [2, 3, 4, 5] as $number ) {
    $tab($number);
    $get("Lesen: Reiter $number");
    $get("Bearbeiten: Reiter $number", '?action=edit');
}
$tab(1);
$pdo->exec("UPDATE `cube_user` SET `street` = NULL, `hnr` = NULL, `dateFormat` = '', `timeFormat` = '', `emailPending` = NULL WHERE `id` = $userId");
$get('Lesen: Adresse unvollständig, ohne Formate');
$get('Bearbeiten: Adresse unvollständig, ohne Formate', '?action=edit');
$pdo->exec("UPDATE `cube_user` SET `dateFormat` = 'd.m.Y', `timeFormat` = '24h', `emailPending` = 'neu@example.test' WHERE `id` = $userId");

$wrong = ['firstname' => ' ', 'city' => '<Neu>', 'hnr' => str_repeat('1', 21), 'language' => '999', 'dateFormat' => 'x', 'timeFormat' => 'x'];
$send('Fehler, Eingaben bleiben', $wrong + ['emailNew' => ' A@b ', 'emailNewRepeat' => 'a@c', 'emailPassword' => 'falsch', 'removePendingEmail' => '1', 'passwordCurrent' => 'falsch', 'passwordNew' => 'kurz', 'passwordNewRepeat' => 'kurz']);
$send('Falscher Hash', $wrong + ['emailNew' => 'dieb@example.test'], ['hash' => 'x']);
$send('Gespeichert', ['city' => 'Ulm']);
$post = $form($request('profile/?action=edit')['html'], 'submitForm');
$strong = 'Neu-'. bin2hex(random_bytes(8)) .'!A';
$request('profile/?action=edit', array_replace_recursive($post, ['profile' => ['passwordCurrent' => $password, 'passwordNew' => $strong, 'passwordNewRepeat' => $strong, 'emailNew' => 'neu2@example.test', 'emailNewRepeat' => 'neu2@example.test', 'emailPassword' => $password]]));
$get('Hinweise nach dem Speichern');
$pdo->exec("UPDATE `cube_user` SET `password` = '$hash' WHERE `id` = $userId");

/* 2. Zwei-Faktor-Anmeldung */

$get('Zwei-Faktor: Link', '?action=twoFactor');
$get('Zwei-Faktor: ausgeschaltet');
$step('Zwei-Faktor: ohne Passwort', 'start');
$step('Zwei-Faktor: falscher Hash', 'start', ['hash' => 'x']);
$step('Zwei-Faktor: Code ohne begonnene Einrichtung', 'confirm', ['code' => '123456']);
$step('Zwei-Faktor: Einrichtung begonnen', 'start', ['password' => $password]);
$get('Zwei-Faktor: Schlüssel und QR-Code');
$get('Zwei-Faktor: Bearbeiten während der Einrichtung', '?action=edit');
$step('Zwei-Faktor: Code fehlt', 'confirm');
$step('Zwei-Faktor: abgebrochen', 'cancel');
$step('Zwei-Faktor: unbekannter Schritt', 'gibtesnicht');

// Code zum angezeigten Schlüssel
$code = function() use ( $request ): string {
    preg_match('/<code[^>]*>([A-Z2-7 ]+)</', $request('profile/')['html'], $m);
    $bits = '';
    foreach( str_split(str_replace(' ', '', $m[1] ?? '')) as $char ) {
        $bits .= str_pad(decbin(strpos('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567', $char)), 5, '0', STR_PAD_LEFT);
    }
    return cbTotpCode(implode('', array_map(fn($byte) => chr(bindec($byte)), str_split($bits, 8))), intdiv(time(), 30));
};
$step('Zwei-Faktor: Einrichtung erneut begonnen', 'start', ['password' => $password]);
$step('Zwei-Faktor: eingeschaltet, Notfall-Codes', 'confirm', ['code' => $code()]);
$pdo->exec("UPDATE `cube_user_totp` SET `created` = '2026-01-02 03:04:05'");
$get('Zwei-Faktor: Lesen, eingeschaltet');
$get('Zwei-Faktor: Bearbeiten, eingeschaltet', '?action=edit');
$step('Zwei-Faktor: Ausschalten ohne Angaben', 'disable');
$step('Zwei-Faktor: Neue Codes ohne Code', 'codes', ['password' => $password]);
$step('Zwei-Faktor: Beginnen, obwohl eingeschaltet', 'start', ['password' => $password]);
$pdo->exec("INSERT INTO `cube_system` (`name`, `value`) VALUES ('twoFactorRequired', 'all')");
$get('Pflicht: Lesen, eingeschaltet');
$step('Pflicht: Ausschalten abgelehnt', 'disable');

$pdo->exec('DELETE FROM `cube_user_totp`');
$pdo->exec('DELETE FROM `cube_user_recovery`');
$get('Pflicht: Einrichtung fehlt');
$get('Pflicht: Bearbeiten gesperrt', '?action=edit');
$request('content/?container=1');
$step('Pflicht: Einrichtung begonnen', 'start', ['password' => $password]);
$get('Pflicht: Schlüssel und QR-Code');
$step('Pflicht: eingerichtet, weiter zur gewünschten Seite', 'confirm', ['code' => $code()]);
$pdo->exec('DELETE FROM `cube_user_totp`');
$step('Pflicht: Einrichtung erneut begonnen', 'start', ['password' => $password]);
$step('Pflicht: eingerichtet, weiter zum Dashboard', 'confirm', ['code' => $code()]);
$pdo->exec("UPDATE `cube_user_totp` SET `created` = '2026-01-02 03:04:05'");
$pdo->exec("DELETE FROM `cube_system` WHERE `name` = 'twoFactorRequired'");

/* 3. Andere Aufrufe */

$get('Unbekannte Aktion', '?action=gibtesnicht');
$get('Mit ID', "?id=$ugcId");
$super = $browser($url);
$signIn($super, 'super@example.test');
$case('Superadmin: lesen', $super('profile/'));
$case('Superadmin: bearbeiten', $super('profile/?action=edit'));
$case('Abgemeldet', $browser($url)('profile/'));

$pdo->exec('RENAME TABLE `cube_user_totp` TO `cube_totp_weg`');
$get('Zwei-Faktor-Anmeldung nicht lesbar');
$get('Zwei-Faktor-Anmeldung nicht lesbar: bearbeiten', '?action=edit');
$pdo->exec('RENAME TABLE `cube_totp_weg` TO `cube_user_totp`');
file_put_contents(T_WORK .'php.log', implode("\n", preg_grep('/user_totp/', file(T_WORK .'php.log', FILE_IGNORE_NEW_LINES), PREG_GREP_INVERT)));

$compare('profilepages');