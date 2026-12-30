<?php

/* Prüfung der Anmeldung bei jedem Aufruf (cbStatus.php): wer weiterkommt, mit welchen Rechten, und wer abgemeldet wird, verglichen mit signedin.txt */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\signedin.php neu
// schreibt signedin.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Das Anmelden selbst prüft loginpages.php, den Code der Zwei-Faktor-Anmeldung twofactor.php.
include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';

/* Probeseite: zeigt, was eine Seite nach cbStatus.php bekommt */

// uri, ip und ajax ersetzen die Angaben des Webservers
$probe = '<?php
foreach( ["uri" => "REQUEST_URI", "ip" => "REMOTE_ADDR"] as $name => $key ) {
    if( isset($_GET[$name]) ) {
        $_SERVER[$key] = $_GET[$name];
    }
}
include "PFADinclude/ini.php";
include_once C_BACKEND_PATH ."function/function.cbStatus.php";
$session = array_intersect_key($_SESSION, array_flip(["email", "name", "dateFormat", "timeFormat", "redirectTo"]));
echo json_encode(["Rechte" => $permission, "Sprache" => $lang["nameFormat"], "Titel" => $lang["login"]["error"], "Zeitformat" => $timeFormat, "Session" => $session], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
';
file_put_contents($site .'admin/probe.php', str_replace('PFAD', './', $probe));
file_put_contents($site .'admin/ajax/probe.php', str_replace('PFAD', '../', $probe));

/* Beispieldaten */

$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => '2026-01-01 00:00:00', 'firstname' => 'Eva', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'version' => 1];
$valid = ['status' => 'active', 'valid' => 'permanent'];
$expired = ['valid' => 'limited', 'validFrom' => '2020-01-01 00:00:00', 'validTill' => '2020-02-01 00:00:00'];
$running = ['valid' => 'limited', 'validFrom' => '2020-01-01 00:00:00', 'validTill' => '2099-01-01 00:00:00'];
$group = function(int $client, array $rights = []) use ( $pdo, $valid ): int {
    $role = tInsert($pdo, 'role', $rights + ['clientId' => $client, 'name' => 'Rolle']);
    return tInsert($pdo, 'group', ['clientId' => $client, 'name' => 'Gruppe', 'roleId' => $role] + $valid);
};
$home = $group($clientId, ['contentView' => '["1","3"]', 'contentEdit' => '["1"]', 'contentSearchGlobal' => 1, 'mediaView' => 'kaputt', 'adminRuleNew' => 1]);
$add = function(string $name, array $assignment = [], array $data = []) use ( $pdo, $account, $valid, $clientId, $home ): array {
    $user = tInsert($pdo, 'user', $data + ['email' => "$name@example.test", 'lastname' => ucfirst($name)] + $account);
    return [$user, tInsert($pdo, 'user_group_client', $assignment + $valid + ['userId' => $user, 'groupId' => $home, 'clientId' => $clientId, 'type' => 'user'])];
};

/* Hilfen */

$note = fn(string $name, mixed $value) => $case($name, ['code' => 0, 'location' => '', 'html' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
$end = fn(string $location) => preg_replace('~^.*/admin/~', 'admin/', $location);

// PHP-Meldungen seit dem letzten Aufruf, ohne Pfade und Einzelheiten
$messages = function(): array {
    $log = array_map(fn($line) => preg_replace(['~ in [A-Z]?:?[/\\\\].*$~', '~(PDO error).*?(SQLSTATE\[\w+\]).*~'], ['', '$1 $2'], $line), tLog());
    file_put_contents(T_WORK .'php.log', '');
    return array_values(array_unique($log));
};
$messages();

// Browser, der sich gerade angemeldet hat
$enter = function(string $name) use ( $browser, $url, $signIn, $pdo ): callable {
    $browse = $browser($url);
    $response = $signIn($browse, "$name@example.test");
    tCheck("Anmeldung $name", $response['code'] === 302, $response['code']);
    $pdo->exec('DELETE FROM `cube_login_attempts`');
    return $browse;
};

// Aufruf mit abweichenden Einstellungen von cURL
$with = function(callable $browse, string $path, array $options): array {
    $curl = $browse($path, defer: true);
    curl_setopt_array($curl, $options);
    $response = (string)curl_exec($curl);
    $size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    preg_match('/^Location: (.*)$/mi', substr($response, 0, $size), $m);
    return ['code' => curl_getinfo($curl, CURLINFO_RESPONSE_CODE), 'html' => substr($response, $size), 'location' => trim($m[1] ?? ''), 'headers' => substr($response, 0, $size)];
};

// Ergebnis der Probeseite: bei Erfolg die gewünschten Teile, sonst Code, Ziel und Text
$result = function(array $response, string ...$parts) use ( $end ): mixed {
    $data = json_decode($response['html'], true);
    if( $response['code'] !== 200 || !is_array($data) ) {
        return [$response['code'], $end($response['location']), trim($response['html'])];
    }
    $data['Rechte']['previewKey'] = strlen((string)$data['Rechte']['previewKey']);
    return $parts ? array_intersect_key($data, array_flip($parts)) : $data;
};
$session = fn(int $id) => $one("SELECT `session` IS NOT NULL FROM `cube_user_group_client` WHERE `id` = $id") ? 'Session eingetragen' : 'Session ausgetragen';
$cookies = fn(array $response) => preg_replace(['~cube_(\w+?)_\w+=[^;]+~', '~expires=[^;]+~i', '~Max-Age=(0|-\d+)~', '~Max-Age=[1-9]\d*~'], ['$1', '[ablauf]', '[sofort]', '[dauer]'], preg_match_all('~^Set-Cookie: (.*?)\r?$~m', $response['headers'], $m) ? $m[1] : []);

/* 1. Was eine Seite bekommt */

[$evaUser, $eva] = $add('eva');
foreach( ['eva' => 'Benutzer', 'admin' => 'Admin', 'super' => 'Superadmin'] as $name => $label ) {
    $browse = $enter($name);
    $response = $browse('probe.php');
    $note("$label: Seite", $result($response));
    $note("$label: Cookies werden verlängert", $cookies($response));
    $note("$label: AJAX", $result($browse('ajax/probe.php')) == $result($browse('probe.php')) ? 'gleich' : 'anders');
}
$note('Meldungen', $messages());

/* 2. Angaben des Kontos */

$browse = $enter('eva');
$change = function(string $table, int $id, array $values) use ( $pdo ): void {
    $pdo->prepare("UPDATE `cube_$table` SET ". implode(', ', array_map(fn($column) => "`$column` = ?", array_keys($values))) ." WHERE `id` = $id")->execute(array_values($values));
};
$english = (int)$one("SELECT `id` FROM `cube_languages` WHERE `htmlLang` = 'en-GB'");
$pdo->exec("UPDATE `cube_languages` SET `status` = 1");
$disabled = tInsert($pdo, 'languages', ['name' => 'Aus', 'htmlLang' => 'de-DE', 'status' => 0]);
$missing = tInsert($pdo, 'languages', ['name' => 'Ohne Datei', 'htmlLang' => 'xx-XX', 'status' => 1]);
foreach( [
    'englisch' => ['language' => $english],
    'Sprache deaktiviert' => ['language' => $disabled],
    'Sprache ohne Datei' => ['language' => $missing],
    'Sprache fehlt' => ['language' => null],
    'ohne Datumsformat' => ['dateFormat' => null],
    'Zeitformat 12h' => ['timeFormat' => '12h'],
    'Zeitformat unbekannt' => ['timeFormat' => 'x'],
    'ohne Vorname' => ['firstname' => null],
    'Vorname leer' => ['firstname' => ''],
    'Zeichen im Namen' => ['firstname' => '<b>"A"</b>', 'lastname' => 'Ä & Ö']
] as $label => $values ) {
    $change('user', $evaUser, $values);
    $note("Konto: $label", $result($browse('probe.php'), 'Sprache', 'Titel', 'Zeitformat', 'Session'));
    $change('user', $evaUser, ['lastname' => 'Eva'] + $account);
}

// Der erste Aufruf nach dem Anmelden
$change('user', $evaUser, ['timeFormat' => '12h']);
$note('Zeitformat 12h gleich nach dem Anmelden', $result($enter('eva')('probe.php'), 'Zeitformat', 'Session'));
$change('user', $evaUser, ['timeFormat' => '24h']);
$note('Meldungen bei den Angaben', $messages());

/* 3. Wer während der Anmeldung den Zugang verliert */

$own = tInsert($pdo, 'client', $valid + ['name' => 'Eigener']);
$ownGroup = $group($own);
[$maxUser, $max] = $add('max', ['clientId' => $own, 'groupId' => $ownGroup]);
[$rootUser, $root] = $add('root', ['type' => 'superadmin', 'clientId' => null, 'groupId' => null], ['lastClient' => $own]);
$ownRole = (int)$one("SELECT `roleId` FROM `cube_group` WHERE `id` = $ownGroup");
$states = [
    'inaktiv' => ['status' => 'inactive'],
    'abgelaufen' => $expired,
    'befristet' => $running,
    'inaktiv und abgelaufen' => ['status' => 'inactive'] + $expired,
    'inaktiv und befristet' => ['status' => 'inactive'] + $running,
    'im Papierkorb' => ['deleted' => 1]
];
$reset = ['status' => 'active', 'valid' => 'permanent', 'validFrom' => null, 'validTill' => null, 'deleted' => null];
$lose = function(string $label, string $name, int $id, string $table, int $row, array $values, array $back) use ( $enter, $change, $note, $result, $cookies, $session ): void {
    $browse = $enter($name);
    $change($table, $row, $values);
    $response = $browse('probe.php?id=5');
    $data = $result($response, 'Rechte');
    $note($label, isset($data['Rechte'])
        ? ['darf weiter', $data['Rechte']['type'], $data['Rechte']['clientId'], $data['Rechte']['clients']]
        : [...$data, $session($id), $cookies($response), $result($browse('probe.php'))[0]]);
    $change($table, $row, $back);
};
foreach( $states as $state => $values ) {
    $lose("Benutzer $state", 'max', $max, 'user_group_client', $max, $values, $reset);
    $lose("Gruppe $state", 'max', $max, 'group', $ownGroup, $values, $reset);
    $lose("Mandant $state", 'max', $max, 'client', $own, $values, $reset);
    $lose("Superadmin $state", 'root', $root, 'user_group_client', $root, $values, $reset);
    $lose("Superadmin, Mandant $state", 'root', $root, 'client', $own, $values, $reset);
}
$lose('E-Mail-Adresse nicht bestätigt', 'max', $max, 'user', $maxUser, ['verified' => null], ['verified' => 1]);
$lose('Gruppe aus einem anderen Mandanten', 'max', $max, 'user_group_client', $max, ['groupId' => $home], ['groupId' => $ownGroup]);
$lose('Ohne Gruppe', 'max', $max, 'user_group_client', $max, ['groupId' => null], ['groupId' => $ownGroup]);
$lose('Rolle im Papierkorb', 'max', $max, 'role', $ownRole, ['deleted' => 1], ['deleted' => null]);
$lose('Woanders angemeldet', 'max', $max, 'user_group_client', $max, ['session' => 'andere'], ['session' => null]);
$lose('Andere Adresse eingetragen', 'max', $max, 'user_group_client', $max, ['ip' => '10.0.0.1'], ['ip' => null]);
$lose('Superadmin ohne Mandant', 'root', $root, 'user', $rootUser, ['lastClient' => null], ['lastClient' => $own]);
$note('Meldungen beim Verlust des Zugangs', $messages());

// Die ganze Seite mit einem Mandanten, den es nicht mehr gibt
foreach( ['ohne Mandant' => [null, null], 'gelöschter Mandant' => [$own, 1]] as $label => [$id, $deleted] ) {
    $browse = $enter('root');
    $change('user', $rootUser, ['lastClient' => $id]);
    $change('client', $own, ['deleted' => $deleted]);
    $response = $browse('dashboard/');
    preg_match('~<div class="clients">\s*<(?:button|span)[^>]*>(.*?)</(?:button|span)>~s', $response['html'], $m);
    $note("Dashboard als Superadmin, $label", [$response['code'], trim(preg_replace('~\s+~', ' ', strip_tags($m[1] ?? ''))), $messages()]);
}
$change('user', $rootUser, ['lastClient' => $own]);
$change('client', $own, ['deleted' => null]);

/* 4. Browser und Adresse */

foreach( ['anderer Browser' => [CURLOPT_USERAGENT => 'Anderer'], 'ohne Angabe des Browsers' => [CURLOPT_USERAGENT => null]] as $label => $options ) {
    $browse = $enter('eva');
    $response = $with($browse, 'probe.php', $options);
    $note("Unterwegs: $label", [$result($response), $session($eva), $cookies($response), $messages()]);
}
$browse = $enter('eva');
$response = $browse('probe.php?ip=10.0.0.1');
$note('Unterwegs: andere Adresse', [$result($response), $session($eva), $messages()]);
$browse = $enter('eva');
$response = $browse('ajax/probe.php?ip=10.0.0.1');
$note('Unterwegs: andere Adresse, AJAX', [$result($response), $session($eva)]);

// Von Anfang an ohne Angabe des Browsers
$quiet = function(string $url) use ( $browser, $with ): callable {
    $browse = $browser($url);
    return fn(string $path, ?array $post = null) => $with($browse, $path, [CURLOPT_USERAGENT => null] + ( $post === null ? [] : [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($post)] ));
};
$browse = $quiet($url);
$signIn($browse, 'eva@example.test');
$note('Immer ohne Angabe des Browsers', [array_keys((array)$result($browse('probe.php'), 'Titel')), $messages()]);

/* 5. Gewünschte Seite merken */

$remember = function(string $label, string $path, ?array $post = null, ?callable $browse = null) use ( $browser, $url, $signIn, $end, $note, $pdo ): void {
    $browse ??= $browser($url);
    $response = $browse($path, $post);
    $note("Merken: $label", [$response['code'], $end($response['location']), 'danach', preg_replace('~\?.*uri=.*~', '', $end($signIn($browse, 'eva@example.test')['location']))]);
};
$remember('Seite', 'content/?container=1&page=2');
$remember('Formular', 'content/?id=5&action=edit', ['a' => 'b']);
$remember('AJAX', 'ajax/probe.php');
$remember('fremde Adresse', 'probe.php?uri='. urlencode('//example.test/'));
$remember('vollständige Adresse', 'probe.php?uri='. urlencode('http://example.test/'));
$browse = $enter('eva');
$pdo->exec("UPDATE `cube_user_group_client` SET `session` = 'andere' WHERE `id` = $eva");
$remember('nach dem Rauswurf', 'content/?container=1', null, $browse);
$note('Meldungen beim Merken', $messages());

/* 6. Pflicht zur Zwei-Faktor-Anmeldung */

$policy = fn(?string $value) => $pdo->prepare("REPLACE INTO `cube_system` (`name`, `value`) VALUES ('twoFactorRequired', ?)")->execute([$value]);
foreach( ['none' => 'freiwillig', 'admin' => 'Pflicht für Admins', 'all' => 'Pflicht für alle'] as $value => $label ) {
    $policy($value);
    foreach( ['eva', 'admin', 'super'] as $name ) {
        $browse = $enter($name);
        $short = fn(array $response) => isset($result($response)['Rechte']) ? ['Einrichtung fehlt' => $result($response)['Rechte']['twoFactorSetup']] : $result($response);
        $profile = $browse('profile/');
        $note("$label: $name", [$short($browse('probe.php?id=3')), $short($browse('ajax/probe.php')), $profile['code'], str_contains($profile['html'], 'id="globalSearch"') ? 'mit Suche' : 'ohne Suche']);
    }
}
$browse = $enter('eva');
$browse('probe.php?id=3');
$response = $browse('probe.php?id=4', ['a' => 'b']);
$note('Pflicht: Formular abschicken', $result($response));
tInsert($pdo, 'user_totp', ['userId' => $evaUser, 'secret' => 'x', 'lastStep' => 0, 'created' => '2026-01-01 00:00:00']);
$note('Pflicht: eingerichtet, gemerkt ist der letzte normale Aufruf', $result($browse('probe.php'), 'Session'));

/* 7. Fehler der Datenbank */

foreach( ['user_totp', 'user_recovery', 'system', 'languages', 'role', 'client', 'group', 'user'] as $table ) {
    $pdo->exec("RENAME TABLE `cube_$table` TO `cube_weg`");
    $note("Fehler bei $table", [$result($browse('probe.php'), 'Zeitformat'), $result($browse('ajax/probe.php'), 'Zeitformat'), $messages()]);
    $pdo->exec("RENAME TABLE `cube_weg` TO `cube_$table`");
}
$note('Danach noch angemeldet', $result($browse('probe.php'), 'Zeitformat'));

/* 8. Ordner der Installation */

mkdir($site .'admin/install');
$note('Ordner der Installation vorhanden', $result($browse('probe.php')));
rmdir($site .'admin/install');

$compare('signedin');
