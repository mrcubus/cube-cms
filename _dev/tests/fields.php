<?php

/* Feldtypen speichern: Checkbox, Kommazahl, Passwort, Auswahl mit mehreren Werten, Datum */

// Über das echte Formular (prüfen und speichern), jeweils als neuer Beitrag und beim Bearbeiten

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';

$pdo->exec('UPDATE `cube_content_container` SET `checkout` = NULL');
$items = "rot=Rot\ngruen=Grün\nblau=Blau & Weiß";
// Passwort-Felder in eigenen Containern: „pin“ hat eine Mindestlänge, darf also nie leer sein. Container 2 enthält die Absätze
$home = ['geheim' => 1, 'pin' => 2];
$list = [
    'haken'       => ['checkbox', []],
    'zahl'        => ['float', []],
    'preis'       => ['float', ['valueMin' => -5, 'valueMax' => 100]],
    'geheim'      => ['password', []],
    'pin'         => ['password', ['lengthMin' => 4, 'lengthMax' => 8]],
    'farben'      => ['select', ['mode' => 'checkbox', 'selectItems' => $items]],
    'zwei'        => ['select', ['mode' => 'checkbox', 'selectItems' => $items, 'itemsMax' => 2]],
    'tag'         => ['date', []],
    'termin'      => ['date', ['time' => 1]],
    'offlinedate' => ['date', ['time' => 1]],
];
$f = [];
foreach( $list as $fieldname => [$type, $settings] ) {
    $f[$fieldname] = tInsert($pdo, 'fields', $settings + ['clientId' => $clientId, 'containerId' => $home[$fieldname] ?? 3, 'type' => $type, 'fieldname' => $fieldname, 'label' => 'Feld '. ucfirst($fieldname), 'view' => 1, 'edit' => 1]);
}
foreach( [1, 2, 3] as $containerId ) {
    $structure = json_decode($one("SELECT `structure` FROM `cube_content_container` WHERE `id` = $containerId"), true);
    array_push($structure['fieldsets']['a']['rows'][0]['blocks'][0], ...array_values(array_filter($f, fn($name) => ( $home[$name] ?? 3 ) === $containerId, ARRAY_FILTER_USE_KEY)));
    $pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = ?')->execute([json_encode($structure), $containerId]);
}

// Formular öffnen, Werte setzen (null = nicht mitgeschickt, wie ein leeres Häkchen) und abschicken
$submit = function(?int $id, array $values, int $containerId = 3) use ( $request, $form, $f, $field, $home ): array {
    $path = $id ? "content/?action=edit&id=$id" : "content/?action=new&container=$containerId";
    $post = $form($request($path)['html'], 'submitForm') ?? [];
    $key = key($post['content']);
    foreach( $values as $fieldname => $value ) {
        $fieldId = $f[$fieldname] ?? $field[$containerId][$fieldname];
        // Passwort: Text = Eingabe im Feld, das Häkchen zum Löschen nur, wenn es das Formular anbietet
        if( isset($home[$fieldname]) && !is_array($value) ) {
            $value = ['new' => $value];
        }
        if( is_null($value) ) {
            unset($post['content'][$key][$fieldId]);
        } else {
            $post['content'][$key][$fieldId] = $value;
        }
    }
    return $request($path, $post);
};
// Gespeicherter Wert. Fehlt die Zeile oder gibt es mehrere, steht das im Ergebnis
$stored = function(int $id, string $fieldname) use ( $pdo, $f ): ?string {
    $rows = $pdo->query("SELECT `content`, `type`, `fieldname`, `clientId`, `containerId` FROM `cube_content` WHERE `postId` = $id AND `fieldId` = {$f[$fieldname]}")->fetchAll();
    return count($rows) === 1 ? $rows[0]['content'] : count($rows) .' Zeilen';
};
// Alle übrigen Werte des Beitrags: dürfen sich beim Ändern eines Feldes nicht mitändern (ohne die leere Zeile für Absätze)
$others = fn(int $id, string $fieldname) => $pdo->query("SELECT * FROM `cube_content` WHERE `postId` = $id AND `fieldId` <> {$f[$fieldname]} AND `type` <> 'relation' ORDER BY `id`")->fetchAll();
// Speichern und prüfen: gespeicherter Wert, die übrigen Felder bleiben
$saves = function(string $label, int $id, string $fieldname, mixed $value, ?string $expected) use ( $submit, $stored, $others, $brief ): void {
    $before = $others($id, $fieldname);
    $response = $submit($id, [$fieldname => $value]);
    $actual = $stored($id, $fieldname);
    tCheck($label, $response['code'] === 302 && $actual === $expected && $others($id, $fieldname) === $before, ['ist' => $actual, 'soll' => $expected, 'Antwort' => $brief($response)]);
};
// Ungültige Eingabe: Das Formular meldet den Fehler, gespeichert wird nichts
$refuses = function(string $label, int $id, string $fieldname, mixed $value) use ( $submit, $snapshot, $shows, $brief ): void {
    $before = $snapshot();
    $response = $submit($id, [$fieldname => $value]);
    tCheck($label, $response['code'] === 200 && $shows($response, 'Feld '. ucfirst($fieldname)) && $shows($response, 'name="submitForm"') && $snapshot() === $before, $brief($response));
};
$newId = fn(array $response) => preg_match('/[?&]id=(\d+)$/', $response['location'], $m) ? (int)$m[1] : 0;

/* 1. Neuer Beitrag */

$response = $submit(null, [
    'title' => 'Voll', 'url' => 'voll', 'workflow' => 'draft', 'haken' => '1', 'zahl' => '3,75', 'preis' => '-0,5',
    'farben' => ['rot', 'blau'], 'zwei' => ['gruen'], 'tag' => ['date' => '2028-02-29'], 'termin' => ['date' => '2026-12-31', 'time' => '23:59'], 'offlinedate' => ['date' => '2030-01-01', 'time' => '00:00'],
]);
$full = $newId($response);
tCheck('Neu: gespeichert', $full > 0, $brief($response));
foreach( ['haken' => '1', 'zahl' => '3.75', 'preis' => '-0.5', 'farben' => '["rot","blau"]', 'zwei' => '["gruen"]', 'tag' => '2028-02-29', 'termin' => '2026-12-31 23:59', 'offlinedate' => '2030-01-01 00:00'] as $fieldname => $expected ) {
    tCheck("Neu: $fieldname", $stored($full, $fieldname) === $expected, ['ist' => $stored($full, $fieldname), 'soll' => $expected]);
}
$response = $submit(null, ['title' => 'Leer', 'url' => 'leer', 'workflow' => 'draft', 'preis' => '1', 'zwei' => ['rot']]);
$empty = $newId($response);
$values = array_map(fn($fieldname) => $stored($empty, $fieldname), array_combine($keys = array_values(array_diff(array_keys($f), ['preis', 'zwei', ...array_keys($home)])), $keys));
tCheck('Neu: leere Felder haben genau eine leere Zeile', $empty > 0 && array_filter($values, fn($value) => !is_null($value)) === [], $values);

// Unverändert speichern: Das Formular zeigt alle Werte so an, dass beim Speichern dasselbe herauskommt
$before = $pdo->query("SELECT * FROM `cube_content` WHERE `postId` = $full ORDER BY `id`")->fetchAll();
$response = $submit($full, []);
$after = $pdo->query("SELECT * FROM `cube_content` WHERE `postId` = $full ORDER BY `id`")->fetchAll();
tCheck('Öffnen und unverändert speichern ändert nichts', $response['code'] === 302 && $after === $before, array_values(array_filter(array_map(fn($a, $b) => $a === $b ? null : [$a['fieldname'], $b['content'], $a['content']], $after, $before))));

/* 2. Checkbox */

$saves('Checkbox: abwählen', $full, 'haken', null, null);
$saves('Checkbox: wieder anwählen', $full, 'haken', '1', '1');
$saves('Checkbox: nur 1 zählt als gesetzt', $full, 'haken', '2', null);
$saves('Checkbox: in leerem Beitrag setzen', $empty, 'haken', '1', '1');

/* 3. Kommazahl */

$saves('Kommazahl: Punkt', $full, 'zahl', '2.5', '2.5');
$saves('Kommazahl: ohne Nachkommastellen', $full, 'zahl', '7', '7');
$saves('Kommazahl: negativ', $full, 'zahl', '-12,25', '-12.25');
$saves('Kommazahl: ohne führende Null', $full, 'zahl', '-,5', '-0.5');
$saves('Kommazahl: viele Stellen', $full, 'zahl', '123456,789', '123456.789');
$saves('Kommazahl: auf 0 ändern', $full, 'zahl', '0', '0');
$saves('Kommazahl: 0 leeren', $full, 'zahl', '', null);
$saves('Kommazahl: 0 in leeres Feld', $full, 'zahl', '0', '0');
$saves('Kommazahl: 0 erneut leeren', $full, 'zahl', '', null);
$saves('Kommazahl: in leeres Feld', $full, 'zahl', '0,01', '0.01');
$refuses('Kommazahl: Text', $full, 'zahl', 'abc');
$refuses('Kommazahl: zwei Kommas', $full, 'zahl', '1,2,3');
$saves('Kommazahl: genau der Mindestwert', $full, 'preis', '-5', '-5');
$refuses('Kommazahl: unter dem Mindestwert', $full, 'preis', '-5,01');
$saves('Kommazahl: genau der Höchstwert', $full, 'preis', '100', '100');
$refuses('Kommazahl: über dem Höchstwert', $full, 'preis', '100,01');

// Texte aus Ziffern sind keine Zahlen
foreach( ['text' => ['01234', '1234', '1234.0'], 'title' => ['007', '7', '07']] as $fieldname => $texts ) {
    foreach( $texts as $text ) {
        $submit($full, [$fieldname => $text]);
        $actual = $one("SELECT `content` FROM `cube_content` WHERE `postId` = $full AND `fieldId` = {$field[3][$fieldname]}");
        tCheck("Text aus Ziffern: $fieldname $text", $actual === $text && ( $fieldname !== 'title' || $one("SELECT `title` FROM `cube_posts` WHERE `id` = $full") === $text ), $actual);
    }
}

/* 4. Passwort */

$secret = $newId($submit(null, ['title' => 'Geheim', 'url' => 'geheim', 'workflow' => 'draft', 'geheim' => ' Pa"ss<wört>&1 '], 1));
$pin = $newId($submit(null, ['title' => 'Pin', 'url' => 'pin', 'workflow' => 'draft', 'pin' => '0012'], 2));
tCheck('Passwort: neuer Beitrag, Zeichen unverändert', $secret && $pin && $stored($secret, 'geheim') === ' Pa"ss<wört>&1 ' && $stored($pin, 'pin') === '0012', [$stored($secret, 'geheim'), $stored($pin, 'pin')]);
tCheck('Passwort: steht weder im Formular noch in der Ansicht', !$shows($request("content/?action=edit&id=$secret"), 'Pa"ss') && !$shows($request("content/?id=$secret"), 'Pa"ss') && $shows($request("content/?id=$secret"), '**********'));

$saves('Passwort: ändern', $secret, 'geheim', 'neu', 'neu');
$saves('Passwort: Groß- und Kleinschreibung', $secret, 'geheim', 'NEU', 'NEU');
$saves('Passwort: nur Ziffern', $secret, 'geheim', '1000', '1000');
$saves('Passwort: führende Null', $pin, 'pin', '09876', '09876');
$saves('Passwort: 0', $secret, 'geheim', '0', '0');
$saves('Passwort: andere Schreibweise derselben Zahl', $secret, 'geheim', '1000', '1000');
$saves('Passwort: 1000 auf 1e3', $secret, 'geheim', '1e3', '1e3');
$saves('Passwort: 09876 auf 9876', $pin, 'pin', '9876', '9876');
$saves('Passwort: ohne Eingabe bleibt es', $secret, 'geheim', '', '1e3');
$submit($secret, ['title' => 'Nur der Titel'], 1);
tCheck('Passwort: bleibt, wenn nur der Titel geändert wird', $stored($secret, 'geheim') === '1e3', $stored($secret, 'geheim'));

// Löschen nur mit dem Häkchen, und nur wo das Feld leer sein darf
$deleteBox = fn(int $id, string $fieldname) => $shows($request("content/?action=edit&id=$id"), $f[$fieldname] .'][delete]"');
tCheck('Passwort: Häkchen zum Löschen', $deleteBox($secret, 'geheim') && !$deleteBox($pin, 'pin'));
$saves('Passwort: löschen', $secret, 'geheim', ['new' => '', 'delete' => '1'], null);
tCheck('Passwort: ohne Passwort kein Häkchen', !$deleteBox($secret, 'geheim'));
$saves('Passwort: wieder setzen', $secret, 'geheim', 'wieder', 'wieder');
$refuses('Passwort: löschen trotz Mindestlänge', $pin, 'pin', ['new' => '', 'delete' => '1']);

// Pflichtfeld
$pdo->exec("UPDATE `cube_fields` SET `notEmpty` = 1 WHERE `id` = {$f['geheim']}");
$saves('Pflichtfeld: ohne Eingabe bleibt das Passwort', $secret, 'geheim', '', 'wieder');
$refuses('Pflichtfeld: löschen geht nicht', $secret, 'geheim', ['new' => '', 'delete' => '1']);
$response = $submit(null, ['title' => 'Ohne', 'url' => 'ohne', 'workflow' => 'draft', 'geheim' => ''], 1);
tCheck('Pflichtfeld: neuer Beitrag ohne Passwort wird abgelehnt', $response['code'] === 200 && $shows($response, 'Feld Geheim') && !$one("SELECT COUNT(*) FROM `cube_posts` WHERE `title` = 'Ohne'"), $brief($response));
$pdo->exec("UPDATE `cube_fields` SET `notEmpty` = NULL WHERE `id` = {$f['geheim']}");

// Nach einem Eingabefehler ist die Eingabe noch da, sonst bliebe beim nächsten Speichern unbemerkt das alte Passwort
$notEmpty = fn(string $sql) => $pdo->exec("UPDATE `cube_fields` SET `notEmpty` = $sql WHERE `id` = {$field[1]['title']}");
$notEmpty('1');
$response = $submit($secret, ['title' => '', 'geheim' => 'getippt'], 1);
$notEmpty('NULL');
$values = $form($response['html'], 'submitForm') ?? [];
tCheck('Passwort: Eingabe bleibt nach einem Fehler im Formular', $response['code'] === 200 && ( $values['content'][$secret][$f['geheim']]['new'] ?? null ) === 'getippt' && !$shows($response, 'wieder"'), $brief($response));
$refuses('Passwort: zu kurz', $pin, 'pin', '123');
$refuses('Passwort: zu lang', $pin, 'pin', '123456789');

/* 5. Auswahl mit mehreren Werten */

$saves('Mehrfachauswahl: Wert dazu', $full, 'farben', ['rot', 'gruen', 'blau'], '["rot","gruen","blau"]');
$saves('Mehrfachauswahl: Wert weg', $full, 'farben', ['gruen'], '["gruen"]');
$saves('Mehrfachauswahl: alles abwählen', $full, 'farben', null, null);
$saves('Mehrfachauswahl: wieder auswählen', $full, 'farben', ['blau'], '["blau"]');
$refuses('Mehrfachauswahl: Wert, den es nicht gibt', $full, 'farben', ['rot', 'lila']);
$saves('Mehrfachauswahl: genau die Höchstzahl', $full, 'zwei', ['rot', 'blau'], '["rot","blau"]');
$saves('Mehrfachauswahl: mit Höchstzahl leer lassen', $full, 'zwei', null, null);
$refuses('Mehrfachauswahl: zu viele', $full, 'zwei', ['rot', 'gruen', 'blau']);

/* 6. Datum */

$saves('Datum: ändern', $full, 'tag', ['date' => '2026-01-01'], '2026-01-01');
$saves('Datum: letzter Tag des Jahres', $full, 'tag', ['date' => '1999-12-31'], '1999-12-31');
$saves('Datum: leeren', $full, 'tag', ['date' => ''], null);
$saves('Datum: wieder setzen', $full, 'tag', ['date' => '2024-02-29'], '2024-02-29');
$refuses('Datum: 29. Februar ohne Schaltjahr', $full, 'tag', ['date' => '2026-02-29']);
$refuses('Datum: 31. April', $full, 'tag', ['date' => '2026-04-31']);
$refuses('Datum: Text', $full, 'tag', ['date' => 'morgen']);
$saves('Datum mit Uhrzeit: Mitternacht', $full, 'termin', ['date' => '2026-03-01', 'time' => '00:00'], '2026-03-01 00:00');
$saves('Datum mit Uhrzeit: nur die Uhrzeit ändern', $full, 'termin', ['date' => '2026-03-01', 'time' => '00:01'], '2026-03-01 00:01');
$refuses('Datum mit Uhrzeit: 24:00', $full, 'termin', ['date' => '2026-03-01', 'time' => '24:00']);
$refuses('Datum mit Uhrzeit: Datum fehlt', $full, 'termin', ['date' => '', 'time' => '10:00']);
$saves('Datum mit Uhrzeit: ohne Uhrzeit erlaubt (gilt als 0 Uhr)', $full, 'termin', ['date' => '2026-03-02', 'time' => ''], '2026-03-02');
$saves('Datum mit Uhrzeit: leeren', $full, 'termin', ['date' => '', 'time' => ''], null);

// Online- und Offlinedatum stehen zusätzlich im Beitrag selbst
$dates = fn(int $id) => $pdo->query("SELECT `online`, `offline` FROM `cube_posts` WHERE `id` = $id")->fetch();
tCheck('Offlinedatum steht auch im Beitrag', $dates($full)['offline'] === '2030-01-01 00:00:00', $dates($full));
$saves('Offlinedatum ändern', $full, 'offlinedate', ['date' => '2031-06-15', 'time' => '08:30'], '2031-06-15 08:30');
tCheck('Offlinedatum ändern: auch im Beitrag', $dates($full)['offline'] === '2031-06-15 08:30:00', $dates($full));
$online = $dates($full)['online'];
$saves('Offlinedatum leeren', $full, 'offlinedate', ['date' => '', 'time' => ''], null);
tCheck('Offlinedatum leeren: auch im Beitrag, Onlinedatum bleibt', $dates($full) === ['online' => $online, 'offline' => null], $dates($full));

/* 7. Passwort in Absätzen, Arbeitskopien, Versionen und über die API */

$set7 = fn(int $id, ?string $value) => $pdo->prepare("UPDATE `cube_content` SET `content` = ? WHERE `postId` = $id AND `fieldId` = {$f['geheim']}")->execute([$value]);
$secretOf = fn(array $response) => ($form($response['html'], 'submitForm') ?? [])['content'][$secret][$f['geheim']] ?? null;

// Eine Regel (z. B. zum Verschlüsseln) läuft nur bei einem neuen Passwort, nicht noch einmal über das gespeicherte
mkdir($site ."rules/$clientId");
file_put_contents($site ."rules/$clientId/testRegel.cube", '<?php function testRegel($pdo, $value, $container, $post) { return is_null($value) ? null : "[$value]"; }');
$rule = tInsert($pdo, 'rule', ['clientId' => $clientId, 'name' => 'Test', 'function' => 'testRegel', 'status' => 'active']);
tInsert($pdo, 'content_container_rules', ['clientId' => $clientId, 'containerId' => 1, 'fieldId' => $f['geheim'], 'ruleId' => $rule, 'status' => 'active', 'mode' => 'always', 'apply' => 'always', 'order' => 1]);
$submit($secret, ['geheim' => 'regel'], 1);
$first = $stored($secret, 'geheim');
$submit($secret, ['title' => 'Nur der Titel, mit Regel'], 1);
tCheck('Regel: nur bei neuem Passwort', $first === '[regel]' && $stored($secret, 'geheim') === '[regel]', [$first, $stored($secret, 'geheim')]);
$pdo->exec('DELETE FROM `cube_content_container_rules`');

// Absätze: Das Formular des Artikels enthält auch deren Felder
foreach( $pdo->query('SELECT `id` FROM `cube_posts` WHERE `containerId` = 2')->fetchAll(PDO::FETCH_COLUMN) as $id ) {
    $submit($id, ['pin' => 'absatz1'], 2);
}
$response = $submit($article, ['title' => 'Artikel mit Absatz'], 1);
tCheck('Passwort im Absatz bleibt beim Speichern des Artikels', $response['code'] === 302 && $stored($paragraph, 'pin') === 'absatz1', [$brief($response), $stored($paragraph, 'pin')]);
$edit = $form($request("content/?action=edit&id=$article")['html'], 'submitForm');
$edit['content'][$article][$field[1]['absatz']][$paragraph][$f['pin']]['new'] = 'absatz2';
$response = $request("content/?action=edit&id=$article", $edit);
tCheck('Passwort im Absatz ändern', $response['code'] === 302 && $stored($paragraph, 'pin') === 'absatz2', [$brief($response), $stored($paragraph, 'pin')]);

// API: schickt den Wert selbst, nicht geschickte Felder bleiben
$set7($secret, 'api1');
$put = fn(array $data) => $api('PUT', "?id=$secret", ['data' => $data]);
$response = $put([$field[1]['title'] => 'Über die API']);
tCheck('API: nicht geschicktes Passwort bleibt', $response['code'] === 200 && $stored($secret, 'geheim') === 'api1', $brief($response));
$response = $put([$f['geheim'] => 'api2']);
tCheck('API: Passwort ändern', $response['code'] === 200 && $stored($secret, 'geheim') === 'api2', $brief($response));
$response = $put([$f['geheim'] => '']);
tCheck('API: leerer Text entfernt das Passwort', $response['code'] === 200 && is_null($stored($secret, 'geheim')), $brief($response));

// Version wiederherstellen: Das Passwort der Version ist vorbelegt
$pdo->exec("UPDATE `cube_content_container` SET `versionControl` = 'forced' WHERE `id` = 1");
$set7($secret, 'alt');
$submit($secret, ['geheim' => 'neu'], 1);
$version = (int)$one("SELECT MAX(`version`) FROM `cube_post_version` WHERE `postId` = $secret");
$response = $request("content/?action=edit&id=$secret&version=$version");
tCheck('Version: ihr Passwort ist vorbelegt', $version && ( $secretOf($response)['new'] ?? null ) === 'alt', [$version, $secretOf($response)]);
$response = $request("content/?action=edit&id=$secret", $form($response['html'], 'submitForm') ?? []);
tCheck('Version: Passwort wiederhergestellt', $response['code'] === 302 && $stored($secret, 'geheim') === 'alt', $brief($response));

// Arbeitskopie: Änderungen am Passwort überstehen weiteres Bearbeiten und werden erst beim Einchecken übernommen
$pdo->exec('UPDATE `cube_content_container` SET `checkout` = 1 WHERE `id` = 1');
$pdo->exec('UPDATE `cube_workflow` SET `checkin` = 1');
foreach( ['unverändert' => ['', 'alt'], 'neu' => ['kopie', 'kopie'], 'gelöscht' => [['new' => '', 'delete' => '1'], null]] as $label => [$value, $expected] ) {
    $before = $stored($secret, 'geheim');
    $action($secret, 'checkout');
    $codes = [$submit($secret, ['geheim' => $value], 1)['code'], $submit($secret, ['title' => "Kopie $label"], 1)['code']];
    $same = $stored($secret, 'geheim') === $before;
    preg_match_all('/name="changeShown\[\]"[^>]*value="(\d+)"/', $request("content/?id=$secret")['html'], $m);
    $response = $action($secret, 'checkin', ['changeShown' => $m[1], 'changeTake' => $m[1]]);
    tCheck("Arbeitskopie: Passwort $label", $codes === [302, 302] && $same && $response['code'] === 302 && $stored($secret, 'geheim') === $expected && in_array($f['geheim'], $m[1]) === ( $before !== $expected ), [$codes, $same, $brief($response), $stored($secret, 'geheim'), $m[1]]);
}

/* 8. Absätze, von denen das Formular keinen Wert schickt, bleiben beim Speichern des Artikels erhalten */

$pdo->exec('UPDATE `cube_content_container` SET `checkout` = NULL, `versionControl` = NULL WHERE `id` = 1');
$structure = $one('SELECT `structure` FROM `cube_content_container` WHERE `id` = 2');
$text = $field[2]['text'];
$embeds = fn() => $pdo->query("SELECT r.`targetId` FROM `cube_relation` r JOIN `cube_posts` p ON p.`id` = r.`targetId` AND p.`deleted` IS NULL WHERE r.`postId` = $article AND r.`fieldId` = {$field[1]['absatz']} ORDER BY r.`order`")->fetchAll(PDO::FETCH_COLUMN);
$before = $embeds();
$settings = $pdo->query('SELECT `id`, `type`, `edit`, `readonly` FROM `cube_fields` WHERE `containerId` = 2')->fetchAll();
$restore = $pdo->prepare('UPDATE `cube_fields` SET `type` = ?, `edit` = ?, `readonly` = ? WHERE `id` = ?');

foreach( [
    'nur lesbare Felder'         => ['UPDATE `cube_fields` SET `readonly` = 1 WHERE `containerId` = 2'],
    'nur abgewählte Checkbox'    => ["UPDATE `cube_fields` SET `edit` = NULL WHERE `containerId` = 2 AND `id` <> $text", "UPDATE `cube_fields` SET `type` = 'checkbox' WHERE `id` = $text"],
    'keine bearbeitbaren Felder' => ['UPDATE `cube_fields` SET `edit` = NULL WHERE `containerId` = 2'],
    'keine Struktur'             => ['UPDATE `cube_content_container` SET `structure` = NULL WHERE `id` = 2'],
] as $label => $statements )
{
    array_map($pdo->exec(...), $statements);
    $codes = array_map(fn($path) => $request($path)['code'], ["content/?id=$article", "ajax/ajax.php?action=addRelation&container=2&path=|{$field[1]['absatz']}"]);
    $values = $form($request("content/?action=edit&id=$article")['html'], 'submitForm') ?? [];
    $response = $request("content/?action=edit&id=$article", $values);
    tCheck("Absätze behalten: $label", count($before) > 1 && $codes === [200, 200] && $response['code'] === 302 && $embeds() === $before, [$codes, $brief($response), $before, $embeds()]);

    foreach( $settings as $row ) {
        $restore->execute([$row['type'], $row['edit'], $row['readonly'], $row['id']]);
    }
    $pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = 2')->execute([$structure]);
}

// Aus dem Formular entfernt heißt weiterhin gelöscht
$values = $form($request("content/?action=edit&id=$article")['html'], 'submitForm');
unset($values['content'][$article][$field[1]['absatz']][$before[0]]);
$response = $request("content/?action=edit&id=$article", $values);
tCheck('Entfernter Absatz wird gelöscht', $response['code'] === 302 && $embeds() === array_slice($before, 1), [$brief($response), $before, $embeds()]);

/* 9. Auswahlliste: Beitrag, dessen übergeordneter Beitrag nicht in der Liste steht */

$orphan = $create(3, 'Verwaister Beitrag');
$pdo->exec("UPDATE `cube_posts` SET `parentId` = $article WHERE `id` = $orphan");
$pdo->exec("UPDATE `cube_fields` SET `mode` = 'checkbox' WHERE `id` = {$field[1]['verweis']}");
foreach( ['Bearbeiten' => "content/?action=edit&id=$article", 'Lesen' => "content/?id=$article"] as $label => $path ) {
    $response = $request($path);
    tCheck("Verwaister Beitrag in der Auswahlliste: $label", $response['code'] === 200 && $shows($response, 'Verwaister Beitrag') && !preg_match('/form-check-label">\s*(<a [^>]*>)?\s*<\//', $response['html']), $brief($response));
}

/* 10. Nebenwirkungen */

tCheck('Der andere Beitrag ist unberührt', $stored($empty, 'haken') === '1' && $stored($empty, 'preis') === '1' && is_null($stored($empty, 'farben')));
$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
