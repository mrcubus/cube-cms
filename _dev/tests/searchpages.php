<?php

/* Globale Suche im Kopf (search/) und Allgemeine Suche je Bereich (?action=searchGlobal): HTML und Weiterleitungen, Zeichen für Zeichen mit searchpages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\searchpages.php neu
// schreibt searchpages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';

/* Beispieldaten: "Muster" kommt in jedem Bereich vor, "GEHEIM" darf niemand finden */

$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);
$time = ['created' => '2026-01-02 03:04:05', 'createdBy' => $ugcId, 'changed' => '2026-02-03 04:05:06', 'changedBy' => $ugcId];
$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'visible' WHERE `id` IN(1, 3)");
$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'hidden' WHERE `id` = 2");

$container = fn(string $name, array $data = []) => tInsert($pdo, 'content_container', $data + $time + ['clientId' => $clientId, 'type' => 'content', 'name' => $name, 'depth' => 1, 'itemsPerPage' => 10, 'sort' => 'title', 'order' => 'desc', 'visibility' => 'visible']);
$nested = $container('Absatz', ['parentId' => 1, 'depth' => 2]);
$images = $container('Bilder & Co', ['type' => 'media']);
$hidden = $container('Verborgen', ['visibility' => 'hidden']);
$binned = $container('Gelöscht', ['deleted' => 1]);
$foreign = $container('Fremd', ['clientId' => $second]);

$day = 0;
$post = function(int $container, ?string $title, array $data = []) use ( $pdo, $clientId, $ugcId, &$day ): int {
    $changed = date('Y-m-d H:i:s', strtotime('2026-03-01 08:00:00') + 86400 * ++$day);
    return tInsert($pdo, 'posts', $data + ['clientId' => $clientId, 'containerId' => $container, 'depth' => 1, 'title' => $title, 'workflow' => 'active', 'online' => '2026-01-01 10:00:00', 'created' => '2026-01-01 10:00:00', 'createdBy' => $ugcId, 'changed' => $changed, 'changedBy' => $ugcId]);
};
foreach( range(1, 9) as $i ) {
    $post(1, "Muster $i");
}
$top = $post(1, 'Muster <b>oben</b>');
$child = $post(1, 'Muster unten', ['parentId' => $top, 'depth' => 2]);
$post($nested, 'Muster im Absatz');
$post(1, 'Muster Entwurf', ['workflow' => 'draft']);
$post(1, 'Muster inaktiv', ['workflow' => 'inactive']);
$post(1, 'Muster geplant', ['online' => '2090-01-01 10:00:00']);
$post(1, 'Muster abgelaufen', ['offline' => '2026-01-02 10:00:00']);
$own = $post(1, 'Muster privat', ['workflow' => 'private']);
$address = $post(1, null, ['url' => 'muster-adresse']);
$inText = $create(1, 'Nur im Text', ['text' => 'Hier steht das Muster im Text']);
$percent = $post(3, '100% Rabatt_Aktion');
foreach( [$post(1, 'Muster GEHEIM', ['deleted' => 1]), $post($hidden, 'Muster GEHEIM'), $post($binned, 'Muster GEHEIM'), $post($foreign, 'Muster GEHEIM', ['clientId' => $second])] as $secret );
$image = $post($images, 'Muster Bild', ['filesize' => 2048, 'width' => 640, 'height' => 480]);
$post($images, 'Muster Foto', ['filesize' => 1024, 'width' => 800, 'height' => 600]);

$folder = fn(string $area, string $name, array $data = []) => tInsert($pdo, "{$area}_container", $data + ['clientId' => $clientId, 'name' => $name, 'visibility' => 'visible', 'depth' => 1]);
$rules = $folder('rule', 'Regeln');
$moreRules = $folder('rule', 'Weitere', ['parentId' => $rules, 'depth' => 2]);
$rule = fn(string $name, int $folder, array $data = []) => tInsert($pdo, 'rule', $data + $time + ['clientId' => $clientId, 'containerId' => $folder, 'name' => $name, 'function' => 'regel', 'status' => 'active']);
$rule('Muster-Regel', $rules);
$rule('Andere', $moreRules, ['function' => 'musterFunktion', 'status' => 'inactive']);
$rule('', $moreRules, ['function' => 'musterOhneName']);
$rule('Muster GEHEIM', $rules, ['deleted' => 1]);
$rule('Muster GEHEIM', $folder('rule', 'Verborgen', ['visibility' => 'hidden']));

$codes = $folder('template', 'Seiten');
$parts = $folder('template', 'Teile');
$number = 0;
$template = function(string $label, int $folder, string $type, array $data = []) use ( $pdo, $time, $clientId, &$number ): int {
    return tInsert($pdo, 'template', $data + $time + ['clientId' => $clientId, 'containerId' => $folder, 'type' => $type, 'filename' => 'datei_'. ++$number, 'label' => $label, 'version' => 1]);
};
$template('Muster-Seite', $codes, 'code');
$template('Abfrage', $parts, 'query', ['filename' => 'muster_abfrage']);
$template('', $parts, 'code', ['filename' => 'muster_ohne_namen']);
$template('Muster GEHEIM', $codes, 'code', ['deleted' => 1]);

/* Personen */

$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$user = function(string $firstname, int $group, array $data = [], array $person = []) use ( $pdo, $account, $time, $clientId ): int {
    $id = tInsert($pdo, 'user', $person + $account + ['email' => strtolower($firstname) .'@example.test', 'firstname' => $firstname, 'lastname' => 'Muster']);
    return tInsert($pdo, 'user_group_client', $data + $time + ['userId' => $id, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
};
$group = fn(string $name, array $rights = [], array $data = []) => tInsert($pdo, 'group', $data + ['clientId' => $clientId, 'name' => $name, 'visibility' => 'visible', 'roleId' => tInsert($pdo, 'role', $rights + ['clientId' => $clientId, 'name' => "Rolle $name"])]);
$list = fn(int ...$ids) => json_encode(array_map('strval', $ids));

$people = $group('Leute');
$user('Anna', $people);
$user('Bernd', $people, ['status' => 'inactive']);
$user('Clara', $people, [], ['verified' => null]);
$user('Dora', $people, ['type' => 'admin']);
$user('Emil', $people, ['valid' => 'limited', 'validFrom' => '2020-01-01 00:00:00', 'validTill' => '2020-02-01 00:00:00']);
$user('Frida', $people, ['status' => 'inactive', 'valid' => 'limited', 'validFrom' => '2020-01-01 00:00:00', 'validTill' => '2020-02-01 00:00:00']);
$user('GEHEIM', $people, ['deleted' => 1]);

$seeker = $group('Suchende', [
    'contentView' => $list(1), 'mediaView' => $list($images), 'ruleView' => $list($rules), 'templateView' => $list($codes),
    'contentSearchGlobal' => 1, 'mediaSearchGlobal' => 1, 'ruleSearchGlobal' => 1, 'templateSearchGlobal' => 1, 'groupSearchGlobal' => 1
]);
$pdo->exec("UPDATE `cube_role` SET `groupView` = '". $list($people) ."' WHERE `id` = (SELECT `roleId` FROM `cube_group` WHERE `id` = $seeker)");
$readers = $group('Lesende', ['contentView' => $list($nested, 3)]);
$empty = $group('Rechtlose');
$user('Sonja', $seeker, [], ['lastname' => 'Suche']);
$user('Leo', $readers, [], ['lastname' => 'Leser']);
$user('Otto', $empty, [], ['lastname' => 'Ohne']);

$login = function(string $email) use ( $browser, $url, $signIn ): callable {
    $browse = $browser($url);
    tCheck("Anmeldung $email", $signIn($browse, $email)['code'] === 302);
    return $browse;
};
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$sonja = $login('sonja@example.test');
$leo = $login('leo@example.test');
$otto = $login('otto@example.test');
$super = $login('super@example.test');

/* Seiten abrufen */

$pages = '';
$get = function(string $name, callable $browse, string $path) use ( $case, &$pages ): array {
    $response = $browse($path);
    $pages .= $response['html'];
    // Das Bild bei "keine Treffer" ist lang und immer gleich
    $response['html'] = preg_replace('~^\s*<path [^>]*>(</path>)?\R~m', '', $response['html']);
    // Vom Kopf der Seite zählt hier nur, was im Suchfeld steht
    $response['html'] = preg_replace_callback('~^.*?(?=<div class="body">)~s', fn(array $m) => preg_match('~<input id="globalSearch".*? value="([^"]*)"~', $m[0], $value) ? "Suchfeld: {$value[1]}\n" : $m[0], $response['html']);
    $case($name, $response);
    return $response;
};

/* 1. Suchfeld im Kopf */

$get('Kopf: ohne Suche', $request, 'search/');
$get('Kopf: Treffer', $request, 'search/?s=muster');
foreach( ['content', 'media', 'template', 'rule', 'user'] as $area ) {
    $get("Kopf: nur $area", $request, "search/?s=muster&filter=$area");
}
$get('Kopf: gemerkt', $request, 'search/');
$get('Kopf: neue Suche ohne Filter', $request, 'search/?s=Muster+1');
$get('Kopf: Filter ohne Treffer', $request, 'search/?s=Muster+1&filter=rule');
$get('Kopf: unbekannter Filter', $request, 'search/?s=Muster+1&filter=group');
$get('Kopf: Prozent und Unterstrich', $request, 'search/?s=0%25+Rabatt_');
$get('Kopf: keine Treffer', $request, 'search/?s=%3Cb%3Enichts%25');
$get('Kopf: ein Zeichen', $request, 'search/?s=M');
$get('Kopf: leer', $request, 'search/?s=+');
$get('Kopf: keine Zeichenkette', $request, 'search/?s[]=muster');
$get('Kopf: zurücksetzen', $request, 'search/?action=reset');
$get('Kopf: nach dem Zurücksetzen', $request, 'search/');
$get('Kopf: unbekannte Aktion', $request, 'search/?action=edit');
foreach( [
    'ID' => "#$top", 'ID aus den Medien' => "#$image", 'ID gibt es nicht' => '#999999', 'ID im Papierkorb' => '#'. ( $secret - 3 ),
    'Adresse mit ID' => "https://example.com/index.php?client=$clientId&id=$child", 'Adresse mit URL' => 'https://example.com/?url=muster-adresse',
    'Adresse eines anderen Mandanten' => "https://example.com/?client=$second&id=$child"
] as $name => $term ) {
    $get("Kopf: Sprung, $name", $request, 'search/?'. http_build_query(['s' => $term]));
}
foreach( ['Sonja' => $sonja, 'Leo' => $leo, 'Otto' => $otto, 'Superadmin' => $super] as $name => $browse ) {
    $get("Kopf: $name", $browse, 'search/?s=muster');
}
$get('Kopf: Sprung, Leo ohne Recht', $leo, 'search/?'. http_build_query(['s' => "#$top"]));
$get('Kopf: nicht angemeldet', $browser($url), 'search/?s=muster');

/* 2. Allgemeine Suche je Bereich */

$at = fn(string $area, string $query = '') => "$area/?action=searchGlobal$query";
$sorts = ['content' => 'title', 'media' => 'filesize', 'template' => 'filename', 'rule' => 'status', 'user' => 'email'];
$filters = ['content' => ['active', 'inactive', 'planned', 'unplanned', 'expired', 'draft'], 'media' => ['active'], 'template' => ['code', 'query'], 'rule' => ['active', 'inactive'], 'user' => ['active', 'inactive', 'verified', 'user', 'admin']];
foreach( $sorts as $area => $sort )
{
    $get("$area: ohne Begriff", $request, $at($area));
    $get("$area: Treffer", $request, $at($area, '&s=muster'));
    foreach( $filters[$area] as $filter ) {
        $get("$area: Filter $filter", $request, $at($area, "&filter=$filter"));
    }
    $get("$area: sortiert", $request, $at($area, "&sort=$sort&order=desc"));
    foreach( ['createdBy', 'changedBy', 'id'] as $field ) {
        tCheck("$area: Sortierung $field", $request($at($area, "&sort=$field&order=asc"))['code'] === 200);
    }
    $get("$area: gemerkt", $request, $at($area));
    $get("$area: zurücksetzen", $request, "$area/?action=searchGlobalReset");
    $get("$area: nach dem Zurücksetzen", $request, $at($area));
    foreach( ['Sonja' => $sonja, 'Leo' => $leo, 'Superadmin' => $super] as $name => $browse ) {
        $get("$area: $name", $browse, $at($area, '&s=muster'));
    }
}

/* 3. Blättern, Auswahl der Container */

$request($at('content', '&s=muster&sort=title&order=asc'));
$get('Zehn je Seite', $request, $at('content', '&items=10'));
$get('Seite 2', $request, $at('content', '&page=2'));
$get('Seite 2 gemerkt', $request, $at('content'));
$get('Seite 1', $request, $at('content', '&page=1&filter=active&sort=title&order=asc'));
$get('Seite gibt es nicht', $request, $at('content', '&page=9&filter=active'));
$request($at('content', '&page=2'));
$get('Neuer Begriff beginnt auf Seite 1', $request, $at('content', '&s=muste'));
$get('Ungültige Sortierung', $request, $at('content', '&sort=clientId'));
$get('Ungültige Anzahl', $request, $at('content', '&items=7'));
$get('Container wählen', $request, $at('content', "&in=$nested&filter=active"));
$get('Ein Container', $request, $at('content'));
$get('Zweiten Container wählen', $request, $at('content', '&in=3'));
$get('Zwei Container', $request, $at('content'));
$get('Container abwählen', $request, $at('content', '&in=3'));
$get('Fremder Container', $request, $at('content', "&in=$foreign"));
$get('Weiterhin ein Container', $request, $at('content'));
$get('Alle Container', $request, $at('content', '&in=0'));
$get('Ein Zeichen', $request, $at('content', '&s=m'));
$get('Keine Treffer', $request, $at('content', '&s=nichtsda'));
$get('Prozent ist kein Platzhalter', $request, $at('content', '&s=0%25+R'));
$get('Gruppe wählen', $request, $at('user', "&in=$people"));
$get('Eine Gruppe', $request, $at('user', '&s=Suche'));

/* 4. Regeln, die für alle Seiten gelten */

tCheck('Nichts aus Papierkorb, ausgeblendeten Containern und anderen Mandanten', !str_contains($pages, 'GEHEIM'));

// Viele Treffer: höchstens 100 je Bereich im Kopf
foreach( range(1, 101) as $i ) {
    tInsert($pdo, 'posts', ['clientId' => $clientId, 'containerId' => 3, 'depth' => 1, 'title' => "Massenware $i", 'workflow' => 'active', 'online' => '2026-01-01 10:00:00', 'created' => '2026-01-01 10:00:00', 'createdBy' => $ugcId]);
}
$rows = fn(array $response) => substr_count($response['html'], '>Massenware ');
$response = $request('search/?s=Massenware');
tCheck('Über 100 Treffer: zehn und "100+"', $rows($response) === 10 && str_contains($response['html'], '(100+)'), $rows($response));
$response = $request('search/?s=Massenware&filter=content');
tCheck('Über 100 Treffer gefiltert: 100 und Hinweis', $rows($response) === 100 && $shows($response, 'ersten 100 Treffer'), $rows($response));
$response = $request($at('content', '&s=Massenware&items=100&page=2'));
tCheck('Allgemeine Suche: alle Treffer erreichbar', $rows($response) === 1, $rows($response));

// Andere Anzahl je Seite: wieder ab Seite 1
$request($at('content', '&items=25&page=1'));
$request($at('content', '&page=4'));
$response = $request($at('content', '&items=50'));
tCheck('Andere Anzahl je Seite beginnt auf Seite 1', $response['code'] === 200 && $rows($response) === 50 && !preg_match('~items=\d+[^"]*page=~', $response['html']), $brief($response));

// Beide Suchen zeigen denselben Status wie die Übersicht der Gruppe
foreach( ['Clara' => 'pending', 'Emil' => 'inactive', 'Frida' => 'active'] as $firstname => $badge ) {
    foreach( ["search/?s=$firstname", $at('user', "&s=$firstname")] as $path ) {
        tCheck("Status von $firstname, $path", str_contains($request($path)['html'], "badge-$badge"));
    }
}

// Private Beiträge nur für die Person, die sie erstellt hat
tCheck('Privater Beitrag: eigene Suche', $shows($request('search/?s=Muster+privat'), 'Muster privat') && $request("search/?s=%23$own")['code'] === 302);
tCheck('Privater Beitrag: andere finden ihn nicht', !str_contains($sonja('search/?s=Muster+pri&filter=content')['html'], '>Muster privat') && $sonja("search/?s=%23$own")['code'] === 200);

// Eine gemerkte Suche gilt nur in dem Mandanten, in dem sie entstand
tInsert($pdo, 'user_group_client', ['userId' => $userId, 'groupId' => tInsert($pdo, 'group', ['clientId' => $second, 'name' => 'Admins']), 'clientId' => $second, 'type' => 'admin', 'status' => 'active', 'valid' => 'permanent']);
$request('search/?s=Muster');
$request("changeClient/?id=$second");
$response = $request('search/');
tCheck('Anderer Mandant: gemerkte Suche gilt nicht', $response['code'] === 200 && $shows($response, 'Bitte einen Suchbegriff eingeben') && !str_contains($response['html'], 'Muster'), $brief($response));

$compare('searchpages');
