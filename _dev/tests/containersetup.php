<?php

/* Einrichtung eines Containers: Felder löschen, Struktur, Regel-Zuweisung, Thumbnails neu erzeugen; Rechte und Datenbankfehler */

// Einstellungen der Felder prüft fieldsave.php, das Aussehen der Seiten fieldpages.php.
include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include $site .'admin/function/function.cbFormHash.php';

/* Beispieldaten und Hilfen */

@mkdir($site .'admin/img/icon', 0777, true);
copy(T_ROOT .'admin/img/empty.svg', $site .'admin/img/empty.svg');
$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);
$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'visible'");
$container = fn(string $name, array $data = []) => tInsert($pdo, 'content_container', $data + ['clientId' => $clientId, 'type' => 'content', 'name' => $name, 'depth' => 1, 'itemsPerPage' => 25, 'sort' => 'title', 'visibility' => 'visible']);
$media = $container('Bilder', ['type' => 'media']);
$trashed = $container('Gelöscht', ['deleted' => 1]);
$hidden = $container('Ausgeblendet', ['visibility' => 'hidden']);
$foreign = $container('Fremd', ['clientId' => $second]);
$bare = $container('Ohne Regeln');

$add = fn(int $containerId, string $type, string $fieldname, array $settings = []) => tInsert($pdo, 'fields', $settings + ['clientId' => $clientId, 'containerId' => $containerId, 'type' => $type, 'fieldname' => $fieldname, 'label' => ucfirst($fieldname), 'view' => 1, 'edit' => 1]);
$ends = fn(array $response, string $path) => $response['code'] === 302 && str_ends_with($response['location'], "/admin/$path");
$row = fn(string $table, int $id) => $pdo->query("SELECT * FROM `cube_$table` WHERE `id` = $id")->fetch() ?: [];
$exists = fn(string $table, int $id) => (bool)$one("SELECT COUNT(*) FROM `cube_$table` WHERE `id` = $id");
$all = fn() => array_map(fn($table) => $pdo->query("SELECT * FROM `cube_$table` ORDER BY `id`")->fetchAll(), array_combine($tables = ['content_container', 'fields', 'content', 'relation', 'content_container_rules', 'job', 'overview_columns'], $tables));
$file = function(string $path) use ( $site ): string {
    @mkdir(dirname("{$site}media/$path"), 0777, true);
    file_put_contents("{$site}media/$path", 'x');
    return $path;
};
$hasFile = function(string $path) use ( $site ): bool {
    clearstatcache();
    return file_exists("{$site}media/$path");
};
$content = fn(int $containerId, int $postId, int $fieldId, string $type, ?string $value) => tInsert($pdo, 'content', ['clientId' => $clientId, 'containerId' => $containerId, 'postId' => $postId, 'fieldId' => $fieldId, 'fieldname' => 'x', 'type' => $type, 'content' => $value]);

// Emil verwaltet Beitragsarten und sieht Container 1 und 3, Vera sieht sie nur, Mia verwaltet nur Medien-Ordner
$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$ugcOf = [spl_object_id($request) => (int)$ugcId];
$person = function(string $name, array $rights) use ( $pdo, $account, $clientId, $browser, $url, $signIn, &$ugcOf ): callable {
    $role = tInsert($pdo, 'role', $rights + ['clientId' => $clientId, 'name' => "Rolle $name"]);
    $group = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => "Gruppe $name", 'roleId' => $role]);
    $user = tInsert($pdo, 'user', $account + ['email' => "$name@example.test", 'firstname' => $name]);
    $ugc = tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
    $request = $browser($url);
    $ugcOf[spl_object_id($request)] = $ugc;
    tCheck("Anmeldung $name", $signIn($request, "$name@example.test")['code'] === 302);
    return $request;
};
$emil = $person('emil', ['adminContentEdit' => 1, 'contentView' => '["1","3"]']);
$vera = $person('vera', ['contentView' => '["1","3"]', 'contentEdit' => '["1","3"]']);
$mia = $person('mia', ['adminMediaEdit' => 1, 'mediaView' => json_encode([(string)$media]), 'contentView' => '["1"]']);
$super = $browser($url);
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$signIn($super, 'super@example.test');
$ugcOf[spl_object_id($super)] = (int)$one("SELECT `id` FROM `cube_user_group_client` WHERE `type` = 'superadmin' LIMIT 1");
// Vera und Mia dürfen hier nichts, auch nicht mit selbst gebautem Formular
$strangers = ['Vera' => $vera, 'Mia' => $mia, 'Superadmin' => $super];

// Gültigen Formular-Hash selbst berechnen. Damit lässt sich auch abschicken, wofür es keinen Knopf und keine Maske gibt.
$sign = function(callable $as, string $zone, string $action, int $id) use ( &$ugcOf, $one ): array {
    $ugc = $ugcOf[spl_object_id($as)];
    $_SESSION['sessionId'] = $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = $ugc");
    return ['hash' => cbFormHash($zone, $action, (string)$id, $ugc), 'submitForm' => '1'];
};

// Jeden Schreibbefehl einmal scheitern lassen: danach muss alles unverändert sein
$fail = function(string $label, string $event, string $table, callable $do, ?callable $told = null, string $when = 'TRUE') use ( $pdo, $all, $brief ): void {
    $before = $all();
    $pdo->exec("CREATE TRIGGER `testfehler` BEFORE $event ON `cube_$table` FOR EACH ROW BEGIN IF $when THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'; END IF; END");
    $response = $do();
    $pdo->exec('DROP TRIGGER `testfehler`');
    tCheck("$label, Fehler bei $event in $table: nichts verändert", $all() === $before);
    if( $told ) {
        tCheck("$label, Fehler bei $event in $table: Meldung", $told($response), $brief($response));
    }
};

/* 1. Felder löschen */

$drop = fn(callable $as, int $id, array $change = []) => $as("fields/?action=delete&id=$id", $change + ['id' => (string)$id] + $sign($as, 'field', 'delete', $id));
$structure = fn(int $id) => json_decode((string)$one("SELECT `structure` FROM `cube_content_container` WHERE `id` = $id"), true);
[$title, $text, $absatz] = [$field[1]['title'], $field[1]['text'], $field[1]['absatz']];
$folder = tInsert($pdo, 'rule_container', ['clientId' => $clientId, 'name' => 'Ordner', 'itemsPerPage' => 25, 'sort' => 'name']);
$rule = fn(string $name, array $data = []) => tInsert($pdo, 'rule', $data + ['clientId' => $clientId, 'containerId' => $folder, 'name' => $name, 'function' => 'regel', 'status' => 'active', 'available' => "[1,3,$media]"]);
[$ruleA, $ruleB] = [$rule('A'), $rule('B')];
$assign = fn(int $order, int $fieldId, int $ruleId, int $containerId = 1) => tInsert($pdo, 'content_container_rules', ['clientId' => $clientId, 'containerId' => $containerId, 'order' => $order, 'status' => 'active', 'fieldId' => $fieldId, 'ruleId' => $ruleId, 'mode' => 'always', 'apply' => 'always']);

// Ein Textfeld, auf das von überall verwiesen wird
$notiz = $add(1, 'text', 'notiz');
$pdo->exec("UPDATE `cube_content_container` SET `overviewColumns` = '[\"id\",\"f_$notiz\",\"title\"]' WHERE `id` = 1");
$columns = tInsert($pdo, 'overview_columns', ['clientId' => $clientId, 'ugcId' => $ugcId, 'area' => 'container', 'parentId' => 1, 'columns' => "[\"f_$notiz\",\"title\"]"]);
$serp = $add(1, 'search', 'serp', ['serpTitle' => $notiz, 'serpDescription' => $text]);
$index = $add(1, 'index', 'suche', ['index' => "[$text,$notiz]"]);
$onlyIndex = $add(1, 'index', 'suche2', ['index' => "[$notiz]"]);
$value = $content(1, $article, $notiz, 'text', 'Wert');
$ruled = $assign(1, $notiz, $ruleA);
$tree = ['tabs' => ['a' => 'Inhalt', 'b' => 'Nur Notiz'], 'fieldsets' => [
    'a' => ['rows' => [['headline' => 'Oben', 'blocks' => [[$title, $notiz, $text], [$notiz]]], ['headline' => null, 'blocks' => [[$notiz]]], ['headline' => null, 'blocks' => [[$absatz]]]]],
    'b' => ['rows' => [['headline' => null, 'blocks' => [[$notiz]]]]],
]];
$arrange = fn(int $id, ?array $structure) => $pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = ?')->execute([$structure === null ? null : json_encode($structure), $id]);
$arrange(1, $tree);

$before = $all();
foreach( $strangers as $name => $as ) {
    tCheck("Löschen: $name darf es nicht", $ends($drop($as, $notiz), 'dashboard/') && $all() === $before);
}
tCheck('Löschen: Emil nicht in einem Container, den er nicht sieht', $ends($drop($emil, $field[2]['text']), 'dashboard/') && $all() === $before);
tCheck('Löschen: falscher Hash', $ends($drop($request, $notiz, ['hash' => 'x']), "fields/?id=$notiz") && $all() === $before);
tCheck('Löschen: ID im Formular passt nicht', $ends($drop($request, $notiz, ['id' => (string)$text]), "fields/?id=$notiz") && $all() === $before);
$other = $add($foreign, 'text', 'fremd', ['clientId' => $second]);
tCheck('Löschen: Feld eines anderen Mandanten', $ends($drop($request, $other), 'dashboard/') && $exists('fields', $other));
$reserved = $add($media, 'text', 'title');
tCheck('Löschen: Systemfeld', $ends($drop($request, $reserved), "fields/?id=$reserved") && $exists('fields', $reserved));

$told = fn(array $response) => $response['code'] === 200 && $shows($response, 'Das Feld konnte nicht gelöscht werden');
foreach( [['UPDATE', 'fields'], ['DELETE', 'content'], ['DELETE', 'content_container_rules'], ['DELETE', 'fields'], ['UPDATE', 'content_container']] as [$event, $table] ) {
    $fail('Löschen', $event, $table, fn() => $drop($request, $notiz), $told);
}

$response = $drop($emil, $notiz);
tCheck('Löschen: Weiterleitung zur Übersicht', $ends($response, 'fields/?container=1'), $brief($response));
tCheck('Löschen: Feld, Inhalte und zugewiesene Regel weg', !$exists('fields', $notiz) && !$exists('content', $value) && !$exists('content_container_rules', $ruled));
tCheck('Löschen: Verweise anderer Felder', $row('fields', $serp)['serpTitle'] === null && $row('fields', $serp)['serpDescription'] === $text && $row('fields', $index)['index'] === "[$text]" && $row('fields', $onlyIndex)['index'] === null, [$row('fields', $serp)['serpTitle'], $row('fields', $index)['index'], $row('fields', $onlyIndex)['index']]);
tCheck('Löschen: Struktur ohne leere Blöcke, Reihen und Tabs', array_keys($structure(1)['tabs']) === ['a'] && array_values(array_map(fn($row) => array_map('array_values', array_values($row['blocks'])), $structure(1)['fieldsets']['a']['rows'])) === [[[$title, $text]], [[$absatz]]] && $structure(1)['fieldsets']['a']['rows'][0]['headline'] === 'Oben', $structure(1));
tCheck('Löschen: Spalten der Übersicht', $row('content_container', 1)['overviewColumns'] === '["id","title"]' && $row('overview_columns', $columns)['columns'] === '["title"]', [$row('content_container', 1)['overviewColumns'], $row('overview_columns', $columns)['columns']]);

// Letztes Feld einer Struktur: ein leerer Tab bleibt. Nicht lesbare Struktur bleibt, wie sie ist
$last = $add(3, 'text', 'letztes');
$old3 = $structure(3);
$arrange(3, ['tabs' => ['x' => 'X'], 'fieldsets' => ['x' => ['rows' => [['headline' => null, 'blocks' => [[$last]]]]]]]);
$drop($request, $last);
tCheck('Löschen: letztes Feld der Struktur', array_values($structure(3)['tabs']) === ['Allgemein'] && array_values($structure(3)['fieldsets']) === [['rows' => []]], $structure(3));
$last = $add(3, 'text', 'letztes');
$arrange(3, null);
tCheck('Löschen: Container ohne Struktur', $ends($drop($request, $last), 'fields/?container=3') && $structure(3) === null);
$arrange(3, $old3);

// Dateien: Upload, Thumbnail samt Wasserzeichen, leere Ordner
$upload = $add(1, 'upload', 'datei');
$thumbnail = $add(1, 'thumbnail', 'klein', ['targetField' => $upload, 'watermark' => 1, 'watermarkFile' => $file("$clientId/fields/9/wasser.png")]);
$content(1, $article, $upload, 'upload', $file("$clientId/77/8/abc/bild.png"));
$content(1, $article, $thumbnail, 'thumbnail', $file("$clientId/77/9/abc/bild.jpg"));
$file("$clientId/77/8/bleibt.txt");
tInsert($pdo, 'job', ['clientId' => $clientId, 'containerId' => 1, 'fieldId' => $thumbnail]);
$fail('Upload löschen', 'DELETE', 'fields', fn() => $drop($request, $upload), $told);
tCheck('Löschen, Datenbankfehler: Dateien bleiben', $hasFile("$clientId/77/8/abc/bild.png"));
$drop($request, $upload);
tCheck('Upload löschen: Datei und leerer Ordner weg, der Rest bleibt', !$hasFile("$clientId/77/8/abc") && $hasFile("$clientId/77/8/bleibt.txt") && $hasFile("$clientId/77/9/abc/bild.jpg"));
tCheck('Upload löschen: Thumbnail verliert seine Quelle', $row('fields', $thumbnail)['targetField'] === null);
$drop($request, $thumbnail);
tCheck('Thumbnail löschen: Dateien, Wasserzeichen und Auftrag weg', !$hasFile("$clientId/77/9") && !$hasFile("$clientId/fields") && $one('SELECT COUNT(*) FROM `cube_job`') == 0);

// Relation: Das Gegenstück verschwindet mit, samt Platz in seiner Struktur
[$from, $to] = [$add(1, 'relation', 'autor', ['mode' => 'lookup', 'containers' => '["3"]']), $add(3, 'relation', 'werke', ['mode' => 'lookup', 'containers' => '["1"]'])];
$pdo->exec("UPDATE `cube_fields` SET `targetField` = $to WHERE `id` = $from");
$pdo->exec("UPDATE `cube_fields` SET `targetField` = $from WHERE `id` = $to");
tInsert($pdo, 'relation', ['fieldId' => $from, 'fieldname' => 'autor', 'postId' => $article, 'targetId' => $page, 'order' => 1]);
$with = $old3;
$with['fieldsets']['a']['rows'][0]['blocks'][0][] = $to;
$arrange(3, $with);
$drop($request, $from);
tCheck('Relation löschen: Gegenstück, Verknüpfungen und Platz in beiden Strukturen', !$exists('fields', $from) && !$exists('fields', $to) && $one("SELECT COUNT(*) FROM `cube_relation` WHERE `fieldId` = $from") == 0 && $structure(3) == $old3);

/* 2. Struktur */

$build = function(callable $as, int $id, mixed $structure, array $change = []) use ( $sign ): array {
    return $as("structure/?action=edit&container=$id", $change + ['structure' => ['serial' => is_string($structure) ? $structure : json_encode($structure)]] + $sign($as, 'structure', 'edit', $id));
};
$blocks = fn(array $blocks, ?string $headline = null) => ['rows' => [['headline' => $headline, 'blocks' => $blocks]]];
$good = ['tabs' => ['neu_1' => 'Eins "<b>"', 'neu-2' => 'Zwei'], 'fieldsets' => ['neu_1' => ['rows' => [['headline' => 'Oben', 'blocks' => [[$title], [$text, $absatz]]]]], 'neu-2' => $blocks([[$field[1]['url']]])]];

$before = $all();
foreach( $strangers as $name => $as ) {
    tCheck("Struktur: $name darf es nicht", $ends($build($as, 1, $good), 'dashboard/') && $all() === $before);
}
foreach( ['ausgeblendeter' => $hidden, 'gelöschter' => $trashed, 'fremder' => $foreign] as $name => $id ) {
    tCheck("Struktur: $name Container", $ends($build($request, $id, $good), 'dashboard/') && $all() === $before);
}
tCheck('Struktur: Emil nicht in einem Container, den er nicht sieht', $ends($build($emil, 2, $good), 'dashboard/') && $all() === $before);
tCheck('Struktur: falscher Hash', $ends($build($request, 1, $good, ['hash' => 'x']), 'structure/?container=1') && $all() === $before);
foreach( ['leer' => '', 'nicht lesbar' => 'kaputt', 'ohne Tabs' => ['fieldsets' => $good['fieldsets']], 'ungültige Tab-ID' => ['tabs' => ['a"b' => 'X'], 'fieldsets' => ['a"b' => $blocks([[$title]])]]] as $name => $wrong ) {
    $response = $build($request, 1, $wrong);
    tCheck("Struktur, $name: Meldung", $response['code'] === 200 && str_contains($response['html'], 'class="page-error"') && $all() === $before, $brief($response));
}
$fail('Struktur', 'UPDATE', 'content_container', fn() => $build($request, 1, $good), fn(array $response) => $response['code'] === 200 && str_contains($response['html'], 'class="page-error"'));

$response = $build($emil, 1, $good);
$saved = $row('content_container', 1);
tCheck('Struktur: gespeichert', $ends($response, 'structure/?container=1') && $structure(1) === $good, $structure(1));
tCheck('Struktur: geändert von und am', $saved['changedBy'] === $ugcOf[spl_object_id($emil)] && strtotime($saved['changed']) > time() - 60 && $saved['name'] === 'Artikel');

// Was nicht hineingehört, fällt weg: unbekannte und doppelte Felder, leere Blöcke, Reihen und Tabs, Bereiche ohne Tab
$build($request, 1, ['tabs' => ['a' => 'A', 'leer' => 'Leer', 'x"y' => 'X'], 'fieldsets' => [
    'a' => ['rows' => [['headline' => '', 'blocks' => [[$title, 999999, $field[3]['title'], $title], []]], ['headline' => 'Leer', 'blocks' => [[]]], ['headline' => 'Auch leer']]],
    'leer' => ['rows' => []], 'ohneTab' => $blocks([[$text]]), 'x"y' => $blocks([[$text]]),
]]);
tCheck('Struktur: Unpassendes fällt weg', $structure(1) == ['tabs' => ['a' => 'A'], 'fieldsets' => ['a' => $blocks([[$title]])]], $structure(1));

// Ziel im Papierkorb: Das Feld steht nicht zur Auswahl, behält aber seinen Platz
$lost = $add(1, 'link', 'weg', ['containers' => json_encode([(string)$trashed])]);
$mixed = $add(1, 'link', 'halb', ['containers' => json_encode([(string)$trashed, '3'])]);
$offered = fn(array $response, int $id) => str_contains($response['html'], "data-id=\"$id\"");
$response = $request('structure/?action=edit&container=1');
tCheck('Struktur: Feld mit Ziel im Papierkorb wird nicht angeboten', !$offered($response, $lost) && $offered($response, $mixed) && $offered($response, $text));
$keep = ['tabs' => ['a' => 'A'], 'fieldsets' => ['a' => $blocks([[$title, $lost]])]];
$arrange(1, $keep);
tCheck('Struktur: und nicht angezeigt', !str_contains($request('structure/?container=1')['html'], "fields/?id=$lost"));
$build($request, 1, $keep);
tCheck('Struktur: behält aber seinen Platz', $structure(1) === $keep, $structure(1));

// Gegenstück eines Absatzes: kommt nicht neu hinein, bleibt aber, wenn es schon drin ist
$back = $field[2]['eltern'];
$with = ['tabs' => ['a' => 'A'], 'fieldsets' => ['a' => $blocks([[$field[2]['title'], $back]])]];
$build($request, 2, $with);
tCheck('Struktur: Gegenstück eines Absatzes kommt nicht hinein', $structure(2) === ['tabs' => ['a' => 'A'], 'fieldsets' => ['a' => $blocks([[$field[2]['title']]])]], $structure(2));
$arrange(2, $with);
$build($request, 2, $with);
tCheck('Struktur: vorhandenes Gegenstück bleibt', $structure(2) === $with, $structure(2));

/* 3. Regel-Zuweisung */

$gone = $rule('Gelöscht', ['deleted' => 1]);
$elsewhere = $rule('Woanders', ['available' => '[2]']);
$untouched = $assign(1, $field[3]['title'], $ruleA, 3);
$line = fn(int $fieldId, int $ruleId, array $data = []) => $data + ['status' => '1', 'field' => (string)$fieldId, 'rule' => (string)$ruleId, 'mode' => 'always', 'apply' => 'always'];
$link = fn(callable $as, array $rules, int $id = 1, array $change = []) => $as("rules/?action=edit&container=$id", $change + ['rules' => $rules] + $sign($as, 'containerRules', 'edit', $id));
$assigned = fn(int $id = 1) => $pdo->query("SELECT `order`, `status`, `fieldId`, `ruleId`, `mode`, `apply` FROM `cube_content_container_rules` WHERE `containerId` = $id ORDER BY `order` + 0")->fetchAll(PDO::FETCH_NUM);

$lines = ['abc' => $line($title, $ruleA), 'def' => ['mode' => 'api', 'apply' => 'hidden'] + array_diff_key($line($text, $ruleB), ['status' => 0]), 'ghi' => $line($title, $ruleB, ['mode' => 'backend', 'apply' => 'visible'])];
$before = $all();
foreach( $strangers as $name => $as ) {
    tCheck("Regeln: $name darf es nicht", $ends($link($as, $lines), 'dashboard/') && $all() === $before);
}
tCheck('Regeln: Emil nicht in einem Container, den er nicht sieht', $ends($link($emil, $lines, 2), 'dashboard/') && $all() === $before);
tCheck('Regeln: falscher Hash', $ends($link($request, $lines, 1, ['hash' => 'x']), 'rules/?container=1') && $all() === $before);
tCheck('Regeln: ohne verfügbare Regeln', $ends($link($request, $lines, $bare), 'dashboard/') && $all() === $before);
foreach( ['fremdes Feld' => ['field' => (string)$field[3]['title']], 'Feld fehlt' => ['field' => ''], 'Regel im Papierkorb' => ['rule' => (string)$gone], 'Regel für andere Container' => ['rule' => (string)$elsewhere], 'Modus' => ['mode' => 'x'], 'Anwenden auf' => ['apply' => 'x']] as $name => $wrong ) {
    $response = $link($request, [$line($title, $ruleA), $wrong + $line($title, $ruleA)]);
    $kept = array_values($form($response['html'], 'submitForm')['rules'] ?? []);
    tCheck("Regeln, $name: Eingaben bleiben stehen", count($kept) === 2 && $kept[0]['field'] === (string)$title && $kept[0]['rule'] === (string)$ruleA, $kept);
    tCheck("Regeln, $name: Meldung", $response['code'] === 200 && substr_count($response['html'], '<li><svg') >= 1 && str_contains($response['html'], 'class="page-error"') && $all() === $before, $brief($response));
}
$failed = fn(array $response) => $response['code'] === 200 && $shows($response, 'wegen eines technischen Fehlers nicht gespeichert');
$fail('Regeln', 'INSERT', 'content_container_rules', fn() => $link($request, $lines), $failed, 'NEW.`order` = 2');

$response = $link($emil, $lines);
tCheck('Regeln: gespeichert', $ends($response, 'rules/?container=1') && $assigned() === [['1', 'active', $title, $ruleA, 'always', 'always'], ['2', 'inactive', $text, $ruleB, 'api', 'hidden'], ['3', 'active', $title, $ruleB, 'backend', 'visible']], $assigned());
$ids = $pdo->query('SELECT `id` FROM `cube_content_container_rules` WHERE `containerId` = 1 ORDER BY `id`')->fetchAll(PDO::FETCH_COLUMN);
$fail('Regeln ändern', 'UPDATE', 'content_container_rules', fn() => $link($request, array_reverse($lines)), $failed, 'NEW.`order` = 3');
$fail('Regeln entfernen', 'DELETE', 'content_container_rules', fn() => $link($request, [$lines['ghi']]), $failed);
$link($request, [$lines['ghi'], $lines['abc']]);
tCheck('Regeln: eine weniger, andere Reihenfolge', $assigned() === [['1', 'active', $title, $ruleB, 'backend', 'visible'], ['2', 'active', $title, $ruleA, 'always', 'always']], $assigned());
tCheck('Regeln: vorhandene Zeilen werden weiterverwendet', $pdo->query('SELECT `id` FROM `cube_content_container_rules` WHERE `containerId` = 1 ORDER BY `id`')->fetchAll(PDO::FETCH_COLUMN) === array_slice($ids, 0, 2));

// Zugewiesene Regel ist inzwischen gelöscht: Sie bleibt wählbar
$pdo->exec("UPDATE `cube_rule` SET `deleted` = 1 WHERE `id` = $ruleB");
tCheck('Regeln: zugewiesene Regel im Papierkorb bleibt', $ends($link($request, [$lines['ghi'], $lines['abc']]), 'rules/?container=1') && count($assigned()) === 2);
$pdo->exec("UPDATE `cube_rule` SET `deleted` = NULL WHERE `id` = $ruleB");

$many = array_map(fn($i) => $line($i % 2 ? $title : $text, $ruleA), range(1, 12));
$link($request, $many);
tCheck('Regeln: zwölf Zeilen', array_column($assigned(), 2) === array_map('intval', array_column($many, 'field')) && array_column($assigned(), 0) === array_map('strval', range(1, 12)), $assigned());
$post = $form($request('rules/?action=edit&container=1')['html'], 'submitForm');
$shown = array_map('intval', array_column($post['rules'], 'field'));
tCheck('Regeln: auch ab zehn Zeilen in der richtigen Reihenfolge', $shown === array_map('intval', array_column($many, 'field')), $shown);
$link($request, array_slice($many, 0, 5));
tCheck('Regeln: von zwölf auf fünf', count($assigned()) === 5, $assigned());
$link($request, []);
tCheck('Regeln: alle entfernt, andere Container unberührt', !$assigned() && $exists('content_container_rules', $untouched));

/* 4. Thumbnails neu erzeugen */

$upload = $add(1, 'upload', 'datei');
$thumbnail = $add(1, 'thumbnail', 'klein', ['targetField' => $upload, 'width' => 20, 'height' => 10, 'mode' => 'crop', 'filetype' => 'png', 'quality' => 80, 'keepRatio' => 1, 'upscale' => 1, 'background' => '#FFFFFF']);
$image = imagecreatetruecolor(60, 40);
@mkdir("{$site}media/$clientId", 0777, true);
$posts = [];
for( $i = 1; $i <= 12; $i++ ) {
    imagepng($image, "{$site}media/$clientId/quelle$i.png");
    $posts[$i] = $create(1, "Bild $i");
    $content(1, $posts[$i], $upload, 'upload', "$clientId/quelle$i.png");
}
$existing = $content(1, $posts[2], $thumbnail, 'thumbnail', $file("$clientId/alt/alt.png"));
$empty = $content(1, $posts[3], $thumbnail, 'thumbnail', null);
$run = fn(callable $as, string $extra = '') => $as("rebuild/?id=$thumbnail$extra");
$job = fn() => $pdo->query("SELECT `lastId` FROM `cube_job` WHERE `fieldId` = $thumbnail")->fetchAll(PDO::FETCH_COLUMN);
$made = fn(int $postId) => $pdo->query("SELECT `id`, `content`, `width`, `height`, `filesize`, `fieldname`, `containerId` FROM `cube_content` WHERE `postId` = $postId AND `fieldId` = $thumbnail")->fetchAll();

tCheck('Thumbnails: ohne Auftrag geschieht nichts', $shows($run($request), 'Job finished or no such job') && !$made($posts[1]));
tInsert($pdo, 'job', ['clientId' => $clientId, 'containerId' => 1, 'fieldId' => $thumbnail]);
$before = $all();
foreach( $strangers as $name => $as ) {
    tCheck("Thumbnails: $name darf es nicht", $ends($run($as), 'dashboard/') && $all() === $before);
}
$fail('Thumbnails', 'INSERT', 'content', fn() => $run($request), fn(array $response) => $shows($response, 'An error occurred'));
$fail('Thumbnails', 'UPDATE', 'job', fn() => $run($request), fn(array $response) => $shows($response, 'An error occurred'));

$response = $run($emil);
tCheck('Thumbnails: erster Aufruf erzeugt zehn', $job() === [$posts[10]] && count($made($posts[10])) === 1 && !$made($posts[11]) && str_contains($response['html'], "rebuild/?id=$thumbnail"), $job());
$new = $made($posts[1])[0];
tCheck('Thumbnails: neuer Eintrag mit Maßen', $new['width'] === 20 && $new['height'] === 10 && $new['fieldname'] === 'klein' && $new['containerId'] === 1 && $hasFile($new['content']) && $new['filesize'] === filesize("{$site}media/{$new['content']}"), $new);
tCheck('Thumbnails: vorhandener Eintrag wird aktualisiert', count($made($posts[2])) === 1 && $made($posts[2])[0]['id'] === $existing && $made($posts[2])[0]['width'] === 20 && $made($posts[3])[0]['id'] === $empty && $hasFile($made($posts[3])[0]['content']), $made($posts[2]));
$run($request);
tCheck('Thumbnails: zweiter Aufruf erzeugt den Rest', $job() === [$posts[12]] && count($made($posts[12])) === 1);
$response = $run($request);
tCheck('Thumbnails: fertig', !$job() && $shows($response, 'Thumbnails wurden neu generiert') && !str_contains($response['html'], 'http-equiv="refresh"'));

// Fehlt die Datei oder ist sie kein Bild, bleibt das bisherige Thumbnail und die übrigen Beiträge folgen. Kleine Bilder werden nicht vergrößert.
$old = [$made($posts[4]), $made($posts[5])];
unlink("{$site}media/$clientId/quelle4.png");
file_put_contents("{$site}media/$clientId/quelle5.png", 'kein Bild');
$pdo->exec("UPDATE `cube_fields` SET `width` = 120, `height` = 80, `mode` = 'scale', `upscale` = NULL WHERE `id` = $thumbnail");
tInsert($pdo, 'job', ['clientId' => $clientId, 'containerId' => 1, 'fieldId' => $thumbnail]);
$run($request);
$run($request);
tCheck('Thumbnails: fehlende Datei hält die übrigen nicht auf', $job() === [$posts[12]] && [$made($posts[4]), $made($posts[5])] === $old && $made($posts[12])[0]['width'] === 60, [$job(), $made($posts[12])]);
tCheck('Thumbnails: kleine Bilder werden nur auf Wunsch vergrößert', $made($posts[1])[0]['width'] === 60, $made($posts[1]));

// Abbrechen: nur mit gültigem Formular und nur, wer das Feld verwalten darf
$cancel = fn(callable $as, array $post = []) => $as("rebuild/?action=cancel&id=$thumbnail", $post ?: null);
$token = function() use ( $request, $thumbnail ): array {
    preg_match('~id="formRebuildCancel".*?name="hash" value="([^"]+)"~s', $request("fields/?id=$thumbnail")['html'], $m);
    return ['id' => $thumbnail, 'hash' => $m[1] ?? '', 'submitForm' => 1];
};
$post = $token();
tCheck('Thumbnails abbrechen: Formular vorhanden', $post['hash'] !== '');
foreach( ['nur aufgerufen' => [], 'falscher Hash' => ['hash' => 'x'] + $post, 'andere ID' => ['id' => $upload] + $post] as $name => $wrong ) {
    $cancel($request, $wrong);
    tCheck("Thumbnails abbrechen: $name ändert nichts", $job() === [$posts[12]], $job());
}
foreach( $strangers as $name => $as ) {
    tCheck("Thumbnails abbrechen: $name darf es nicht", $ends($cancel($as, $post), 'dashboard/') && $job() === [$posts[12]]);
}
$fail('Thumbnails abbrechen', 'DELETE', 'job', fn() => $cancel($request, $post), fn(array $response) => $ends($response, "fields/?id=$thumbnail"));
$response = $cancel($request, $post);
tCheck('Thumbnails abbrechen: Auftrag ist weg, Hinweis auch', $ends($response, "fields/?id=$thumbnail") && !$job() && !str_contains($request("fields/?id=$thumbnail")['html'], 'rebuildThumbnail'));

/* 5. Abschluss */

$log = tLog('/TESTFEHLER/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
