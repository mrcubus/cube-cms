<?php

/* cbContentView(): HTML der Lesen-Ansicht je Feldtyp, Zeichen für Zeichen mit contentview.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\contentview.php neu
// schreibt contentview.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.

include __DIR__ .'/contentsetup.php';

foreach( ['cbApplyInputMask', 'cbTokenizer', 'cbContentView'] as $function ) {
    include_once C_BACKEND_PATH ."function/function.$function.php";
}

// Ordner der Vorlagen: 1 sichtbar, 2 ausgeblendet, 3 im Papierkorb
foreach( [[1, 'visible', null], [2, 'hidden', null], [3, 'visible', 1]] as [$id, $visibility, $deleted] ) {
    tInsert($pdo, 'template_container', $ids + ['id' => $id, 'name' => "Ordner $id", 'visibility' => $visibility, 'deleted' => $deleted]);
}
foreach( [1 => 1, 2 => 2] as $id => $containerId ) {
    $pdo->exec("UPDATE `cube_template` SET `containerId` = $containerId WHERE `id` = $id");
}
tInsert($pdo, 'template', $ids + ['id' => 10, 'type' => 'code', 'label' => 'Ordner gelöscht', 'filename' => 'v10', 'random' => 'r', 'selectable' => '[1]', 'containerId' => 3]);

$superadmin = ['type' => 'superadmin'] + $admin;
$userTemplate = ['template' => ['view' => [1]]] + $user;

// cbContentView() aufrufen; Rückgabe: HTML und dahinter alle PHP- und Datenbankmeldungen
$render = function(array $structure, array $fields, array $content, array $options = []) use ( $lang, $pdo, $admin, &$messages ): string
{
    $_SESSION = ( $options['session'] ?? [] ) + ['dateFormat' => 'd.m.Y', 'sessionId' => 'test'];
    $messages = [];
    file_put_contents(T_WORK .'php.log', '');

    return tFieldHtml(cbContentView($lang, $pdo, $options['permission'] ?? $admin, $options['timeFormat'] ?? 'H:i', 50, $options['zone'] ?? 'content',
        ['id' => 1, 'type' => 'content', 'defaultTemplate' => $options['defaultTemplate'] ?? null], $structure, $fields, $content, $options['path'] ?? '50', [], $options['changes'] ?? []));
};

$cases = [];

// Fall mit eigener Struktur: Tabs, Reihen, Blöcke, mehrere Felder
$page = function(string $name, array $structure, array $fields, array $content = [], array $options = []) use ( &$cases, $render ): void {
    $cases[$name] = $render($structure, $fields, [50 => $content], $options);
};

// Fall mit einem einzelnen Feld (ID 10). Der immer gleiche Rahmen wird weggelassen. Danach dasselbe noch einmal
// in einem Absatz, davon stehen nur die abweichenden Zeilen im Vergleich.
$frame = ["                                <div class=\"card-body\">\n                                    <div class=\"card-fieldset _tab-a\"><!-- Tab ID: a -->\n", "                                    </div>\n                                </div><!--card-body-->"];
$case = function(string $name, array $settings, ?array $value = null, array $options = []) use ( &$cases, $render, $base, $frame ): void
{
    $results = [];

    foreach( ['50', '50[8][60]'] as $path ) {
        $html = $render(['tabs' => ['a' => 'Inhalt'], 'fieldsets' => ['a' => ['rows' => [['headline' => null, 'blocks' => [[10]]]]]]], [10 => $settings + $base], [50 => ( $value === null ? [] : [10 => $value] ) + ( $options['content'] ?? [] )], ['path' => $path] + $options);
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

// Geändertes Feld einer Arbeitskopie: $old = veröffentlichter Stand, $new = Arbeitskopie
$change = function(string $name, array $settings, ?array $old, array $new, array $change = [], array $options = []) use ( $case ): void {
    $case("Änderung: $name", $settings, $old, ['changes' => [10 => ['new' => $new] + $change]] + $options);
};

/* 1. Rahmen: Tabs, Reihen, Blöcke */

$text = ['type' => 'text', 'height' => 1, 'width' => 100, 'widthUnit' => 'percent'];
$fields = $content = [];
foreach( [11, 12, 13] as $id ) {
    $fields[$id] = ['id' => $id, 'label' => "Feld $id"] + $text + $base;
    $content[$id] = ['content' => "Inhalt $id"];
}
$rows = fn(array ...$blocks) => ['rows' => [['headline' => null, 'blocks' => $blocks]]];
$single = fn(int ...$fieldIds) => ['tabs' => ['a' => 'Inhalt'], 'fieldsets' => ['a' => ['rows' => [['headline' => null, 'blocks' => [$fieldIds]]]]]];
$tabs = ['tabs' => ['a' => 'Erster & Tab', 'b' => 'Zweiter'], 'fieldsets' => ['a' => $rows([11]), 'b' => $rows([12], [13])]];
$tabId = fn(string $id, string $path = '50') => md5(serialize('aid:50___path:'. $path .'___tabId:'. $id));
$active = fn(string $tab) => ['session' => ['content' => [1 => [50 => ['tab' => $tab]]]]];

$page('Rahmen: ein Tab', $single(11, 12), $fields, $content);
$page('Rahmen: Überschriften und Blöcke', ['tabs' => ['a' => 'Inhalt'], 'fieldsets' => ['a' => ['rows' => [['headline' => 'Reihe & 1', 'blocks' => [[11], ['comment' => 'Hinweis', 0 => 12, 1 => 13]]], ['headline' => '', 'blocks' => [[13]]], ['blocks' => []]]]]], $fields, $content);
$page('Rahmen: zwei Tabs', $tabs, $fields, $content);
$page('Rahmen: zwei Tabs, zweiter offen', $tabs, $fields, $content, $active($tabId('b')));
$page('Rahmen: zwei Tabs, erster offen', $tabs, $fields, $content, $active($tabId('a')));
$page('Rahmen: zwei Tabs, offener Tab gelöscht', $tabs, $fields, $content, $active('weg'));
$page('Rahmen: zwei Tabs im Absatz, Medien', $tabs, $fields, $content, ['path' => '50[8][50]', 'zone' => 'media', 'session' => ['media' => [1 => [50 => ['tab' => $tabId('b', '50[8][50]')]]]]]);
$page('Rahmen: zwei Tabs mit Änderungen', $tabs, $fields, $content, ['changes' => [12 => ['new' => ['content' => 'Neu 12']], 13 => ['new' => ['content' => 'Neu 13']]]]);
$page('Rahmen: ohne Struktur', [], []);

/* 2. Überschrift, statischer Text, unbekannter Typ und die gemeinsamen Teile aller Felder */

$note = ['type' => 'note', 'comment' => '<p>Text <b>fett</b> <script>x</script><u>u</u></p>'];
$case('Überschrift', ['type' => 'headline']);
$case('Statischer Text', $note);
$case('Statischer Text ausgeblendet', ['hideEmpty' => 1] + $note);
$case('Statischer Text leer', ['type' => 'note', 'comment' => null]);
$case('Aktion', ['type' => 'action', 'action' => '{"buttonLabel":"Los"}']);
$case('Label in einer Zeile', ['displayLabel' => 'row'] + $text, ['content' => 'Text']);
$case('Label in einer Spalte', ['displayLabel' => 'col', 'note' => 'Hinweis', 'help' => 'Hilfe'] + $text, ['content' => 'Text']);

/* 3. Leere Felder ausblenden */

$linked = ['content' => [
    30 => ['containerId' => 3, 'title' => 'Berta & Co'],
    36 => ['containerId' => 3, 'title' => null],
    40 => ['containerId' => 4, 'title' => 'Medium'],
]];
$date = ['content' => ['date' => '2026-03-09', 'time' => '14:05:00']];
$place = ['lat' => '52.5', 'lng' => '-13.25', 'zoom' => 9];
$serp = ['type' => 'search', 'serpTitle' => 11, 'serpDescription' => 12, 'richSnippet' => null];
foreach( [
    'checkbox' => [[], ['content' => 1], ['content' => 0]],
    'coordinates' => [[], $place, ['lat' => ' ', 'lng' => '']],
    'date' => [[], $date, ['content' => null]],
    'float' => [[], ['content' => '1.5'], ['content' => ' ']],
    'index' => [[], ['content' => 'Wort'], ['content' => '']],
    'integer' => [[], ['content' => '0'], ['content' => '']],
    'link' => [['mode' => 'lookup'], $linked, ['content' => null]],
    'password' => [[], ['content' => 'geheim'], ['content' => '']],
    'relation' => [['mode' => 'select'], $linked, ['content' => null]],
    'select' => [['mode' => 'select', 'selectItems' => 'a=A'], ['content' => '["a"]'], ['content' => null]],
    'text' => [[], ['content' => ''], ['content' => null]],
    'thumbnail' => [[], ['content' => '1/bild.png'], ['content' => '']],
    'upload' => [[], ['content' => '1/bild.png'], ['content' => ' ']],
    'action' => [[], ['content' => 'x'], ['content' => null]],
] as $type => [$settings, $filled, $empty] ) {
    $field = $settings + ['type' => $type, 'hideEmpty' => 1];
    $case("Leer ausblenden: $type gefüllt", $field, $filled);
    $case("Leer ausblenden: $type leer", $field, $empty);
    $case("Leer ausblenden: $type ohne Wert", $field);
    $case("Leer ausblenden: $type ausgeschaltet", ['hideEmpty' => 0] + $field, $empty);
}
$case('Leer ausblenden: search mit Titel', ['hideEmpty' => 1] + $serp, null, ['content' => [11 => ['content' => 'Titel']]]);
$case('Leer ausblenden: search mit Beschreibung', ['hideEmpty' => 1] + $serp, null, ['content' => [12 => ['content' => 'Text']]]);
$case('Leer ausblenden: search leer', ['hideEmpty' => 1] + $serp, null, ['content' => [11 => ['content' => null]]]);

/* 4. Checkbox, Koordinaten, Datum */

$case('Checkbox an', ['type' => 'checkbox'], ['content' => 1]);
$case('Checkbox aus', ['type' => 'checkbox'], ['content' => 0]);
$case('Checkbox ohne Wert', ['type' => 'checkbox']);

$map = ['type' => 'coordinates', 'showMap' => 1, 'mapType' => 'map', 'zoom' => 9, 'width' => 80, 'widthUnit' => 'percent', 'height' => 300];
$case('Koordinaten', ['type' => 'coordinates'], $place);
$case('Koordinaten leer', ['type' => 'coordinates']);
$case('Koordinaten nur Breite', $map, ['lat' => '52.5', 'lng' => '']);
$case('Koordinaten Karte', $map, $place);
$case('Koordinaten Karte Satellit in Pixel', ['mapType' => 'satellite', 'widthUnit' => 'px'] + $map, $place);

$case('Datum', ['type' => 'date'], $date);
$case('Datum mit Zeit', ['type' => 'date', 'time' => 1], $date);
$case('Datum mit Zeit, 12 Stunden', ['type' => 'date', 'time' => 1], $date, ['timeFormat' => 'h:i a']);
$case('Datum leer', ['type' => 'date', 'time' => 1]);

/* 5. Kommazahl, Ganzzahl, Index, Passwort */

foreach( ['float' => ['1234.50', '1234', '-0.129', '0'], 'integer' => ['1234567', '-5', '0']] as $type => $values )
{
    $field = ['type' => $type];
    foreach( $values as $value ) {
        $case("$type $value", $field, ['content' => $value]);
    }
    $case("$type leer", $field, ['content' => '']);
    $case("$type ohne Wert", $field);
    $case("$type Präfix und Suffix", ['prefix' => 'ca. <b>', 'suffix' => '€ & mehr'] + $field, ['content' => $values[0]]);
}
foreach( ['1234.5', '-1.239', '1.005'] as $value ) {
    $case("float $value, zwei Dezimalstellen", ['type' => 'float', 'decimalsView' => 2], ['content' => $value]);
}
$case('Index', ['type' => 'index'], ['content' => 'Wort & <b>']);
$case('Index leer', ['type' => 'index'], ['content' => '']);
$case('Passwort', ['type' => 'password'], ['content' => 'geheim']);
$case('Passwort leer', ['type' => 'password'], ['content' => ' ']);

/* 6. Text: einfach, Links, Maske, Editor, Code, Ersteller */

$long = "Zeile <b>1</b>\nZeile & 2 https://example.test/?a=1&b=2";
$case('Text', $text, ['content' => $long]);
$case('Text leer', $text, ['content' => '']);
$case('Text ohne Wert', $text);
$case('Text Präfix und Suffix', ['prefix' => 'ca. <i>', 'suffix' => '€'] + $text, ['content' => 'Text']);
$case('Text Links', ['autolink' => 1, 'prefix' => 'Siehe', 'suffix' => '.'] + $text, ['content' => $long]);
$case('Text Links mit Maske', ['autolink' => 1, 'mask' => '00/00 aa'] + $text, ['content' => '1234xyz']);
$case('Text Maske ohne Links', ['mask' => '00/00'] + $text, ['content' => '1234']);
$case('Text Editor', ['rte' => 1] + $text, ['content' => '<p>Text <b>fett</b> &amp; <a href="https://example.test">Link</a></p>']);
$case('Text Editor, verbotene Tags', ['rte' => 1] + $text, ['content' => '<div>x</div><script>x</script><iframe src="x"></iframe><img src="x"><svg></svg>< script>x</ script><audio></audio>']);
$case('Text Editor, Attribute', ['rte' => 1] + $text, ['content' => '<p onclick="x">a</p><p onmouseover=\'x\'>b</p><p onfocus="x">c</p><a href="javascript:x" onload = "x">d</a>']);
$case('Text Editor leer', ['rte' => 1] + $text, ['content' => '']);
$case('Text Code', ['code' => 1] + $text, ['content' => "<?php echo \"x\"; ?>\n<b>{template}</b>"]);
$case('Text Code leer', ['code' => 1] + $text, ['content' => '']);

$person = ['id' => 3, 'ugcId' => 8, 'groupId' => 4, 'name' => 'Ada & Co', 'deleted' => null, 'groupDeleted' => null];
foreach( ['createdBy', 'changedBy'] as $name ) {
    $creator = ['fieldname' => $name] + $text;
    $case("$name", $creator, ['content' => $person]);
    $case("$name gelöscht", $creator, ['content' => ['deleted' => 1] + $person]);
    $case("$name Gruppe gelöscht", $creator, ['content' => ['groupDeleted' => 1] + $person]);
    $case("$name leer", $creator, ['content' => ['id' => null] + $person]);
    $case("$name ohne Wert", $creator);
    $case("$name mit Recht", $creator, ['content' => $person], ['permission' => $user]);
    $case("$name fremde Gruppe", $creator, ['content' => ['groupId' => 5] + $person], ['permission' => $user]);
    $case("$name ohne Recht", $creator, ['content' => $person], ['permission' => ['group' => ['view' => null]] + $user]);
    $case("$name Superadmin", $creator, ['content' => $person], ['permission' => $superadmin]);
}

/* 7. Link und Relation */

$one = ['content' => [30 => ['containerId' => 3, 'title' => 'Berta & Co']]];
$untitled = ['content' => [36 => ['containerId' => 3, 'title' => null]]];
$medium = ['content' => [40 => ['containerId' => 4, 'title' => 'Medium']]];
foreach( ['link', 'relation'] as $type )
{
    $field = ['type' => $type, 'containers' => '["3","4"]'];
    foreach( ['lookup', 'checkbox', 'radio', 'select'] as $mode ) {
        $list = ['mode' => $mode] + $field;
        $case("$type $mode", $list, $linked);
        $case("$type $mode ein Wert", $list, $one);
        $case("$type $mode ein Wert ohne Titel", $list, $untitled);
        $case("$type $mode leere Liste", $list, ['content' => []]);
        $case("$type $mode ohne Wert", $list);
        $case("$type $mode Benutzer", $list, $linked, ['permission' => $userAll]);
        $case("$type $mode Benutzer ohne Medien", $list, $linked, ['permission' => $user]);
        $case("$type $mode ein Wert ohne Recht", $list, $medium, ['permission' => $user]);
        $case("$type $mode ein Wert mit Recht", $list, $medium, ['permission' => $userAll]);
        $case("$type $mode anderer Benutzer", $list, $one, ['permission' => ['ugcId' => 2] + $userAll]);
        $case("$type $mode Superadmin", $list, $linked, ['permission' => $superadmin]);
    }
    foreach( ['checkbox', 'radio'] as $mode ) {
        $case("$type $mode ohne Beiträge", ['mode' => $mode, 'containers' => '["5"]'] + $field);
        $case("$type $mode verknüpft aus anderem Container", ['mode' => $mode, 'containers' => '["3"]'] + $field, $medium);
    }
}
foreach( [
    'Text' => ['type' => 'text', 'content' => 'Zusatz & <b>'],
    'ohne Inhalt' => ['type' => 'text', 'content' => null],
    'Datum' => ['type' => 'date', 'content' => '2026-03-09 14:05:00'],
    'Kommazahl' => ['type' => 'float', 'content' => '1234.567'],
    'Ganzzahl' => ['type' => 'integer', 'content' => '1234567'],
    'Thumbnail' => ['type' => 'thumbnail', 'content' => '1/bild.png'],
    'Thumbnail fehlt' => ['type' => 'thumbnail', 'content' => '1/weg.png'],
    'Datei' => ['type' => 'upload', 'content' => '1/text.txt'],
    'Datei fehlt' => ['type' => 'upload', 'content' => '1/weg.txt'],
    'Ersteller' => ['fieldname' => 'createdBy', 'type' => 'text', 'content' => $person],
    'Änderer gelöscht' => ['fieldname' => 'changedBy', 'type' => 'text', 'content' => ['deleted' => 1] + $person],
] as $name => $subfield ) {
    $value = ['content' => [30 => ['containerId' => 3, 'title' => 'Berta & Co', 'subfield' => $subfield + ['fieldname' => 'feld']]]];
    $case("Suche mit Zusatzfeld: $name", ['type' => 'link', 'mode' => 'lookup', 'containers' => '["3"]'], $value);
    if( is_array($subfield['content']) ) {
        $case("Suche mit Zusatzfeld: $name, Benutzer", ['type' => 'link', 'mode' => 'lookup', 'containers' => '["3"]'], $value, ['permission' => $user]);
        $case("Suche mit Zusatzfeld: $name, Benutzer ohne Recht", ['type' => 'link', 'mode' => 'lookup', 'containers' => '["3"]'], $value, ['permission' => ['group' => ['view' => null]] + $user]);
    }
}

/* 8. Absätze */

$embed = ['type' => 'relation', 'mode' => 'embed', 'containers' => '["2"]'];
$paragraph = [20 => ['content' => 'Absatz & eins'], 21 => $date, 22 => ['content' => [70 => [25 => ['content' => '5']]]], 24 => ['content' => '["active"]']];
$paragraphs = ['content' => [60 => $paragraph, 61 => [20 => ['content' => 'Zwei']]]];
$case('Absätze', $embed, $paragraphs);
$case('Absätze ohne Wert', $embed);
$case('Absätze leere Liste', $embed, ['content' => []]);
$case('Absätze Medien', ['containers' => '["4"]'] + $embed, ['content' => [40 => [26 => ['content' => 'Medium']]]]);

$changes = ['posts' => [60 => $paragraph, 61 => [20 => ['content' => 'Zwei']], -1 => [20 => ['content' => 'Neu']], 62 => [20 => ['content' => 'Weg']]],
    'states' => [60 => 'changed', 61 => 'same', -1 => 'new', 62 => 'removed'],
    'changes' => [60 => [20 => ['new' => ['content' => 'Absatz & zwei']], 21 => ['new' => ['content' => null]]], 61 => []], 'order' => true];
$case('Absätze mit Änderungen', $embed, $paragraphs, ['changes' => [10 => $changes]]);
$case('Absätze mit Änderungen, bisher keine', $embed, null, ['changes' => [10 => ['order' => false] + $changes]]);
$pdo->exec('UPDATE `cube_content_container` SET `structure` = NULL WHERE `id` = 5');
$case('Absätze ohne Struktur', ['containers' => '["5"]'] + $embed, ['content' => [70 => [25 => ['content' => '5']]]]);

/* 9. Suchmaschinen-Vorschau */

$found = [11 => ['content' => 'Titel & mehr'], 12 => ['content' => 'Beschreibung <b>']];
$case('Suchvorschau', $serp, null, ['content' => $found]);
$case('Suchvorschau leer', $serp);
$case('Suchvorschau Sterne', ['richSnippet' => 1] + $serp, null, ['content' => $found]);

/* 10. Auswahl, Workflow, Template */

foreach( ['checkbox', 'radio', 'select'] as $mode )
{
    $select = ['type' => 'select', 'mode' => $mode, 'selectItems' => "a=Wert & A\r\nb = Wert B\nc=C\nd= "];
    $case("Auswahl $mode", $select, ['content' => '["weg","b","c"]']);
    $case("Auswahl $mode maskiert", $select, ['content' => '["a"]']);
    $case("Auswahl $mode leerer Text", $select, ['content' => '["d"]']);
    $case("Auswahl $mode ohne Wert", $select);
    $case("Auswahl $mode kein JSON", $select, ['content' => 'b']);
    $case("Auswahl $mode Zeile ohne Wert", ['selectItems' => "a=A\nb"] + $select, ['content' => '["a"]']);

    $workflow = ['type' => 'select', 'mode' => $mode, 'fieldname' => 'workflow'];
    foreach( ['active', 'inactive', 'planned', 'private', 'draft', 'weg'] as $status ) {
        $case("Workflow $mode $status", $workflow, ['content' => "[\"$status\"]"]);
    }
    $case("Workflow $mode NULL", $workflow, ['content' => null]);
    $case("Workflow $mode ohne Wert", $workflow);

    $template = ['type' => 'select', 'mode' => $mode, 'fieldname' => 'template'];
    foreach( ['sichtbar' => 1, 'Ordner ausgeblendet' => 2, 'nicht wählbar' => 3, 'gelöscht' => 4, 'Ordner gelöscht' => 10] as $name => $id ) {
        $case("Template $mode $name", $template, ['content' => "[\"$id\"]"]);
    }
    $case("Template $mode ohne Wert", $template);
}
$template = ['type' => 'select', 'mode' => 'select', 'fieldname' => 'template'];
foreach( ['Superadmin' => $superadmin, 'Benutzer' => $user, 'Benutzer mit Recht' => $userTemplate, 'anderer Mandant' => ['clientId' => 2] + $admin] as $name => $permission ) {
    $case("Template $name", $template, ['content' => '["1"]'], ['permission' => $permission]);
    $case("Template Vorgabe, $name", $template, null, ['permission' => $permission, 'defaultTemplate' => 1]);
}
foreach( ['Ordner ausgeblendet' => 2, 'Ordner gelöscht' => 10, 'gelöscht' => 4] as $name => $id ) {
    $case("Template Vorgabe, $name", $template, null, ['defaultTemplate' => $id]);
}
$case('Template statt der Vorgabe', $template, ['content' => '["2"]'], ['defaultTemplate' => 1]);
$case('Template nicht wählbar, mit Vorgabe', $template, ['content' => '["3"]'], ['defaultTemplate' => 1]);

/* 11. Thumbnail und Upload */

foreach( ['thumbnail', 'upload'] as $type ) {
    $field = ['type' => $type];
    $case("$type Bild", $field, ['content' => '1/bild.png']);
    $case("$type Bild mit Fokus", $field, ['content' => '1/bild.png', 'focus' => '25/100']);
    $case("$type Bild, falscher Fokus", $field, ['content' => '1/bild.png', 'focus' => '25/101']);
    $case("$type Datei fehlt", $field, ['content' => '1/weg.txt']);
    $case("$type leer", $field, ['content' => ' ']);
    $case("$type ohne Wert", $field);
}
file_put_contents(C_MEDIA_PATH .'1/ohne', 'Text');
$case('upload Datei', ['type' => 'upload'], ['content' => '1/text.txt']);
$case('upload Datei ohne Endung', ['type' => 'upload'], ['content' => '1/ohne']);

/* 12. Änderungen einer Arbeitskopie: neue und bisherige Fassung */

$change('Text, Wörter markiert', $text, ['content' => 'Ein kurzer Text & mehr zum Lesen'], ['content' => 'Ein langer Text & mehr zum Lesen']);
$change('Text, zu verschieden', $text, ['content' => 'Alt'], ['content' => 'Ganz neu']);
$change('Text, bisher leer', $text, null, ['content' => 'Neu']);
$change('Text, jetzt leer', $text, ['content' => 'Alt'], ['content' => '']);
$change('Text mit Links', ['autolink' => 1] + $text, ['content' => 'www.alt.test'], ['content' => 'www.neu.test']);
$change('Text mit Maske', ['autolink' => 1, 'mask' => '00/00'] + $text, ['content' => '1234'], ['content' => '5678']);
$change('Text Editor', ['rte' => 1] + $text, ['content' => '<p>Ein kurzer <b>Text</b> zum Lesen</p>'], ['content' => '<p>Ein langer <b>Text</b> zum Lesen</p>']);
$change('Text Code', ['code' => 1] + $text, ['content' => 'a = 1'], ['content' => 'a = 2']);
$change('leeres Feld ausgeblendet', ['hideEmpty' => 1] + $text, null, ['content' => null]);
$change('Checkbox', ['type' => 'checkbox'], ['content' => 1], ['content' => 0]);
$change('Koordinaten mit Karte', $map, $place, ['lat' => '1.5', 'lng' => '2.5', 'zoom' => 3, 'content' => null]);
$change('Datum', ['type' => 'date'], $date, ['content' => null]);
$change('Kommazahl', ['type' => 'float'], ['content' => '1.5'], ['content' => '2.25']);
$change('Ganzzahl', ['type' => 'integer'], null, ['content' => '7']);
$change('Passwort', ['type' => 'password'], ['content' => 'alt'], ['content' => 'neu']);
$change('Auswahl', ['type' => 'select', 'mode' => 'select', 'selectItems' => "a=A\nb=B"], ['content' => '["a"]'], ['content' => '["b"]']);
$change('Workflow', ['type' => 'select', 'mode' => 'select', 'fieldname' => 'workflow'], ['content' => '["draft"]'], ['content' => '["active"]']);
foreach( ['lookup', 'checkbox', 'radio', 'select'] as $mode ) {
    foreach( ['link', 'relation'] as $type ) {
        $change("$type $mode", ['type' => $type, 'mode' => $mode, 'containers' => '["3","4"]'], $one, $linked);
        $change("$type $mode, jetzt leer", ['type' => $type, 'mode' => $mode, 'containers' => '["3"]'], $one, ['content' => []]);
    }
}
$new = ['content' => 'Neu'];
$change('Häkchen gesetzt', $text, null, $new, ['take' => true, 'takeForm' => 'formCheckin']);
$change('Häkchen nicht gesetzt', $text, null, $new, ['take' => false, 'takeForm' => 'formApprove']);
$change('abgewählt', $text, null, $new, ['excludedBy' => 'Ada & Co']);
$change('abgewählt, Name unbekannt', $text, null, $new, ['excludedBy' => '']);
$change('Label in einer Zeile', ['displayLabel' => 'row'] + $text, null, $new);

/* 13. Mehrere Felder: Kein Feld darf das nächste beeinflussen */

$several = function(string $name, array $settings, array $values, array $options = []) use ( $page, $single, $base ): void
{
    $fields = $content = [];
    foreach( $settings as $i => $field ) {
        $fields[$i + 1] = ['id' => $i + 1, 'label' => 'Feld '. ( $i + 1 )] + $field + $base;
        $content[$i + 1] = $values[$i];
    }
    $page("Mehrere: $name", $single(...array_keys($fields)), $fields, array_filter($content), $options);
};
$link = fn(string $type, string $mode, string $containers) => ['type' => $type, 'mode' => $mode, 'containers' => $containers];
$several('Auswahl, Workflow, Auswahl', [['type' => 'select', 'mode' => 'checkbox', 'selectItems' => "active=Eigener Text\nx=X"], ['type' => 'select', 'mode' => 'checkbox', 'fieldname' => 'workflow'], ['type' => 'select', 'mode' => 'checkbox', 'selectItems' => 'y=Y']], [['content' => '["x"]'], ['content' => '["active"]'], ['content' => '["y"]']]);
$several('zwei Links', [$link('link', 'checkbox', '["3"]'), $link('link', 'checkbox', '["4"]')], [$one, $medium]);
$several('Relation nach Link', [$link('link', 'radio', '["3"]'), $link('relation', 'checkbox', '["4"]')], [null, null]);
$several('Relation nach Suche', [$link('link', 'lookup', '["3"]'), $link('relation', 'checkbox', '["4"]')], [$one, null]);
$several('zwei Relationen', [$link('relation', 'checkbox', '["3"]'), $link('relation', 'radio', '["4"]')], [$one, $medium]);
$several('Text, Datei, Text', [$text, ['type' => 'upload'], ['autolink' => 1, 'mask' => '00/00'] + $text, $text], [['content' => 'Eins'], ['content' => '1/bild.png', 'focus' => '1/2'], ['content' => '1234'], ['content' => '5678']]);

/* 14. Datenbankfehler: Die Ansicht erscheint trotzdem, der Fehler steht im Protokoll */

tBroken('posts', fn() => $case('Datenbankfehler Beiträge', $link('link', 'checkbox', '["3"]'), $one));
tBroken('content_container', function() use ( $case, $link, $one ) {
    foreach( ['lookup', 'checkbox', 'select'] as $mode ) {
        $case("Datenbankfehler Container, $mode", $link('link', $mode, '["3"]'), $one);
    }
});
tBroken('template', function() use ( $case, $template ) {
    $case('Datenbankfehler Vorlagen', $template, ['content' => '["1"]']);
    $case('Datenbankfehler Vorgabe', $template, null, ['defaultTemplate' => 1]);
});
tBroken('template_container', fn() => $case('Datenbankfehler Ordner', $template, ['content' => '["1"]']));

tCompareCases($cases);
