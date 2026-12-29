<?php

/* Einstellungen eines Feldes speichern: cbFieldSave() über das echte Formular */

// Hält das Verhalten je Feldtyp fest: gespeicherte Zeile (alle Spalten), Meldungen, Nebenwirkungen beim Bearbeiten

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include $site .'admin/lang/de-DE/language.php';

/* Beispieldaten */

// Container 3 (Seite, ein Beitrag) für neue Felder, 6 = Medien mit Systemfeldern
$container = 3;
tInsert($pdo, 'content_container', ['id' => 6, 'clientId' => $clientId, 'type' => 'media', 'name' => 'Bilder', 'createdBy' => $ugcId]);
$add = fn(int $containerId, string $type, string $fieldname, array $settings = []) => tInsert($pdo, 'fields', $settings + ['clientId' => $clientId, 'containerId' => $containerId, 'type' => $type, 'fieldname' => $fieldname, 'label' => ucfirst($fieldname), 'view' => 1, 'edit' => 1]);
$upload = $add($container, 'upload', 'datei');
$number = $add($container, 'integer', 'anzahl');
[$text, $title, $date] = [$field[$container]['text'], $field[$container]['title'], $field[$container]['onlinedate']];

/* Hilfen */

// Formular öffnen, Werte setzen (null = nicht mitgeschickt) und abschicken; $file = Wasserzeichen-Datei
$formCache = [];
$formReuse = false;
$send = function(string $path, array $values, ?string $file = null) use ( $request, $form, &$formCache, &$formReuse ): array
{
    // Das leere Formular eines neuen Feldes ist immer gleich, bei Datenbankfehlern ändert sich auch das andere nicht
    $post = $formReuse || str_contains($path, 'action=new') ? ( $formCache[$path] ??= $form($request($path)['html'], 'field') ) : $form($request($path)['html'], 'field');
    foreach( $values as $key => $value ) {
        if( is_null($value) ) {
            unset($post['field'][$key]);
        } else {
            $post['field'][$key] = $value;
        }
    }
    if( is_null($file) ) {
        return $request($path, $post + ['submitForm' => 1]);
    }

    // Mit Datei: multipart/form-data
    $curl = $request($path, [], null, 'GET', true);
    $parts = ['field[watermarkFile]' => new CURLStringFile(file_get_contents($file), basename($file))];
    foreach( explode('&', http_build_query($post + ['submitForm' => 1])) as $pair ) {
        [$name, $value] = array_map('urldecode', explode('=', $pair, 2));
        $parts[$name] = $value;
    }
    curl_setopt($curl, CURLOPT_POSTFIELDS, $parts);
    $response = (string)curl_exec($curl);
    preg_match('/^Location: (.*)$/mi', $response, $m);
    return ['code' => curl_getinfo($curl, CURLINFO_RESPONSE_CODE), 'html' => $response, 'location' => trim($m[1] ?? '')];
};
$new = fn(string $type, array $values, ?string $file = null, int $containerId = 3) => $send("fields/?action=new&container=$containerId&type=$type", $values, $file);
$edit = fn(int $id, array $values = [], ?string $file = null) => $send("fields/?action=edit&id=$id", $values, $file);

// Meldungen als Nummern aus $lang['field']['error'], bei Aktionen "a1" usw. Texte mit Platzhaltern bleiben Text.
$messages = array_flip($lang['field']['error']);
foreach( $lang['fieldAction']['error'] as $key => $value ) {
    $messages[$value] = "a$key";
}
$errors = function(array $response) use ( $messages ): array {
    preg_match('~<ul class="page-error">(.*?)</ul>~s', $response['html'], $list);
    preg_match_all('~<span>(.*?)</span></li>~s', $list[1] ?? '', $items);
    return array_map(fn($text) => $messages[$text] ?? $text, array_map(fn($text) => html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $items[1]));
};

// Alle gefüllten Spalten eines Feldes
$row = function(int $id) use ( $pdo ): array {
    $row = $pdo->query("SELECT * FROM `cube_fields` WHERE `id` = $id")->fetch() ?: [];
    return array_map('strval', array_filter(array_diff_key($row, array_flip(['id', 'clientId', 'containerId', 'created', 'createdBy', 'changed', 'changedBy'])), fn($value) => !is_null($value)));
};
$differs = fn(array $actual, array $expected) => ['ist' => array_diff_assoc($actual, $expected), 'soll' => array_diff_assoc($expected, $actual)];
$compare = function(string $label, array $actual, array $expected) use ( $differs ): void {
    $expected = array_map('strval', array_filter($expected, fn($value) => !is_null($value)));
    ksort($actual);
    ksort($expected);
    tCheck($label, $actual === $expected, $differs($actual, $expected));
};

// Neues Feld muss angelegt werden: Weiterleitung auf das Feld, Zeile wie erwartet, leerer Inhalt bei jedem Beitrag des Containers.
// $expected ergänzt die üblichen Werte, null = Spalte leer.
$n = 0;
$creates = function(string $label, string $type, array $values, array $expected, ?string $file = null) use ( $new, $row, $compare, $errors, $brief, $pdo, $container, $page, $clientId, $ugcId, $one, &$n ): int
{
    $n++;
    $fieldname = $values['fieldname'] ?? "f$n";
    $response = $new($type, $values + ['fieldname' => $fieldname, 'label' => "Feld $n"], $file);
    if( $response['code'] !== 302 || !preg_match('~/fields/\?id=(\d+)$~', $response['location'], $m) ) {
        tCheck("$label: angelegt", false, json_encode($errors($response), JSON_UNESCAPED_UNICODE) .' '. $brief($response));
        return 0;
    }
    $id = (int)$m[1];
    $compare($label, $row($id), $expected + ['type' => $type, 'fieldname' => $fieldname, 'label' => "Feld $n", 'view' => 1, 'edit' => 1, 'displayLabel' => 'row', 'widthUnit' => 'px', 'heightUnit' => 'line']);
    $content = $pdo->query("SELECT `clientId`, `containerId`, `postId`, `fieldname`, `type`, `content` FROM `cube_content` WHERE `fieldId` = $id")->fetchAll(PDO::FETCH_NUM);
    $owner = $pdo->query("SELECT `clientId`, `containerId`, `createdBy`, `changedBy` FROM `cube_fields` WHERE `id` = $id")->fetch(PDO::FETCH_NUM);
    tCheck("$label: Zuordnung und leerer Inhalt je Beitrag", $content === [[$clientId, $container, $page, $fieldname, $type, null]] && $owner === [$clientId, $container, $ugcId, null], [$content, $owner]);
    return $id;
};

// Neues Feld muss abgelehnt werden: genau diese Meldungen, nichts gespeichert
$rejects = function(string $type, array $cases, array $base = []) use ( $new, $errors, $one ): void
{
    foreach( $cases as $label => [$values, $expected] ) {
        $before = $one('SELECT CONCAT(COUNT(*), "|", MAX(`id`)) FROM `cube_fields`');
        $response = $new($type, $values + $base + ['fieldname' => 'neu', 'label' => 'Neu']);
        $actual = $errors($response);
        tCheck("$type, $label: Meldung ". implode(', ', $expected), $response['code'] === 200 && $actual === $expected && $one('SELECT CONCAT(COUNT(*), "|", MAX(`id`)) FROM `cube_fields`') === $before, [$response['code'], $actual]);
    }
};
$long = fn(int $length) => str_repeat('a', $length);
$tooLong = fn(string $label, int $length) => sprintf($lang['field']['error'][2], $lang['label'][$label], $length);

/* 2. Neue Felder: alle Werte gesetzt, nichts gesetzt, ungültige Auswahl */

$common = ['comment' => 'Kommentar', 'note' => 'Hinweis', 'help' => '<p>Hilfe</p>', 'displayLabel' => 'col', 'view' => 1, 'edit' => 1, 'readonly' => 1, 'hideEmpty' => 1];
$size = ['width' => '50', 'widthUnit' => 'px', 'placeholder' => 'Platz', 'prefix' => 'vor', 'suffix' => 'nach'];
$rules = ['notEmpty' => 1, 'unique' => 1];
$items = "rot=Rot\nblau=Blau";
$none = ['view' => 0, 'edit' => 0];
$hidden = ['view' => null, 'edit' => null];

$full = [
    'checkbox'    => [$common + ['default' => 1], []],
    'coordinates' => [$common + $rules + ['showMap' => 1, 'width' => '80', 'widthUnit' => 'percent', 'height' => '300', 'mapType' => 'map', 'zoom' => '12'], []],
    'date'        => [$common + $rules + ['time' => 1], []],
    'float'       => [$common + $size + $rules + ['mode' => 'percent', 'mask' => '0.000,00', 'decimalsView' => '2', 'decimalsEdit' => '3', 'valueMin' => '-1.5', 'valueMax' => '9.5', 'regex' => '/^\d/'], []],
    'headline'    => [$common, ['note' => null, 'help' => null, 'displayLabel' => 'row', 'readonly' => null, 'hideEmpty' => null]],
    'index'       => [$common + ['index' => [$text, $number]], ['help' => null, 'edit' => null, 'readonly' => null, 'index' => "[$text,$number]"]],
    'integer'     => [$common + $size + $rules + ['mode' => 'percent', 'mask' => '000', 'valueMin' => '2', 'valueMax' => '9', 'regex' => '/^\d/'], []],
    'link'        => [$common + ['mode' => 'select', 'emptyOption' => 1, 'selectAllOption' => 1, 'sortable' => 1, 'notEmpty' => 1, 'itemsMin' => '1', 'itemsMax' => '5', 'contentContainers' => ['1', '3'], 'mediaContainers' => ['6']], ['contentContainers' => null, 'mediaContainers' => null, 'containers' => '["1","3","6"]']],
    'note'        => [$common, ['help' => null, 'displayLabel' => 'row', 'readonly' => null, 'hideEmpty' => null]],
    'password'    => [$common + ['width' => '50', 'widthUnit' => 'px', 'notEmpty' => 1, 'lengthMin' => '4', 'lengthMax' => '8', 'regex' => '/^\d/'], []],
    'search'      => [$common + ['serpTitle' => $title, 'serpDescription' => $text, 'richSnippet' => 1], ['note' => null, 'readonly' => null]],
    'select'      => [$common + ['mode' => 'select', 'emptyOption' => 1, 'selectAllOption' => 1, 'selectItems' => $items, 'notEmpty' => 1, 'itemsMin' => '1', 'itemsMax' => '2'], []],
    'text'        => [$common + $size + $rules + ['height' => '3', 'heightUnit' => 'px', 'code' => 1, 'rte' => 1, 'mask' => '00/00', 'autolink' => 1, 'counter' => 1, 'counterMin' => '10', 'counterMax' => '20', 'lengthMin' => '5', 'lengthMax' => '30', 'regex' => '/^a/'], []],
    'thumbnail'   => [$common + ['reference' => $upload, 'width' => '200', 'height' => '100', 'filetype' => 'webp', 'mode' => 'fill', 'keepRatio' => 1, 'upscale' => 1, 'quality' => '80', 'background' => '#abc', 'watermarkX' => 'left', 'watermarkY' => 'top', 'watermarkPadding' => '5', 'watermarkDimensionMax' => '40', 'watermarkDimensionMaxUnit' => 'px'], ['reference' => null, 'targetField' => $upload, 'background' => '#AABBCC', 'help' => null, 'edit' => null, 'readonly' => null]],
    'upload'      => [$common + $rules + ['filesizeMin' => '10', 'filesizeMinUnit' => 'kb', 'filesizeMax' => '2', 'filesizeMaxUnit' => 'mb', 'widthMin' => '100', 'widthMax' => '1000', 'heightMin' => '50', 'heightMax' => '500', 'filetypeAllowed' => ' JPG, png,,jpg ', 'filetypeForbidden' => 'gif, ,TIF'], ['filetypeAllowed' => 'jpg, png', 'filetypeForbidden' => 'gif, tif']],
];
$ids = [];
foreach( $full as $type => [$values, $expected] ) {
    $ids[$type] = $creates("$type mit allen Werten", $type, $values, $expected + $values);
}

// Nur das Nötigste, alles andere leer oder nicht mitgeschickt
$minimal = [
    'checkbox'    => [[], []],
    'coordinates' => [['showMap' => null, 'width' => '', 'height' => '', 'widthUnit' => null, 'mapType' => null, 'zoom' => null], ['widthUnit' => 'percent', 'mapType' => 'satellite', 'zoom' => 7]],
    'date'        => [['time' => null], []],
    'float'       => [['width' => '100', 'widthUnit' => null], ['width' => 100, 'widthUnit' => 'percent']],
    'headline'    => [[], []],
    'index'       => [['index' => [$date]], ['index' => "[$date]"]],
    'integer'     => [['width' => '100', 'widthUnit' => null], ['width' => 100, 'widthUnit' => 'percent']],
    'link'        => [['mode' => null, 'sortable' => null, 'contentContainers' => ['2']], ['mode' => 'lookup', 'containers' => '["2"]']],
    'note'        => [['note' => null], []],
    'password'    => [['width' => '100', 'widthUnit' => null], ['width' => 100, 'widthUnit' => 'percent']],
    'search'      => [['serpTitle' => '', 'serpDescription' => ''], []],
    'select'      => [['mode' => null, 'emptyOption' => null, 'selectItems' => $items], ['mode' => 'select', 'selectItems' => $items]],
    'text'        => [['width' => '100', 'widthUnit' => null, 'height' => '1', 'heightUnit' => null, 'autolink' => null], ['width' => 100, 'widthUnit' => 'percent', 'height' => 1]],
    'thumbnail'   => [['reference' => $upload, 'width' => '200', 'height' => '', 'quality' => '80', 'filetype' => null, 'mode' => null, 'keepRatio' => null, 'upscale' => null, 'background' => null, 'watermarkX' => null, 'watermarkY' => null, 'watermarkPadding' => ''], ['targetField' => $upload, 'width' => 200, 'quality' => 80, 'filetype' => 'jpg', 'mode' => 'scale', 'watermarkX' => 'center', 'watermarkY' => 'middle', 'watermarkDimensionMaxUnit' => 'percent']],
    'upload'      => [['filesizeMinUnit' => null, 'filesizeMaxUnit' => null], ['filesizeMinUnit' => 'mb', 'filesizeMaxUnit' => 'mb']],
];
foreach( $minimal as $type => [$values, $expected] ) {
    $creates("$type ohne weitere Werte", $type, $values + ['view' => null, 'edit' => null, 'hideEmpty' => null, 'readonly' => null, 'displayLabel' => null, 'comment' => '', 'note' => null, 'help' => ''], $expected + $hidden);
}

// Unbekannte Werte fallen auf den Standard zurück
$creates('coordinates mit unbekannter Auswahl', 'coordinates', ['showMap' => null, 'width' => '', 'height' => '', 'widthUnit' => 'em', 'mapType' => 'mond', 'zoom' => '23', 'displayLabel' => 'quer', 'note' => null], ['widthUnit' => 'percent', 'mapType' => 'satellite', 'zoom' => 7]);
$creates('link mit unbekannter Auswahl', 'link', ['mode' => 'embed', 'sortable' => null, 'contentContainers' => ['3', '999', '6'], 'mediaContainers' => ['1'], 'note' => null], ['mode' => 'lookup', 'containers' => '["3"]']);
$creates('select mit unbekannter Auswahl', 'select', ['mode' => 'lookup', 'emptyOption' => null, 'selectItems' => $items, 'note' => null], ['mode' => 'select', 'selectItems' => $items]);
$creates('search mit unbekannten Feldern', 'search', ['serpTitle' => '999', 'serpDescription' => $upload, 'note' => null], []);
$creates('index: fremde und ungeeignete Felder entfallen', 'index', ['index' => [$text, $upload, $field[1]['text']], 'note' => null], ['edit' => null, 'index' => "[$text]"]);
$creates('upload mit unbekannter Einheit', 'upload', ['filesizeMin' => '1', 'filesizeMinUnit' => 'gb', 'filesizeMax' => '2', 'filesizeMaxUnit' => 'gb', 'note' => null], ['filesizeMin' => 1, 'filesizeMinUnit' => 'mb', 'filesizeMax' => 2, 'filesizeMaxUnit' => 'mb']);

// Abhängigkeiten zwischen den Angaben
$plain = ['note' => null, 'width' => '100', 'widthUnit' => 'percent'];
$creates('Nur Lesezugriff gilt nur mit Bearbeiten, Ausblenden nur mit Lesen', 'date', $none + ['readonly' => 1, 'hideEmpty' => 1, 'note' => null], $hidden);
$creates('Leere Auswahl nur bei Auswahllisten', 'select', ['mode' => 'radio', 'emptyOption' => 1, 'selectItems' => $items, 'note' => null], ['mode' => 'radio', 'selectItems' => $items]);
$creates('Grenzen des Zeichenzählers nur mit Zeichenzähler', 'text', $plain + ['height' => '1', 'autolink' => null, 'counter' => null, 'counterMin' => 'x', 'counterMax' => '5'], ['width' => 100, 'widthUnit' => 'percent', 'height' => 1]);
$creates('Karte aus: Maße werden nicht geprüft', 'coordinates', ['showMap' => null, 'width' => '500', 'widthUnit' => 'percent', 'height' => '7', 'mapType' => 'map', 'zoom' => '0', 'note' => null], ['width' => 500, 'widthUnit' => 'percent', 'height' => 7, 'mapType' => 'map', 'zoom' => 0]);
$creates('Hilfetext nur aus Tags zählt als leer, Label ohne Leerzeichen', 'checkbox', ['help' => '<p> </p>', 'label' => '  Haken  ', 'note' => null], ['label' => 'Haken']);
$creates('Gleicher Feldname in einem anderen Container', 'checkbox', ['fieldname' => 'absatz', 'note' => null], ['fieldname' => 'absatz']);

/* 3. Meldungen */

$rejects('text', [
    'ohne Feldname'                 => [['fieldname' => ' '], [3]],
    'Feldname zu lang'              => [['fieldname' => $long(201)], [$tooLong('fieldname', 200)]],
    'Großbuchstaben'                => [['fieldname' => 'Neu'], [4]],
    'Sonderzeichen'                 => [['fieldname' => 'neu-1'], [4]],
    'reservierter Name'             => [['fieldname' => 'parent'], [58]],
    'vorhandener Name'              => [['fieldname' => 'text'], [5]],
    'ohne Label'                    => [['label' => ' '], [1]],
    'Label zu lang'                 => [['label' => $long(201)], [$tooLong('label', 200)]],
    'Kommentar zu lang'             => [['comment' => $long(1001)], [$tooLong('comment', 1000)]],
    'Hilfetext zu lang'             => [['help' => $long(20001)], [$tooLong('help', 20000)]],
    'mehrere Fehler in Reihenfolge' => [['fieldname' => '', 'label' => '', 'width' => '', 'height' => ''], [3, 1, 17, 53]],
    'ohne Breite'                   => [['width' => ''], [17]],
    'Breite keine Zahl'             => [['width' => '1.5'], [52]],
    'Breite über 100 %'             => [['width' => '101'], [51]],
    'Höhe 0'                        => [['height' => '0'], [53]],
    'Höhe keine Zahl'               => [['height' => 'x'], [54]],
    'Platzhalter, Prefix, Suffix'   => [['placeholder' => $long(201), 'prefix' => $long(201), 'suffix' => $long(201)], [$tooLong('placeholder', 200), $tooLong('prefix', 200), $tooLong('suffix', 200)]],
    'Eingabemaske'                  => [['mask' => '0"0'], [sprintf($lang['field']['error'][37], $lang['label']['mask'])]],
    'Zeichenzähler keine Zahl'      => [['counter' => 1, 'counterMin' => 'x', 'counterMax' => '1.5'], [55, 56]],
    'Zeichenzähler vertauscht'      => [['counter' => 1, 'counterMin' => '5', 'counterMax' => '5'], [57]],
    'Länge keine Zahl'              => [['lengthMin' => 'x', 'lengthMax' => 'y'], [24, 25]],
    'Länge vertauscht'              => [['lengthMin' => '10', 'lengthMax' => '9'], [26]],
    'Regulärer Ausdruck'            => [['regex' => '/('], [23]],
    'Regulärer Ausdruck zu lang'    => [['regex' => '/'. $long(1000) .'/'], [$tooLong('regex', 1000)]],
], ['width' => '100', 'widthUnit' => 'percent', 'height' => '1']);

$rejects('note', ['Text zu lang' => [['comment' => $long(2001)], [$tooLong('staticText', 2000)]]]);

$rejects('coordinates', [
    'ohne Maße'          => [['width' => '', 'height' => ''], [17, 21]],
    'Maße keine Zahl'    => [['width' => 'x', 'height' => 'y'], [18, 22]],
    'Breite über 100 %'  => [['width' => '101'], [19]],
], ['showMap' => 1, 'width' => '100', 'widthUnit' => 'percent', 'height' => '300']);

$numbers = [
    'ohne Breite'                 => [['width' => ''], [17]],
    'Breite keine Zahl'           => [['width' => 'x'], [52]],
    'Breite über 100 %'           => [['width' => '101'], [51]],
    'Platzhalter, Prefix, Suffix' => [['placeholder' => $long(201), 'prefix' => $long(201), 'suffix' => $long(201)], [$tooLong('placeholder', 200), $tooLong('prefix', 200), $tooLong('suffix', 200)]],
    'Grenzen keine Zahl'          => [['valueMin' => 'x', 'valueMax' => 'y'], [15, 16]],
    'Grenzen vertauscht'          => [['valueMin' => '5', 'valueMax' => '5'], [20]],
    'Regulärer Ausdruck'          => [['regex' => '/('], [23]],
    'Regulärer Ausdruck zu lang'  => [['regex' => '/'. $long(1000) .'/'], [$tooLong('regex', 1000)]],
];
$rejects('float', $numbers + [
    'Eingabemaske'            => [['mask' => '0-0'], [sprintf($lang['field']['error'][38], $lang['label']['mask'])]],
    'Dezimalstellen'          => [['decimalsView' => 'x', 'decimalsEdit' => '-1'], [77, 78]],
    'Dezimalstellen zu lang'  => [['decimalsView' => '123456', 'decimalsEdit' => '123456'], [$tooLong('decimalsView', 5), $tooLong('decimalsEdit', 5)]],
], $plain);
$rejects('integer', $numbers + [
    'Eingabemaske'            => [['mask' => '0.0'], [sprintf($lang['field']['error'][84], $lang['label']['mask'])]],
    'negativer Mindestwert'   => [['valueMin' => '-1'], [15]],
], $plain);

$rejects('index', [
    'ohne Feld'           => [[], [11]],
    'nur fremde Felder'   => [['index' => [$field[1]['text']]], [11]],
]);
$rejects('link', [
    'ohne Container'      => [['contentContainers' => null, 'mediaContainers' => null], [62]],
    'Anzahl keine Zahl'   => [['itemsMin' => 'x', 'itemsMax' => 'y'], [59, 60]],
    'Anzahl vertauscht'   => [['itemsMin' => '3', 'itemsMax' => '2'], [61]],
], ['contentContainers' => ['3']]);
$rejects('password', array_intersect_key($numbers, ['ohne Breite' => 1, 'Breite keine Zahl' => 1, 'Breite über 100 %' => 1, 'Regulärer Ausdruck' => 1, 'Regulärer Ausdruck zu lang' => 1]) + [
    'Länge keine Zahl'    => [['lengthMin' => 'x', 'lengthMax' => 'y'], [24, 25]],
    'Länge vertauscht'    => [['lengthMin' => '9', 'lengthMax' => '9'], [26]],
], $plain);
$rejects('select', [
    'ohne Werte'                => [['selectItems' => ' '], [12]],
    'ohne Gleichzeichen'        => [['selectItems' => "rot\na=b=c"], [13]],
    'Wert fehlt'                => [['selectItems' => "=Rot"], [14]],
    'Zeilen gemischt'           => [['selectItems' => "rot=\nblau"], [13, 14]],
    'Anzahl keine Zahl'         => [['itemsMin' => 'x', 'itemsMax' => 'y'], [79, 80]],
    'Anzahl vertauscht'         => [['itemsMin' => '2', 'itemsMax' => '2'], [81]],
], ['selectItems' => $items]);
$rejects('thumbnail', [
    'ohne Referenz'             => [['reference' => ''], [82]],
    'Referenz kein Upload-Feld' => [['reference' => $text], [82]],
    'ohne Maße'                 => [['width' => '', 'height' => ''], [27]],
    'Maße keine Zahl'           => [['width' => 'x', 'height' => 'y'], [28, 29]],
    'ohne Qualität'             => [['quality' => ''], [31]],
    'Qualität über 100'         => [['quality' => '101'], [32]],
    'Hintergrundfarbe'          => [['background' => 'rot'], [30]],
    'Wasserzeichen ohne Datei'  => [['watermark' => 1], [76]],
    'Wasserzeichen: Maße'       => [['watermark' => 1, 'watermarkPadding' => 'x', 'watermarkDimensionMax' => '101', 'watermarkDimensionMaxUnit' => 'percent'], [76, 34, 36]],
    'Wasserzeichen: Pixel'      => [['watermark' => 1, 'watermarkDimensionMax' => 'x', 'watermarkDimensionMaxUnit' => 'px'], [76, 35]],
], ['reference' => $upload, 'width' => '200', 'quality' => '80', 'background' => '#FFFFFF']);
$rejects('upload', [
    'Dateigröße keine Zahl'     => [['filesizeMin' => 'x', 'filesizeMax' => '1.5'], [39, 40]],
    'Dateigröße vertauscht'     => [['filesizeMin' => '1024', 'filesizeMinUnit' => 'kb', 'filesizeMax' => '1', 'filesizeMaxUnit' => 'mb'], [41]],
    'Maße keine Zahl'           => [['widthMin' => 'a', 'widthMax' => 'b', 'heightMin' => 'c', 'heightMax' => 'd'], [42, 43, 44, 45]],
    'Maße vertauscht'           => [['widthMin' => '10', 'widthMax' => '9', 'heightMin' => '5', 'heightMax' => '5'], [49, 50]],
    'Dateitypen mit Punkt'      => [['filetypeAllowed' => '.jpg', 'filetypeForbidden' => '.gif'], [46, 47]],
    'gefährlicher Dateityp'     => [['filetypeAllowed' => 'jpg, PHP'], [83]],
    'erlaubt und verboten'      => [['filetypeAllowed' => 'jpg, png', 'filetypeForbidden' => 'PNG'], [48]],
]);

/* 4. Bearbeiten */

// Unverändert abschicken ändert nichts. Mit einem Fehler zeigt das Formular die eingegebenen Werte wieder an.
foreach( $ids as $type => $id )
{
    $before = $row($id);
    $response = $edit($id);
    tCheck("$type: unverändert speichern", $response['code'] === 302 && str_ends_with($response['location'], "/fields/?id=$id") && $row($id) === $before, [$brief($response), $differs($row($id), $before)]);

    $shown = $form($request("fields/?action=edit&id=$id")['html'], 'field')['field'];
    $response = $edit($id, ['label' => '', 'comment' => 'Geändert']);
    $again = $form($response['html'], 'field')['field'] ?? [];
    tCheck("$type: Eingaben bleiben nach einem Fehler stehen", $errors($response) === [1] && $row($id) === $before && $again == ['label' => '', 'comment' => 'Geändert'] + $shown, [$errors($response), array_filter($shown, fn($value, $key) => !in_array($key, ['label', 'comment']) && ( $again[$key] ?? null ) != $value, ARRAY_FILTER_USE_BOTH)]);
}

// Alle Werte wieder leeren
foreach( $minimal as $type => [$values, $expected] ) {
    $response = $edit($ids[$type], $values + ['view' => null, 'edit' => null, 'hideEmpty' => null, 'readonly' => null, 'displayLabel' => null, 'comment' => '', 'note' => null, 'help' => '']
        + ( $type === 'upload' ? ['filetypeAllowed' => '', 'filetypeForbidden' => ''] : [] ) + array_fill_keys(array_keys($full[$type][0]), null));
    $actual = $row($ids[$type]);
    $compare("$type: Werte wieder leeren", $actual, $expected + $hidden + ['type' => $type, 'fieldname' => $actual['fieldname'], 'label' => $actual['label'], 'displayLabel' => 'row', 'widthUnit' => 'px', 'heightUnit' => 'line']);
}

// Umbenennen: Inhalte und Verknüpfungen erhalten den neuen Feldnamen
$link = $field[1]['verweis'];
$response = $edit($link, ['fieldname' => 'quelle']);
tCheck('Umbenennen: Feld, Inhalte und Verknüpfungen', $response['code'] === 302 && $row($link)['fieldname'] === 'quelle'
    && $one("SELECT GROUP_CONCAT(DISTINCT `fieldname`) FROM `cube_content` WHERE `fieldId` = $link") === 'quelle' && $one("SELECT GROUP_CONCAT(DISTINCT `fieldname`) FROM `cube_relation` WHERE `fieldId` = $link") === 'quelle', $brief($response));
tCheck('Umbenennen: geändert von', (int)$one("SELECT `changedBy` FROM `cube_fields` WHERE `id` = $link") === $ugcId && $one("SELECT `changed` FROM `cube_fields` WHERE `id` = $link") !== null);
$response = $edit($link, ['fieldname' => 'text']);
tCheck('Umbenennen in einen vorhandenen Namen', $errors($response) === [5] && $row($link)['fieldname'] === 'quelle', $errors($response));

// Hash und fremde Felder
$before = $row($link);
$post = $form($request("fields/?action=edit&id=$link")['html'], 'field');
$request("fields/?action=edit&id=$link", ['submitForm' => 1, 'hash' => 'falsch', 'field' => ['label' => 'Neu'] + $post['field']] + $post);
tCheck('Bearbeiten mit falschem Hash speichert nichts', $row($link) === $before);
$count = $one('SELECT COUNT(*) FROM `cube_fields`');
$post = $form($request('fields/?action=new&container=3&type=checkbox')['html'], 'field');
$request('fields/?action=new&container=3&type=checkbox', ['submitForm' => 1, 'hash' => 'falsch', 'field' => ['fieldname' => 'neu', 'label' => 'Neu'] + $post['field']] + $post);
tCheck('Neues Feld mit falschem Hash speichert nichts', $one('SELECT COUNT(*) FROM `cube_fields`') === $count);

/* 5. Relationen */

// Zwei Container: Im Ziel-Container entsteht das Gegenstück
$relation = ['containers' => '2', 'targetFieldname' => 'seite', 'targetLabel' => 'Seite', 'mode' => 'embed', 'note' => null];
$id = $creates('relation mit Gegenstück', 'relation', $relation + ['inherit' => 1, 'sortable' => 1, 'notEmpty' => 1, 'selectAllOption' => 1, 'emptyOption' => 1, 'itemsMin' => '1', 'itemsMax' => '3', 'subfield' => $field[2]['text'], 'readonly' => 1, 'hideEmpty' => 1],
    ['containers' => '["2"]', 'mode' => 'embed', 'inherit' => 1, 'sortable' => 1, 'notEmpty' => 1, 'selectAllOption' => 1, 'itemsMin' => 1, 'itemsMax' => 3, 'readonly' => 1, 'hideEmpty' => 1, 'targetField' => (int)$one('SELECT MAX(`id`) FROM `cube_fields`') + 2]);
$target = (int)( $row($id)['targetField'] ?? 0 );
$compare('relation: Gegenstück im Ziel-Container', $row($target), ['type' => 'relation', 'fieldname' => 'seite', 'label' => 'Seite', 'containers' => '["3"]', 'targetField' => $id, 'mode' => 'lookup', 'displayLabel' => 'row', 'widthUnit' => 'px', 'heightUnit' => 'line']);
tCheck('relation: Gegenstück gehört zum Ziel-Container', (int)$one("SELECT `containerId` FROM `cube_fields` WHERE `id` = $target") === 2);

$response = $edit($id);
tCheck('relation: unverändert speichern', $response['code'] === 302 && $row($id)['mode'] === 'embed' && $row($id)['containers'] === '["2"]', $brief($response));
$edit($target, ['mode' => 'embed', 'inherit' => 1, 'view' => 1, 'edit' => 1]);
tCheck('relation: Eingabemaske „Absätze“ nicht auf beiden Seiten', $row($target)['mode'] === 'lookup' && !isset($row($target)['inherit']), $row($target));
tCheck('relation: Ein Feld in der Eingabemaske blendet das Gegenstück dort aus', isset($row($target)['edit']) && !isset($row($id)['edit']), [$row($target), $row($id)]);
$edit($id, ['edit' => null]);
tCheck('relation: Ein ausgeblendetes Feld ändert das Gegenstück nicht', isset($row($target)['edit']));
$edit($id, ['mode' => 'select', 'emptyOption' => 1, 'subfield' => $field[2]['text'], 'sortable' => 1, 'inherit' => 1]);
tCheck('relation: Auswahlliste mit leerer Auswahl und Unterfeld, ohne Sortieren und Vererben', array_intersect_key($row($id), ['mode' => 1, 'emptyOption' => 1, 'subfield' => 1, 'sortable' => 1, 'inherit' => 1]) == ['mode' => 'select', 'emptyOption' => '1', 'subfield' => (string)$field[2]['text']], $row($id));
$edit($id, ['containers' => '1', 'subfield' => $field[1]['text'], 'mode' => 'radio']);
tCheck('relation: Ziel-Container bleibt, fremdes Unterfeld entfällt', $row($id)['containers'] === '["2"]' && !isset($row($id)['subfield']), $row($id));

// Mit sich selbst: kein zweites Feld
$count = $one('SELECT COUNT(*) FROM `cube_fields`');
$self = $creates('relation mit sich selbst', 'relation', ['containers' => '3', 'mode' => 'embed', 'targetFieldname' => '', 'targetLabel' => '', 'subfield' => $text, 'sortable' => 1, 'emptyOption' => null, 'selectAllOption' => null, 'note' => null], ['containers' => '["3"]', 'mode' => 'lookup', 'sortable' => 1, 'subfield' => $text, 'targetField' => (int)$one('SELECT MAX(`id`) FROM `cube_fields`') + 1]);
tCheck('relation mit sich selbst: nur ein Feld, verweist auf sich', (int)$one('SELECT COUNT(*) FROM `cube_fields`') === $count + 1 && (int)$row($self)['targetField'] === $self);
$edit($self, ['edit' => 1]);
tCheck('relation mit sich selbst: bleibt in der Eingabemaske', isset($row($self)['edit']));

$rejects('relation', [
    'Gegenstück ohne Angaben'     => [['targetFieldname' => '', 'targetLabel' => ''], [66, 70]],
    'Gegenstück zu lang'          => [['targetFieldname' => $long(201), 'targetLabel' => $long(201)], [sprintf($lang['field']['error'][67], $lang['label']['targetFieldname'], 200), sprintf($lang['field']['error'][71], 200)]],
    'Gegenstück mit Sonderzeichen' => [['targetFieldname' => 'Neu'], [68]],
    'Gegenstück reserviert'       => [['targetFieldname' => 'title'], [69]],
    'Gegenstück vorhanden'        => [['targetFieldname' => 'eltern'], [72]],
    'Anzahl keine Zahl'           => [['itemsMin' => 'x', 'itemsMax' => 'y'], [63, 64]],
    'Anzahl vertauscht'           => [['itemsMin' => '2', 'itemsMax' => '1'], [65]],
], ['containers' => '2', 'targetFieldname' => 'gegen', 'targetLabel' => 'Gegen']);

// Ziel-Container fehlt oder ist ungültig
$rejects('relation', [
    'ohne Ziel-Container'         => [['containers' => null], [87]],
    'unbekannter Ziel-Container'  => [['containers' => '999'], [87]],
    'gar keine Angaben'           => [['containers' => '', 'targetFieldname' => '', 'targetLabel' => ''], [87, 66, 70]],
], ['targetFieldname' => 'gegen', 'targetLabel' => 'Gegen']);
$response = $new('relation', ['fieldname' => 'neu', 'label' => 'Neu', 'containers' => '999', 'targetFieldname' => 'gegen', 'targetLabel' => 'Gegen']);
$again = $form($response['html'], 'field')['field'] ?? [];
tCheck('relation ohne Ziel-Container: Eingaben bleiben stehen, Unterfelder zur Auswahl', array_intersect_key($again, ['fieldname' => 1, 'label' => 1, 'targetFieldname' => 1, 'targetLabel' => 1]) == ['fieldname' => 'neu', 'label' => 'Neu', 'targetFieldname' => 'gegen', 'targetLabel' => 'Gegen'] && str_contains($response['html'], 'name="field[subfield]"') && str_contains($response['html'], '</html>'), $again);

// Gegenstück fehlt
$lost = $add($container, 'relation', 'verloren', ['containers' => '["2"]', 'mode' => 'lookup']);
$before = $row($lost);
$response = $edit($lost, ['label' => 'Neu', 'mode' => 'select']);
tCheck('relation ohne Gegenstück: Meldung, nichts gespeichert, Eingaben bleiben stehen', $response['code'] === 200 && $errors($response) === [88] && $row($lost) === $before && ( $form($response['html'], 'field')['field']['label'] ?? '' ) === 'Neu' && str_contains($response['html'], '</html>'), [$brief($response), $errors($response)]);
$response = $request("fields/?id=$lost");
tCheck('relation ohne Gegenstück: Lesen-Ansicht', $response['code'] === 200 && str_contains($response['html'], '</html>'), $brief($response));

/* 6. Systemfelder */

$system = [
    'createdBy' => $add($container, 'text', 'createdBy'),
    'created'   => $add($container, 'date', 'created', ['time' => 1]),
    'file'      => $add(6, 'upload', 'file', ['notEmpty' => 1]),
];
$system['preview'] = $add(6, 'thumbnail', 'preview', ['targetField' => $system['file'], 'width' => 300, 'height' => 200, 'mode' => 'crop', 'filetype' => 'jpg', 'quality' => 70, 'background' => '#FFFFFF', 'keepRatio' => 1]);
$base = ['label' => 'Neu', 'displayLabel' => 'col', 'view' => 1, 'edit' => 1, 'heightUnit' => 'line'];

$edit($title, ['fieldname' => 'anders', 'label' => 'Neu', 'displayLabel' => 'col', 'width' => '90', 'widthUnit' => 'percent', 'height' => '1', 'autolink' => null, 'note' => null]);
$compare('Systemfeld title: Name bleibt, Einstellungen änderbar', $row($title), $base + ['type' => 'text', 'fieldname' => 'title', 'width' => 90, 'widthUnit' => 'percent', 'height' => 1]);
$edit($field[$container]['url'], ['label' => 'Neu', 'displayLabel' => 'col', 'width' => '90', 'widthUnit' => 'percent', 'height' => '1', 'autolink' => null, 'note' => null, 'notEmpty' => null, 'unique' => null]);
$compare('Systemfeld url: immer Pflicht und einzigartig', $row($field[$container]['url']), $base + ['type' => 'text', 'fieldname' => 'url', 'width' => 90, 'widthUnit' => 'percent', 'height' => 1, 'notEmpty' => 1, 'unique' => 1]);
foreach( ['workflow' => [], 'template' => ['emptyOption' => 1]] as $fieldname => $kept ) {
    $response = $edit($field[$container][$fieldname], ['label' => 'Neu', 'displayLabel' => 'col', 'mode' => 'radio', 'selectItems' => 'x', 'emptyOption' => null, 'notEmpty' => 1, 'note' => null]);
    $compare("Systemfeld $fieldname: Auswahl bleibt unverändert", $row($field[$container][$fieldname]), $base + $kept + ['type' => 'select', 'fieldname' => $fieldname, 'mode' => 'select', 'notEmpty' => 1, 'widthUnit' => 'px']);
}
$edit($system['createdBy'], ['label' => 'Neu', 'displayLabel' => 'col', 'readonly' => null, 'width' => '5', 'note' => 'x']);
$compare('Systemfeld createdBy: nur Label und Anzeige', $row($system['createdBy']), $base + ['type' => 'text', 'fieldname' => 'createdBy', 'widthUnit' => 'px']);
$edit($system['created'], ['label' => 'Neu', 'displayLabel' => 'col', 'readonly' => null, 'time' => 1, 'note' => null]);
$compare('Systemfeld created: immer nur lesbar', $row($system['created']), $base + ['type' => 'date', 'fieldname' => 'created', 'time' => 1, 'readonly' => 1, 'widthUnit' => 'px']);
$edit($system['file'], ['label' => 'Neu', 'displayLabel' => 'col', 'notEmpty' => null, 'filetypeAllowed' => 'png', 'note' => null]);
$compare('Systemfeld file: bleibt Pflicht, Dateitypen änderbar', $row($system['file']), $base + ['type' => 'upload', 'fieldname' => 'file', 'notEmpty' => 1, 'filetypeAllowed' => 'png', 'filesizeMinUnit' => 'mb', 'filesizeMaxUnit' => 'mb', 'widthUnit' => 'px']);
$response = $edit($system['preview'], ['label' => 'Neu', 'displayLabel' => 'col', 'width' => '5', 'quality' => '1', 'mode' => 'fill', 'rebuild' => 1]);
$compare('Systemfeld preview: Bildeinstellungen bleiben', $row($system['preview']), $base + ['type' => 'thumbnail', 'fieldname' => 'preview', 'targetField' => $system['file'], 'width' => 300, 'height' => 200, 'mode' => 'crop', 'filetype' => 'jpg', 'quality' => 70, 'background' => '#FFFFFF', 'keepRatio' => 1, 'widthUnit' => 'px']);
$shown = $form($request('fields/?action=edit&id='. $system['preview'])['html'], 'field')['field'];
$response = $edit($system['preview'], ['label' => '']);
$again = $form($response['html'], 'field')['field'] ?? [];
tCheck('Systemfeld preview: Eingaben bleiben nach einem Fehler stehen', $errors($response) === [1] && $again == ['label' => ''] + $shown, [$errors($response), $again, $shown]);
tCheck('Systemfeld preview: kein Auftrag zum Neuerzeugen', (int)$one('SELECT COUNT(*) FROM `cube_job`') === 0);

/* 7. Vorschaubilder: neu erzeugen und Wasserzeichen */

$edit($ids['thumbnail'], ['rebuild' => 1]);
tCheck('Vorschaubilder neu erzeugen: Auftrag angelegt', $pdo->query('SELECT `clientId`, `containerId`, `fieldId` FROM `cube_job`')->fetchAll(PDO::FETCH_NUM) === [[$clientId, $container, $ids['thumbnail']]]);
$session = implode('', array_map('file_get_contents', glob(T_WORK .'tmp/sess_*')));
tCheck('Vorschaubilder neu erzeugen: Fenster für dieses Feld freigegeben', str_contains($session, 'rebuildThumbnail|'. serialize([$container => [$ids['thumbnail'] => 1]])), substr($session, (int)strpos($session, 'rebuildThumbnail'), 100));

$png = T_WORK .'zeichen.PNG';
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
file_put_contents(T_WORK .'zeichen.svg', '<svg/>');
file_put_contents(T_WORK .'gross.png', str_repeat('x', 5242881));
$files = fn() => array_map(fn($path) => substr($path, strlen($site .'media/')), glob($site ."media/$clientId/$container/watermark_*"));
$mark = ['reference' => $upload, 'width' => '200', 'height' => '', 'quality' => '80', 'background' => '#FFFFFF', 'watermark' => 1, 'watermarkX' => 'right', 'watermarkY' => 'bottom', 'watermarkPadding' => '3', 'watermarkDimensionMax' => '50', 'watermarkDimensionMaxUnit' => 'percent', 'keepRatio' => 1, 'note' => null];
foreach( ['zeichen.svg' => 75, 'gross.png' => 74] as $file => $code ) {
    $response = $new('thumbnail', $mark + ['fieldname' => 'neu', 'label' => 'Neu'], T_WORK . $file);
    tCheck("Wasserzeichen $file: Meldung $code", $errors($response) === [$code] && $files() === [], [$errors($response), $brief($response)]);
}
$response = $new('thumbnail', $mark + ['fieldname' => 'marke', 'label' => 'Marke'], $png);
$id = (int)$one("SELECT `id` FROM `cube_fields` WHERE `fieldname` = 'marke'");
$first = $row($id)['watermarkFile'] ?? '';
$compare('Wasserzeichen: neues Feld', $row($id), ['type' => 'thumbnail', 'fieldname' => 'marke', 'label' => 'Marke', 'view' => 1, 'displayLabel' => 'row', 'widthUnit' => 'px', 'heightUnit' => 'line', 'targetField' => $upload, 'width' => 200, 'quality' => 80, 'filetype' => 'jpg', 'mode' => 'scale', 'keepRatio' => 1, 'background' => '#FFFFFF',
    'watermark' => 1, 'watermarkX' => 'right', 'watermarkY' => 'bottom', 'watermarkPadding' => 3, 'watermarkDimensionMax' => 50, 'watermarkDimensionMaxUnit' => 'percent', 'watermarkFile' => $first]);
tCheck('Wasserzeichen: Datei gespeichert', preg_match("~^$clientId/$container/watermark_{$id}_[0-9a-f]{20}\\.png$~", $first) && $files() === [$first] && file_get_contents($site ."media/$first") === file_get_contents($png), [$first, $files()]);
$edit($id, ['label' => 'Marke 2']);
tCheck('Wasserzeichen: bleibt beim Speichern ohne neue Datei', $row($id)['label'] === 'Marke 2' && $row($id)['watermarkFile'] === $first && $files() === [$first]);
rename($site ."media/$first", T_WORK .'weg.png');
$response = $edit($id);
tCheck('Wasserzeichen: fehlende Datei wird verlangt', $errors($response) === [76], $errors($response));
rename(T_WORK .'weg.png', $site ."media/$first");
rename($site .'media', $site .'media_weg');
$response = $edit($id);
rename($site .'media_weg', $site .'media');
tCheck('Wasserzeichen: Medien-Verzeichnis fehlt', $errors($response) === [33, 73], $errors($response));

// Der Dateiname hängt an der Sekunde
while( substr(sha1((string)time()), 0, 20) === substr($first, -24, 20) ) {
    usleep(50000);
}
$edit($id, [], $png);
$second = $row($id)['watermarkFile'];
tCheck('Wasserzeichen: neue Datei ersetzt die alte', $second !== $first && $files() === [$second], [$first, $second, $files()]);
$edit($id, ['watermark' => null]);
tCheck('Wasserzeichen: ausschalten entfernt es am Feld', !isset($row($id)['watermarkFile']) && !isset($row($id)['watermark']), $row($id));
tCheck('Wasserzeichen: ausschalten löscht die Datei', $files() === [], $files());

/* 8. Aktionen */

$creates('action', 'action', ['note' => null, 'view' => 1, 'hideEmpty' => 1, 'action' => ['buttonLabel' => ' Holen ', 'url' => 'https://example.test/', 'method' => 'GET', 'headers' => "X-A: 1\n\nX-B: 2", 'timeout' => '20', 'sourceFields' => [$title, $upload], 'response' => 'single', 'mappings' => [['key' => '', 'fieldId' => $text, 'condition' => 'equals', 'values' => "a\nb", 'position' => 'after', 'separator' => '\n']]]],
    ['view' => null, 'action' => json_encode(['buttonLabel' => 'Holen', 'url' => 'https://example.test/', 'method' => 'GET', 'headers' => ['X-A: 1', 'X-B: 2'], 'timeout' => 20, 'sourceFields' => [$title], 'response' => 'single', 'mappings' => [['key' => '', 'fieldId' => $text, 'condition' => 'equals', 'values' => ['a', 'b'], 'position' => 'after', 'separator' => "\n"]]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
$mapping = [['key' => 'a', 'fieldId' => $text]];
$rejects('action', [
    'ohne Angaben'              => [['action' => []], ['a1', 'a5']],
    'URL, Header, Wartezeit'    => [['action' => ['url' => 'ftp://example.test/', 'headers' => 'kaputt', 'timeout' => '61', 'mappings' => $mapping]], ['a1', 'a4', 'a3']],
    'mehrere Werte ohne Schlüssel' => [['action' => ['url' => 'https://example.test/', 'timeout' => '10', 'response' => 'multiple', 'mappings' => [['key' => '', 'fieldId' => $text]]]], ['a6']],
]);

/* 9. Grenzwerte: 0 und große Zahlen */

$id = $creates('Grenzwerte 0 bei Kommazahlen', 'float', $plain + ['valueMin' => '-5', 'valueMax' => ' 0 '], ['width' => 100, 'widthUnit' => 'percent', 'valueMin' => -5, 'valueMax' => 0]);
$html = $request("fields/?action=edit&id=$id")['html'];
tCheck('Grenzwert 0 steht im Formular und bleibt beim Speichern', $form($html, 'field')['field']['valueMax'] === '0' && $edit($id)['code'] === 302 && $row($id)['valueMax'] === '0', $row($id));
$edit($id, ['valueMin' => '', 'valueMax' => ' ']);
tCheck('Leere Grenzwerte bleiben leer', !isset($row($id)['valueMin']) && !isset($row($id)['valueMax']), $row($id));
$id = $creates('Grenzwerte 0 bei Ganzzahlen', 'integer', $plain + ['valueMin' => '0', 'valueMax' => '5'], ['width' => 100, 'widthUnit' => 'percent', 'valueMin' => 0, 'valueMax' => 5]);
$creates('Große Grenzwerte bleiben genau', 'integer', $plain + ['valueMax' => '123456789'], ['width' => 100, 'widthUnit' => 'percent', 'valueMax' => '123456789']);
$rejects('float', ['0 und 0' => [['valueMin' => '0', 'valueMax' => '0'], [20]], 'höchstens 0, mindestens 1' => [['valueMin' => '1', 'valueMax' => '0'], [20]]], $plain);
$rejects('integer', ['0 und 0' => [['valueMin' => '0', 'valueMax' => '0'], [20]]], $plain);

/* 10. Datenbankfehler */

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', $log));

// In der Kopie scheitert beim Prüfen und Speichern eines Felds die Datenbankanweisung mit der Nummer aus failat.txt, der Commit zählt mit
file_put_contents($site .'admin/include/testpdo.php', <<<'PHP'
<?php
function testStep(string $sql): void
{
    static $step = 0;
    $calls = array_map(fn($call) => ( $call['class'] ?? '' ) .'::'. $call['function'], debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS));
    if( in_array('Cube\Field\FieldController::choices', $calls) && is_file(__DIR__ .'/failchoices.txt') ) {
        throw new PDOException('TESTFEHLER');
    }
    if( in_array('Cube\Field\FieldService::save', $calls) && ++$step === (int)@file_get_contents(__DIR__ .'/failat.txt') ) {
        file_put_contents(__DIR__ .'/failed.txt', $sql);
        throw new PDOException('TESTFEHLER');
    }
}
class TestStatement extends PDOStatement
{
    protected function __construct() {}
    public function execute(?array $params = null): bool { testStep($this->queryString); return parent::execute($params); }
}
class TestPDO extends PDO
{
    public function commit(): bool { testStep('COMMIT'); return parent::commit(); }
}
PHP);
$ini = file_get_contents($site .'admin/include/ini.php');
$ini = preg_replace('/\$pdo = new PDO\(/', "include_once __DIR__ .'/testpdo.php';\n    \$pdo = new TestPDO(", $ini, 1, $replaced);
file_put_contents($site .'admin/include/ini.php', preg_replace('/(new TestPDO\(.*?\);)/s', "$1\n    \$pdo->setAttribute(PDO::ATTR_STATEMENT_CLASS, ['TestStatement']);", $ini, 1, $added));
tCheck('Testaufbau: Datenbankfehler auslösen', $replaced === 1 && $added === 1);

// Jeden Schritt einmal scheitern lassen: Meldung, Eingaben noch da, nichts gespeichert, Dateien unverändert.
// Erst wenn kein Schritt mehr übrig ist, wird gespeichert. Rückgabe: letzte Antwort.
$fails = function(string $label, callable $save) use ( $pdo, $site, $files, $errors, $form, &$formCache, &$formReuse ): array
{
    $state = fn() => [$pdo->query('CHECKSUM TABLE `cube_fields`, `cube_content`, `cube_relation`, `cube_job`')->fetchAll(), $files()];
    $before = $state();
    $wrong = $steps = $formCache = [];
    $formReuse = true;
    for( $step = 1; $step <= 30; $step++ )
    {
        @unlink($site .'admin/include/failed.txt');
        file_put_contents($site .'admin/include/failat.txt', $step);
        $response = $save();
        unlink($site .'admin/include/failat.txt');
        if( !is_file($site .'admin/include/failed.txt') ) {
            break;
        }
        $steps[] = $sql = file_get_contents($site .'admin/include/failed.txt');
        if( $response['code'] !== 200 || $errors($response) !== [86] || ( $form($response['html'], 'field')['field']['label'] ?? '' ) !== 'Geändert' || $state() !== $before ) {
            $wrong[] = [substr($sql, 0, 150), $response['code'], $errors($response), $state() === $before];
        }
    }
    $formReuse = false;
    tCheck("Datenbankfehler, $label: gemeldet, nichts verändert", !$wrong && count($steps) >= 2 && end($steps) === 'COMMIT', $wrong ?: $steps);
    tCheck("Datenbankfehler, $label: danach wird gespeichert", $response['code'] === 302 && $state() !== $before, [$response['code'], $errors($response)]);
    return $response;
};

$changed = ['label' => 'Geändert'];
foreach( $ids + ['relation' => $self] as $type => $id ) {
    $fails("$type bearbeiten", fn() => $edit($id, $changed + ( ['thumbnail' => ['rebuild' => 1], 'search' => ['serpTitle' => '', 'serpDescription' => '']][$type] ?? [] )));
}
$fails('Systemfeld bearbeiten', fn() => $edit($system['file'], $changed));
$fails('relation bearbeiten', fn() => $edit($target, $changed + ['edit' => 1, 'subfield' => $text, 'mode' => 'select']));
tCheck('Datenbankfehler, relation: Unterfeld nicht verloren', ( $row($target)['subfield'] ?? '' ) === (string)$text, $row($target));

$fails('neues Feld', fn() => $new('checkbox', $changed + ['fieldname' => 'neu1']));
$fails('neuer Index', fn() => $new('index', $changed + ['fieldname' => 'neu2', 'index' => [$text]]));
$fails('neue Relation', fn() => $new('relation', $changed + ['fieldname' => 'neu3', 'containers' => '2', 'targetFieldname' => 'gegen', 'targetLabel' => 'Gegen']));
$fails('neues Feld mit Wasserzeichen', fn() => $new('thumbnail', $changed + ['fieldname' => 'neu4'] + $mark, $png));

$id = (int)$one("SELECT `id` FROM `cube_fields` WHERE `fieldname` = 'neu4'");
$old = $row($id)['watermarkFile'];
while( substr(sha1((string)time()), 0, 20) === substr($old, -24, 20) ) {
    usleep(50000);
}
$fails('Wasserzeichen ersetzen', fn() => $edit($id, $changed, $png));
tCheck('Wasserzeichen ersetzen: alte Datei erst nach dem Speichern gelöscht', !in_array($old, $files()) && in_array($row($id)['watermarkFile'], $files()), $files());
$fails('Wasserzeichen ausschalten', fn() => $edit($id, $changed + ['watermark' => null]));

/* 11. Länge in Zeichen, nicht in Byte, und Systemfeld preview */

$creates('Label mit 200 Umlauten', 'checkbox', ['note' => null, 'label' => str_repeat('ä', 200)], ['label' => str_repeat('ä', 200)]);
$rejects('checkbox', ['201 Umlaute' => [['label' => str_repeat('ä', 201)], [$tooLong('label', 200)]]]);
$fails('Systemfeld preview bearbeiten', fn() => $edit($system['preview'], $changed));

// Lässt sich nicht lesen, was zur Auswahl steht, darf das Speichern nichts davon verlieren
$ids += ['relation' => $self, 'action' => (int)$one("SELECT MAX(`id`) FROM `cube_fields` WHERE `type` = 'action'")];
foreach( ['action', 'index', 'link', 'relation', 'search', 'thumbnail'] as $type ) {
    $formCache = [];
    $formReuse = true;
    $edit($ids[$type], ['label' => 'Vorher']);
    touch($site .'admin/include/failchoices.txt');
    $response = $edit($ids[$type], ['label' => 'Verloren']);
    unlink($site .'admin/include/failchoices.txt');
    $formReuse = false;
    tCheck("Auswahl nicht lesbar, $type: gemeldet, nichts verändert", $response['code'] === 200 && $errors($response) === [86] && $row($ids[$type])['label'] === 'Vorher', [$response['code'], $errors($response), $row($ids[$type])]);
}

$log = tLog('/PDO error Cube.*: TESTFEHLER/');
tCheck('Sonst keine PHP-Meldungen', !$log, implode(' | ', array_unique(array_map(fn($line) => substr($line, 22), $log))));
tDone();