<?php

/* Suche nach eigenen Auswahlfeldern in Beiträgen: Maske, Treffer und Auswahl-Dialog mit zwei Containern */

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';

// "farbe" gibt es in zwei Containern mit teils anderen Werten, "merkmal" erlaubt mehrere
$items = "rot=Rot & <b>\r\nrotwein=Rotwein\r\ngrün=Grün\r\nhell \"a\" \\ b=Sonderzeichen\r\n0=Null\r\n1=Eins\r\n01=Null eins\r\n%=Prozent";
$add = function(int $containerId, string $name, string $mode, string $items) use ( $pdo, $clientId, &$field ): void {
    $field[$containerId][$name] = tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => $containerId, 'type' => 'select', 'mode' => $mode, 'fieldname' => $name, 'label' => ucfirst($name), 'selectItems' => $items, 'view' => 1, 'edit' => 1]);
    $structure = json_decode($pdo->query("SELECT `structure` FROM `cube_content_container` WHERE `id` = $containerId")->fetchColumn(), true);
    $structure['fieldsets']['a']['rows'][0]['blocks'][0][] = $field[$containerId][$name];
    $pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = ?')->execute([json_encode($structure), $containerId]);
};
$add(1, 'farbe', 'select', $items);
$add(1, 'merkmal', 'checkbox', "neu=Neu\nalt=Alt\nselten=Selten");
$add(3, 'farbe', 'radio', "rot=Anderes Rot\nblau=Blau");
$both = tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => 1, 'type' => 'link', 'mode' => 'lookup', 'fieldname' => 'ziel', 'label' => 'Ziel', 'containers' => '["1","3"]', 'view' => 1, 'edit' => 1]);

// Beitrag mit Werten in den Auswahlfeldern
$post = function(int $containerId, string $title, array $values) use ( $pdo, $create, $clientId, &$field ): void {
    $id = $create($containerId, $title);
    foreach( $values as $name => $value ) {
        tInsert($pdo, 'content', ['clientId' => $clientId, 'containerId' => $containerId, 'postId' => $id, 'fieldId' => $field[$containerId][$name], 'fieldname' => $name, 'type' => 'select', 'content' => $value]);
    }
};

// Gespeichert wird wie beim Speichern eines Beitrags als JSON-Liste. "Zahl" kommt über die API ohne Anführungszeichen.
foreach( ['Rot' => ['rot'], 'Rotwein' => ['rotwein'], 'Gruen' => ['grün'], 'Zeichen' => ['hell "a" \\ b'], 'Null' => ['0'], 'Eins' => ['1'], 'Zahl' => [1], 'NullEins' => ['01'], 'Prozent' => ['%']] as $title => $value ) {
    $post(1, "Post $title", ['farbe' => json_encode($value)]);
}
$post(1, 'Post Ohne', ['farbe' => null]);
$post(1, 'Post Leer', ['farbe' => '[null]']);
$post(1, 'Post Alt', ['farbe' => 'rot']);
$post(1, 'Post Beide', ['merkmal' => '["neu","selten"]']);
$post(1, 'Post Neu', ['merkmal' => '["neu"]']);
$post(3, 'Post Seite', ['farbe' => '["blau"]']);
$post(3, 'Post SeiteRot', ['farbe' => '["rot"]']);
$pdo->exec('UPDATE `cube_content_container` SET `itemsPerPage` = 100');

// Sucht und liefert die Titel der Treffer ohne "Post ", bei einem Fehler die Antwort
$search = function(string $address, array ...$lines) use ( $request, $form, $brief ): array|string {
    $values = $form($request("$address&action=search")['html'], 'search') ?? [];
    $values['search'] = ['abc' => []];
    foreach( $lines as $i => [$condition, $name, $operator, $value] ) {
        $values['search']['abc']["z$i"] = ['condition' => $condition, 'field' => $name, 'operator' => $operator, 'value' => $value];
    }
    $response = $request("$address&action=search", $values);
    $result = $request("$address&action=searchResult");
    if( $response['code'] !== 302 || $result['code'] !== 200 ) {
        return $brief($response) .' / '. $brief($result);
    }
    preg_match_all('~\bPost (\w+)~', strip_tags($result['html']), $m);
    $found = array_values(array_unique($m[1]));
    sort($found);
    return $found;
};
$list = 'content/?container=1';
$dialog = "relation/?field=$both&hash=_a&lightbox=1";
$check = fn(string $name, array|string $found, array $expected) => tCheck($name, $found === $expected, $found);

/* 1. Maske */

$part = $request("ajax/searchField.php?area=content&container=1&set=a&line=b&field=farbe");
preg_match_all('~<option value="([^"]*)"( selected)?>(.*?)</option>~', $part['html'], $m);
tCheck('Maske: alle Einträge der Auswahl', array_map('html_entity_decode', $m[1]) === ['rot', 'rotwein', 'grün', 'hell "a" \\ b', '0', '1', '01', '%'] && $m[3][0] === 'Rot &amp; &lt;b&gt;', $part['html']);

$check('Gesucht: 1 oder 01', $search($list, ['include', 'farbe', 'equal', '01']), ['NullEins']);
preg_match_all('~<option value="([^"]*)" selected>(?:Eins|Null eins)</option>~', $request("$list&action=search")['html'], $m);
tCheck('Maske: nur der gesuchte Wert ist ausgewählt', $m[1] === ['01'], $m[1]);

/* 2. Treffer */

$check('Gleich: nicht auch längere Werte', $search($list, ['include', 'farbe', 'equal', 'rot']), ['Rot']);
$check('Gleich: Umlaut', $search($list, ['include', 'farbe', 'equal', 'grün']), ['Gruen']);
$check('Gleich: Anführungszeichen und Backslash', $search($list, ['include', 'farbe', 'equal', 'hell "a" \\ b']), ['Zeichen']);
$check('Gleich: 0', $search($list, ['include', 'farbe', 'equal', '0']), ['Null']);
$check('Gleich: Zahl mit und ohne Anführungszeichen', $search($list, ['include', 'farbe', 'equal', '1']), ['Eins', 'Zahl']);
$check('Gleich: Prozent ist kein Platzhalter', $search($list, ['include', 'farbe', 'equal', '%']), ['Prozent']);
$check('Kein Treffer', $search($list, ['include', 'farbe', 'equal', 'gibtesnicht']), []);
$check('Mehrere Werte im Beitrag', $search($list, ['include', 'merkmal', 'equal', 'neu']), ['Beide', 'Neu']);
$check('Mehrere Werte: zweiter Wert', $search($list, ['include', 'merkmal', 'equal', 'selten']), ['Beide']);
$check('Oder', $search($list, ['include', 'farbe', 'equal', 'rot'], ['include', 'merkmal', 'equal', 'selten']), ['Beide', 'Rot']);

$others = $search($list, ['exclude', 'merkmal', 'equal', 'neu']);
tCheck('Ausschließen: alle anderen, auch ohne Angabe', is_array($others) && count($others) === 12 && !array_intersect(['Neu', 'Beide'], $others), $others);
$check('Leer: ohne Auswahl', $search($list, ['include', 'farbe', 'empty', '']), ['Beide', 'Leer', 'Neu', 'Ohne']);
$check('Nicht leer', $search($list, ['exclude', 'farbe', 'empty', '']), ['Alt', 'Eins', 'Gruen', 'Null', 'NullEins', 'Prozent', 'Rot', 'Rotwein', 'Zahl', 'Zeichen']);

/* 3. Auswahl-Dialog mit zwei Containern */

$part = $request("ajax/searchField.php?area=content&lookup=$both&set=a&line=b&field=farbe");
preg_match_all('~<option value="([^"]*)"~', $part['html'], $m);
tCheck('Dialog: Einträge aus beiden Containern', array_slice($m[1], -2) === ['%', 'blau'] && count($m[1]) === 9, $part['html']);
$check('Dialog: Wert, den nur ein Container hat', $search($dialog, ['include', 'farbe', 'equal', 'blau']), ['Seite']);
$check('Dialog: Wert, den beide haben', $search($dialog, ['include', 'farbe', 'equal', 'rot']), ['Rot', 'SeiteRot']);

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
