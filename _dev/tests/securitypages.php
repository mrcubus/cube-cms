<?php

/* Sicherheit: HTML und Weiterleitungen jeder Seite, Zeichen für Zeichen mit securitypages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\securitypages.php neu
// schreibt securitypages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Wie die Pflicht zur Zwei-Faktor-Anmeldung wirkt, prüft twofactor.php.

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';

/* Beispieldaten: Konten mit allen Typen, in mehreren Mandanten, ohne Zugang */

$pdo->exec("UPDATE `cube_user_group_client` SET `lastLogin` = NULL");
$person = function(string $name, array $data = [], array $user = []) use ( $pdo, $clientId ): int {
    $id = tInsert($pdo, 'user', $user + ['email' => strtolower($name) .'@example.test', 'password' => '', 'verified' => 1, 'firstname' => $name, 'lastname' => 'Test <b>']);
    tInsert($pdo, 'user_group_client', $data + ['userId' => $id, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
    return $id;
};
$second = tInsert($pdo, 'client', ['name' => 'Zweiter & Co', 'status' => 'active', 'valid' => 'permanent']);
$anna = $person('Anna', ['lastLogin' => '2026-01-02 03:04:05']);
tInsert($pdo, 'user_group_client', ['userId' => $anna, 'clientId' => $second, 'type' => 'admin', 'status' => 'active', 'valid' => 'permanent', 'lastLogin' => '2026-02-03 04:05:06']);
$person('Ben', ['valid' => 'limited', 'validFrom' => '2020-01-01 00:00:00', 'validTill' => '2099-01-01 00:00:00']);
$person('Bald', ['valid' => 'limited', 'validFrom' => '2098-01-01 00:00:00']);
$person('Vorbei', ['status' => 'inactive', 'valid' => 'limited', 'validTill' => '2020-01-01 00:00:00']);
$person('Aus', ['status' => 'inactive']);
$person('Weg', ['deleted' => 1]);
$person('Eingeladen', [], ['verified' => null]);
$person('Dora', ['type' => 'superadmin', 'clientId' => null], ['firstname' => null, 'lastname' => null]);
$pdo->exec("UPDATE `cube_client` SET `deleted` = NULL WHERE `id` = $second");
$gone = tInsert($pdo, 'client', ['name' => 'Entsorgt', 'status' => 'active', 'valid' => 'permanent', 'deleted' => 1]);
$person('Mandantweg', ['clientId' => $gone]);

$super = $browser($url);
tCheck('Anmeldung als Superadmin', $signIn($super, 'super@example.test')['code'] === 302);
$superId = (int)$one("SELECT `id` FROM `cube_user` WHERE `email` = 'super@example.test'");
$pdo->exec("UPDATE `cube_user_group_client` SET `lastLogin` = '2026-03-04 05:06:07' WHERE `userId` IN ($superId, $userId)");

$get = fn(string $name, string $query = '', ?array $post = null) => $case($name, $super('security/'. $query, $post));
$send = fn(string $name, array $values) => $get($name, '', $values + ( $form($super('security/')['html'], 'submitForm') ?? [] ));
$policy = fn() => $one("SELECT `value` FROM `cube_system` WHERE `name` = 'twoFactorRequired'");

/* 1. Ohne eigene Zwei-Faktor-Anmeldung */

$get('Übersicht');
$send('Pflicht ohne eigene Zwei-Faktor-Anmeldung', ['policy' => 'all']);
$send('Freiwillig gespeichert', ['policy' => 'none']);
$get('Hinweis nach dem Speichern');
$get('Hinweis erscheint nur einmal');

/* 2. Mit eigener */

tInsert($pdo, 'user_totp', ['userId' => $superId, 'secret' => 'x', 'lastStep' => 0, 'created' => '2026-01-01 10:00:00']);
$get('Mit eigener Zwei-Faktor-Anmeldung');
$send('Falscher Hash', ['policy' => 'all', 'hash' => 'x']);
$send('Unbekannte Stufe', ['policy' => 'jeder']);
$send('Stufe als Liste', ['policy' => ['all']]);
tCheck('Davon nichts gespeichert', $policy() === 'none', $policy());
$send('Pflicht für Admins', ['policy' => 'admin']);
$get('Pflicht für Admins: Übersicht');
$send('Pflicht für alle', ['policy' => 'all']);
$get('Pflicht für alle: Übersicht');
$pdo->exec("CREATE TRIGGER `testfehler` BEFORE UPDATE ON `cube_system` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'");
$send('Datenbankfehler beim Speichern', ['policy' => 'none']);
$pdo->exec('DROP TRIGGER `testfehler`');
tCheck('Pflicht gilt weiter', $policy() === 'all', $policy());
$pdo->exec("DELETE FROM `cube_user_totp`");
$case('Eigene Einrichtung fehlt bei Pflicht: nur das Profil', $super('security/'));
$send('Speichern ohne eigene Einrichtung', ['policy' => 'none', 'submitForm' => '1']);
$pdo->exec("UPDATE `cube_system` SET `value` = 'none' WHERE `name` = 'twoFactorRequired'");

/* 3. Blättern */

for( $i = 1; $i <= 60; $i++ ) {
    $person(sprintf('Viele%02d', $i));
}
$get('Seite 1 von mehreren');
$get('Seite 3', '?page=3');
$get('Seite, die es nicht gibt', '?page=99');

/* 4. Alle Konten geschützt */

$pdo->exec("INSERT INTO `cube_user_totp` (`userId`, `secret`, `lastStep`, `created`) SELECT `id`, 'x', 0, '2026-01-01 10:00:00' FROM `cube_user`");
$get('Alle Konten geschützt');

/* 5. Andere Aufrufe */

$get('Unbekannte Aktion', '?action=gibtesnicht');
$get('Mit ID', '?id=1');
$pdo->exec('DELETE FROM `cube_user_totp`');
$case('Admin: kein Zugriff', $request('security/'));
$case('Abgemeldet', $browser($url)('security/'));

file_put_contents(T_WORK .'php.log', implode("\n", preg_grep('/TESTFEHLER/', file(T_WORK .'php.log', FILE_IGNORE_NEW_LINES), PREG_GREP_INVERT)));

$compare('securitypages');