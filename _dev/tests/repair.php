<?php

/* Verknüpfungen ohne doppelte Zeilen speichern, Altdaten mit den Migrationen 014 und 015 reparieren */

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';

$double = fn(string $table, string $columns) => (int)$one("SELECT COUNT(*) FROM (SELECT 1 FROM `cube_$table` GROUP BY $columns HAVING COUNT(*) > 1) AS x");
$doubles = fn() => [$double('relation', '`fieldId`, `postId`, `targetId`'), $double('content', '`postId`, `fieldId`')];
$rows = fn(int $fieldId, int $postId) => array_map('intval', $pdo->query("SELECT `targetId` FROM `cube_relation` WHERE `fieldId` = $fieldId AND `postId` = $postId ORDER BY `order`, `id`")->fetchAll(PDO::FETCH_COLUMN));
$addField = function(int $containerId, string $fieldname, string $type, array $settings = []) use ( $pdo, $clientId, &$field ): int
{
    $field[$containerId][$fieldname] = $id = tInsert($pdo, 'fields', $settings + ['clientId' => $clientId, 'containerId' => $containerId, 'type' => $type, 'fieldname' => $fieldname, 'label' => ucfirst($fieldname), 'view' => 1, 'edit' => 1]);
    $structure = json_decode($pdo->query("SELECT `structure` FROM `cube_content_container` WHERE `id` = $containerId")->fetchColumn(), true);
    $structure['fieldsets']['a']['rows'][0]['blocks'][0][] = $id;
    $pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = ?')->execute([json_encode($structure), $containerId]);
    return $id;
};
$put = fn(int $id, array $data) => $api('PUT', "?id=$id", ['data' => $data]);

/* 1. Speichern */

$pdo->exec('UPDATE `cube_content_container` SET `checkout` = NULL');
$self = $addField(1, 'aehnlich', 'relation', ['mode' => 'lookup', 'containers' => '["1"]']);
$pdo->exec("UPDATE `cube_fields` SET `targetField` = $self WHERE `id` = $self");
$to = $addField(1, 'seiten', 'relation', ['mode' => 'lookup', 'containers' => '["3"]']);
$back = $addField(3, 'artikel', 'relation', ['mode' => 'lookup', 'containers' => '["1"]', 'targetField' => $to]);
$pdo->exec("UPDATE `cube_fields` SET `targetField` = $back WHERE `id` = $to");
$other = $create(1, 'Zweiter');
$third = $create(1, 'Dritter');

$save = function(int $id, int $fieldId, array $targets) use ( $request, $form ): array {
    $values = $form($request("content/?action=edit&id=$id")['html'], 'submitForm') ?? [];
    $values['content'][$id][$fieldId] = $targets ? array_combine($targets, $targets) : [];
    return $request("content/?action=edit&id=$id", $values);
};

// Mehrere Artikel verknüpfen dieselbe Seite, einer davon nachträglich: Der Eintrag im Gegenfeld existiert dann schon
$response = $save($article, $to, [$page]);
tCheck('Verknüpfung gespeichert', $response['code'] === 302 && $rows($to, $article) === [$page] && $rows($back, $page) === [$article], $brief($response));
$pageTwo = $create(3, 'Zweite Seite');
$save($other, $to, [$pageTwo]);
$save($other, $to, [$pageTwo, $page]);
$save($third, $to, [$page]);
$save($article, $to, [$page, $pageTwo]);
tCheck('Weitere Verknüpfungen auf dieselbe Seite', count($rows($back, $page)) === 3 && count($rows($back, $pageTwo)) === 2, $rows($back, $page));
tCheck('Keine doppelten Zeilen', $doubles() === [0, 0], $doubles());

// Beitrag verknüpft sich über dasselbe Feld mit sich selbst, neu und nachträglich
$save($article, $self, [$article]);
tCheck('Mit sich selbst verknüpft: eine Zeile', $rows($self, $article) === [$article] && $doubles() === [0, 0], [$rows($self, $article), $doubles()]);
$save($other, $self, [$third]);
$save($other, $self, [$third, $other]);
tCheck('Nachträglich mit sich selbst verknüpft: eine Zeile', $rows($self, $other) === [$third, $other] && $rows($self, $third) === [$other] && $doubles() === [0, 0], [$rows($self, $other), $doubles()]);
$save($other, $self, []);
tCheck('Verknüpfungen wieder entfernt', $rows($self, $other) === [] && $rows($self, $third) === []);

/* 2. Altdaten reparieren */

$color = $addField(1, 'farbe', 'text');
$place = $addField(1, 'ort', 'coordinates');
$index = $addField(1, 'suche', 'index', ['index' => json_encode([(string)$color, (string)$place]), 'edit' => null]);
$indexNumbers = $addField(1, 'suche2', 'index', ['index' => json_encode([$color]), 'edit' => null]);
$indexUnused = tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => 1, 'type' => 'index', 'fieldname' => 'unbenutzt', 'label' => 'Unbenutzt', 'index' => json_encode([$color]), 'view' => 1]);
$indexEmpty = $addField(1, 'leer', 'index', ['index' => null, 'edit' => null]);

$response = $request("content/?action=edit&id=$article", (function() use ( $request, $form, $article, $color, $place ) {
    $values = $form($request("content/?action=edit&id=$article")['html'], 'submitForm');
    $values['content'][$article][$color] = 'Grün & <b>rot</b>';
    $values['content'][$article][$place] = ['lat' => '52.52', 'lng' => '13.405', 'zoom' => '9'];
    return $values;
})());
$content = fn(int $postId, int $fieldId) => $pdo->query("SELECT `content` FROM `cube_content` WHERE `postId` = $postId AND `fieldId` = $fieldId")->fetchAll(PDO::FETCH_COLUMN);
$expected = $content($article, $index);
tCheck('Index beim Speichern gefüllt', $response['code'] === 302 && $expected === ['Grün & <b>rot</b> 52.52 13.405'], $expected);

// Stand, den frühere Versionen hinterlassen haben
$good = $snapshot();
$pdo->exec("UPDATE `cube_content` SET `content` = NULL WHERE `fieldId` = $index");
$pdo->exec("DELETE FROM `cube_content` WHERE `fieldId` = $indexNumbers");
$long = str_repeat('Lang ', 3000);
$pdo->prepare("INSERT INTO `cube_content` (`clientId`, `containerId`, `postId`, `fieldId`, `fieldname`, `type`, `content`) VALUES (?, 1, ?, ?, 'farbe', 'text', ?)")->execute([$clientId, $other, $color, $long]);
$pdo->exec("INSERT INTO `cube_relation` (`fieldId`, `fieldname`, `postId`, `targetId`, `order`) SELECT `fieldId`, `fieldname`, `postId`, `targetId`, 9 FROM `cube_relation` WHERE `fieldId` IN($to, $back)");
$pdo->exec("INSERT INTO `cube_content` (`clientId`, `containerId`, `postId`, `fieldId`, `fieldname`, `type`) SELECT `clientId`, `containerId`, `postId`, `fieldId`, `fieldname`, `type` FROM `cube_content` WHERE `fieldId` = $back");
$pdo->exec("INSERT INTO `cube_content` (`clientId`, `containerId`, `postId`, `fieldId`, `fieldname`, `type`, `content`) VALUES ($clientId, 1, $third, $color, 'farbe', 'text', 'doppelt A'), ($clientId, 1, $third, $color, 'farbe', 'text', 'doppelt B')");
tCheck('Altdaten angelegt', $doubles()[0] > 0 && $doubles()[1] > 1, $doubles());

$repair = function(string $migration = '014_repair_relation_index') use ( $pdo, $site ): void {
    $sql = str_replace('{PREFIX}', 'cube_', preg_replace('/^\s*--.*$/m', '', file_get_contents($site ."admin/migrations/$migration.sql")));
    foreach( preg_split('/;\s*(?:\r?\n|$)/', $sql) as $statement ) {
        if( trim($statement) !== '' ) {
            $pdo->exec($statement);
        }
    }
};
$repair();
$after = $snapshot();
tCheck('Doppelte Verknüpfungen entfernt, Reihenfolge bleibt', $after['relation'] === $good['relation'], $doubles());
tCheck('Leere Doppelte entfernt, Texte bleiben immer erhalten', $doubles()[1] === 1 && $content($third, $color) === ['doppelt A', 'doppelt B'], $doubles());
tCheck('Leerer Index gefüllt wie beim Speichern', $content($article, $index) === $expected, $content($article, $index));
tCheck('Fehlender Index angelegt', $content($article, $indexNumbers) === ['Grün & <b>rot</b>'], $content($article, $indexNumbers));
tCheck('Lange Texte werden nicht abgeschnitten', $content($other, $indexNumbers) === [$long], strlen($content($other, $indexNumbers)[0] ?? ''));
tCheck('Index-Felder außerhalb der Struktur und ohne Einstellung bleiben leer', !array_filter($content($article, $indexUnused)) && !array_filter($content($article, $indexEmpty)), [$indexUnused, $content($article, $indexUnused), $content($article, $indexEmpty), $one('SELECT `structure` FROM `cube_content_container` WHERE `id` = 1')]);
tCheck('Beiträge und übrige Inhalte unverändert', $after['posts'] === $good['posts'] && array_values(array_filter($after['content'], fn($row) => $row['type'] !== 'index' && $row['fieldId'] !== $color)) === array_values(array_filter($good['content'], fn($row) => $row['type'] !== 'index' && $row['fieldId'] !== $color)));
$repair();
tCheck('Zweiter Lauf ändert nichts', $snapshot() === $after);

/* 3. Feldnamen reparieren */

// „online“ statt „onlinedate“: Das Template findet das Datum nicht
$date = $field[1]['onlinedate'];
$good = $snapshot();
$named = fn() => $pdo->query("SELECT `fieldname`, COUNT(*) FROM `cube_content` WHERE `fieldId` = $date GROUP BY `fieldname` ORDER BY `fieldname`")->fetchAll(PDO::FETCH_KEY_PAIR);
$total = array_sum($named());
$pdo->exec("UPDATE `cube_content` SET `fieldname` = 'online' WHERE `fieldId` = $date AND `postId` IN ($article, $other)");
tCheck('Alte Feldnamen angelegt', $named() === ['online' => 2, 'onlinedate' => $total - 2] && $snapshot() !== $good, $named());
$repair('015_repair_content_fieldname');
tCheck('Feldnamen angeglichen, sonst nichts geändert', $snapshot() === $good, $named());

// Gibt es den richtigen Namen im Beitrag schon, entstehen keine zwei gleichnamigen Einträge
$pdo->exec("INSERT INTO `cube_content` (`clientId`, `containerId`, `postId`, `fieldId`, `fieldname`, `type`, `content`) VALUES ($clientId, 1, $third, $date, 'online', 'date', '2020-01-01 00:00')");
// Ein fremder Mandant mit derselben Feld-ID bleibt unberührt
$foreign = tInsert($pdo, 'client', ['name' => 'Fremd']);
$pdo->exec("INSERT INTO `cube_content` (`clientId`, `postId`, `fieldId`, `fieldname`, `type`) VALUES ($foreign, NULL, $date, 'online', 'date')");
$before = $snapshot();
$repair('015_repair_content_fieldname');
tCheck('Doppelte und fremde Einträge bleiben, zweiter Lauf ändert nichts', $snapshot() === $before);

tCheck('Keine PHP-Meldungen', !tLog(), implode(' | ', tLog()));
tDone();
