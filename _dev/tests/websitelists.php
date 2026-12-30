<?php

/* Listen der Website: cbTemplate() mit Abfrage, Suchbedingungen, Sortierung, Schleife und cbList(), mit websitelists.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\websitelists.php neu
// schreibt websitelists.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.

// Zu wissen: "preis" ist hier ein Textfeld und wird als Text verglichen und sortiert ("10" steht vor "5"), "betrag" und "stueck" sind
// Zahlenfelder. cbList() kennt Trefferzahlen erst in der Schleife, das ist hier so festgehalten, wie es heute ist.

include __DIR__ .'/websitesetup.php';

/* Beispieldaten */

foreach( [1 => 1, 2 => 1, 3 => 1, 9 => 2] as $id => $clientId ) {
    tInsert($pdo, 'content_container', ['id' => $id, 'clientId' => $clientId, 'type' => 'content', 'name' => "Container $id"]);
}
tInsert($pdo, 'template_container', ['id' => 1, 'clientId' => 1, 'name' => 'Vorlagen', 'caching' => 'enabled']);

// Container 1: Artikel, Container 2: Autoren, Container 3: Verlage
$post(1, 'Seite', ['containerId' => 3]);
$post(11, 'Banane', [], ['farbe' => 'gelb', 'preis' => '5', 'text' => '100% reif', 'leer' => '']);
$post(12, 'Apfel', [], ['farbe' => 'rot', 'preis' => '10', 'text' => '100 Stück', 'leer' => 'x']);
$post(13, 'Kirsche', [], ['farbe' => 'rot', 'preis' => '7', 'text' => 'a_b']);
$post(14, 'Dattel', [], ['preis' => '7', 'text' => 'a\\b axb']);
$post(15, 'Entwurf', ['workflow' => 'draft'], ['farbe' => 'rot', 'preis' => '1']);
$post(16, 'Geplant', ['online' => '2099-01-01'], ['farbe' => 'rot']);
$post(17, 'Abgelaufen', ['offline' => '2021-01-01'], ['farbe' => 'rot']);
$post(18, 'Gelöscht', ['deleted' => 1], ['farbe' => 'rot']);
$post(19, 'Fremd', ['clientId' => 2], ['farbe' => 'rot']);
$post(21, 'Anna', ['containerId' => 2], ['ort' => 'Wien']);
$post(22, 'Bert', ['containerId' => 2], ['ort' => 'Bonn']);
$post(23, 'Carl', ['containerId' => 2, 'workflow' => 'draft'], ['ort' => 'Kiel']);
$post(31, 'Verlag Nord', ['containerId' => 3]);

// Erstellt und geändert steht nur in "posts", die Felder dazu sind leer. 13 wurde nie geändert.
foreach( [11 => ['2026-01-03 08:00:00', '2026-01-05 08:00:00'], 12 => ['2026-01-01 08:00:00', '2026-01-09 08:00:00'], 13 => ['2026-01-07 08:00:00', null], 14 => ['2026-01-02 08:00:00', '2026-01-04 08:00:00']] as $id => $dates ) {
    $pdo->prepare('UPDATE cube_posts SET created = ?, changed = ? WHERE id = ?')->execute([...$dates, $id]);
    foreach( ['created', 'changed'] as $fieldname ) {
        tInsert($pdo, 'content', ['clientId' => 1, 'containerId' => 1, 'postId' => $id, 'fieldname' => $fieldname, 'type' => 'date']);
    }
}

// Artikel -> Autoren -> Verlag
foreach( [[41, 'waren', 42], [41, 'waren', 43], [41, 'waren', 44], [41, 'waren', 45], [41, 'waren', 46], [43, 'zubehoer', 42], [44, 'zubehoer', 45], [11, 'autor', 21], [11, 'autor', 22], [12, 'autor', 22], [13, 'autor', 23], [21, 'verlag', 31], [23, 'verlag', 31]] as $i => [$from, $fieldname, $to] ) {
    tInsert($pdo, 'relation', ['postId' => $from, 'fieldname' => $fieldname, 'targetId' => $to, 'order' => $i]);
}
foreach( [11, 12, 13] as $id ) {
    tInsert($pdo, 'content', ['clientId' => 1, 'containerId' => 1, 'postId' => $id, 'fieldname' => 'autor', 'type' => 'relation']);
}

// Container 4: Waren mit Zahlenfeldern. 45 hat eine leere Zeile, 46 gar keine. 47 hat denselben Feldnamen als Textfeld.
tInsert($pdo, 'content_container', ['id' => 4, 'clientId' => 1, 'type' => 'content', 'name' => 'Waren']);
tInsert($pdo, 'content_container', ['id' => 5, 'clientId' => 1, 'type' => 'content', 'name' => 'Texte']);
$numbers = ['betrag' => 'float', 'stueck' => 'integer'];
$post(41, 'Neun', ['containerId' => 4], ['betrag' => '9', 'stueck' => '9'], $numbers);
$post(42, 'Zehn', ['containerId' => 4], ['betrag' => '10.5', 'stueck' => '10'], $numbers);
$post(43, 'Hundert', ['containerId' => 4], ['betrag' => '100', 'stueck' => '100'], $numbers);
$post(44, 'Minus', ['containerId' => 4], ['betrag' => '-20', 'stueck' => '-3'], $numbers);
$post(45, 'Leer', ['containerId' => 4], ['betrag' => null, 'stueck' => ''], $numbers);
$post(46, 'Ohne', ['containerId' => 4]);
$post(47, 'Text', ['containerId' => 5], ['betrag' => '9 Euro']);
tInsert($pdo, 'content', ['clientId' => 1, 'containerId' => 4, 'postId' => 41, 'fieldname' => 'waren', 'type' => 'relation']);

/* Templates und Abfragen */

$start = '<!-- CUBECMS: loop start -->';
$end = '<!-- CUBECMS: loop end -->';
$altStart = '<!-- CUBECMS: loop_alt start -->';
$altEnd = '<!-- CUBECMS: loop_alt end -->';
$title = '<?php cbData(["field"=>"title"]); ?>';
$list = fn(string $option) => '<?php cbList(["'. $option .'"=>true]); ?>';
$random = '{<?php echo bin2hex(random_bytes(4)); ?>}';

$templates = [
    'zeile'       => "$start$title,$end",
    'rahmen'      => "[vor|$start$title,$end|nach]",
    'wechsel'     => "[$start$title,$end|dazwischen|$altStart<b>$title</b>,$altEnd|nach]",
    'nuralt'      => "$altStart$title$altEnd",
    'ohneende'    => "vor$start$title",
    'altohneende' => "$start$title,$end|$altStart$title",
    'detail'      => "Detail: $title",
    'variablen'   => "<?php \$summe = 0; ?>$start<?php \$summe += cbData([\"field\"=>\"preis\",\"tempvar\"=>\"p\"]); ?>$end<?php echo \$summe .' '. \$hits .' '. \$total .' '. count(\$ids) .' '. ( \$array['eigenes'] ?? '-' ) .' '. \$template['filename']; ?>",
    'zaehler'     => $list('hits') .'/'. $list('total') ." $start". $list('counter') .'.'. $list('counterAll') .":$title". ' ' ."$end| erster ". $list('first') .', letzter '. $list('last') .', alle <?php echo implode(" ", cbList(["ids"=>true])); ?>',
    'zaehlerplus' => "$start<?php cbList([\"counter\"=>true,\"prefix\"=>\"(\",\"suffix\"=>\")\"]); \$wert = cbList([\"counter\"=>true,\"tempvar\"=>\"n\"]); echo \"\$wert\$tempvar[n]\"; ?>$end",
    'listval'     => "$start<?php echo json_encode([\$listval['hits'], \$listval['total'], \$listval['skip'], \$listval['ids'], \$listval['template']['filename'], \$postId_TEMP]); ?>$end",
    'aussen'      => "$start$title(<?php cbTemplate([\"template\"=>\"innen\",\"query\"=>\"personen\",\"sort\"=>\"title\"]); ?>)". $list('counter') .'/'. $list('hits') ." $end",
    'innen'       => "$start$title". $list('counter') .'/'. $list('hits') .";$end",
    'autoren'     => "$start$title(<?php cbData([\"field\"=>\"autor\",\"template\"=>\"innen\"]); ?>)". $list('counter') ." $end",
    'fehler'      => "$start$title<?php if( cbList([\"counter\"=>true,\"tempvar\"=>\"n\"]) === 2 ) { throw new RuntimeException('Absicht'); } ?>$end",
    'zufall'      => "$start$title$random$end",
    'syntax'      => "$start<?php if( ?>$end",
];
$id = 100;
foreach( $templates as $name => $code ) {
    $template(++$id, $name, $code);
}
$template(++$id, 'papierkorb', "$start$title$end", ['deleted' => 1]);
$template(++$id, 'ohnedatei', null);
$template(++$id, 'zeitcache', "$start$title$random$end", ['cachetime' => 10]);

foreach( [
    'artikel' => ['containers' => '[1]'], 'personen' => ['containers' => '[2]'], 'beide' => ['containers' => '["2","1"]'], 'nachtitel' => ['containers' => '[1]', 'sort' => 'title', 'order' => 'desc'],
    'neueste' => ['containers' => '[1]', 'sort' => 'created', 'order' => 'desc'], 'nachid' => ['containers' => '[1]', 'sort' => 'id', 'order' => 'desc'],
    'waren' => ['containers' => '[4]'], 'warentexte' => ['containers' => '[4,5]'], 'nachbetrag' => ['containers' => '[4]', 'sort' => 'betrag', 'order' => 'desc'],
    'leer' => ['containers' => '[]'], 'keine' => ['containers' => null], 'ungueltig' => ['containers' => '[1'], 'gemischt' => ['containers' => '["1 OR 1=1","abc",1]'], 'fremd' => ['containers' => '[9]'],
    'weg' => ['containers' => '[1]', 'deleted' => 1],
] as $name => $values ) {
    $template(++$id, $name, null, $values + ['type' => 'query']);
}

/* Aufrufe: [Beschreibung => Optionen von cbTemplate()] */

$query = fn(array $options = [], string $name = 'artikel') => $options + ['template' => 'zeile', 'query' => $name];
$sv = fn(array ...$and) => $query(['sv' => $and]);
$numbers = fn(array ...$and) => $query(['sv' => $and], 'waren');
$is = fn(string $field, mixed $value, string $operator = 'equal', string $condition = 'include') => ['field' => $field, 'operator' => $operator, 'value' => $value, 'condition' => $condition];

$calls = [
    // Abfrage und Container
    'Abfrage: nur sichtbare Beiträge des Mandanten' => $query(),
    'Abfrage: mehrere Container' => $query([], 'beide'),
    'Abfrage: ohne Container' => $query([], 'leer'),
    'Abfrage: Container fehlt' => $query([], 'keine'),
    'Abfrage: Container ungültig' => $query([], 'ungueltig'),
    'Abfrage: Container teilweise ungültig' => $query([], 'gemischt'),
    'Abfrage: Container eines anderen Mandanten' => $query([], 'fremd'),
    'Abfrage: im Papierkorb' => $query([], 'weg'),
    'Abfrage: unbekannt' => $query([], 'gibtsnicht'),
    'Abfrage: leer angegeben' => $query([], ''),
    'Abfrage: Code-Template statt Abfrage' => $query([], 'detail'),

    // Template
    'Template: ohne Abfrage' => ['template' => 'detail'],
    'Template: fehlt' => ['query' => 'artikel'],
    'Template: leer' => ['template' => ' ', 'query' => 'artikel'],
    'Template: unbekannt' => ['template' => 'gibtsnicht'],
    'Template: im Papierkorb' => ['template' => 'papierkorb', 'query' => 'artikel'],
    'Template: Datei fehlt' => ['template' => 'ohnedatei', 'query' => 'artikel'],
    'Template: Abfrage statt Code' => ['template' => 'artikel'],
    'Template: Liste ohne Abfrage' => ['template' => 'zeile'],

    // Sortierung und Ausschnitt
    'Sortierung: aus der Abfrage' => $query([], 'nachtitel'),
    'Sortierung: Aufruf vor Abfrage' => $query(['order' => 'asc'], 'nachtitel'),
    'Sortierung: Aufruf leer' => $query(['sort' => '', 'order' => ''], 'nachtitel'),
    'Sortierung: Titel' => $query(['sort' => 'title']),
    'Sortierung: Adresse absteigend' => $query(['sort' => 'url', 'order' => 'desc']),
    'Sortierung: Feld' => $query(['sort' => 'preis']),
    'Sortierung: Feld absteigend, Großschreibung' => $query(['sort' => 'preis', 'order' => 'DESC']),
    'Sortierung: Feld, das nicht jeder Beitrag hat' => $query(['sort' => 'farbe']),
    'Sortierung: Abfrage nach Erstellt absteigend' => $query([], 'neueste'),
    'Sortierung: Abfrage nach ID absteigend' => $query([], 'nachid'),
    'Sortierung: Erstellt' => $query(['sort' => 'created']),
    'Sortierung: Geändert, sonst Erstellt' => $query(['sort' => 'changed']),
    'Sortierung: Geändert absteigend' => $query(['sort' => 'changed', 'order' => 'desc']),
    'Sortierung: unbekanntes Feld' => $query(['sort' => 'gibtsnicht']),
    'Sortierung: Feldname mit Sonderzeichen' => $query(['sort' => 'title` DESC -- ']),
    'Sortierung: Richtung ungültig' => $query(['sort' => 'title', 'order' => 'seitwärts']),
    'Sortierung: ohne Feld absteigend' => $query(['order' => 'desc']),
    'Ausschnitt: max' => $query(['max' => 2, 'template' => 'zaehler']),
    'Ausschnitt: skip' => $query(['skip' => 1, 'template' => 'zaehler']),
    'Ausschnitt: skip und max' => $query(['skip' => 1, 'max' => 2, 'template' => 'zaehler']),
    'Ausschnitt: skip hinter dem Ende' => $query(['skip' => 50, 'template' => 'zaehler']),
    'Ausschnitt: negativ' => $query(['skip' => -5, 'max' => -5]),
    'Ausschnitt: max 0' => $query(['max' => 0]),
    'Ausschnitt: Text' => $query(['skip' => '1; DROP', 'max' => '2abc']),

    // Suchbedingungen
    'Suche: UND' => $sv([$is('farbe', 'rot')], [$is('preis', '7')]),
    'Suche: ODER' => $sv([$is('farbe', 'gelb'), $is('title', 'Dattel')]),
    'Suche: UND und ODER' => $sv([$is('farbe', 'gelb'), $is('farbe', 'rot')], [$is('preis', '5'), $is('preis', '10')]),
    'Suche: leere Liste' => $query(['sv' => []]),
    'Suche: leere Gruppe' => $sv([], [$is('farbe', 'gelb')]),
    'Suche: keine Liste' => $query(['sv' => 'farbe=rot']),
    'Suche: Gruppe keine Liste' => $query(['sv' => ['farbe', [$is('farbe', 'gelb')]]]),
    'Suche: Bedingung keine Liste' => $sv(['farbe']),
    'Suche: Bedingung ohne Feld' => $sv([['operator' => 'equal', 'value' => 'rot']]),
    'Suche: Feldname mit Sonderzeichen' => $sv([$is("farbe' OR 1=1", 'rot')]),
    'Suche: Feldname mit Zeilenumbruch' => $sv([$is("farbe\n", 'rot', condition: 'exclude')]),
    'Suche: unbekanntes Feld' => $sv([$is('gibtsnicht', 'rot')]),
    'Suche: unbekanntes Feld ausgeschlossen' => $sv([$is('gibtsnicht', 'rot', condition: 'exclude')]),
    'Suche: unbekannter Vergleich' => $sv([$is('farbe', 'rot', 'ungleich')]),
    'Suche: ohne Vergleich' => $sv([['field' => 'farbe', 'value' => 'rot']]),
    'Suche: ohne Wert' => $sv([['field' => 'leer', 'operator' => 'equal']]),
    'Suche: Liste als Wert' => $sv([$is('farbe', ['rot'])]),
    'Suche: Wert mit Anführungszeichen' => $sv([$is('farbe', "rot' OR '1'='1")]),
    'Suche: % ist kein Platzhalter' => $sv([$is('text', '100%', 'like')]),
    'Suche: _ ist kein Platzhalter' => $sv([$is('text', 'a_b', 'like')]),
    'Suche: \\ ist kein Platzhalter' => $sv([$is('text', 'a\\b', 'start')]),
    'Suche: in mit leerer Liste' => $sv([$is('farbe', [], 'in')]),
    'Suche: in mit leerer Liste ausgeschlossen' => $sv([$is('farbe', [], 'in', 'exclude')]),
    'Suche: in mit Liste in der Liste' => $sv([$is('farbe', [['rot'], 'gelb'], 'in')]),
    'Suche: in mit Text' => $sv([$is('farbe', 'r%', 'in')]),
    'Suche: ID als Liste' => $sv([$is('id', [11, 14, 15], 'in')]),
    'Suche: mit Sortierung und Ausschnitt' => $sv([$is('preis', '4', 'greater')]) + ['sort' => 'title', 'max' => 2],
    'Suche: Erstellt ab' => $sv([$is('created', '2026-01-03', 'greaterEqual')]),
    'Suche: Geändert, nie geänderte fehlen' => $sv([$is('changed', '2026-01-01', 'greaterEqual')]),
    'Suche: nie geändert' => $sv([$is('changed', '', 'empty')]),
    'Suche: gleiches Feld zweimal' => $sv([$is('text', '100', 'start')], [$is('text', 'reif', 'end')]),

    // Zahlenfelder
    'Zahl: Sortierung Kommazahl' => $query(['sort' => 'betrag'], 'waren'),
    'Zahl: Sortierung Kommazahl absteigend' => $query([], 'nachbetrag'),
    'Zahl: Sortierung Ganzzahl' => $query(['sort' => 'stueck'], 'waren'),
    'Zahl: Sortierung zusammen mit einem Textfeld' => $query(['sort' => 'betrag'], 'warentexte'),
    'Zahl: größer' => $numbers([$is('betrag', '9', 'greater')]),
    'Zahl: größer gleich, Wert als Kommazahl' => $numbers([$is('betrag', 10.5, 'greaterEqual')]),
    'Zahl: kleiner, ohne Wert zählt mit' => $numbers([$is('betrag', '9', 'greaterEqual', 'exclude')]),
    'Zahl: kleiner bei leerem Text' => $numbers([$is('stueck', '9', 'greaterEqual', 'exclude')]),
    'Zahl: leer ist nicht 0' => $numbers([$is('stueck', 0)]),
    'Zahl: von bis' => $numbers([$is('betrag', 9, 'greaterEqual')], [$is('betrag', 100, 'greaterEqual', 'exclude')]),
    'Zahl: gleich in anderer Schreibweise' => $numbers([$is('betrag', '10.50')]),
    'Zahl: ungleich' => $numbers([$is('betrag', '10.50', condition: 'exclude')]),
    'Zahl: in mit Liste' => $numbers([$is('betrag', ['9.0', 'abc', 100], 'in')]),
    'Zahl: in mit Liste ausgeschlossen' => $numbers([$is('betrag', ['9.0', 'abc', 100], 'in', 'exclude')]),
    'Zahl: in mit Liste ohne Zahl' => $numbers([$is('betrag', ['abc'], 'in')]),
    'Zahl: Anfang bleibt Text' => $numbers([$is('betrag', '10', 'start')]),
    'Zahl: leer' => $numbers([$is('betrag', '', 'empty')]),
    'Zahl: zusammen mit einem Textfeld' => $query(['sv' => [[$is('betrag', '9', 'greaterEqual')]]], 'warentexte'),
    'Zahl: Suche hinter Verknüpfung' => $numbers([$is('zubehoer.betrag', '9', 'greater')]),
    'Zahl: Suche hinter Verknüpfung ausgeschlossen' => $numbers([$is('zubehoer.betrag', '9', 'greater', 'exclude')]),

    // Suche über Verknüpfungen
    'Verknüpfung: Feld' => $sv([$is('autor.ort', 'Bonn')]),
    'Verknüpfung: Titel' => $sv([$is('autor.title', 'Anna')]),
    'Verknüpfung: ID' => $sv([$is('autor.id', 22)]),
    'Verknüpfung: Entwurf zählt nicht' => $sv([$is('autor.ort', 'Kiel')]),
    'Verknüpfung: zwei Stufen' => $sv([$is('autor.verlag.title', 'Verlag Nord')]),
    'Verknüpfung: ausgeschlossen' => $sv([$is('autor.ort', 'Wien', condition: 'exclude')]),
    'Verknüpfung: leer' => $sv([$is('autor.ort', '', 'empty')]),
    'Verknüpfung: nicht leer' => $sv([$is('autor.ort', '', 'empty', 'exclude')]),
    'Verknüpfung: in mit Liste' => $sv([$is('autor.ort', ['Wien', 'Kiel'], 'in')]),
    'Verknüpfung: in mit leerer Liste' => $sv([$is('autor.ort', [], 'in')]),
    'Verknüpfung: unbekannt' => $sv([$is('gibtsnicht.ort', 'Wien')]),
    'Verknüpfung: zusammen mit Feld' => $sv([$is('autor.ort', 'Bonn')], [$is('farbe', 'rot')]),
    'Verknüpfung: Punkt am Ende' => $sv([$is('autor.', 'Wien')]),

    // Schleife
    'Schleife: davor und danach' => $query(['template' => 'rahmen']),
    'Schleife: keine Treffer' => $query(['template' => 'rahmen', 'sv' => [[$is('farbe', 'blau')]]]),
    'Schleife: jeder zweite anders' => $query(['template' => 'wechsel', 'alternate' => 2]),
    'Schleife: jeder anders' => $query(['template' => 'wechsel', 'alternate' => 1]),
    'Schleife: alternate 0' => $query(['template' => 'wechsel', 'alternate' => 0]),
    'Schleife: alternate ohne eigenen Teil' => $query(['alternate' => 2]),
    'Schleife: repeat' => $query(['template' => 'wechsel', 'repeat' => 3, 'alternate' => 3]),
    'Schleife: repeat größer als die Liste' => $query(['repeat' => 50]),
    'Schleife: nur anderer Teil' => $query(['template' => 'nuralt']),
    'Schleife: Ende fehlt' => $query(['template' => 'ohneende']),
    'Schleife: Ende des anderen Teils fehlt' => $query(['template' => 'altohneende']),
    'Schleife: ohne Markierung' => $query(['template' => 'detail']),
    'Schleife: Variablen' => $query(['template' => 'variablen', 'eigenes' => 'ja']),
    'Schleife: Fehler im Template' => $query(['template' => 'fehler']),
    'Schleife: Syntaxfehler im Template' => $query(['template' => 'syntax']),
    'Schleife: verschachtelte Abfragen' => $query(['template' => 'aussen']),
    'Schleife: verschachtelt über Verknüpfungen' => $query(['template' => 'autoren']),

    // cbList()
    'cbList: Zähler' => $query(['template' => 'zaehler']),
    'cbList: prefix, suffix, tempvar' => $query(['template' => 'zaehlerplus']),
    'cbList: $listval' => $query(['template' => 'listval', 'skip' => 2, 'max' => 1]),
];

// Jeder Vergleich für Feld, Titel und Verknüpfung, eingeschlossen und ausgeschlossen
foreach( ['farbe' => 'rot', 'title' => 'Banane', 'autor.title' => 'Bert', 'preis' => '7', 'leer' => 'x', 'id' => '12'] as $field => $value ) {
    foreach( ['equal', 'like', 'start', 'end', 'regex', 'in', 'greater', 'greaterEqual', 'empty'] as $operator ) {
        $text = match( $operator ) { 'like' => mb_substr($value, 1, 2) ?: $value, 'start' => mb_substr($value, 0, 2), 'end' => mb_substr($value, -2), 'regex' => '^'. mb_substr($value, 0, 1), default => $value };
        foreach( ['include', 'exclude'] as $condition ) {
            $calls["Vergleich: $field $operator $condition"] = $sv([$is($field, $text, $operator, $condition)]);
        }
    }
}

// Bei implode() beschreibt jede PHP-Version den Fehler anders, dort zählt nur seine Art
/* Ein Template führt alle Aufrufe aus und gibt Ausgabe, Rückgabe, Beitrag und Liste danach als JSON zurück */

file_put_contents($site .'calls.php', '<?php return '. var_export($calls, true) .';');
$template(1, 'alle', '<?php $results = [];
    foreach( include "'. $site .'calls.php" as $name => $options ) {
        ob_start();
        try { $value = cbTemplate($options); } catch( Throwable $e ) { $value = get_class($e) .": ". preg_replace("/^(implode\(\)): .*/", "$1", $e->getMessage()); }
        $results[$name] = [ob_get_clean(), $value, $postId_TEMP, $listval ?? null];
    }
    echo json_encode($results); ?>');
$template(2, 'ausserhalb', '<?php foreach( ["first", "last", "hits", "total", "counter", "counterAll", "ids", "gibtsnicht"] as $option ) { echo "$option="; var_export(cbList([$option=>true])); echo "\n"; } ?>');
$template(3, 'zufaellig', '<?php cbTemplate(["template"=>"zaehler","query"=>"artikel","random"=>true]); ?>');
$template(4, 'einmal', '{<?php echo bin2hex(random_bytes(4)); ?>}<?php cbTemplate(["template"=>"zufall","query"=>"artikel","max"=>1] + ( isset($_GET["zeit"]) ? ["cachetime"=>$_GET["zeit"]] : [] )); ?>');
$template(5, 'eigenezeit', '{<?php echo bin2hex(random_bytes(4)); ?>}<?php cbTemplate(["template"=>"zeitcache","query"=>"artikel","max"=>1] + ( isset($_GET["zeit"]) ? ["cachetime"=>$_GET["zeit"]] : [] )); ?>');
$template(7, 'zahlen', '<?php foreach( ["asc", "desc"] as $order ) {
    echo json_encode(cbData(["field"=>"waren:title","id"=>41,"sort"=>"betrag","order"=>$order,"tempvar"=>"w"])) ." | ";
    cbData(["field"=>"waren","id"=>41,"sort"=>"betrag","order"=>$order,"template"=>"zeile"]); echo "\n"; } ?>');
$template(6, 'hilfen', '<?php echo cbPagination([], ["skip"=>10,"client"=>1,"text"=>"a b&c"]) ."\n". json_encode(cbPagination([], "x")) ."\n";
    foreach( [["Der schnelle Fuchs", 0], ["Der schnelle Fuchs", 3], ["Der schnelle Fuchs", 8], ["Der schnelle Fuchs", 12], ["Der schnelle Fuchs", 99], ["Donaudampfschiff", 5], ["Größe über", 5], ["eins\nzwei drei", 6]] as [$text, $max] ) { echo "[". cbSubstrFullwords($text, $max) ."]"; } ?>');

$url = tServer($site, ['-d', 'display_errors=0', '-d', 'short_open_tag=0']);
$get = fn(string $query) => (string)file_get_contents("{$url}index.php?client=1&id=1&$query", false, stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 60]]));

$body = $get('template=alle');
$results = json_decode($body, true) ?? [];
tCheck('Alle Aufrufe ausgeführt', count($results) === count($calls), $body);

$cases = [];
$unchanged = true;
foreach( $results as $name => [$output, $value, $postId, $listval] ) {
    $cases[$name] = $output . ( $value === null ? '' : "\nRückgabe: ". json_encode($value, JSON_UNESCAPED_UNICODE) );
    $unchanged = $unchanged && $postId === 1 && $listval === null;
}
tCheck('Nach jedem Aufruf gelten wieder Beitrag und Liste der Seite', $unchanged);

$cases['cbList: außerhalb einer Liste'] = $get('template=ausserhalb');
$cases['Zahl: Verknüpfungen nach Kommazahl sortiert'] = $get('template=zahlen');
$cases['cbPagination und cbSubstrFullwords'] = $get('template=hilfen');

// Zufällige Reihenfolge: immer dieselben Beiträge, nicht immer in derselben Folge
$orders = [];
for( $i = 0; $i < 12; $i++ ) {
    preg_match('/alle ([\d ]+)/', $get('template=zufaellig'), $m);
    $ids = explode(' ', trim($m[1] ?? ''));
    $orders[implode(' ', $ids)] = true;
    sort($ids);
    $sets[implode(' ', $ids)] = true;
}
$cases['Sortierung: zufällig'] = implode(', ', array_keys($sets)) .( count($orders) > 1 ? ' in wechselnder Reihenfolge' : ' immer gleich' );

// Cache: Zufallswerte {…} zeigen beim zweiten Aufruf, was neu erzeugt wurde
foreach( ['ohne Cachezeit' => 'template=einmal', 'Cachezeit im Aufruf' => 'template=einmal&zeit=5', 'Cachezeit ungültig' => 'template=einmal&zeit=abc', 'Cachezeit des Templates' => 'template=eigenezeit', 'Aufruf vor Template: 0' => 'template=eigenezeit&zeit=0', 'Aufruf vor Template: never' => 'template=eigenezeit&zeit=never'] as $name => $query ) {
    $seen = [];
    $cases["Cache: $name"] = preg_replace_callback('/\{([0-9a-f]{8})\}/', function($m) use ( &$seen ) {
        $seen[$m[1]] ??= count($seen) + 1;
        return "{{$seen[$m[1]]}}";
    }, $get($query) ."\n". $get($query));
}

$log = tLog('/ListSearch: |ListRepository: ungültige Container-Angabe/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', $log));

tCompareCases($cases);
