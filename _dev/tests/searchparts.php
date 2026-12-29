<?php

/* Suchmaske: nachgeladene Zeilen und Eingabefelder (ajax/searchAnd.php, searchOr.php, searchField.php) nur mit Zugriff auf die Suche */

// Maßstab ist die Suchseite selbst: Wer sie öffnen kann, bekommt dort dieselben Felder nachgeladen, alle anderen nichts.
include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';

$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);
$structure = '{"tabs":{"a":"Allgemein"},"fieldsets":{"a":{"rows":[{"blocks":[[%d]]}]}}}';

// Container mit einem eigenen Feld, dessen Name nur dort vorkommt
$container = function(string $type, string $name, int $client) use ( $pdo, $structure ): int {
    $id = tInsert($pdo, 'content_container', ['clientId' => $client, 'type' => $type, 'name' => $name, 'depth' => 1, 'itemsPerPage' => 10, 'sort' => 'title', 'order' => 'asc', 'visibility' => 'visible']);
    $field = tInsert($pdo, 'fields', ['clientId' => $client, 'containerId' => $id, 'type' => 'text', 'fieldname' => 'eigen'. $id, 'label' => "Feld $name"]);
    $pdo->exec("UPDATE `cube_content_container` SET `structure` = '". sprintf($structure, $field) ."' WHERE `id` = $id");
    return $id;
};
$open = $container('content', 'Offen', $clientId);
$closed = $container('content', 'Geheim', $clientId);
$media = $container('media', 'Bilder', $clientId);
$foreign = $container('content', 'Fremd', $second);
$lookup = fn(string $type, array $ids, string $mode = 'lookup') => tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => 1, 'type' => $type, 'mode' => $mode, 'fieldname' => 'ziel'. bin2hex(random_bytes(3)), 'label' => 'Ziel', 'containers' => json_encode(array_map('strval', $ids))]);
$both = $lookup('link', [$open, $closed]);
$mixed = $lookup('link', [$open, $media]);
$single = $lookup('relation', [$closed]);
$noDialog = $lookup('link', [$open], 'select');

$folder = [];
foreach( ['rule', 'template'] as $area ) {
    foreach( ['offen', 'zu'] as $name ) {
        $folder[$area][$name] = tInsert($pdo, "{$area}_container", ['clientId' => $clientId, 'name' => $name, 'depth' => 1, 'visibility' => 'visible']);
    }
}

/* Personen */

$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$person = function(string $name, array $rights) use ( $pdo, $account, $clientId, $browser, $url, $signIn ): array {
    $role = tInsert($pdo, 'role', $rights + ['clientId' => $clientId, 'name' => "Rolle $name"]);
    $group = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => "Gruppe $name", 'roleId' => $role, 'visibility' => 'visible']);
    $user = tInsert($pdo, 'user', $account + ['email' => "$name@example.test", 'firstname' => ucfirst($name)]);
    tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
    $browse = $browser($url);
    tCheck("Anmeldung $name", $signIn($browse, "$name@example.test")['code'] === 302);
    return [$browse, $role, $group];
};
$list = fn(int ...$ids) => json_encode(array_map('strval', $ids));

[$nobody, , $group] = $person('ohne', []);
[$searcher, $role] = $person('sucht', [
    'contentView' => $list($open), 'contentSearchLocal' => $list($open),
    'mediaView' => $list($media), 'mediaSearchLocal' => $list($media),
    'ruleView' => $list($folder['rule']['offen']), 'ruleSearchLocal' => $list($folder['rule']['offen']),
    'templateView' => $list($folder['template']['offen']), 'templateSearchLocal' => $list($folder['template']['offen']),
    'groupView' => $list($group)
]);
[$reader] = $person('liest', ['contentView' => $list($open, $closed), 'mediaView' => $list($media), 'ruleView' => $list($folder['rule']['offen']), 'templateView' => $list($folder['template']['offen'])]);
[$manager] = $person('verwaltet', ['adminRoleEdit' => 1, 'adminGroupEdit' => 1, 'adminWorkflowEdit' => 1, 'adminContentEdit' => 1, 'adminMediaEdit' => 1, 'adminRuleEdit' => 1, 'adminTemplateEdit' => 1]);

$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$super = $browser($url);
tCheck('Anmeldung als Superadmin', $signIn($super, 'super@example.test')['code'] === 302);

$people = ['Admin' => $request, 'Superadmin' => $super, 'Ohne Rechte' => $nobody, 'Darf suchen' => $searcher, 'Darf nur lesen' => $reader, 'Verwaltung' => $manager];

/* Aufrufe */

$query = fn(array $data) => http_build_query(array_filter($data, fn($value) => $value !== null));

// Die drei Aufrufe der Maske, $target = ['container' => ID] oder ['field' => ID des Auswahl-Felds]
$parts = function(callable $browse, string $area, array $target = []) use ( $query ): array {
    $lookup = isset($target['field']) ? ['lookup' => $target['field']] : $target;
    return [
        'and'   => $browse('ajax/searchAnd.php?'. $query(['area' => $area] + $target)),
        'or'    => $browse('ajax/searchOr.php?'. $query(['area' => $area, 'set' => 'aaaaa'] + $target)),
        'field' => $browse('ajax/searchField.php?'. $query(['area' => $area, 'set' => 'aaaaa', 'line' => 'bbbbb', 'field' => 'createdBy'] + $lookup))
    ];
};
// Auswahl der Felder in der ersten Zeile
$options = fn(array $response) => preg_match('~<select class="form-select" name="search\[[^"]*\[field\]".*?</select>~s', $response['html'], $match) ? preg_replace(['/search\[[^"]*/', '/ selected/'], '', $match[0]) : null;
$denied = fn(array $answers) => array_filter($answers, fn($answer) => $answer['code'] !== 403 || $answer['html'] !== '') === [];
$brief = fn(array $answers) => array_map(fn($answer) => $answer['code'] .' '. $answer['location'] .' '. strlen($answer['html']), $answers);

/* 1. Jeder Bereich: wie die Suchseite */

// Bereich => [Suchseite, Angaben]
$areas = [
    'settingsApi'        => ['apis/?action=search', []],
    'settingsClient'     => ['client/?action=search', []],
    'settingsContent'    => ['settingsContent/?action=search', []],
    'settingsGroup'      => ['group/?action=search', []],
    'settingsMedia'      => ['settingsMedia/?action=search', []],
    'settingsRole'       => ['role/?action=search', []],
    'settingsRule'       => ['settingsRule/?action=search', []],
    'settingsSuperadmin' => ['superadmin/?action=search', []],
    'settingsTemplate'   => ['settingsTemplate/?action=search', []],
    'settingsWorkflow'   => ['workflow/?action=search', []],
    'user'               => ["user/?action=search&group=$group", []],
];
foreach( ['rule', 'template'] as $area ) {
    foreach( $folder[$area] as $name => $id ) {
        $areas["$area $name"] = ["$area/?action=search&container=$id", ['container' => $id]];
    }
}
$areas['content offen'] = ["content/?action=search&container=$open", ['container' => $open]];
$areas['content geheim'] = ["content/?action=search&container=$closed", ['container' => $closed]];
$areas['media'] = ["media/?action=search&container=$media", ['container' => $media]];
foreach( ['zwei Ziele' => $both, 'ein Ziel' => $single] as $name => $id ) {
    $areas["content Auswahl $name"] = ["relation/?action=search&field=$id&hash=_a&lightbox=1", ['field' => $id]];
}
$areas['media Auswahl gemischt'] = ["relation/?action=search&field=$mixed&hash=_a&lightbox=1", ['field' => $mixed]];

$allowed = [];
foreach( $people as $who => $browse )
{
    foreach( $areas as $name => [$path, $target] )
    {
        $page = $browse($path);
        $answers = $parts($browse, strtok($name, ' '), $target);

        if( $page['code'] === 200 ) {
            $allowed[$who][] = $name;
            $expected = $options($page);
            tCheck("$who, $name: dieselben Felder wie auf der Seite", $expected !== null && $options($answers['and']) === $expected && $options($answers['or']) === $expected, $brief($answers));
            tCheck("$who, $name: Eingabefeld", $answers['field']['code'] === 200 && str_contains($answers['field']['html'], 'name="search[aaaaa][bbbbb][value]"'), $brief($answers));
        } else {
            tCheck("$who, $name: nichts", $denied($answers), $brief($answers));
        }
    }
}

// Damit der Vergleich oben nicht ins Leere läuft
$settings = ['settingsContent', 'settingsGroup', 'settingsMedia', 'settingsRole', 'settingsRule', 'settingsTemplate', 'settingsWorkflow'];
tCheck('Admin: alles außer Mandanten und Superadmins', array_values(array_diff(array_keys($areas), $allowed['Admin'])) === ['settingsClient', 'settingsSuperadmin'], $allowed['Admin']);
tCheck('Superadmin: Mandanten, Gruppen, Superadmins, Benutzer', $allowed['Superadmin'] === ['settingsClient', 'settingsGroup', 'settingsSuperadmin', 'user'], $allowed['Superadmin']);
tCheck('Ohne Rechte und nur lesen: nirgends', !isset($allowed['Ohne Rechte']) && !isset($allowed['Darf nur lesen']), $allowed);
tCheck('Darf suchen: nur im Erlaubten', $allowed['Darf suchen'] === ['user', 'rule offen', 'template offen', 'content offen', 'media', 'content Auswahl zwei Ziele', 'media Auswahl gemischt'], $allowed['Darf suchen']);
tCheck('Verwaltung: Einstellungen', $allowed['Verwaltung'] === $settings, $allowed['Verwaltung']);

/* 2. Einzelfälle */

$html = fn(array $answers) => implode('', array_column($answers, 'html'));

tCheck('Beide Ziel-Container: Admin bekommt die Felder aus beiden', str_contains($html($parts($request, 'content', ['field' => $both])), "eigen$closed"));
$answers = $parts($searcher, 'content', ['field' => $both]);
tCheck('Nur ein Ziel erlaubt: nichts aus dem anderen', str_contains($html($answers), "eigen$open") && !str_contains($html($answers), "eigen$closed"));

// Regeln und Abfragen: "Weiteres Suchkriterium" der Regeln nennt keinen Ordner
tCheck('Regeln ohne Ordner: wer irgendwo suchen darf', $options($parts($searcher, 'rule')['and']) !== null && $denied($parts($reader, 'rule')));

foreach( [
    'Beiträge ohne Container' => ['content', []],
    'Feld ohne Auswahl-Dialog' => ['content', ['field' => $noDialog]],
    'Feld gibt es nicht' => ['content', ['field' => 99999]],
    'Bereich passt nicht zum Feld' => ['media', ['field' => $both]],
    'Container des anderen Bereichs' => ['media', ['container' => $open]],
    'Anderer Mandant' => ['content', ['container' => $foreign]],
    'Unbekannter Bereich' => ['settingsUnbekannt', []],
    'Ohne Bereich' => ['', []]
] as $name => [$area, $target] ) {
    $answers = $parts($request, $area, $target);
    tCheck("$name: nichts", $denied($answers), $brief($answers));
}

// Unvollständige Aufrufe
foreach( ['ohne Set' => 'line=b&field=createdBy', 'ohne Zeile' => 'set=a&field=createdBy', 'ohne Feld' => 'set=a&line=b', 'unbekanntes Feld' => 'set=a&line=b&field=password'] as $name => $data ) {
    $response = $request("ajax/searchField.php?area=settingsRole&$data");
    tCheck("Eingabefeld $name: 400", $response['code'] === 400 && $response['html'] === '', $brief([$response]));
}
$response = $request('ajax/searchOr.php?area=settingsRole');
tCheck('ODER-Zeile ohne Set: 400', $response['code'] === 400 && $response['html'] === '', $brief([$response]));
$response = $request('ajax/searchField.php?area=settingsRole&set=a&line=b&field=0');
tCheck('Leere Zeile nach dem Löschen', $response['code'] === 200 && str_contains($response['html'], 'name="search[a][b][value]"'), $brief([$response]));

// Entzogene Rechte gelten sofort, ohne Anmeldung nichts
$pdo->exec("UPDATE `cube_role` SET `contentSearchLocal` = NULL WHERE `id` = $role");
tCheck('Recht entzogen: nichts mehr', $denied($parts($searcher, 'content', ['container' => $open])));
$answers = $parts($browser($url), 'settingsRole');
tCheck('Nicht angemeldet: nichts', !str_contains($html($answers), 'form-select') && !str_contains($html($answers), 'form-input'), $brief($answers));

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
