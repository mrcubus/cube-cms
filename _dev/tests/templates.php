<?php

/* Templates und Abfragen: speichern, Dateien, Versionen, Cache, Papierkorb, Suche im Code, Rechte je Ordner und Aktion, Datenbankfehler */

// Die Ordner selbst prüft templatefolders.php, die übrige Suche search.php, das Aussehen der Seiten templatepages.php.
include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include $site .'admin/function/function.cbFormHash.php';

/* Beispieldaten und Hilfen */

$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);

$addFolder = fn(string $name, array $data = []) => tInsert($pdo, 'template_container', $data + ['clientId' => $clientId, 'name' => $name, 'depth' => 1, 'itemsPerPage' => 25, 'sort' => 'label', 'order' => 'asc', 'visibility' => 'visible', 'trash' => 'enabled',
    'versionControl' => 'disabled', 'maxVersions' => 10, 'caching' => 'enabled', 'cacheChange' => 1, 'cachedrop' => 'disabled']);

$directory = "{$site}templates/$clientId";
$file = fn(int $id) => "$directory/{$id}_". $one("SELECT `random` FROM `cube_template` WHERE `id` = $id") .'.cube';
$codeOf = fn(int $id) => is_file($file($id)) ? file_get_contents($file($id)) : null;
$files = fn() => is_dir($directory) ? array_combine($found = array_values(array_diff(scandir($directory), ['.', '..'])), array_map(fn($name) => file_get_contents("$directory/$name"), $found)) : [];

// Template oder mit ['type' => 'query'] eine Abfrage anlegen
$add = function(string $name, int $folder, array $data = [], ?string $code = null) use ( $pdo, $clientId, $directory ): int {
    static $number = 0;
    $type = $data['type'] ?? 'code';
    $id = tInsert($pdo, 'template', $data + ['clientId' => $clientId, 'containerId' => $folder, 'type' => $type, 'random' => $type === 'code' ? 'abc' : null, 'filename' => 'datei'. ++$number, 'label' => $name, 'version' => 1,
        'sort' => $type === 'query' ? 'title' : null, 'order' => $type === 'query' ? 'asc' : null]);
    if( $type === 'code' ) {
        @mkdir($directory);
        file_put_contents("$directory/{$id}_abc.cube", $code ?? "Code von $name");
    }
    return $id;
};

$row = fn(int $id) => $pdo->query("SELECT * FROM `cube_template` WHERE `id` = $id")->fetch() ?: [];
$all = fn() => array_map(fn($table) => $pdo->query("SELECT * FROM `cube_$table` ORDER BY `id`")->fetchAll(), ['template' => 'template', 'version' => 'template_version', 'content' => 'content']) + ['files' => $files()];
$versions = fn(int $id) => $pdo->query("SELECT * FROM `cube_template_version` WHERE `templateId` = $id ORDER BY `version`")->fetchAll();
$json = function(?string $text): ?array {
    $list = json_decode($text ?? '', true);
    is_array($list) && sort($list);
    return $list;
};

// Einen Beitrag mit diesem Template anlegen, Rückgabe: ID des Felds mit dem Template
$use = function(int $template) use ( $create, $one ): int {
    static $i = 0;
    $post = $create(1, 'Nutzt es '. ++$i, ['template' => json_encode([(string)$template])]);
    return (int)$one("SELECT `id` FROM `cube_content` WHERE `postId` = $post AND `fieldname` = 'template'");
};
$used = fn(int $content) => $one("SELECT `content` FROM `cube_content` WHERE `id` = $content");

$ends = fn(array $response, string $path) => $response['code'] === 302 && str_ends_with($response['location'], "/admin/$path");
$newId = fn(array $response) => preg_match('~/template/\?id=(\d+)$~', $response['location'], $m) ? (int)$m[1] : 0;

$main = $addFolder('Haupt');
$other = $addFolder('Anderer');
$below = $addFolder('Unter Haupt', ['parentId' => $main, 'depth' => 2]);
$direct = $addFolder('Ohne Papierkorb', ['trash' => 'disabled']);
$fixed = $addFolder('Feste Dauer', ['cacheChange' => null]);
$forced = $addFolder('Versionen immer', ['versionControl' => 'forced']);
$optional = $addFolder('Versionen auf Wunsch', ['versionControl' => 'optional', 'versionControlDefault' => 'new']);
$hidden = $addFolder('Ausgeblendet', ['visibility' => 'hidden']);
$foreign = $addFolder('Fremd', ['clientId' => $second]);

$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$ugcOf = [];

// Recht => Ordner, z.B. ['templateView' => [1, 2]]
$person = function(string $name, array $rights) use ( $pdo, $clientId, $account, $browser, $url, $signIn, &$ugcOf ): callable {
    $role = tInsert($pdo, 'role', array_map(fn($ids) => json_encode(array_map('strval', $ids)), $rights) + ['clientId' => $clientId, 'name' => "Rolle $name"]);
    $group = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => "Gruppe $name", 'roleId' => $role]);
    $user = tInsert($pdo, 'user', $account + ['email' => "$name@example.test", 'firstname' => $name]);
    $ugc = tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
    $request = $browser($url);
    $ugcOf[spl_object_id($request)] = $ugc;
    tCheck("Anmeldung $name", $signIn($request, "$name@example.test")['code'] === 302);
    return $request;
};

// Gültigen Formular-Hash selbst berechnen. Damit lässt sich auch abschicken, wofür es keinen Knopf und keine Maske gibt.
$ugcOf[spl_object_id($request)] = (int)$ugcId;
$sign = function(callable $as, string $action, int $id) use ( &$ugcOf, $one ): array {
    $ugc = $ugcOf[spl_object_id($as)];
    $_SESSION['sessionId'] = $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = $ugc");
    return ['id' => (string)$id, 'hash' => cbFormHash('template', $action, $id, $ugc), 'submitForm' => '1'];
};
$mask = fn(string $html) => $form($html, 'template');

// Maske öffnen, einzelne Angaben ändern und abschicken. $id = Template oder Abfrage, sonst ein neuer Eintrag in $folder
$save = function(callable $browse, ?int $id, array $values, array $extra = [], int $folder = 0, string $new = 'newTemplate') use ( $mask, $sign, $main ): array {
    $path = $id ? "template/?action=edit&id=$id" : "template/?action=$new&container=". ( $folder ?: $main );
    $post = $mask($browse($path)['html']);
    if( !$post ) {
        $post = $sign($browse, $id ? 'edit' : $new, $id ?: ( $folder ?: $main )) + ['template' => ['label' => 'Ohne Maske', 'filename' => 'ohne_maske']];
    }
    $post['template'] = array_replace($post['template'], $values);
    return $browse($path, array_replace($post, $extra));
};
$saveQuery = fn(callable $browse, array $values, array $extra = [], int $folder = 0) => $save($browse, null, $values, $extra, $folder, 'newQuery');

// Aktion für ein Template abschicken, bei "clear" ist es der Ordner
$press = fn(callable $as, int $id, string $action, array $change = []) => $as(match( $action ) {
    'recover' => "template/?id=$id",
    'clear'   => "template/?action=clear&container=$id",
    'version' => "template/?action=version&id=$id&version=". ( $change['version'] ?? 1 ),
    default   => "template/?action=$action&id=$id"
}, $change + ( $action === 'recover' ? ['recover' => '1'] : [] ) + $sign($as, $action, $id));

/* 1. Template speichern: jede Angabe landet in ihrer Spalte, der Code in der Datei */

$code = "<?php\n\n// Umlaute äöü, HTML <b> & \"Zeichen\"\ncbTemplate(['template' => 'kopf']);\n";
$response = $save($request, null, ['label' => 'Alles "<b>"', 'filename' => 'alles_1', 'comment' => "Zeile 1\nZeile 2", 'code' => $code, 'cachetime' => '90', 'available' => ['3', '1', '999999'], 'selectable' => ['1'], 'default' => ['3']]);
$id = $newId($response);
$is = $row($id);
tCheck('Neues Template: alle Angaben gespeichert', $id > 0 && [$is['type'], $is['label'], $is['filename'], preg_replace('/\R/', "\n", $is['comment']), $is['cachetime'], $is['containerId'], $is['clientId'], $is['version'], $is['createdBy'], $is['changed'], $is['deleted']] == ['code', 'Alles "<b>"', 'alles_1', "Zeile 1\nZeile 2", 90, $main, $clientId, 1, $ugcId, null, null], $is ?: $brief($response));
tCheck('Neues Template: nur vorhandene Container', [$json($is['available']), $json($is['selectable']), $json($is['default'])] === [[1, 3], [1], [3]], $is);
tCheck('Neues Template: Datei mit dem Code', $codeOf($id) === $code && preg_match('/^[0-9a-f]{20}$/', $is['random']) === 1, [$files(), $is['random']]);
tCheck('Der Container findet das Template', $one("SELECT JSON_CONTAINS(`available`, '1') FROM `cube_template` WHERE `id` = $id") == 1);

$twin = $newId($save($request, null, ['label' => 'Leer', 'filename' => 'leer']));
tCheck('Leeres Template: leere Datei, keine Container', $codeOf($twin) === '' && [$row($twin)['available'], $row($twin)['selectable'], $row($twin)['default'], $row($twin)['cachetime']] === [null, null, null, null], $row($twin));

$random = $is['random'];
$response = $save($request, $id, ['label' => 'Anders', 'filename' => 'anders', 'comment' => '', 'code' => 'Neu', 'cachetime' => '', 'available' => ['1'], 'selectable' => null, 'default' => null]);
$is = $row($id);
tCheck('Bearbeiten: alle Angaben geändert', $newId($response) === $id && [$is['label'], $is['filename'], (string)$is['comment'], $is['cachetime'], $is['available'], $is['selectable'], $is['default'], $is['containerId'], $is['changedBy'], $is['version'], $is['random']] == ['Anders', 'anders', '', null, '[1]', null, null, $main, $ugcId, 1, $random], $is);
tCheck('Bearbeiten: Datei mit dem neuen Code', $codeOf($id) === 'Neu', $codeOf($id));

unlink($file($id));
$save($request, $id, ['code' => 'Wieder da']);
tCheck('Bearbeiten: fehlende Datei entsteht neu', $codeOf($id) === 'Wieder da');

$locked = $add('Fest', $fixed, ['cachetime' => null]);
$save($request, $locked, ['cachetime' => '30']);
tCheck('Cache-Dauer nur, wenn der Ordner es erlaubt', $row($locked)['cachetime'] === null);

foreach( ['anderer Ordner' => $other, 'Unterordner' => $below] as $label => $target ) {
    $save($request, $id, ['container' => (string)$target]);
    tCheck("Verschieben: $label", $row($id)['containerId'] == $target, $row($id)['containerId']);
}
foreach( ['fremder Mandant' => $foreign, 'gibt es nicht' => 999999] as $label => $target ) {
    $save($request, $id, ['container' => (string)$target]);
    tCheck("Verschieben: $label, das Template bleibt im Ordner", $row($id)['containerId'] == $below, $row($id)['containerId']);
}
$save($request, $id, ['container' => (string)$main]);

/* 2. Abfrage speichern */

$pdo->exec("UPDATE `cube_content_container` SET `type` = 'media' WHERE `id` = 2");
$response = $saveQuery($request, ['label' => 'Neueste', 'filename' => 'neueste', 'comment' => 'Text', 'containers' => ['1', '2', '999999'], 'sort' => 'created', 'order' => 'desc']);
$query = $newId($response);
$is = $row($query);
tCheck('Neue Abfrage: alle Angaben gespeichert', $query > 0 && [$is['type'], $is['label'], $is['filename'], $is['comment'], $json($is['containers']), $is['sort'], $is['order'], $is['containerId'], $is['clientId'], $is['version'], $is['createdBy'], $is['changed']] == ['query', 'Neueste', 'neueste', 'Text', [1, 2], 'created', 'desc', $main, $clientId, 1, $ugcId, null], $is ?: $brief($response));
tCheck('Abfragen haben keine Datei', !glob("$directory/{$query}_*"));

$response = $save($request, $query, ['label' => 'Alle', 'filename' => 'alle', 'comment' => '', 'containers' => null, 'sort' => 'title', 'order' => 'asc', 'container' => (string)$other]);
$is = $row($query);
tCheck('Abfrage bearbeiten und verschieben', $newId($response) === $query && [$is['label'], $is['filename'], (string)$is['comment'], $is['containers'], $is['sort'], $is['order'], $is['containerId'], $is['changedBy']] == ['Alle', 'alle', '', null, 'title', 'asc', $other, $ugcId], $is);

$save($request, $query, ['sort' => 'password', 'order' => 'x', 'containers' => ['3']]);
tCheck('Abfrage: unerlaubte Sortierung wird ersetzt', [$row($query)['sort'], $row($query)['order'], $row($query)['containers']] === ['title', 'asc', '[3]'], $row($query));

/* 3. Eingabefehler bei beiden */

$add('Vergeben', $other, ['filename' => 'vergeben']);
$add('Vergeben als Abfrage', $other, ['filename' => 'vergeben_abfrage', 'type' => 'query']);
$add('Nur im anderen Mandanten', $foreign, ['clientId' => $second, 'filename' => 'fremd']);
$add('Nur im Papierkorb', $main, ['deleted' => 1, 'filename' => 'papierkorb']);

$both = [
    'Label leer'            => [['label' => ''], 'Das Label darf nicht leer sein.'],
    'Label zu lang'         => [['label' => str_repeat('x', 201)], 'Label darf max. 200 Zeichen haben.'],
    'Dateiname leer'        => [['filename' => ''], 'Der Dateiname darf nicht leer sein.'],
    'Dateiname zu lang'     => [['filename' => str_repeat('x', 201)], 'Dateiname darf max. 200 Zeichen haben.'],
    'Dateiname groß'        => [['filename' => 'Neu'], 'Der Dateiname darf nur Kleinbuchstaben, Zahlen und Unterstriche enthalten.'],
    'Dateiname mit Pfad'    => [['filename' => '../neu'], 'Der Dateiname darf nur Kleinbuchstaben, Zahlen und Unterstriche enthalten.'],
    'Dateiname vergeben'    => [['filename' => 'vergeben'], 'Es gibt bereits ein Template mit diesem'],
    'Dateiname einer Abfrage vergeben' => [['filename' => 'vergeben_abfrage'], 'Es gibt bereits eine Abfrage mit diesem'],
    'Kommentar zu lang'     => [['comment' => str_repeat('x', 1001)], 'max. 1000 Zeichen haben.'],
];
$onlyCode = [
    'Cache-Dauer keine Zahl' => [['cachetime' => '1h'], 'Die Cache-Dauer darf nur Zahlen enthalten.'],
    'Cache-Dauer zu lang'   => [['cachetime' => '525601'], 'Die Cache-Dauer darf max. 525.600 Minuten (= 1 Jahr) betragen.'],
    'Code zu lang'          => [['code' => str_repeat('x', 500001)], 'Der Code darf max. 500.000 Zeichen haben.'],
];
foreach( ['Template' => [$save, $id, $both + $onlyCode, 'code'], 'Abfrage' => [$saveQuery, $query, $both, 'sort']] as $kind => [$new, $target, $errors, $field] )
{
    foreach( $errors as $label => [$wrong, $message] )
    {
        $given = $wrong + ['label' => 'Neu', 'filename' => 'neu', 'comment' => 'Bleibt', 'code' => 'Bleibt <b>', 'sort' => 'changed'];
        $before = $all();
        $responses = [$kind === 'Template' ? $save($request, null, $given) : $saveQuery($request, $given), $save($request, $target, $wrong)];
        $kept = $mask($responses[0]['html'])['template'] ?? [];
        tCheck("$kind, $label: Meldung bei neu und bearbeiten, nichts gespeichert", $shows($responses[0], $message) && $shows($responses[1], $message) && $all() === $before, $brief($responses[0]) .' | '. $brief($responses[1]));
        tCheck("$kind, $label: Eingaben bleiben", !array_filter(['label', 'filename', 'comment', $field], fn($key) => ( $kept[$key] ?? null ) !== $given[$key]), array_map(fn($value) => is_string($value) ? substr($value, 0, 50) : $value, $kept));
    }
}

foreach( ['fremd', 'papierkorb'] as $name ) {
    tCheck("Dateiname ist frei: $name", $newId($save($request, $id, ['filename' => $name])) === $id && $row($id)['filename'] === $name);
}
$save($request, $id, ['filename' => 'anders']);

$before = $all();
$responses = [$save($request, $id, ['label' => 'Fremd'], ['hash' => 'x']), $save($request, $id, ['label' => 'Fremd'], ['id' => '999999'])];
$responses[] = $save($request, null, ['label' => 'Fremd', 'filename' => 'fremd2'], ['hash' => 'x']);
$responses[] = $saveQuery($request, ['label' => 'Fremd', 'filename' => 'fremd3'], ['hash' => 'x']);
tCheck('Falscher Hash (auch neu) oder andere ID im Formular', array_column($responses, 'code') === [302, 302, 302, 302] && $all() === $before);

/* 4. Versionen */

$versioned = $newId($save($request, null, ['label' => 'Stand 1', 'filename' => 'stand', 'comment' => 'eins', 'code' => 'Code 1', 'cachetime' => '10', 'available' => ['1'], 'default' => ['1']], [], $forced));
$save($request, $versioned, []);
tCheck('Unverändert gespeichert: keine neue Version', !$versions($versioned) && $row($versioned)['version'] == 1, $versions($versioned));

$save($request, $versioned, ['label' => 'Stand 2', 'filename' => 'stand_neu', 'comment' => 'zwei', 'code' => 'Code 2', 'cachetime' => '20', 'available' => ['3'], 'selectable' => ['3'], 'default' => ['3']]);
$is = $versions($versioned);
tCheck('Geändert: der bisherige Stand wird Version 1', count($is) === 1 && [$is[0]['version'], $is[0]['type'], $is[0]['label'], $is[0]['filename'], $is[0]['comment'], $is[0]['code'], $is[0]['cachetime'], $is[0]['available'], $is[0]['selectable'], $is[0]['default'], $is[0]['containerId'], $is[0]['clientId'], $is[0]['createdBy']] == [1, 'code', 'Stand 1', 'stand', 'eins', 'Code 1', 10, '[1]', null, '[1]', $forced, $clientId, $ugcId] && $row($versioned)['version'] == 2, $is);

foreach( ['label' => 'Nur Label', 'filename' => 'nur_datei', 'comment' => 'Nur Kommentar', 'code' => 'Nur Code', 'cachetime' => '21', 'available' => ['1', '3'], 'selectable' => ['1'], 'default' => ['1']] as $key => $value ) {
    $count = $row($versioned)['version'];
    $save($request, $versioned, [$key => $value]);
    tCheck("Nur $key geändert: neue Version", $row($versioned)['version'] == $count + 1 && count($versions($versioned)) == $count, $row($versioned)['version']);
}
foreach( [1, 2, 3] as $i ) {
    $save($request, $versioned, ['label' => "Weiter $i"]);
}
tCheck('Höchstens so viele Versionen, wie der Ordner erlaubt', array_column($versions($versioned), 'version') == range(3, 12), array_column($versions($versioned), 'version'));

$wish = $add('Auf Wunsch', $optional);
$box = $mask($request("template/?action=edit&id=$wish")['html'])['template']['newVersion'] ?? null;
$save($request, $wish, ['label' => 'Ohne', 'newVersion' => null]);
$without = count($versions($wish));
$save($request, $wish, ['label' => 'Mit', 'newVersion' => '1']);
tCheck('Versionen auf Wunsch: nur mit Häkchen, vorausgewählt', $box === '1' && $without === 0 && array_column($versions($wish), 'label') === ['Ohne'] && $row($wish)['version'] == 2, [$box, $without, $versions($wish)]);
$save($request, $id, ['label' => 'Ohne Versionen', 'newVersion' => '1']);
tCheck('Ordner ohne Versionen: auch mit Häkchen keine', !$versions($id) && $row($id)['version'] == 1);

$listed = $add('Abfrage', $forced, ['type' => 'query', 'filename' => 'liste', 'containers' => '[1]', 'sort' => 'title', 'order' => 'asc']);
$save($request, $listed, ['containers' => ['1']]);
$without = count($versions($listed));
$save($request, $listed, ['label' => 'Abfrage neu', 'containers' => ['3'], 'sort' => 'changed', 'order' => 'desc']);
$is = $versions($listed);
tCheck('Abfrage: nur mit einer Änderung entsteht eine Version', $without === 0 && count($is) === 1 && [$is[0]['type'], $is[0]['label'], $is[0]['containers'], $is[0]['sort'], $is[0]['order'], $is[0]['code']] === ['query', 'Abfrage', '[1]', 'title', 'asc', null], [$without, $is]);

// Ein früherer Stand kommt zurück, der jetzige wird selbst zur Version
$pdo->exec("UPDATE `cube_content_container` SET `defaultTemplate` = $versioned WHERE `id` IN (1, 3)");
$target = $versions($versioned)[0];
$now = $row($versioned) + ['code' => $codeOf($versioned)];
$response = $press($request, $versioned, 'version', ['version' => $target['version']]);
$is = $row($versioned) + ['code' => $codeOf($versioned)];
$columns = array_flip(['label', 'filename', 'comment', 'code', 'cachetime', 'available', 'selectable', 'default']);
$saved = $versions($versioned);
tCheck('Version wiederherstellen: alle Angaben und der Code', $newId($response) === $versioned && array_intersect_key($is, $columns) == array_intersect_key($target, $columns) && $is['version'] == $now['version'] + 1 && $is['random'] === $now['random'], [$brief($response), $is]);
tCheck('Version wiederherstellen: der bisherige Stand wird zur Version', count($saved) === 10 && array_intersect_key(end($saved), $columns + ['version' => 0]) == array_intersect_key($now, $columns + ['version' => 0]), end($saved));
tCheck('Version wiederherstellen: Standard-Template nur noch, wo die Version es vorsieht', $pdo->query('SELECT `id` FROM `cube_content_container` WHERE `defaultTemplate` = '. $versioned)->fetchAll(PDO::FETCH_COLUMN) == json_decode($target['default']), $target['default']);

$before = $all();
$response = $press($request, $versioned, 'version', ['version' => '999']);
tCheck('Unbekannte Version', $all() === $before && $ends($response, "template/?action=versions&id=$versioned"), $brief($response));
$press($request, $versioned, 'version', ['version' => $saved[0]['version'], 'hash' => 'x']);
tCheck('Version wiederherstellen: falscher Hash', $all() === $before);

$taken = $add('Belegt', $main, ['filename' => $saved[0]['filename']]);
$pdo->exec("UPDATE `cube_template` SET `filename` = 'ganz_anders' WHERE `id` = $versioned");
$before = $all();
$response = $press($request, $versioned, 'version', ['version' => $saved[0]['version']]);
tCheck('Version wiederherstellen: Dateiname inzwischen vergeben', $all() === $before && $shows($response, 'Es gibt bereits ein Template mit diesem Dateiname.'), $brief($response));
$pdo->exec("DELETE FROM `cube_template` WHERE `id` = $taken");

$response = $press($request, $listed, 'version', ['version' => '1']);
$is = $row($listed);
tCheck('Version einer Abfrage wiederherstellen', $newId($response) === $listed && [$is['label'], $is['containers'], $is['sort'], $is['order'], $is['version']] == ['Abfrage', '[1]', 'title', 'asc', 3], [$brief($response), $is]);

/* 5. Cache: Speichern verwirft die Seiten, die das Template erzeugt hat */

foreach( [
    'ohne Cache'             => [['caching' => 'disabled'], [], true],
    'immer leeren'           => [['cachedrop' => 'forced'], [], true],
    'nie leeren'             => [['cachedrop' => 'disabled'], ['cachedrop' => '1'], false],
    'auf Wunsch, mit Haken'  => [['cachedrop' => 'optional'], ['cachedrop' => '1'], true],
    'auf Wunsch, ohne Haken' => [['cachedrop' => 'optional', 'cachedropDefault' => 'keep'], [], false],
] as $label => [$settings, $values, $dropped] )
{
    $cached = $add("Cache $label", $addFolder("Cache $label", $settings));
    $path = "$clientId/noid/abc/". sprintf('%03x', $cached);
    @mkdir("{$site}cache/$path", 0777, true);
    $page = "{$site}cache/$path/". str_repeat('a', 26) .'.cache';
    file_put_contents($page, 'Seite');
    $entry = tInsert($pdo, 'cache', ['clientId' => $clientId, 'templateId' => $cached, 'path' => $path, 'filename' => basename($page), 'expires' => '2099-01-01 00:00:00']);
    $save($request, $cached, ['code' => 'Neu'] + $values);
    clearstatcache();
    tCheck("Cache, $label: ". ( $dropped ? 'geleert' : 'bleibt' ), $one("SELECT COUNT(*) FROM `cube_cache` WHERE `id` = $entry") == ( $dropped ? 0 : 1 ) && is_file($page) !== $dropped && $codeOf($cached) === 'Neu');
}

/* 6. Löschen und wiederherstellen */

$first = $add('Eins', $main, ['filename' => 'eins']);
$content = $use($first);
$response = $press($request, $first, 'delete');
tCheck('In den Papierkorb, Datei und Beitrag bleiben', $row($first)['deleted'] == 1 && $codeOf($first) === 'Code von Eins' && $used($content) !== null && $ends($response, "template/?container=$main"), $brief($response));

$response = $press($request, $first, 'recover');
tCheck('Wiederherstellen', $row($first)['deleted'] === null && $row($first)['changedBy'] == $ugcId && $row($first)['version'] == 2 && $ends($response, "template/?container=$main"), $brief($response));

$press($request, $first, 'delete');
foreach( ['code' => 'Es gibt bereits ein Template mit diesem Dateiname.', 'query' => 'Es gibt bereits eine Abfrage mit diesem Dateiname.'] as $type => $message ) {
    $same = $add('Gleich', $other, ['filename' => 'eins', 'type' => $type]);
    $response = $press($request, $first, 'recover');
    tCheck("Wiederherstellen: Dateiname inzwischen vergeben ($type)", $row($first)['deleted'] == 1 && $shows($response, $message), $brief($response));
    $pdo->exec("DELETE FROM `cube_template` WHERE `id` = $same");
}

$path = $file($first);
tInsert($pdo, 'template_version', ['templateId' => $first, 'clientId' => $clientId, 'containerId' => $main, 'type' => 'code', 'filename' => 'eins', 'label' => 'Eins', 'version' => 1]);
$response = $press($request, $first, 'deleteFinal');
clearstatcache();
tCheck('Endgültig löschen: samt Datei, Versionen und Verweis im Beitrag', !$row($first) && !is_file($path) && !$versions($first) && $used($content) === null && $ends($response, "template/?action=trash&container=$main"), $brief($response));

foreach( ['code', 'query'] as $type ) {
    $straight = $add('Direkt', $direct, ['type' => $type]);
    $response = $press($request, $straight, 'deleteFinal');
    tCheck("Ordner ohne Papierkorb: sofort weg ($type)", !$row($straight) && !glob("$directory/{$straight}_*") && $ends($response, "template/?container=$direct"), $brief($response));
}

$trash = [$add('Papierkorb 1', $main, ['deleted' => 1]), $add('Papierkorb 2', $main, ['deleted' => 1, 'type' => 'query'])];
$content = $use($trash[0]);
$path = $file($trash[0]);
tInsert($pdo, 'template_version', ['templateId' => $trash[1], 'clientId' => $clientId, 'containerId' => $main, 'type' => 'query', 'version' => 1]);
$stays = $add('Papierkorb woanders', $other, ['deleted' => 1]);
$before = $all();
$press($request, $main, 'clear', ['hash' => 'x']);
tCheck('Papierkorb leeren: falscher Hash', $all() === $before);
$response = $press($request, $main, 'clear');
clearstatcache();
tCheck('Papierkorb leeren: samt Dateien, Versionen und Verweisen', !is_file($path) && !$versions($trash[1]) && $used($content) === null);
tCheck('Papierkorb leeren: nur dieser Ordner, nur Gelöschtes', !$row($trash[0]) && !$row($trash[1]) && $row($stays) && $codeOf($stays) !== null && $row($id) && $codeOf($id) !== null && $ends($response, "template/?container=$main"), $brief($response));

/* 7. Rechte je Ordner und Aktion */

$view = ['templateView' => [$main, $other, $hidden]];
$people = [
    'liest'   => [$person('liest', $view), []],
    'neu'     => [$person('neu', $view + ['templateNew' => [$main]]), ['new', 'newQuery', 'recover']],
    'edit'    => [$person('edit', $view + ['templateEdit' => [$main]]), ['edit', 'edit query', 'version']],
    'loesch'  => [$person('loesch', $view + ['templateDelete' => [$main]]), ['clear', 'delete', 'deleteFinal']],
    'eigene'  => [$person('eigene', $view + ['templateDeleteOwn' => [$main]]), ['delete eigene']],
    'blind'   => [$person('blind', ['templateView' => [$other], 'templateNew' => [$main], 'templateEdit' => [$main], 'templateDelete' => [$main]]), []],
];

foreach( $people as $name => [$browse, $allowed] )
{
    foreach( ['Haupt' => [$main, $allowed], 'Anderer' => [$other, []]] as $label => [$folder, $wanted] )
    {
        $live = $add("Ziel $name $label", $folder);
        $list = $add("Abfrage $name $label", $folder, ['type' => 'query']);
        $own = $add("Eigene $name $label", $folder, ['createdBy' => $ugcOf[spl_object_id($browse)]]);
        $dead = $add("Papierkorb $name $label", $folder, ['deleted' => 1]);
        $old = $add("Neu $name $label", $folder, ['version' => 2]);
        tInsert($pdo, 'template_version', ['templateId' => $old, 'clientId' => $clientId, 'containerId' => $folder, 'type' => 'code', 'filename' => "alt_{$old}", 'label' => 'Alt', 'version' => 1, 'code' => 'Alt']);
        $free = strtolower("neu_von_{$name}_{$label}");
        $tries = [
            'new'           => fn() => $newId($save($browse, null, ['label' => 'Neu', 'filename' => $free], [], $folder)) > 0,
            'newQuery'      => fn() => $newId($saveQuery($browse, ['label' => 'Neu', 'filename' => "{$free}_abfrage"], [], $folder)) > 0,
            'edit'          => fn() => [$save($browse, $live, ['label' => 'Ziel', 'filename' => "ziel_$live", 'comment' => 'x']), $row($live)['comment'] === 'x'][1],
            'edit query'    => fn() => [$save($browse, $list, ['label' => 'Ziel', 'filename' => "ziel_$list", 'comment' => 'x']), $row($list)['comment'] === 'x'][1],
            'version'       => fn() => [$press($browse, $old, 'version', ['version' => '1']), $row($old)['label'] === 'Alt' && $codeOf($old) === 'Alt'][1],
            'delete'        => fn() => [$press($browse, $live, 'delete'), $row($live)['deleted'] == 1][1],
            'delete eigene' => fn() => [$press($browse, $own, 'delete'), $row($own)['deleted'] == 1][1],
            'recover'       => fn() => [$press($browse, $dead, 'recover'), $row($dead)['deleted'] === null][1],
            'deleteFinal'   => fn() => [$pdo->exec("UPDATE `cube_template` SET `deleted` = 1 WHERE `id` = $dead"), $press($browse, $dead, 'deleteFinal'), !$row($dead)][2],
            'clear'         => fn() => [$more = $add("Leeren $name $label", $folder, ['deleted' => 1]), $press($browse, $folder, 'clear'), !$row($more)][2],
        ];
        $done = array_keys(array_filter($tries, fn($try) => $try()));

        // Wer alle löschen darf, darf auch die eigenen
        $done = in_array('delete', $done) ? array_values(array_diff($done, ['delete eigene'])) : $done;
        sort($done);
        tCheck("Benutzer $name im Ordner $label: ". ( implode(', ', $wanted) ?: 'gar nichts' ), $done === $wanted, $done);
        $pdo->exec('DELETE FROM `cube_template` WHERE `deleted` = 1');
    }
}

$history = $add('Mit Versionen', $main, ['version' => 2]);
tInsert($pdo, 'template_version', ['created' => '2026-01-02 03:04:05', 'templateId' => $history, 'clientId' => $clientId, 'containerId' => $main, 'type' => 'code', 'filename' => 'alt', 'label' => 'Alt', 'version' => 1, 'code' => 'GEHEIM']);
foreach( ['liest' => false, 'edit' => true] as $name => $sees ) {
    tCheck("Versionen sehen: Benutzer $name", ( $people[$name][0]("template/?action=versions&id=$history")['code'] === 200 ) === $sees && $shows($people[$name][0]("template/?action=version&id=$history&version=1"), 'GEHEIM') === $sees);
}

$secret = $add('Versteckt', $hidden);
$alien = $add('Fremdes Template', $foreign, ['clientId' => $second]);
foreach( ['ausgeblendeter Ordner' => $hidden, 'anderer Mandant' => $foreign, 'gibt es nicht' => 999999] as $label => $folder ) {
    tCheck("Ordner nicht erreichbar: $label", $request("template/?container=$folder")['code'] === 302);
}
foreach( ['im ausgeblendeten Ordner' => $secret, 'eines anderen Mandanten' => $alien] as $label => $target ) {
    tCheck("Template $label nicht erreichbar", $request("template/?id=$target")['code'] === 302);
}

$mover = $person('beides', $view + ['templateNew' => [$other], 'templateEdit' => [$main]]);
$move = $add('Zieht um', $main);
$save($mover, $move, ['container' => (string)$other]);
tCheck('Verschieben: mit dem Recht "neu" im Ziel', $row($move)['containerId'] == $other);
$pdo->exec("UPDATE `cube_template` SET `containerId` = $main WHERE `id` = $move");
$save($people['edit'][0], $move, ['container' => (string)$other]);
tCheck('Verschieben: ohne das Recht bleibt es', $row($move)['containerId'] == $main);

$searcher = $person('sucht', $view + ['templateSearchLocal' => [$main]]);
tCheck('Suche nur mit Recht für den Ordner', $searcher("template/?action=search&container=$main")['code'] === 200 && $searcher("template/?action=search&container=$other")['code'] === 302 && $mover("template/?action=search&container=$main")['code'] === 302);

$super = $browser($url);
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$signIn($super, 'super@example.test');
tCheck('Superadmins haben keinen Zugriff', $ends($super('template/'), 'dashboard/') && $ends($super("template/?container=$main"), 'dashboard/'));

/* 8. Suche im Code */

$box = $addFolder('Suche');
$one1 = $add('Kopf', $box, [], "<?php\n// Überschrift\necho 'HALLO';");
$two = $add('Fuß', $box, [], 'Prozent 100% <b>');
$three = $add('Hallo Abfrage', $box, ['type' => 'query']);
$four = $add('Hallo leer', $box, [], '');

$found = function(array $sets, string $extra = '') use ( $request, $box ): array {
    $search = [];
    foreach( $sets as $s => $lines ) {
        foreach( $lines as $l => [$field, $operator, $value, $condition] ) {
            $search["abcde$s"]["fghij$l"] = ['condition' => $condition ?? 'include', 'field' => $field, 'operator' => $operator, 'value' => $value];
        }
    }
    $response = $request("template/?action=search&container=$box", ['submitForm' => 1, 'search' => $search]);
    if( $response['code'] !== 302 ) {
        return ['nicht abgeschickt'];
    }
    preg_match_all('~data-item-id="(\d+)"~', $request("template/?action=searchResult&container=$box&sort=id&order=asc$extra")['html'], $m);
    return array_map('intval', $m[1]);
};
foreach( [
    'enthält'                 => [[[['code', 'like', 'hallo', null]]], [$one1]],
    'Umlaut'                  => [[[['code', 'like', 'überschrift', null]]], [$one1]],
    'Prozentzeichen wörtlich' => [[[['code', 'like', '%', null]]], [$two]],
    'beginnt mit'             => [[[['code', 'start', 'prozent', null]]], [$two]],
    'ausschließen'            => [[[['code', 'like', 'hallo', 'exclude']]], [$two, $four]],
    'und Label'               => [[[['code', 'like', 'o', null]], [['label', 'like', 'kopf', null]]], [$one1]],
    'oder Label'              => [[[['code', 'like', 'prozent', null], ['label', 'like', 'abfrage', null]]], [$two, $three]],
    'keine Treffer'           => [[[['code', 'like', 'gibt es nicht', null]]], []],
    'nur Label'               => [[[['label', 'like', 'hallo', null]]], [$three, $four]],
] as $label => [$sets, $wanted] ) {
    tCheck("Suche im Code: $label", ( $is = $found($sets) ) === $wanted, [$is, $wanted]);
}

/* 9. Anzeige des Codes */

$pdo->exec("UPDATE `cube_template` SET `filename` = 'kopf' WHERE `id` = $one1");
$linker = $add('Verlinkt', $box, [], "<?php cbTemplate(['template' => 'kopf']); // <script>x</script>");
$response = $request("template/?id=$linker");
tCheck('Code: HTML maskiert, eingebettetes Template verlinkt', str_contains($response['html'], "template/?id=$one1") && !str_contains($response['html'], '<script>x</script>') && $shows($response, '<script>x</script>'));
unlink($file($linker));
tCheck('Code: Datei fehlt', $shows($request("template/?id=$linker"), 'Dieses Template ist leer.'));

/* 10. Datenbankfehler: nichts oder nur alles zusammen */

$fail = function(string $event, string $table, callable $do) use ( $pdo ): array {
    $pdo->exec("CREATE TRIGGER `testfehler` BEFORE $event ON `cube_$table` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'");
    $response = $do();
    $pdo->exec('DROP TRIGGER `testfehler`');
    return $response;
};

$message = 'Ein technischer Fehler ist aufgetreten.';
$broken = $add('Bleibt', $main);
$content = $use($broken);
$before = $all();
$fail('UPDATE', 'template', fn() => $press($request, $broken, 'delete'));
tCheck('Löschen: nichts geändert, Meldung auf der Seite des Templates', $all() === $before && $shows($request("template/?id=$broken"), $message));

$response = $press($request, $broken, 'deleteFinal');
tCheck('Aktives Template nicht am Papierkorb vorbei löschen', $all() === $before && $ends($response, 'template/'), $brief($response));

$pdo->exec("UPDATE `cube_template` SET `deleted` = 1 WHERE `id` = $broken");
$before = $all();
$save($request, $broken, ['label' => 'Aus dem Papierkorb']);
tCheck('Im Papierkorb nicht zu bearbeiten', $all() === $before);
$fail('UPDATE', 'content', fn() => $press($request, $broken, 'deleteFinal'));
tCheck('Endgültig löschen: alles oder nichts', $all() === $before);
$request("template/?id=$broken");
$response = $fail('UPDATE', 'content', fn() => $press($request, $main, 'clear'));
tCheck('Papierkorb leeren: alles oder nichts, mit Meldung', $all() === $before && $ends($response, "template/?action=trash&container=$main") && $shows($request("template/?action=trash&container=$main"), $message));

$responses = [
    'neu'                    => $fail('INSERT', 'template', fn() => $save($request, null, ['label' => 'Fehler', 'filename' => 'fehler', 'code' => 'x'])),
    'neue Abfrage'           => $fail('INSERT', 'template', fn() => $saveQuery($request, ['label' => 'Fehler', 'filename' => 'fehler'])),
    'bearbeiten'             => $fail('UPDATE', 'template', fn() => $save($request, $id, ['code' => 'Fehler'])),
    'bearbeiten, Abfrage'    => $fail('UPDATE', 'template', fn() => $save($request, $query, ['label' => 'Fehler'])),
    'bearbeiten, Version'    => $fail('INSERT', 'template_version', fn() => $save($request, $versioned, ['code' => 'Fehler'])),
    'wiederherstellen'       => $fail('UPDATE', 'template', fn() => $press($request, $broken, 'recover')),
    'Version zurückholen'    => $fail('UPDATE', 'template', fn() => $press($request, $versioned, 'version', ['version' => $versions($versioned)[0]['version']])),
];
tCheck('Speichern und Wiederherstellen scheitern: auch keine Datei geändert', $all() === $before, array_keys(array_filter($all(), fn($rows, $key) => $rows !== $before[$key], ARRAY_FILTER_USE_BOTH)));
foreach( $responses as $label => $response ) {
    tCheck("Meldung: $label", $shows($response, $message), $brief($response));
}

/* OPcache: Nach dem Speichern gilt sofort der neue Code, auch wenn OPcache die Datei lange nicht prüft */

file_put_contents(T_WORK .'opcache.php', '<?php
    require '. var_export(T_ROOT .'admin/src/Template/TemplateFiles.php', true) .';
    $files = new Cube\Template\TemplateFiles(__DIR__ ."/opcache", 1);
    foreach( ["alt", "neu"] as $code ) {
        $files->write(1, "r", $code);
        touch(__DIR__ ."/opcache/1/1_r.cube", time() - 100);
        include __DIR__ ."/opcache/1/1_r.cube";
        echo function_exists("opcache_is_script_cached") && opcache_is_script_cached(__DIR__ ."/opcache/1/1_r.cube") ? " " : " ohne OPcache ";
    }');
mkdir(T_WORK .'opcache');
$process = proc_open([PHP_BINARY, ...( extension_loaded('Zend OPcache') ? [] : ['-d', 'zend_extension=opcache'] ), '-d', 'opcache.enable=1', '-d', 'opcache.enable_cli=1', '-d', 'opcache.revalidate_freq=60', T_WORK .'opcache.php'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
$output = stream_get_contents($pipes[1]);
proc_close($process);
tCheck('OPcache: nach dem Speichern gilt der neue Code', $output === 'alt neu ', $output);

$log = tLog('/TESTFEHLER/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));

tDone();