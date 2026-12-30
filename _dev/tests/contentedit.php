<?php

/* cbContentEdit(): HTML der Bearbeiten-Maske je Feldtyp, Zeichen für Zeichen mit contentedit.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\contentedit.php neu
// schreibt contentedit.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.

include __DIR__ .'/contentsetup.php';
include_once C_BACKEND_PATH .'function/function.cbContentEdit.php';

// cbContentEdit() aufrufen; Rückgabe: HTML und dahinter alle PHP- und Datenbankmeldungen
$render = function(array $structure, array $fields, array $content, array $options = []) use ( $lang, $pdo, $admin, &$messages ): string
{
    $_SESSION = ( $options['session'] ?? [] ) + ['dateFormat' => 'd.m.Y', 'sessionId' => 'test'];
    $_POST = $options['post'] ?? [];
    $messages = [];
    file_put_contents(T_WORK .'php.log', '');

    $html = cbContentEdit($lang, $pdo, $options['permission'] ?? $admin, $options['timeFormat'] ?? 'H:i', array_key_exists('postId', $options) ? $options['postId'] : '50', $options['zone'] ?? 'content',
        ['id' => 1, 'type' => 'content'], $structure, $fields, $content, $options['path'] ?? '', $options['param'] ?? ['action' => 'edit'], $options['errors'] ?? null, $options['extraTab'] ?? []);

    return tFieldHtml($html);
};

$cases = [];

// Fall mit eigener Struktur: Tabs, Reihen, Blöcke
$page = function(string $name, array $structure, array $fields, array $content = [], array $options = []) use ( &$cases, $render ): void {
    $cases[$name] = $render($structure, $fields, $content, $options);
};

// Fall mit einem einzelnen Feld (ID 10). Der immer gleiche Rahmen wird weggelassen. Danach dasselbe noch einmal
// in einem Absatz, davon stehen nur die abweichenden Zeilen im Vergleich.
$frame = ["                                <div class=\"card-body\">\n                                    <div class=\"card-fieldset _tab-a\"><!-- Tab ID: a -->\n", "                                    </div>\n                                </div><!--card-body-->"];
$case = function(string $name, array $settings, ?array $value = null, array $options = []) use ( &$cases, $render, $base, $frame ): void
{
    $field = $settings + $base;
    $postId = array_key_exists('postId', $options) ? (string)$options['postId'] : '50';
    $results = [];

    foreach( ['', '|8|new-1'] as $path ) {
        $html = $render(['tabs' => ['a' => 'Inhalt'], 'fieldsets' => ['a' => ['rows' => [['headline' => null, 'blocks' => [[10]]]]]]], [10 => $field], ( $value === null ? [] : [$postId => [10 => $value]] ) + ( $options['content'] ?? [] ), ['path' => $path] + $options);
        [$before, $rest] = array_pad(explode($frame[0], $html, 2), 2, '');
        $position = strrpos($rest, $frame[1]);
        if( $before !== '' || $position === false ) {
            tCheck("$name: Rahmen", false, $html);
            tDone();
        }
        $results[] = rtrim(substr($rest, 0, $position) . ltrim(substr($rest, $position + strlen($frame[1]))));
    }

    [$lines, $embedded] = array_map(fn($text) => explode("\n", $text), $results);
    $cases[$name] = $results[0] ."\n--- im Absatz: ". ( $results[0] === $results[1] ? 'gleich' : (
        count($lines) === count($embedded) ? "abweichende Zeilen\n". implode("\n", array_map(fn($line) => trim($embedded[$line]), array_keys(array_diff_assoc($embedded, $lines)))) : "anderer Aufbau\n". $results[1]
    ) );
};

/* 1. Rahmen: Tabs, Reihen, Blöcke */

$text = ['type' => 'text', 'height' => 1, 'width' => 100, 'widthUnit' => 'percent'];
$fields = [];
foreach( [11, 12, 13] as $id ) {
    $fields[$id] = ['id' => $id, 'label' => "Feld $id"] + $text + $base;
}
$rows = fn(array ...$blocks) => ['rows' => [['headline' => null, 'blocks' => $blocks]]];
$tabs = ['tabs' => ['a' => 'Erster & Tab', 'b' => 'Zweiter'], 'fieldsets' => ['a' => $rows([11]), 'b' => $rows([12])]];
$tabId = fn(string $id, string $path = '') => md5(serialize('aid:50___path:'. $path .'___tabId:'. $id));
$active = fn(string $tab) => ['session' => ['content' => [1 => [50 => ['tab' => $tab]]]]];
$extraTab = ['extraTab' => ['name' => 'Zusatz & Tab', 'html' => "ZUSATZ\n"]];

$page('Rahmen: ein Tab', ['tabs' => ['a' => 'Inhalt'], 'fieldsets' => ['a' => $rows([11, 12])]], $fields);
$page('Rahmen: ein Tab, neuer Beitrag', ['tabs' => ['a' => 'Inhalt'], 'fieldsets' => ['a' => $rows([11])]], $fields, [], ['postId' => null]);
$page('Rahmen: Überschriften und Blöcke', ['tabs' => ['a' => 'Inhalt'], 'fieldsets' => ['a' => ['rows' => [['headline' => 'Reihe & 1', 'blocks' => [[11], ['comment' => 'Hinweis', 0 => 12, 1 => 13]]], ['headline' => '', 'blocks' => [[13]]], ['blocks' => []]]]]], $fields);
$page('Rahmen: zwei Tabs', $tabs, $fields);
$page('Rahmen: zwei Tabs, zweiter offen', $tabs, $fields, [], $active($tabId('b')));
$page('Rahmen: zwei Tabs, erster offen', $tabs, $fields, [], $active($tabId('a')));
$page('Rahmen: zwei Tabs, offener Tab gelöscht', $tabs, $fields, [], $active('weg'));
$page('Rahmen: zwei Tabs im Absatz, Medien', $tabs, $fields, [], ['path' => '|8|50', 'zone' => 'media', 'session' => ['media' => [1 => [50 => ['tab' => $tabId('b', '|8|50')]]]]]);
$page('Rahmen: zusätzlicher Tab', ['tabs' => ['a' => 'Inhalt'], 'fieldsets' => ['a' => $rows([11])]], $fields, [], $extraTab);
$page('Rahmen: zusätzlicher Tab offen', ['tabs' => ['a' => 'Inhalt'], 'fieldsets' => ['a' => $rows([11])]], $fields, [], $extraTab + $active($tabId('extraTab')));
$page('Rahmen: zwei Tabs und zusätzlicher Tab', $tabs, $fields, [], $extraTab);
$page('Rahmen: zwei Tabs und zusätzlicher Tab, zweiter offen', $tabs, $fields, [], $extraTab + $active($tabId('b')));
$page('Rahmen: zwei Tabs und zusätzlicher Tab, offener Tab gelöscht', $tabs, $fields, [], $extraTab + $active('weg'));
$page('Rahmen: ein Tab, offener Tab gelöscht', ['tabs' => ['a' => 'Inhalt'], 'fieldsets' => ['a' => $rows([11])]], $fields, [], $active('weg'));
$page('Rahmen: Tab ohne Felder', ['fieldsets' => ['a' => $rows([11]), 'b' => ['rows' => []]]] + $tabs, $fields);
$page('Rahmen: Zahl als Tab-ID, zwei Fieldsets', ['tabs' => [0 => 'Null', 7 => 'Sieben'], 'fieldsets' => [0 => $rows([11]) + ['mehr' => $rows([12])['rows']], 7 => $rows([13])]], $fields);
$page('Rahmen: ohne Struktur', [], []);
$page('Rahmen: ohne Struktur, zusätzlicher Tab', [], [], [], $extraTab);

/* 2. Überschrift, Text, Aktion, Index und die gemeinsamen Teile aller Felder */

$case('Überschrift', ['type' => 'headline']);
$case('Statischer Text', ['type' => 'note', 'note' => '<p>Text <b>fett</b> <script>x</script><u>u</u></p>']);
$case('Statischer Text leer', ['type' => 'note']);
$case('Index', ['type' => 'index']);
$case('Unbekannter Typ', ['type' => 'thumbnail', 'readonly' => 1]);

// Das Skript kommt nur mit der ersten Aktion einer Seite
$case('Aktion mit Skript', ['type' => 'action', 'note' => 'Hinweis & mehr', 'help' => '<p>Hilfe</p>', 'action' => '{"buttonLabel":"Los & weiter"}'], null, ['zone' => 'media']);
$case('Aktion ohne Einstellungen', ['type' => 'action', 'displayLabel' => 'col']);

$case('Label: Spalte, Hinweis, Hilfe', ['displayLabel' => 'col', 'note' => 'Hinweis & <i>', 'help' => '<p onclick="x">Hilfe <script>x</script></p>'] + $text);
$case('Label: Pflichtfeld mit Fehler', ['notEmpty' => 1] + $text, ['content' => '', 'error' => 1]);
$case('Label: nur lesen mit Hinweis', ['readonly' => 1, 'note' => 'Hinweis', 'help' => 'Hilfe', 'notEmpty' => 1] + $text, ['content' => 'x']);
foreach( ['checkbox', 'coordinates', 'date', 'float', 'integer', 'password', 'upload'] as $type ) {
    $case("Label: Pflichtfeld $type", ['type' => $type, 'notEmpty' => 1, 'note' => 'Hinweis', 'width' => 100, 'height' => 1]);
}

/* 3. Checkbox */

foreach( ['' => [], ' cachedrop' => ['fieldname' => 'cachedrop']] as $name => $settings ) {
    $case("Checkbox$name aus", $settings + ['type' => 'checkbox']);
    $case("Checkbox$name an", $settings + ['type' => 'checkbox'], ['content' => 1]);
    $case("Checkbox$name Vorgabe, neu", $settings + ['type' => 'checkbox', 'default' => 1], null, ['param' => ['action' => 'new'], 'postId' => null]);
    $case("Checkbox$name Vorgabe, bearbeiten", $settings + ['type' => 'checkbox', 'default' => 1]);
    $case("Checkbox$name Vorgabe, abgewählt", $settings + ['type' => 'checkbox', 'default' => 1], ['content' => 0]);
    $case("Checkbox$name abgeschickt, an", $settings + ['type' => 'checkbox'], ['content' => 1], ['post' => ['submitForm' => 1]]);
    $case("Checkbox$name abgeschickt, aus", $settings + ['type' => 'checkbox', 'default' => 1], null, ['post' => ['submitForm' => 1]]);
}
$case('Checkbox lesen, an', ['type' => 'checkbox', 'readonly' => 1], ['content' => 1]);
$case('Checkbox lesen, aus', ['type' => 'checkbox', 'readonly' => 1]);

/* 4. Koordinaten, Datum */

$map = ['type' => 'coordinates', 'showMap' => 1, 'mapType' => 'map', 'zoom' => 9, 'width' => 80, 'widthUnit' => 'percent', 'height' => 300];
$place = ['lat' => '52.5', 'lng' => '-13.25'];
$case('Koordinaten', ['type' => 'coordinates'], $place);
$case('Koordinaten leer', ['type' => 'coordinates']);
$case('Koordinaten Karte', $map, $place);
$case('Koordinaten Karte Satellit, leer', ['mapType' => 'satellite', 'widthUnit' => 'px', 'zoom' => null] + $map);
$case('Koordinaten Fehler', ['type' => 'coordinates'], ['lat' => '9"5', 'lng' => 'x"y', 'error' => 1]);
$case('Koordinaten Karte mit Zoom', $map, $place + ['zoom' => '1"2']);
$case('Koordinaten lesen', ['type' => 'coordinates', 'readonly' => 1], $place);
$case('Koordinaten lesen, leer', ['type' => 'coordinates', 'readonly' => 1], ['lat' => ' ', 'lng' => '']);
$case('Koordinaten lesen, Karte', ['readonly' => 1] + $map, $place);
$case('Koordinaten lesen, Karte Satellit', ['readonly' => 1, 'mapType' => 'satellite', 'widthUnit' => 'px'] + $map, $place);

$date = ['content' => ['date' => '2026-03-09', 'time' => '14:05:00']];
$case('Datum', ['type' => 'date'], $date);
$case('Datum leer', ['type' => 'date', 'time' => 1]);
$case('Datum mit Zeit', ['type' => 'date', 'time' => 1], $date);
$case('Datum ohne Zeitwert', ['type' => 'date', 'time' => 1], ['content' => ['date' => '', 'time' => '']]);
$case('Datum lesen', ['type' => 'date', 'readonly' => 1], $date);
$case('Datum lesen, leer', ['type' => 'date', 'readonly' => 1]);
$case('Datum lesen, mit Zeit', ['type' => 'date', 'readonly' => 1, 'time' => 1], $date, ['timeFormat' => 'h:i a']);

/* 5. Kommazahl, Ganzzahl, Text: Größe, Präfix, Suffix, Maske */

foreach( ['float' => '1234.50', 'integer' => '1234567', 'text' => 'Text & <b>"x"</b>'] as $type => $value )
{
    $field = ['type' => $type, 'height' => 1, 'width' => 100, 'widthUnit' => 'percent'];
    $case("$type leer", $field);
    $case("$type", $field, ['content' => $value]);
    $case("$type Leerstring", $field, ['content' => '']);
    $case("$type Null", $field, ['content' => '0']);
    $case("$type Breite in Prozent", ['width' => 50] + $field, ['content' => $value]);
    $case("$type Breite in Pixel", ['width' => 250, 'widthUnit' => 'px'] + $field, ['content' => $value]);
    $case("$type Präfix und Suffix", ['prefix' => 'ca.', 'suffix' => '€ & mehr'] + $field, ['content' => $value]);
    $case("$type Präfix, 50 %", ['prefix' => 'ca.', 'width' => 50] + $field, ['content' => $value]);
    $case("$type Suffix, 250 px", ['suffix' => '€', 'width' => 250, 'widthUnit' => 'px'] + $field, ['content' => $value]);
    $case("$type Präfix, mehrere Zeilen", ['prefix' => 'ca.', 'suffix' => '€', 'height' => 3] + $field, ['content' => $value]);
    $case("$type Fehler, Maske, Platzhalter", ['mask' => '99/99', 'placeholder' => 'z. B. "5"'] + $field, ['content' => 'x', 'error' => 1]);
    $case("$type lesen", ['readonly' => 1, 'prefix' => 'ca.', 'suffix' => '€'] + $field, ['content' => $value]);
    $case("$type lesen, ohne Zusatz", ['readonly' => 1] + $field, ['content' => $value]);
    $case("$type lesen, leer", ['readonly' => 1] + $field);
    $case("$type lesen, Null", ['readonly' => 1] + $field, ['content' => '0']);
}
$case('float lesen, Dezimalstellen', ['type' => 'float', 'readonly' => 1, 'decimalsView' => 3], ['content' => '1234.5']);
$case('float lesen, Zusatz maskiert', ['type' => 'float', 'readonly' => 1, 'prefix' => '<b>', 'suffix' => '&'], ['content' => '1.5']);
$case('float lesen, ohne Komma', ['type' => 'float', 'readonly' => 1], ['content' => '1234']);

/* 6. Text: mehrzeilig, Editor, Code, Zähler, Ersteller */

$case('Text mehrzeilig', ['height' => 5, 'placeholder' => 'Bitte & Text'] + $text, ['content' => "Zeile 1\nZeile & 2"]);
$case('Text mehrzeilig in Pixel', ['height' => 200, 'heightUnit' => 'px'] + $text);
$case('Text Editor', ['height' => 5, 'rte' => 1] + $text, ['content' => '<p>Text</p>']);
$case('Text Code', ['code' => 1] + $text, ['content' => '<?php echo "x"; ?>']);
$case('Text Code leer', ['code' => 1] + $text);
$html = '<p>Text <b>fett</b> <script>x</script> https://example.test/?a=1&amp;b=2</p>';
$case('Text lesen, Editor', ['readonly' => 1, 'rte' => 1] + $text, ['content' => $html]);
$case('Text lesen, Editor und Links', ['readonly' => 1, 'rte' => 1, 'autolink' => 1] + $text, ['content' => $html]);
$case('Text lesen, Editor, vorhandener Link', ['readonly' => 1, 'rte' => 1, 'autolink' => 1] + $text, ['content' => '<a href="https://example.test/?a/onfocus=b" onclick="x">https://example.test</a>']);
$case('Text lesen, Links', ['readonly' => 1, 'autolink' => 1] + $text, ['content' => 'www.example.test']);
foreach( ['' => [], ', mindestens' => ['counterMin' => 3], ', höchstens' => ['counterMax' => 5], ', von bis' => ['counterMin' => 3, 'counterMax' => 5]] as $name => $settings ) {
    foreach( ['leer' => null, 'null' => null, 'kurz' => 'äö', 'passend' => 'äöüß', 'lang' => 'äöüßab'] as $length => $value ) {
        $case("Text Zähler$name, $length", $settings + ['counter' => 1] + $text, $length === 'leer' ? null : ['content' => $value]);
    }
}
$person = ['id' => 3, 'ugcId' => 8, 'groupId' => 4, 'name' => 'Ada & Co'];
foreach( ['createdBy', 'changedBy'] as $name ) {
    $creator = ['fieldname' => $name, 'readonly' => 1] + $text;
    $case("$name", $creator, ['content' => $person]);
    $case("$name gelöscht", $creator, ['content' => ['id' => 'trash'] + $person]);
    $case("$name leer", $creator, ['content' => ['id' => null] + $person]);
    $case("$name mit Recht", $creator, ['content' => $person], ['permission' => $user]);
    $case("$name fremde Gruppe", $creator, ['content' => ['groupId' => 5] + $person], ['permission' => $user]);
    $case("$name ohne Recht", $creator, ['content' => $person], ['permission' => ['group' => ['view' => null]] + $user]);
}

/* 7. Passwort */

$case('Passwort', ['type' => 'password'], ['content' => 'geheim']);
$case('Passwort leer', ['type' => 'password']);
$case('Passwort Fehler', ['type' => 'password', 'placeholder' => 'Neu', 'width' => 50], ['content' => 'x', 'error' => 1]);
$case('Passwort eingegeben', ['type' => 'password', 'width' => 50], ['content' => 'geheim', 'password' => ['stored' => true, 'new' => 'neu"1', 'delete' => true], 'error' => 1]);
$case('Passwort Mindestlänge', ['type' => 'password', 'lengthMin' => 8], ['content' => 'geheim']);
$case('Passwort Pflichtfeld', ['type' => 'password', 'notEmpty' => 1], ['content' => 'geheim']);
$case('Passwort Muster, leer erlaubt', ['type' => 'password', 'regex' => '/^a*$/'], ['content' => 'geheim']);
$case('Passwort Muster, leer verboten', ['type' => 'password', 'regex' => '/^a+$/'], ['content' => 'geheim']);
$case('Passwort lesen', ['type' => 'password', 'readonly' => 1], ['content' => 'geheim']);
$case('Passwort lesen, leer', ['type' => 'password', 'readonly' => 1], ['content' => ' ']);

/* 8. Link und Relation */

$linked = ['content' => [
    30 => ['containerId' => 3, 'title' => 'Berta & Co'],
    36 => ['containerId' => 3, 'title' => null],
    40 => ['containerId' => 4, 'title' => 'Medium'],
]];
$one = ['content' => [30 => ['containerId' => 3, 'title' => 'Berta & Co']]];
$two = ['content' => array_diff_key($linked['content'], [36 => 0])];
$medium = ['content' => [40 => ['containerId' => 4, 'title' => 'Medium']]];
foreach( ['link', 'relation'] as $type )
{
    $field = ['type' => $type, 'containers' => '["3","4"]'];
    $lookup = ['mode' => 'lookup'] + $field;
    $case("$type Suche", $lookup, $linked);
    $case("$type Suche leer", ['notEmpty' => 1, 'note' => 'Hinweis'] + $lookup);
    $case("$type Suche sortierbar", ['sortable' => 1] + $lookup, $one);
    $case("$type Suche, Benutzer mit Recht an einem Container", $lookup, $one, ['permission' => $user]);
    $case("$type Suche, Benutzer ohne Recht", ['containers' => '["4"]'] + $lookup, $medium, ['permission' => $user]);
    $case("$type Suche lesen", ['readonly' => 1] + $lookup, $two);
    $case("$type Suche lesen, ein Wert ohne Titel", ['readonly' => 1] + $lookup, ['content' => [36 => ['containerId' => 3, 'title' => null]]]);
    $case("$type Suche lesen, zwei Ziele in einem Container", ['readonly' => 1] + $lookup, $linked);
    $case("$type Suche lesen, leer", ['readonly' => 1] + $lookup);
    $case("$type Suche lesen, Benutzer", ['readonly' => 1] + $lookup, $two, ['permission' => $userAll]);
    $case("$type Suche lesen, Benutzer ohne Medien", ['readonly' => 1] + $lookup, $two, ['permission' => $user]);

    foreach( ['checkbox', 'radio', 'select'] as $mode ) {
        $list = ['mode' => $mode] + $field;
        $case("$type $mode", $list, $linked);
        $case("$type $mode leer", ['emptyOption' => 1, 'note' => 'Hinweis'] + $list);
        $case("$type $mode alle auswählen", ['selectAllOption' => 1, 'note' => 'Hinweis'] + $list, $one);
        $case("$type $mode Benutzer", $list, $one, ['permission' => ['ugcId' => 2] + $user]);
        $case("$type $mode Benutzer, verknüpft ohne Recht", ['containers' => '["4","3"]'] + $list, $medium, ['permission' => $user]);
        $case("$type $mode Benutzer, kein Container erlaubt", ['containers' => '["4"]'] + $list, null, ['permission' => $user]);
        $case("$type $mode fremder privater Beitrag verknüpft", $list, ['content' => [35 => ['containerId' => 3, 'title' => 'Privat fremd']]]);
        $case("$type $mode ohne Beiträge", ['containers' => '["5"]'] + $list);
        $case("$type $mode lesen", ['readonly' => 1] + $list, $linked);
        $case("$type $mode lesen, ein Wert", ['readonly' => 1] + $list, $one);
        $case("$type $mode lesen, leer", ['readonly' => 1] + $list);
        $case("$type $mode lesen, Benutzer", ['readonly' => 1] + $list, $linked, ['permission' => $userAll]);
        $case("$type $mode lesen, Benutzer ohne Medien", ['readonly' => 1] + $list, $linked, ['permission' => $user]);
        $case("$type $mode lesen, ein Wert ohne Recht", ['readonly' => 1] + $list, $medium, ['permission' => $user]);
        $case("$type $mode lesen, ein Wert mit Recht", ['readonly' => 1] + $list, $medium, ['permission' => $userAll]);
    }
    $case("$type ohne Container", ['mode' => 'select', 'containers' => '[]'] + $field);
}
$parent = ['type' => 'relation', 'fieldname' => 'parent', 'mode' => 'select', 'containers' => '["1"]'];
$case('Elternfeld', ['emptyOption' => 1] + $parent, ['content' => [52 => ['containerId' => 1, 'title' => 'Anderer']]]);
$case('Elternfeld anderer Beitrag', $parent, null, ['postId' => '52']);
$case('Elternfeld neuer Beitrag', ['emptyOption' => 1] + $parent, null, ['postId' => null, 'param' => ['action' => 'new']]);
$case('Elternfeld sortiert', ['containers' => '["3"]'] + $parent);

/* 9. Absätze */

$embed = ['type' => 'relation', 'mode' => 'embed', 'containers' => '["2"]'];
$paragraphs = ['content' => [
    60 => [20 => ['content' => 'Absatz & eins'], 21 => $date, 22 => ['content' => ['new-7' => [25 => ['content' => '5']]]], 24 => ['content' => '["active"]']],
    'new-2' => [20 => ['content' => '', 'error' => 1]],
]];
$toggle = fn(string $path, int|string $id) => '_'. substr(md5(serialize($path .'_10_'. $id)), 0, 8);
$case('Absätze', $embed, $paragraphs);
$case('Absätze leer', $embed);
$case('Absätze sortierbar, zugeklappt', ['sortable' => 1] + $embed, $paragraphs, ['session' => ['embed' => [$toggle('', 60) => 1, $toggle('', 'new-2') => 0, $toggle('|8|new-1', 60) => 1]]]);
$case('Absätze Medien', ['containers' => '["4"]'] + $embed, ['content' => [40 => [26 => ['content' => 'Medium']]]]);
$case('Absätze nur lesen', ['readonly' => 1] + $embed, $paragraphs, ['errors' => ['Fehler']]);
$pdo->exec('UPDATE `cube_content_container` SET `structure` = NULL WHERE `id` = 5');
$case('Absätze ohne Struktur', ['containers' => '["5"]'] + $embed, ['content' => [70 => [25 => ['content' => '5']], 71 => []]]);

/* 10. Suchmaschinen-Vorschau */

$serp = [11 => ['content' => 'Titel & mehr'], 12 => ['content' => 'Beschreibung <b>']];
$case('Suchvorschau', ['type' => 'search', 'serpTitle' => 11, 'serpDescription' => 12, 'note' => 'Hinweis'], null, ['content' => ['50' => $serp]]);
$pdo->exec("INSERT INTO `cube_client` SET `id` = 1, `name` = 'Test', `protocol` = 'https', `domain` = 'kunde.test'");
$case('Suchvorschau mit Domain des Mandanten', ['type' => 'search', 'serpTitle' => 11, 'serpDescription' => 12]);
$pdo->exec('DELETE FROM `cube_client`');
$case('Suchvorschau leer', ['type' => 'search', 'serpTitle' => 11, 'serpDescription' => 12]);
$case('Suchvorschau Sterne', ['type' => 'search', 'serpTitle' => 11, 'serpDescription' => 12, 'richSnippet' => 1], null, ['content' => ['50' => $serp]]);

/* 11. Auswahl */

foreach( ['checkbox', 'radio', 'select'] as $mode )
{
    $select = ['type' => 'select', 'mode' => $mode, 'selectItems' => "a=Wert & A\r\nb = Wert B\nc=C"];
    $case("Auswahl $mode", $select, ['content' => '["b","weg"]']);
    $case("Auswahl $mode leer", ['emptyOption' => 1, 'note' => 'Hinweis', 'notEmpty' => 1] + $select);
    $case("Auswahl $mode Feldname maskiert", ['fieldname' => 'a"b', 'selectAllOption' => 1] + $select);
    $case("Auswahl $mode kein JSON", $select, ['content' => 'b']);
    $case("Auswahl $mode alle auswählen", ['selectAllOption' => 1] + $select, ['content' => '["a"]']);
    $case("Auswahl $mode alle ausgewählt", ['selectAllOption' => 1] + $select, ['content' => '["c","b","a"]']);
    $case("Auswahl $mode lesen", ['readonly' => 1] + $select, ['content' => '["weg","b","c"]']);
    $case("Auswahl $mode lesen, leer", ['readonly' => 1] + $select);

    $workflow = ['type' => 'select', 'mode' => $mode, 'fieldname' => 'workflow'];
    $case("Workflow $mode", $workflow, ['content' => '["draft"]']);
    $case("Workflow $mode neu", $workflow, null, ['postId' => null, 'param' => ['action' => 'new']]);
    $case("Workflow $mode Rolle", $workflow, null, ['postId' => null, 'param' => ['action' => 'new'], 'permission' => $user]);
    $case("Workflow $mode lesen", ['readonly' => 1] + $workflow, ['content' => '["draft"]']);

    $template = ['type' => 'select', 'mode' => $mode, 'fieldname' => 'template'];
    $case("Template $mode", ['emptyOption' => 1] + $template, ['content' => '["2"]']);
    $case("Template $mode lesen", ['readonly' => 1] + $template, ['content' => '["2"]']);
}
$case('Template ohne Vorlagen', ['type' => 'select', 'mode' => 'select', 'fieldname' => 'template'], null, ['permission' => ['clientId' => 2] + $admin]);

/* 12. Upload */

$upload = ['type' => 'upload', 'notEmpty' => 1, 'note' => 'Hinweis'];
$case('Upload leer', $upload);
$case('Upload Bild', $upload, ['content' => '1/bild.png']);
$case('Upload Bild mit Fokus', $upload, ['content' => '1/bild.png', 'focus' => '25/100', 'rebuild' => 1, 'newPath' => 1, 'delete' => 1]);
$case('Upload Bild, falscher Fokus', $upload, ['content' => '1/bild.png', 'focus' => '25/101', 'rebuild' => 0, 'newPath' => 0, 'delete' => 0]);
$case('Upload Datei', $upload, ['content' => '1/text.txt']);
$case('Upload Leerstring', $upload, ['content' => '']);
$case('Upload Datei fehlt', $upload, ['content' => '1/weg.txt']);
foreach( [48, 55, 56, 57, 49] as $code ) {
    $case("Upload Fehler $code", $upload, ['content' => '1/text.txt', 'error' => 1, 'errorCode' => $code]);
}
$sent = ['content' => ['name' => 'neu.txt', 'tmp_name' => 'weg.tmp'], 'error' => 1];
$case('Upload abgeschickt', $upload, $sent);
$case('Upload abgeschickt, ohne Datei', $upload, ['content' => ['name' => '']]);
$case('Upload abgeschickt, Datei aus der Datenbank', $upload, $sent, ['errors' => ['Fehler']]);
$case('Upload abgeschickt, neuer Beitrag', $upload, $sent, ['errors' => ['Fehler'], 'postId' => 'new-1']);
$case('Upload abgeschickt, Datei vorhanden', $upload, ['content' => ['name' => 'neu.txt', 'tmp_name' => '1/text.txt']]);
$case('Upload lesen, Bild', ['readonly' => 1] + $upload, ['content' => '1/bild.png']);
$case('Upload lesen, Bild mit Fokus', ['readonly' => 1] + $upload, ['content' => '1/bild.png', 'focus' => '0/50']);
$case('Upload lesen, Datei', ['readonly' => 1] + $upload, ['content' => '1/text.txt']);
$case('Upload lesen, leer', ['readonly' => 1] + $upload);
$case('Upload lesen, Datei fehlt', ['readonly' => 1] + $upload, ['content' => '1/weg.txt']);

/* 13. Datenbankfehler: Die Maske erscheint trotzdem, der Fehler steht im Protokoll */

tBroken('posts', function() use ( $case ) {
    $case('Datenbankfehler Beiträge', ['type' => 'link', 'mode' => 'select', 'containers' => '["3"]']);
    $case('Datenbankfehler Status', ['type' => 'select', 'mode' => 'select', 'fieldname' => 'workflow']);
});
tBroken('content_container', function() use ( $case, $one ) {
    $case('Datenbankfehler Container, Suche', ['type' => 'link', 'mode' => 'lookup', 'containers' => '["3"]', 'readonly' => 1], $one);
    $case('Datenbankfehler Container, Checkbox', ['type' => 'link', 'mode' => 'checkbox', 'containers' => '["3"]', 'readonly' => 1]);
    $case('Datenbankfehler Container, Auswahl', ['type' => 'link', 'mode' => 'select', 'containers' => '["3"]', 'readonly' => 1], $one);
});
tBroken('template', fn() => $case('Datenbankfehler Vorlagen', ['type' => 'select', 'mode' => 'select', 'fieldname' => 'template']));
tBroken('content', fn() => $case('Datenbankfehler Upload', $upload, $sent, ['errors' => ['Fehler']]));

/* 14. Jedes geöffnete <div> wird geschlossen, sonst rutschen die folgenden Felder in das Feld hinein */

$unbalanced = [];
foreach( $cases as $name => $html ) {
    $html = preg_replace('~<script.*?</script>~s', '', explode("\n--- im Absatz: ", $html)[0]);
    if( preg_match_all('/<div\b/', $html) !== substr_count($html, '</div>') ) {
        $unbalanced[] = $name;
    }
}
tCheck('Alle <div> geschlossen', !$unbalanced, $unbalanced);

tCompareCases($cases);
