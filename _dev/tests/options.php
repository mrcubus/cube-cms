<?php

/* cbData() im Frontend: alle Optionen für die Ausgabe von Feldern, Dateien und Relationen */

include __DIR__ .'/lib.php';

$site = tFrontend();

/* Beispieldaten */

$pdo = tDatabase();
tInsert($pdo, 'system', ['name' => 'schemaVersion', 'value' => '999']);
tInsert($pdo, 'client', ['id' => 1, 'name' => 'Test']);
tInsert($pdo, 'content_container', ['id' => 5, 'clientId' => 1, 'type' => 'content', 'name' => 'Seite']);
tInsert($pdo, 'template_container', ['id' => 1, 'clientId' => 1, 'name' => 'Vorlagen', 'caching' => 'enabled']);

$add = fn(int $postId, array $field) => tInsert($pdo, 'content', $field + ['type' => 'text', 'clientId' => 1, 'containerId' => 5, 'postId' => $postId]);

foreach( [1 => 'Seite', 2 => 'Zwei', 3 => 'Drei', 4 => 'Entwurf', 5 => 'Acht'] as $id => $title ) {
    tInsert($pdo, 'posts', ['id' => $id, 'clientId' => 1, 'containerId' => 5, 'title' => $title, 'workflow' => $id === 4 ? 'draft' : 'active', 'online' => '2020-01-01']);
    $add($id, ['fieldname' => 'title', 'content' => $title]);
}
foreach( [
    ['fieldname' => 'words', 'content' => 'Der schnelle braune Fuchs'],
    ['fieldname' => 'umlaut', 'content' => 'Ärger & "Öl"'],
    ['fieldname' => 'html', 'content' => '<p>Hallo <b>Welt</b></p>'],
    ['fieldname' => 'lines', 'content' => "eins\r\nzwei\ndrei"],
    ['fieldname' => 'link', 'content' => 'Siehe https://www.example.org/pfad?x=1#ziel heute'],
    ['fieldname' => 'empty', 'content' => ''],
    ['fieldname' => 'zero', 'content' => '0', 'type' => 'integer'],
    ['fieldname' => 'price', 'content' => '1234.5', 'type' => 'float'],
    ['fieldname' => 'date', 'content' => '2024-03-09 14:05:00', 'type' => 'date'],
    ['fieldname' => 'headline', 'content' => 'x', 'type' => 'headline'],
    ['fieldname' => 'place', 'type' => 'coordinates', 'lat' => 48.5, 'lng' => 11.25],
    ['fieldname' => 'noplace', 'type' => 'coordinates'],
    ['fieldname' => 'greenwich', 'type' => 'coordinates', 'lat' => 51.5, 'lng' => 0],
    ['fieldname' => 'equator', 'type' => 'coordinates', 'lat' => 0, 'lng' => 32.5],
    ['fieldname' => 'image', 'type' => 'upload', 'content' => '1/a/bild.png', 'filesize' => 1536000, 'width' => 80, 'height' => 60],
    ['fieldname' => 'doc', 'type' => 'upload', 'content' => '1/a/info.txt', 'filesize' => 5],
    ['fieldname' => 'nofile', 'type' => 'upload'],
    ['fieldname' => 'lost', 'type' => 'upload', 'content' => '1/a/weg.png', 'filesize' => 10, 'width' => 8, 'height' => 6],
    ['fieldname' => 'rel', 'type' => 'relation'],
    ['fieldname' => 'norel', 'type' => 'relation'],
    ['fieldname' => 'same', 'type' => 'relation'],
] as $field ) {
    $add(1, $field);
}
$add(2, ['fieldname' => 'sub', 'type' => 'relation']);
$add(2, ['fieldname' => 'image', 'type' => 'upload', 'content' => '1/a/bild.png', 'filesize' => 1536000, 'width' => 80, 'height' => 60]);

// 1 -> 2, 4 (Entwurf), 3, 5 und 2 -> 5
foreach( [[1, 'rel', 2], [1, 'rel', 4], [1, 'rel', 3], [1, 'rel', 5], [2, 'sub', 5]] as $i => [$from, $name, $to] ) {
    tInsert($pdo, 'relation', ['postId' => $from, 'fieldname' => $name, 'targetId' => $to, 'order' => $i]);
}

// Steht nur in "posts", 3 wurde nie geändert
foreach( [1 => ['2026-01-01', '2026-01-09 10:30:00'], 2 => ['2026-01-05', '2026-01-06'], 3 => ['2026-01-07', null], 5 => ['2026-01-02', '2026-01-08']] as $id => $dates ) {
    $pdo->prepare('UPDATE cube_posts SET created = ?, changed = ? WHERE id = ?')->execute([...$dates, $id]);
}
$add(1, ['fieldname' => 'changed', 'type' => 'date']);

// Alle mit derselben Reihenfolge
foreach( [5, 2, 3] as $to ) {
    tInsert($pdo, 'relation', ['postId' => 1, 'fieldname' => 'same', 'targetId' => $to, 'order' => 0]);
}

mkdir($site .'media/1/a', 0777, true);
file_put_contents($site .'media/1/a/bild.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
file_put_contents($site .'media/1/a/info.txt', 'Hallo');

/* Prüfungen: [Beschreibung, Optionen, erwartete Ausgabe, erwartete Rückgabe] */

$media = 'http://127.0.0.1/media/';
$file = fn(string $field, array $options = []) => ['field' => $field] + $options;
$list = fn(array $options = [], string $field = 'rel') => ['field' => $field, 'template' => 'item'] + $options;
$sv = fn(string $field, string $value) => ['field' => $field, 'operator' => 'equal', 'value' => $value];

$tests = [
    // Text
    ['Text', ['field' => 'title'], 'Seite'],
    ['Maskierung ist Standard', ['field' => 'umlaut'], 'Ärger &amp; &quot;Öl&quot;'],
    ['htmlentities = true', ['field' => 'umlaut', 'htmlentities' => true], '&Auml;rger &amp; &quot;&Ouml;l&quot;'],
    ['htmlentities = false', ['field' => 'html', 'htmlentities' => false], '<p>Hallo <b>Welt</b></p>'],
    ['htmlspecialchars statt htmlentities', ['field' => 'umlaut', 'htmlentities' => false, 'htmlspecialchars' => true], 'Ärger &amp; &quot;Öl&quot;'],
    ['striptags', ['field' => 'html', 'striptags' => true], 'Hallo Welt'],
    ['striptags vor maxchar', ['field' => 'html', 'striptags' => true, 'maxchar' => 7], 'Hallo W'],
    ['maxchar', ['field' => 'words', 'maxchar' => 10], 'Der schnel'],
    ['maxchar zählt Zeichen, nicht Bytes', ['field' => 'umlaut', 'maxchar' => 2], 'Är'],
    ['maxchar mit wordbreak', ['field' => 'words', 'maxchar' => 10, 'wordbreak' => true], 'Der'],
    ['maxwords', ['field' => 'words', 'maxwords' => 2], 'Der schnelle'],
    ['maxwords größer als der Text', ['field' => 'words', 'maxwords' => 9], 'Der schnelle braune Fuchs'],
    ['linebreak', ['field' => 'lines', 'linebreak' => '<br>'], 'eins<br>zwei<br>drei'],
    ['prefix und suffix', ['field' => 'title', 'prefix' => '<b>', 'suffix' => '</b>'], '<b>Seite</b>'],
    ['prefix und suffix nicht bei leerem Feld', ['field' => 'empty', 'prefix' => '<b>', 'suffix' => '</b>'], ''],
    ['id', ['field' => 'id', 'prefix' => '#'], '#1'],
    ['area', ['area' => true], '5'],
    ['Ungültiger Feldname', ['field' => 'title; x', 'ifempty' => 'LEER'], ''],
    ['Fehlendes Feld', ['field' => 'gibtsnicht'], ''],
    ['Überschrift wird nicht ausgegeben', ['field' => 'headline', 'ifempty' => 'LEER'], 'LEER'],

    // instead und ifempty
    ['ifempty bei leerem Feld', ['field' => 'empty', 'ifempty' => 'LEER', 'prefix' => 'x'], 'LEER'],
    ['ifempty bei gefülltem Feld', ['field' => 'title', 'ifempty' => 'LEER'], 'Seite'],
    ['ifempty: 0 ist nicht leer', ['field' => 'zero', 'ifempty' => 'LEER'], '0'],
    ['ifempty: Koordinaten', ['field' => 'noplace', 'ifempty' => 'LEER'], 'LEER'],
    ['ifempty: Datei', ['field' => 'nofile', 'ifempty' => 'LEER'], 'LEER'],
    ['ifempty: Relation', ['field' => 'norel', 'ifempty' => 'LEER'], 'LEER'],
    ['instead bei gefülltem Feld', ['field' => 'title', 'instead' => 'STATT', 'prefix' => 'x'], 'STATT'],
    ['instead bei leerem Feld', ['field' => 'empty', 'instead' => 'STATT'], ''],
    ['instead: Koordinaten', ['field' => 'place', 'instead' => 'STATT'], 'STATT'],
    ['instead: Längengrad 0 ist nicht leer', ['field' => 'greenwich', 'instead' => 'STATT'], 'STATT'],
    ['instead: Breitengrad 0 ist nicht leer', ['field' => 'equator', 'instead' => 'STATT'], 'STATT'],
    ['ifempty: Längengrad 0 ist nicht leer', ['field' => 'greenwich', 'lng' => true, 'ifempty' => 'LEER'], '0'],
    ['instead: Datei', ['field' => 'image', 'instead' => 'STATT'], 'STATT'],
    ['instead: Relation', ['field' => 'rel', 'instead' => 'STATT'], 'STATT'],
    ['instead und ifempty zusammen', ['field' => 'empty', 'instead' => 'STATT', 'ifempty' => 'LEER'], 'LEER'],

    // Datum und Zahlen
    ['Datum formatieren', ['field' => 'date', 'format' => 'd.m.Y H:i'], '09.03.2024 14:05'],
    ['Kein Datum: Text bleibt', ['field' => 'words', 'format' => 'd.m.Y'], 'Der schnelle braune Fuchs'],
    ['Zahl mit Nachkommastellen', ['field' => 'price', 'decimals' => 2, 'decPoint' => ',', 'thousandsSep' => '.'], '1.234,50'],
    ['Zahl nur mit Tausendertrennzeichen', ['field' => 'price', 'thousandsSep' => '.'], '1.235'],
    ['Zahlenformat bei Text ohne Wirkung', ['field' => 'title', 'decimals' => 2], 'Seite'],

    // Erstellt und geändert
    ['Geändert am', ['field' => 'changed', 'format' => 'd.m.Y H:i'], '09.01.2026 10:30'],
    ['Erstellt am, ohne eigenes Feld', ['field' => 'created', 'format' => 'd.m.Y'], '01.01.2026'],
    ['Nie geändert: leer', ['id' => 3, 'field' => 'changed', 'ifempty' => 'NIE'], 'NIE'],
    ['Erstellt hinter einer Relation', ['field' => 'rel:created'], '', ['2026-01-05 00:00:00', '2026-01-07 00:00:00', '2026-01-02 00:00:00']],
    ['Erstellt hinter einer Relation, sortiert', ['field' => 'rel:created', 'sort' => 'created', 'max' => 1, 'format' => 'd.m.Y'], '02.01.2026'],
    ['Relation nach Erstellt sortiert', ['field' => 'rel', 'sort' => 'created'], '', [5, 2, 3]],
    ['Relation nach Geändert absteigend', ['field' => 'rel', 'sort' => 'changed', 'order' => 'desc'], '', [5, 3, 2]],
    ['Relation nach ID absteigend', ['field' => 'rel', 'sort' => 'id', 'order' => 'desc'], '', [5, 3, 2]],
    ['Relation mit sv: Erstellt hinter einer Relation', ['field' => 'rel', 'sv' => [[$sv('sub.created', '2026-01-02')]]], '', [2]],

    // Links im Text
    ['autolink', ['field' => 'link', 'autolink' => true], 'Siehe <a href="https://www.example.org/pfad?x=1#ziel" target="_blank" rel="noopener noreferrer">https://www.example.org/pfad?x=1#ziel</a> heute'],
    ['autolink gekürzt', ['field' => 'link', 'autolink' => true, 'autolinkRemoveSchema' => true, 'autolinkRemoveWWW' => true, 'autolinkCut' => true], 'Siehe <a href="https://www.example.org/pfad?x=1#ziel" target="_blank" rel="noopener noreferrer">example.org</a> heute'],

    // Koordinaten
    ['Koordinaten als Array', ['field' => 'place'], '', ['lat' => 48.5, 'lng' => 11.25]],
    ['Breitengrad', ['field' => 'place', 'lat' => true], '48.5'],
    ['Längengrad mit Zahlenformat', ['field' => 'place', 'lng' => true, 'decimals' => 1, 'decPoint' => ','], '11,3'],

    // Dateien
    ['Bild', $file('image'), '<img src="'. $media .'1/a/bild.png" alt="">'],
    ['Bild mit Attributen', $file('image', ['altAttr' => 'Ein "Bild"', 'titleAttr' => 'T', 'relAttr' => 'R']), '<img src="'. $media .'1/a/bild.png" alt="Ein \'Bild\'" title="T" rel="R">'],
    ['Datei, die kein Bild ist', $file('doc'), $media .'1/a/info.txt'],
    ['extension', $file('image', ['extension' => true]), 'png'],
    ['filename', $file('image', ['filename' => true]), 'bild'],
    ['fullpath', $file('image', ['fullpath' => true]), $media .'1/a/bild.png'],
    ['relpath mit prefix', $file('image', ['relpath' => true, 'prefix' => '/m/']), '/m/1/a/bild.png'],
    ['width', $file('image', ['width' => true]), '80'],
    ['height', $file('image', ['height' => true]), '60'],
    ['mimetype', $file('image', ['mimetype' => true]), 'image/png'],
    ['filesize in Bytes', $file('image', ['filesize' => true]), '1536000'],
    ['filesize mit Einheit', $file('image', ['filesize' => true, 'unit' => true, 'decimals' => 1, 'decPoint' => ',']), '1,5 MB'],
    ['Fehlende Datei: Bild ohne PHP-Warnung', $file('lost'), '<img src="'. $media .'1/a/weg.png" alt="">'],
    ['Fehlende Datei: Breite ohne PHP-Warnung', $file('lost', ['width' => true]), '8'],
    ['filearray', $file('doc', ['filearray' => true]), '', ['extension' => 'txt', 'filename' => 'info', 'filesize' => 5, 'fullpath' => $media .'1/a/info.txt', 'height' => null, 'mimetype' => 'text/plain', 'relpath' => '1/a/info.txt', 'width' => null]],
    ['filearray mit prefix als Array', $file('doc', ['filearray' => true, 'prefix' => ['a' => 1], 'suffix' => ['z' => 2]]), '', ['a' => 1, 'extension' => 'txt', 'filename' => 'info', 'filesize' => 5, 'fullpath' => $media .'1/a/info.txt', 'height' => null, 'mimetype' => 'text/plain', 'relpath' => '1/a/info.txt', 'width' => null, 'z' => 2]],

    // Relationen: IDs der sichtbaren Beiträge
    ['Relation als Array', ['field' => 'rel'], '', [2, 3, 5]],
    ['Relation absteigend', ['field' => 'rel', 'order' => 'desc'], '', [5, 3, 2]],
    ['Relation nach Feld sortiert', ['field' => 'rel', 'sort' => 'title'], '', [5, 3, 2]],
    ['Relation nach Feld absteigend', ['field' => 'rel', 'sort' => 'title', 'order' => 'desc'], '', [2, 3, 5]],
    ['Relation mit gleicher Reihenfolge: nach ID', ['field' => 'same'], '', [2, 3, 5]],
    ['Relation mit skip und max', ['field' => 'rel', 'skip' => 1, 'max' => 1], '', [3]],
    ['Relation über zwei Stufen', ['field' => 'rel.sub'], '', [5]],
    ['Relation über zwei Stufen ohne Treffer', ['field' => 'rel.gibtsnicht', 'ifempty' => 'LEER'], 'LEER'],
    ['Relation mit sv', ['field' => 'rel', 'sv' => [[$sv('title', 'Drei')]]], '', [3]],
    ['Relation mit sv: ODER und Sortierung', ['field' => 'rel', 'sort' => 'title', 'sv' => [[$sv('title', 'Zwei'), $sv('title', 'Acht')]]], '', [5, 2]],
    ['Relation mit sv: UND ohne Treffer', ['field' => 'rel', 'ifempty' => 'LEER', 'sv' => [[$sv('title', 'Zwei')], [$sv('title', 'Acht')]]], 'LEER'],
    ['Relation mit sv: Feld aus content', ['field' => 'rel', 'sv' => [[$sv('width', 'x'), $sv('image', '1/a/bild.png')]]], '', [2]],
    ['Relation mit sv: Feld hinter einer Relation', ['field' => 'rel', 'sv' => [[$sv('sub.title', 'Acht')]]], '', [2]],
    ['Relation mit sv: ausgeschlossen', ['field' => 'rel', 'sv' => [[['condition' => 'exclude'] + $sv('title', 'Drei')]]], '', [2, 5]],
    ['Relation über zwei Stufen mit sv', ['field' => 'rel.sub', 'sv' => [[$sv('title', 'Acht')]]], '', [5]],
    ['Template mit sv und max', $list(['max' => 1, 'sv' => [[$sv('title', 'Drei'), $sv('title', 'Acht')]]]), '(Drei 1/2)'],
    ['Feld hinter einer Relation: mehrere Werte', ['field' => 'rel:title'], '', ['Zwei', 'Drei', 'Acht']],
    ['Feld hinter einer Relation: sortiert', ['field' => 'rel:title', 'sort' => 'title', 'max' => 2], '', ['Acht', 'Drei']],
    ['Feld hinter zwei Relationen', ['field' => 'rel.sub:title', 'prefix' => '>'], '>Acht'],
    ['id hinter einer Relation', ['field' => 'rel:id'], '', [2, 3, 5]],
    ['Datei hinter einer Relation', ['field' => 'rel:image', 'max' => 1, 'width' => true], '80'],
    ['Feld hinter leerer Relation', ['field' => 'norel:title', 'ifempty' => 'LEER'], 'LEER'],

    // Relationen mit Template (Trefferzahl/Gesamtzahl steht hinter dem Titel)
    ['Template', $list(), '(Zwei 3/3)(Drei 3/3)(Acht 3/3)'],
    ['Template mit max', $list(['max' => 2]), '(Zwei 2/3)(Drei 2/3)'],
    ['Template mit skip und order', $list(['skip' => 1, 'order' => 'desc']), '(Drei 2/3)(Zwei 2/3)'],
    ['Template über zwei Stufen', $list([], 'rel.sub'), '(Acht 1/1)'],
    ['Template mit eigener Cachezeit', $list(['cachetime' => 5]), '(Zwei 3/3)(Drei 3/3)(Acht 3/3)'],
    ['Template mit Cachezeit, zweiter Aufruf', $list(['cachetime' => 5]), '(Zwei 3/3)(Drei 3/3)(Acht 3/3)'],
    ['Template ohne Treffer', $list(['ifempty' => 'LEER'], 'norel'), ''],
    ['Fehlendes Template', ['field' => 'rel', 'template' => 'gibtsnicht'], ''],
    ['Template bei normalem Feld ohne Wirkung', $list([], 'title'), 'Seite'],

    // Andere Beiträge und tempvar
    ['id eines anderen Beitrags', ['id' => 2, 'field' => 'title'], 'Zwei'],
    ['Danach gilt wieder der aktuelle Beitrag', ['field' => 'title'], 'Seite'],
    ['tempvar: Rückgabe statt Ausgabe', ['field' => 'title', 'tempvar' => 't', 'prefix' => '>'], '', '>Seite'],
];

/* Ein Template führt alle Aufrufe aus und gibt Ausgabe, Rückgabe und tempvar als JSON zurück */

file_put_contents($site .'options.php', '<?php return '. var_export(array_column($tests, 1), true) .';');
$templates = [
    'options' => '<?php $results = [];
        foreach( include "'. $site .'options.php" as $options ) {
            $tempvar = [];
            ob_start();
            $value = cbData($options);
            $results[] = [ob_get_clean(), $value, $tempvar];
        }
        echo json_encode($results, JSON_PRESERVE_ZERO_FRACTION); ?>',
    'item' => '<!-- CUBECMS: loop start -->(<?php cbData(["field"=>"title"]); echo " ". $listval["hits"] ."/". $listval["total"]; ?>)<!-- CUBECMS: loop end -->',
];
foreach( $templates as $name => $code ) {
    $id = tInsert($pdo, 'template', ['clientId' => 1, 'containerId' => 1, 'type' => 'code', 'random' => 'r', 'filename' => $name, 'available' => '[5]']);
    file_put_contents($site ."templates/1/{$id}_r.cube", $code);
}

$body = (string)file_get_contents(tServer($site, ['-d', 'display_errors=1', '-d', 'short_open_tag=0']) .'index.php?client=1&id=1&template=options', false, stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 30]]));
$results = json_decode($body, true);
tCheck('Alle Aufrufe ausgeführt', is_array($results) && count($results) === count($tests), $body);

foreach( $tests as $i => $test ) {
    [$output, $value, $tempvar] = $results[$i] ?? [null, null, null];
    $expected = $test[3] ?? null;
    tCheck($test[0], $output === $test[2] && $value == $expected && ( !isset($test[1]['tempvar']) || $tempvar === [$test[1]['tempvar'] => $expected] ), $results[$i] ?? '');
}

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', $log));
tDone();
