<?php

/* Bedienung im echten Browser: Felder der Bearbeiten-Maske, auch in einem gerade hinzugefügten Absatz */

include __DIR__ .'/click_setup.php';

/* Beispieldaten: Beitrag mit allen Feldern, die JavaScript brauchen. Dieselben Felder stehen auch im Absatz (Container 2). */

$own = ['clientId' => $clientId, 'created' => '2026-01-02 03:04:05', 'createdBy' => $ugcId];
$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'visible', `checkout` = NULL");
$map = ['showMap' => 1, 'height' => 200, 'mapType' => 'map', 'zoom' => 5, 'width' => 100, 'widthUnit' => 'percent'];
$ids = [];
foreach( [1, 2] as $containerId )
{
    $add = function(string $type, string $name, array $settings = []) use ( $pdo, $clientId, $containerId, &$ids ): void {
        $ids[$containerId][$name] = tInsert($pdo, 'fields', $settings + ['clientId' => $clientId, 'containerId' => $containerId, 'type' => $type, 'fieldname' => $name, 'label' => ucfirst($name), 'view' => 1, 'edit' => 1, 'width' => 100, 'widthUnit' => 'percent']);
    };
    $add('text', 'absatztext', ['height' => 5, 'rte' => 1, 'help' => '<p>Hilfe</p>']);
    $add('text', 'code', ['height' => 5, 'code' => 1]);
    foreach( ['zaehler' => [null, null], 'mindestens' => [3, null], 'hoechstens' => [null, 9], 'zwischen' => [3, 9]] as $name => [$min, $max] ) {
        $add('text', $name, ['height' => 1, 'counter' => 1, 'counterMin' => $min, 'counterMax' => $max]);
    }
    $add('coordinates', 'ort', $map);
    $add('link', 'links', ['mode' => 'lookup', 'containers' => '["3"]', 'sortable' => 1]);
    $add('text', 'beschreibung', ['height' => 3]);
    $add('search', 'suche', ['serpTitle' => $field[$containerId]['title'], 'serpDescription' => $ids[$containerId]['beschreibung']]);
    if( $containerId === 1 ) {
        $add('coordinates', 'festort', $map + ['readonly' => 1]);
        $add('upload', 'datei');
    }
    $add('date', 'datum', ['time' => 1]);
    $add('action', 'aktion', ['action' => json_encode(['buttonLabel' => 'Los', 'url' => 'https://example.test/', 'method' => 'GET', 'headers' => [], 'timeout' => 20, 'sourceFields' => [$field[$containerId]['title']], 'response' => 'single',
        'mappings' => [['key' => '', 'fieldId' => $ids[$containerId]['absatztext'], 'condition' => 'always', 'values' => [], 'position' => 'replace', 'separator' => '']]])]);
    $pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = ?')->execute([json_encode(['tabs' => ['a' => 'Inhalt'], 'fieldsets' => ['a' => ['rows' => [['headline' => null,
        'blocks' => [[$field[$containerId]['title'], $field[$containerId]['url'], ...( $containerId === 1 ? [$field[1]['absatz']] : [] ), ...array_values($ids[$containerId])]]]]]]]), $containerId]);
}
$targets = [$page, $create(3, 'Zweite Seite'), $create(3, 'Dritte Seite')];
mkdir($site .'media/test', 0777, true);
// Bild mit 400 x 200 Pixeln
$image = imagecreatetruecolor(400, 200);
imagepng($image, $site .'media/test/bild.png');
foreach( [
    ['absatztext', 'text', ['content' => '<p>Text</p>']], ['code', 'text', ['content' => '<b>Code</b>']], ['zwischen', 'text', ['content' => 'abc']],
    ['ort', 'coordinates', ['lat' => 48.1, 'lng' => 11.5, 'zoom' => 7]], ['festort', 'coordinates', ['lat' => 50, 'lng' => 10, 'zoom' => 9]],
    ['datei', 'upload', ['content' => 'test/bild.png', 'filesize' => 100, 'width' => 400, 'height' => 200, 'focus' => '50/50']], ['links', 'link', []],
] as [$name, $type, $values] ) {
    tInsert($pdo, 'content', $values + ['clientId' => $clientId, 'containerId' => 1, 'postId' => $article, 'fieldId' => $ids[1][$name], 'fieldname' => $name, 'type' => $type]);
}
foreach( $targets as $i => $target ) {
    tInsert($pdo, 'relation', ['fieldId' => $ids[1]['links'], 'fieldname' => 'links', 'postId' => $article, 'targetId' => $target, 'order' => $i + 1]);
}

/* Hilfen */

$edit = "{$url}admin/content/?action=edit&id=$article";
$value = fn(string $selector) => $tab->js('document.querySelector('. json_encode($selector) .').value');
$text = fn(string $selector) => trim((string)$tab->js('document.querySelector('. json_encode($selector) .')?.textContent'));
// Feld im Beitrag bzw. im zuletzt hinzugefügten Absatz ($new): Selektor für das Eingabefeld und für alles darum herum
$new = false;
$input = function(string $name, string $part = '') use ( &$new, $ids, $field ): string {
    $id = ( $new ? $ids[2] + $field[2] : $ids[1] + $field[1] )[$name];
    return ( $new ? '.card-embeds > .card-embed:last-child ' : '' ) ."[name\$=\"][$id]". ( $part === '' ? '' : "[$part]" ) .'"]';
};
$around = function(string $name) use ( &$new, $ids, $tab ): string {
    $id = $ids[$new ? 2 : 1][$name];
    return ( $new ? '.card-embeds > .card-embed:last-child ' : '' ) .".card-field[data-field-id=\"$id\"]";
};
$part = function(string $label, callable $run) use ( $tab, &$new ): void
{
    $label .= $new ? ' im neuen Absatz' : '';
    try {
        $run($label);
        tCheck("$label: keine JavaScript-Fehler", !$tab->errors(), $tab->errors());
    } catch (RuntimeException $e) {
        tCheck($label, false, $e->getMessage());
    }
};

$enter($email);

/* 1. Alle Felder, zuerst im Beitrag, dann im neuen Absatz */

foreach( [false, true] as $new )
{
    $tab->open($edit);
    if( $new ) {
        $tab->click('.addRelation[data-target]');
        $tab->settle();
        // Editoren im Absatz brauchen einen Moment
        $tab->js('new Promise(done => setTimeout(done, 300))');
    }

    $part('Karte', function(string $label) use ( $tab, $input, $value, $around, &$new ): void
    {
        $map = 'maps['. json_encode($tab->js('document.querySelector('. json_encode($around('ort') .' .card-map') .').id')) .']';
        $state = fn() => $tab->js("(m => [m.view, m.markers])($map)");
        $start = $new ? [[[48.78, 9.18], 5], [[48.78, 9.18]]] : [[[48.1, 11.5], 7], [[48.1, 11.5]]];
        tCheck("$label: Mitte, Zoom und Marker", $state() == $start, $state());
        $tab->js("void $map.fire('click', { latlng: { lat: 10.12345678, lng: -20.5 } })");
        $moved = $tab->js("(m => [m.view[0].lat, m.view[1], m.markers.length, m.markers[0].lng])($map)");
        tCheck("$label: Klick setzt den Marker", $moved == [10.12345678, $start[0][1], 1, -20.5] && $value($input('ort', 'lat')) === '10.123457' && $value($input('ort', 'lng')) === '-20.500000', [$moved, $value($input('ort', 'lat')), $value($input('ort', 'lng'))]);
        $tab->js("(m => { m.view[1] = 12; m.fire('zoomend'); })($map)");
        tCheck("$label: Zoom wird übernommen", $value($input('ort', 'zoom')) === '12', $value($input('ort', 'zoom')));
    });

    $part('Zeichenzähler', function(string $label) use ( $tab, $input, $around, $text ): void
    {
        $states = [];
        foreach( ['zaehler', 'mindestens', 'hoechstens', 'zwischen'] as $name ) {
            foreach( ['ab', 'abcä', 'abcdefghij'] as $content ) {
                $tab->type($input($name), $content, true);
                // Beim Loslassen der Taste
                $tab->key('Shift');
                $states[$name][] = $tab->js('(e => e.querySelector("span").textContent + (e.classList.contains("red") ? "!" : ""))(document.querySelector('. json_encode($around($name) .' .counter') .'))');
            }
        }
        tCheck("$label: Anzahl und Warnung", $states === ['zaehler' => ['2', '4', '10'], 'mindestens' => ['2!', '4', '10'], 'hoechstens' => ['2', '4', '10!'], 'zwischen' => ['2!', '4', '10!']], $states);
    });

    $part('Vorschau der Suche', function(string $label) use ( $tab, $input, $around, $text ): void
    {
        $tab->type($input('title'), str_repeat('t', 70), true);
        $tab->key('Shift');
        $tab->type($input('beschreibung'), str_repeat('b', 146), true);
        $tab->key('Shift');
        $long = [$text($around('suche') .' .card-serp-title'), $text($around('suche') .' .card-serp-text')];
        $tab->type($input('title'), 'Kurz', true);
        $tab->key('Shift');
        tCheck("$label: gekürzt", $long === [str_repeat('t', 65) .' ...', str_repeat('b', 145) .' ...'] && $text($around('suche') .' .card-serp-title') === 'Kurz', $long);
    });

    $part('Code-Editor', function(string $label) use ( $tab, $input, $around, $value, &$new ): void
    {
        $editor = 'ace.edit(document.querySelector('. json_encode($around('code') .' .card-code-edit') .'))';
        $shown = $tab->js("$editor.getValue()");
        $tab->js("$editor.setValue('<i>Neu</i>')");
        tCheck("$label: zeigt den Code und schreibt ihn ins Formular", $shown === ( $new ? '' : '<b>Code</b>' ) && $value($input('code')) === '<i>Neu</i>', [$shown, $value($input('code'))]);
    });

    $part('Rich-Text-Editor', function(string $label) use ( $tab, $around ): void
    {
        $editor = 'document.querySelector('. json_encode($around('absatztext') .' .ck-editor__editable') .').ckeditorInstance';
        $html = '<h1>A</h1><h6>B</h6><p><a href="https://example.test" download="file">C</a><a href="https://b.test" target="_blank" rel="noopener noreferrer">D</a><a href="https://c.test" rel="nofollow">E</a></p>';
        $tab->js("$editor.setData(". json_encode($html) .')');
        $kept = $tab->js("$editor.getData()");
        tCheck("$label: Überschriften und Angaben zu Links", $kept === $html, $kept);

        // Der Editor vergibt Listenpunkten zufällige Kennungen und je nach Einstellung Klassen, beides darf nicht gespeichert werden
        $html = '<ul><li><strong>A</strong><ol><li>B</li></ol></li></ul><blockquote><p>C</p></blockquote><figure class="table"><table><tbody><tr><td>D</td></tr></tbody></table></figure>';
        $saved = $tab->js("(e => { e.setData(". json_encode($html) .'); e.updateSourceElement(); return [e.getData(), e.sourceElement.value]; })('. $editor .')');
        tCheck("$label: Listen, Zitat und Tabelle unverändert, auch im Formular", $saved === [$html, $html], $saved);
    });

    $part('Aktion', function(string $label) use ( $tab, $input, $around, $value, $text, $ids, $field, &$new, $url ): void
    {
        $of = ( $new ? $ids[2] + $field[2] : $ids[1] + $field[1] );
        $editor = 'document.querySelector('. json_encode($around('absatztext') .' .ck-editor__editable') .').ckeditorInstance';
        $tab->js("$editor.setData('<p>Vorher</p>')");
        $tab->type($input('title'), 'Titel', true);
        // Die Antwort des Servers kommt hier vom Test
        $tab->js('window.sent = []; window.realAjax = $.ajax; $.ajax = options => { sent.push(options); window.answer = $.Deferred(); return answer.promise(); }; 0');
        $tab->click($around('aktion') .' ._fieldAction');
        $tab->click($around('aktion') .' ._fieldAction');
        $running = [$tab->js('sent.length'), $text($around('aktion') .' .card-action-message')];
        $sent = $tab->js('(o => [o.url, String(o.data.field), JSON.parse(o.data.values)])(sent[0])');
        tCheck("$label: schickt die Eingaben derselben Ebene, nur einmal", $running[0] === 1 && $running[1] !== '' && $sent[0] === "{$url}admin/ajax/fieldAction.php" && $sent[1] === (string)$ids[$new ? 2 : 1]['aktion']
            && ( $sent[2][$of['title']] ?? '' ) === 'Titel' && ( $sent[2][$of['absatztext']] ?? '' ) === '<p>Vorher</p>' && isset($sent[2][$of['ort']]['lat'], $sent[2][$of['datum']]['time']) && count(array_diff(array_keys($sent[2]), $of)) === 0, [$running, $sent]);
        $tab->js('void answer.resolve('. json_encode(['ok' => true, 'message' => 'Fertig', 'fields' => [
            $of['title'] => ['type' => 'text', 'value' => 'Neuer Titel'], $of['absatztext'] => ['type' => 'text', 'value' => '<p>Nachher</p>'],
            $of['ort'] => ['type' => 'coordinates', 'value' => ['lat' => '1.5', 'lng' => '2.5']], $of['datum'] => ['type' => 'date', 'value' => ['date' => '2026-05-06', 'time' => '07:08']],
        ]]) .')');
        tCheck("$label: schreibt die Antwort in die Felder", [$value($input('title')), $tab->js("$editor.getData()"), $value($input('ort', 'lat')), $value($input('ort', 'lng')), $value($input('datum', 'date')), $value($input('datum', 'time')), $text($around('aktion') .' .card-action-message')]
            === ['Neuer Titel', '<p>Nachher</p>', '1.5', '2.5', '2026-05-06', '07:08', 'Fertig'] && $text($around('suche') .' .card-serp-title') === 'Neuer Titel', $text($around('suche') .' .card-serp-title'));
        $states = [];
        foreach( ['answer.resolve({ ok: false, message: "Schade" })', 'answer.reject({ status: 403 })', 'answer.reject({ status: 500 })'] as $answer ) {
            $tab->click($around('aktion') .' ._fieldAction');
            $tab->js("void $answer");
            $states[] = $tab->js('(e => [e.textContent, e.classList.contains("error")])(document.querySelector('. json_encode($around('aktion') .' .card-action-message') .'))');
        }
        $tab->js('$.ajax = realAjax; 0');
        tCheck("$label: Fehler werden gemeldet", $states[0] === ['Schade', true] && $states[1][1] && $states[2][1] && $states[1][0] !== $states[2][0] && $states[1][0] !== '', $states);
    });

    $part('Hilfetext', function(string $label) use ( $tab, $around, $text ): void
    {
        $tab->click($around('absatztext') .' ._fieldHelp');
        tCheck("$label: Fenster mit dem Text", $tab->visible('#fieldHelpModal') && $text('#fieldHelpModal .card-help-text') === 'Hilfe');
        $tab->click('#fieldHelpModal .close');
    });
}

/* 2. Verknüpfungen sortieren und entfernen */

$new = false;
$tab->open($edit);
$part('Verknüpfungen', function(string $label) use ( $tab, $input, $around, $value, $targets ): void
{
    $list = $around('links') .' .card-lookup';
    tCheck("$label: Reihenfolge", $value($input('links')) === implode(',', $targets), $value($input('links')));
    $tab->drag("$list > :nth-child(3) .name", "$list > :nth-child(1) .name", 0, -12);
    tCheck("$label: gezogen", $value($input('links')) === "$targets[2],$targets[0],$targets[1]", $value($input('links')));
    $tab->click("$list > :nth-child(2) .remove");
    tCheck("$label: entfernt", $value($input('links')) === "$targets[2],$targets[1]" && $tab->count("$list > li") === 2, $value($input('links')));
    $tab->js('document.querySelector('. json_encode("$list > :nth-child(2) .name") .').focus()');
    $tab->key('ArrowUp');
    $up = $value($input('links'));
    $tab->key('ArrowDown');
    tCheck("$label: mit den Pfeiltasten hin und zurück", $up === "$targets[1],$targets[2]" && $value($input('links')) === "$targets[2],$targets[1]", [$up, $value($input('links'))]);
});

/* 3. Bild: Fokuspunkt */

$part('Fokuspunkt', function(string $label) use ( $tab, $input, $around, $value ): void
{
    $image = $around('datei') .' .card-image';
    $focus = $input('datei', 'focus');
    $size = $tab->js('(e => [e.width, e.height])(document.querySelector('. json_encode("$image img") .').getBoundingClientRect())');
    $near = function(string $x, string $y) use ( $value, $focus ): bool {
        [$a, $b] = explode('/', $value($focus) .'/');
        return abs((int)$a - (int)$x) <= 1 && abs((int)$b - (int)$y) <= 1;
    };
    // Vom Punkt in der Mitte ein Viertel nach rechts ziehen
    $tab->drag("$image .circle", "$image .circle", (int)($size[0] / 4), 0);
    tCheck("$label: gezogen", $near(75, 50), [$size, $value($focus)]);
    $tab->click("$image .circle button");
    tCheck("$label: entfernt", $value($focus) === '' && $tab->count("$image .circle") === 0, $value($focus));
    $tab->click("$image i");
    tCheck("$label: Klick setzt ihn", $near(50, 50) && $tab->count("$image .circle") === 1, $value($focus));
    $tab->drag("$image .circle", "$image .circle", 0, (int)($size[1] / 4));
    tCheck("$label: danach wieder ziehbar", $near(50, 75), $value($focus));
});

/* 4. Absätze sortieren und löschen, danach speichern */

$part('Absätze', function(string $label) use ( $tab, $field, $pdo, $article ): void
{
    $titles = fn() => $tab->js('[...document.querySelectorAll(".card-embeds > .card-embed")].map(e => e.querySelector(\'[name$="]['. $field[2]['title'] .']"]\').value)');
    // Zugeklappt sind sie niedrig genug zum Ziehen
    $tab->click('.card-embeds > :nth-child(1) .open-close');
    $tab->click('.card-embeds > :nth-child(2) .open-close');
    $tab->drag('.card-embeds > :nth-child(2) .card-embed-controls .space', '.card-embeds > :nth-child(1) .card-embed-controls .space', 0, -10);
    tCheck("$label: gezogen", $titles() === ['Absatz zwei', 'Absatz eins'], $titles());
    $tab->js('document.querySelector(".card-embeds > :nth-child(1) .card-embed-controls").focus()');
    $tab->key('ArrowDown');
    $down = $titles();
    $tab->key('ArrowUp');
    tCheck("$label: mit den Pfeiltasten hin und zurück", $down === ['Absatz eins', 'Absatz zwei'] && $titles() === ['Absatz zwei', 'Absatz eins'] && $tab->js('document.activeElement.matches(".card-embeds > :nth-child(1) > .card-embed-controls")'), [$down, $titles()]);
    $tab->js('document.querySelector(".card-lookup").scrollIntoView()');
    $tab->follow(fn() => $tab->click('[data-submit="formSubmit"]'));
    $saved = $pdo->query("SELECT p.`title` FROM `cube_relation` r JOIN `cube_posts` p ON p.`id` = r.`targetId` WHERE r.`postId` = $article AND r.`fieldId` = {$field[1]['absatz']} ORDER BY r.`order`")->fetchAll(PDO::FETCH_COLUMN);
    tCheck("$label: Reihenfolge gespeichert", str_ends_with($tab->url(), "/content/?id=$article") && $saved === ['Absatz zwei', 'Absatz eins'], [$tab->url(), $saved]);
});
$part('Nur lesen', function(string $label) use ( $tab ): void {
    $maps = $tab->js('Object.values(maps).map(m => [m.view, m.markers]).sort((a, b) => a[0][0][0] - b[0][0][0])');
    tCheck("$label: Karten mit Marker", $maps == [[[[48.1, 11.5], 7], [[48.1, 11.5]]], [[[50, 10], 9], [[50, 10]]]], $maps);
});
$tab->open($edit);
$part('Karte nur lesen', function(string $label) use ( $tab ): void {
    $map = $tab->js('(m => [m.view, m.markers])(Object.values(maps).find(m => m.view[1] === 9))');
    tCheck("$label: fester Ort in der Maske", $map == [[[50, 10], 9], [[50, 10]]], $map);
});

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();