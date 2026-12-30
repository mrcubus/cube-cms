<?php

/* Bedienung im echten Browser: was auf vielen Seiten vorkommt (Menüs, Tabs, Fenster, Baum, Suche, Uploads), dazu Rollen, Felder, Regeln und Struktur */

include __DIR__ .'/click_setup.php';

/* Beispieldaten */

$own = ['clientId' => $clientId, 'created' => '2026-01-02 03:04:05', 'createdBy' => $ugcId];
$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'visible', `depth` = 1");
$pdo->exec('UPDATE `cube_content_container` SET `parentId` = 1, `depth` = 2 WHERE `id` = 2');
$pdo->exec('UPDATE `cube_content_container` SET `checkout` = NULL WHERE `id` = 1');
$child = $create(1, 'Kind');
$pdo->exec("UPDATE `cube_posts` SET `parentId` = $article, `depth` = 2 WHERE `id` = $child");
$grandchild = $create(1, 'Enkel');
$pdo->exec("UPDATE `cube_posts` SET `parentId` = $child, `depth` = 3 WHERE `id` = $grandchild");

// Bild mit Vorschaubild, Zahl mit Eingabemaske
$extra = [
    'datei' => tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => 1, 'type' => 'upload', 'fieldname' => 'datei', 'label' => 'Datei', 'view' => 1, 'edit' => 1]),
    'preis' => tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => 1, 'type' => 'float', 'fieldname' => 'preis', 'label' => 'Preis', 'view' => 1, 'edit' => 1, 'mask' => '0.000,00', 'decimalsView' => 2, 'decimalsEdit' => 2, 'width' => 100, 'widthUnit' => 'percent']),
];
$thumbnail = tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => 1, 'type' => 'thumbnail', 'fieldname' => 'bild', 'label' => 'Bild', 'view' => 1, 'edit' => 1, 'targetField' => $extra['datei'], 'width' => 10, 'height' => 10, 'filetype' => 'jpg', 'mode' => 'scale', 'quality' => 80]);
$structure = ['tabs' => ['a' => 'Inhalt', 'b' => 'Zweiter'], 'fieldsets' => [
    'a' => ['rows' => [['headline' => 'Oben', 'blocks' => [[$field[1]['title'], $field[1]['url'], $field[1]['absatz'], $extra['datei'], $extra['preis']], [$field[1]['workflow']]]], ['headline' => 'Unten', 'blocks' => [[$field[1]['template']]]]]],
    'b' => ['rows' => [['headline' => null, 'blocks' => [[$field[1]['text']]]]]],
]];
$pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = 1')->execute([json_encode($structure)]);
$role = tInsert($pdo, 'role', $own + ['name' => 'Rolle']);

/* Hilfen */

$open = fn(string $path) => $tab->open("{$url}admin/$path");
$at = fn(string $path) => $tab->url() === "{$url}admin/$path";
$text = fn(string $selector) => trim((string)$tab->js('document.querySelector('. json_encode($selector) .')?.textContent'));
$value = fn(string $selector) => $tab->js('document.querySelector('. json_encode($selector) .').value');
// Sind die Elemente ausgeblendet? Ein Zeichen je Element: x = ausgeblendet
$hidden = fn(string $selector) => $tab->js('[...document.querySelectorAll('. json_encode($selector) .')].map(e => e.classList.contains("x") ? "x" : "-").join("")');
// Datei in ein Upload-Feld legen, wie nach der Auswahl im Fenster des Betriebssystems
$upload = fn(string $selector, string $name, string $content) => $tab->js('((input, name, content) => { const data = new DataTransfer; data.items.add(new File([Uint8Array.from(atob(content), c => c.charCodeAt(0))], name)); input.files = data.files; input.dispatchEvent(new Event("change", { bubbles: true })); })(document.querySelector('. json_encode($selector) .'), '. json_encode($name) .', '. json_encode(base64_encode($content)) .')');
$part = function(string $label, callable $run) use ( $tab ): void
{
    try {
        $run($label);
        tCheck("$label: keine JavaScript-Fehler", !$tab->errors(), $tab->errors());
    } catch (RuntimeException $e) {
        tCheck($label, false, $e->getMessage());
    }
};

/* 0. Eingeschleustes JavaScript führt der Browser nicht aus (Content-Security-Policy) */

$part('Schutz im Browser', function(string $label) use ( $tab, $open ): void
{
    $open('content/?container=1');
    $tab->js('window.injected = []; document.body.insertAdjacentHTML("beforeend", `<img src="data:," onerror="injected.push(1)"><a id="bad" href="javascript:injected.push(2)">x</a>`); document.body.append(Object.assign(document.createElement("script"), { textContent: "injected.push(3)" }))');
    $tab->js('document.querySelector("#bad").click()');
    $tab->js('Object.assign(document.createElement("a"), { href: "javascript:injected.push(4)" }).click()');
    $tab->settle();
    tCheck("$label: Attribut, Link und Block bleiben wirkungslos", $tab->js('injected') === [], $tab->js('injected'));
    tCheck("$label: der Browser meldet die Verstöße", str_contains(implode(' ', $tab->errors()), 'Content Security Policy'), $tab->errors());
    $open('content/?container=1');
});

/* 1. Menüs im Kopf und in den Übersichten */

$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
tInsert($pdo, 'client', ['name' => 'Zweiter Mandant']);
$enter('super@example.test');
$part('Mandanten-Auswahl', function(string $label) use ( $tab, $hidden ): void
{
    $states = [$hidden('header .clients .dropdown')];
    $tab->click('header .clients button');
    $states[] = $hidden('header .clients .dropdown');
    $tab->click('header .clients button');
    $states[] = $hidden('header .clients .dropdown');
    $tab->click('header .clients button');
    $tab->key('Escape');
    $states[] = $hidden('header .clients .dropdown');
    $tab->click('header .clients button');
    $tab->click('.page');
    $states[] = $hidden('header .clients .dropdown');
    tCheck("$label: auf, zu, Escape, Klick daneben", implode($states) === 'x-xxx', $states);
});

$enter($email);
$open('content/?container=1');
$part('Sortierung', function(string $label) use ( $tab, $hidden ): void
{
    $list = '.card-overview-search .dropdown .sort + ul';
    $states = [$hidden($list)];
    $tab->click('.card-overview-search .dropdown .sort');
    $states[] = $hidden($list);
    $tab->key('Escape');
    $states[] = $hidden($list);
    $tab->click('.card-overview-search .dropdown .sort');
    $tab->click('.card-overview-search .dropdown .sort');
    $states[] = $hidden($list);
    $tab->click('.card-overview-search .dropdown .sort');
    $tab->click('h1');
    $states[] = $hidden($list);
    tCheck("$label: auf, Escape, zu, Klick daneben", implode($states) === 'x-xxx', $states);
});
$part('Allgemeine Suche', function(string $label) use ( $tab, $open, $hidden ): void
{
    $open('search/?s=Seite');
    $lists = '.card-overview-search .dropdown .sort + ul';
    if( strlen($hidden($lists)) > 1 ) {
        $tab->click('.card-overview-search .dropdown:first-of-type .sort');
        $tab->js('document.querySelectorAll(".card-overview-search .dropdown .sort")[1].click()');
        tCheck("$label: nur eine Liste offen", $hidden($lists) === 'x-', $hidden($lists));
    }
});

/* 2. Navigation und Baum, der Zustand bleibt gespeichert */

$part('Unterpunkte der Navigation', function(string $label) use ( $tab, $open ): void
{
    $open('content/?container=1');
    $state = fn() => $tab->js('(toggle => [toggle.classList.contains("open"), toggle.dataset.state, document.querySelector(`.nav-sub ul[data-parent="${toggle.dataset.item}"]`).classList.contains("x")])(document.querySelector(".nav-sub .toggle"))');
    $states = [$state()];
    $tab->click('.nav-sub .toggle');
    $tab->settle();
    $states[] = $state();
    $open('content/?container=1');
    $states[] = $state();
    $tab->click('.nav-sub .toggle');
    $tab->settle();
    $states[] = $state();
    tCheck("$label: auf, nach dem Neuladen noch offen, zu", $states === [[false, '', true], [true, 'open', false], [true, 'open', false], [false, 'close', true]], $states);
});
$part('Baum der Beiträge', function(string $label) use ( $tab, $open, $article, $child, $grandchild ): void
{
    $rows = fn() => $tab->js('[...document.querySelectorAll("tr[data-item-id]")].map(row => +row.dataset.itemId)');
    $toggle = function(int $id) use ( $tab ): void {
        $tab->click("tr[data-item-id=\"$id\"] .toggle");
        $tab->settle();
    };
    tCheck("$label: zugeklappt", $rows() === [$article], $rows());
    $toggle($article);
    $toggle($child);
    tCheck("$label: zwei Ebenen aufgeklappt", $rows() === [$article, $child, $grandchild] && $tab->js("document.querySelector('tr[data-item-id=\"$child\"] .toggle').className") === 'toggle close', $rows());
    $open('content/?container=1');
    tCheck("$label: nach dem Neuladen noch offen", $rows() === [$article, $child, $grandchild], $rows());
    $toggle($article);
    tCheck("$label: Zuklappen entfernt auch die Enkel", $rows() === [$article] && $tab->js("document.querySelector('tr[data-item-id=\"$article\"] .toggle').className") === 'toggle open', $rows());
    $open('content/?container=1');
    tCheck("$label: bleibt zu", $rows() === [$article], $rows());
});

/* 3. Fenster (Modal) und Absenden per Link */

$part('Fenster', function(string $label) use ( $tab, $open, $at, $role, $pdo ): void
{
    $open("role/?id=$role");
    $states = [];
    foreach( ['.close', '.modal-blur', 'Escape'] as $way ) {
        $tab->click('[data-modal]');
        $states[] = $tab->visible('.modal') && $tab->js('document.documentElement.style.overflow') === 'hidden' && $tab->js('document.activeElement.classList.contains("focus") || !document.querySelector(".modal .focus")');
        // Der Hintergrund liegt auch unter dem Fenster, deshalb an seinen Rand klicken
        $way === 'Escape' ? $tab->key($way) : ( $way === '.close' ? $tab->click('.modal .close') : $tab->js('document.querySelector(".modal-blur").click()') );
        $states[] = !$tab->visible('.modal') && $tab->js('document.documentElement.style.overflow') === 'auto';
    }
    tCheck("$label: öffnen und auf drei Wegen schließen", $states === array_fill(0, 6, true), $states);
    $tab->click('[data-modal]');
    $tab->js('document.querySelector(".modal-content").click()');
    tCheck("$label: Klick ins Fenster schließt es nicht", $tab->visible('.modal'));
    $tab->follow(fn() => $tab->click('.modal [data-submit]'));
    tCheck("$label: Löschen abgeschickt", $at('role/') && !$pdo->query("SELECT COUNT(*) FROM `cube_role` WHERE `id` = $role AND `deleted` IS NULL")->fetchColumn(), $tab->url());
});
$part('Vorschaubilder neu erzeugen', function(string $label) use ( $tab, $open, $thumbnail ): void
{
    // Der Link steht nur nach einer Änderung dort
    $open("fields/?action=edit&id=$thumbnail");
    $tab->click('.card-tabs [data-tab="3"]');
    $tab->click('#_rebuild');
    $tab->follow(fn() => $tab->click('[data-submit="formSubmit"]'));
    $tab->js('document.querySelector(".featherlight")?.remove()');
    if( !$tab->visible('.rebuildThumbnail') ) {
        $number = $tab->js('document.querySelector(".rebuildThumbnail").closest(".card-fieldset").className.match(/_tab-(\d+)/)[1]');
        $tab->click(".card-tabs [data-tab=\"$number\"]");
    }
    $tab->click('.rebuildThumbnail');
    $tab->settle();
    tCheck("$label: Fenster öffnet sich über der Seite", $tab->visible('.featherlight iframe') && str_contains($tab->url(), 'fields/?id='), $tab->url());
    if( $tab->count('.rebuildThumbnailCancel') ) {
        $tab->js('document.querySelector(".featherlight").remove()');
        $tab->follow(fn() => $tab->click('.rebuildThumbnailCancel'));
        tCheck("$label: abgebrochen", str_contains($tab->url(), 'fields/?id=') && !$tab->count('.rebuildThumbnail, .featherlight'), $tab->url());
    }
});

/* 4. Tabs */

$part('Tabs', function(string $label) use ( $tab, $open, $article ): void
{
    $state = fn() => $tab->js('[document.querySelector(".card-tabs button.a").dataset.tab, [...document.querySelector(".card-body").children].filter(e => e.matches(".card-fieldset")).map(e => e.classList.contains("x") ? "x" : "-").join("")]');
    foreach( ["content/?id=$article", "content/?action=edit&id=$article", 'role/?action=new'] as $path ) {
        $open($path);
        $last = $tab->js('[...document.querySelectorAll(".card-tabs [data-tab]")].at(-1).dataset.tab');
        $before = $state();
        $tab->click(".card-tabs [data-tab=\"$last\"]");
        $tab->settle();
        $after = $state();
        $open($path);
        tCheck("$label: $path wechselt und merkt sich den Tab", $before !== $after && $after[0] === $last && ( $path === 'role/?action=new' || $state() === $after ), [$before, $after, $state()]);
        $tab->click('.card-tabs [data-tab]');
        $tab->settle();
    }
});

/* 5. Suchmaske */

$part('Suchmaske', function(string $label) use ( $tab, $open, $hidden, $value ): void
{
    $open('content/?action=search&container=1');
    $shape = fn() => $tab->js('[...document.querySelectorAll(".card-search")].map(set => set.querySelectorAll(".card-search-row").length).join()');
    $row = '.card-search .card-search-row:first-child ';
    $types = $tab->js('Object.fromEntries([...document.querySelectorAll(".card-search-field option")].map(o => [o.dataset.type, o.value]))');
    $operators = fn() => $tab->js('[...document.querySelectorAll(".card-search .card-search-row:first-child .card-search-operator option:not(.x)")].map(o => o.value).join()');
    $chosen = fn() => $value('.card-search .card-search-row:first-child .card-search-operator select');
    $inputs = fn() => $tab->js('[...document.querySelectorAll(".card-search .card-search-row:first-child .card-search-value :is(input, select)")].map(e => e.type + (e.classList.contains("x") ? "!" : "")).join()');
    $pick = function(string $type) use ( $tab, $row, $types ): void {
        $tab->choose($row .'.card-search-field select', $types[$type]);
        $tab->settle();
    };
    $start = $operators();
    $pick('text');
    $tab->type($row .'.card-search-value input', 'Wort');
    $found = ['text' => [$operators(), $chosen(), $inputs()]];
    $pick('datetime');
    $found['datetime'] = [$operators(), $chosen(), $inputs()];
    $pick('select');
    $found['select'] = [$operators(), $chosen(), $inputs()];
    $pick('text');
    tCheck("$label: Vergleiche je Feldtyp", $found['text'][0] === $start && $found['text'][2] === 'text' && !str_contains($found['datetime'][0], 'regex') && str_contains($found['datetime'][0], 'greater') && $found['datetime'][1] === 'equal' && $found['datetime'][2] === 'date,time'
        && $found['select'][0] === 'equal,empty' && $found['select'][2] === 'select-one', $found);
    $tab->type($row .'.card-search-value input', 'Artikel', true);
    $tab->choose($row .'.card-search-operator select', 'empty');
    $empty = $inputs();
    $tab->choose($row .'.card-search-operator select', 'equal');
    tCheck("$label: \"leer\" blendet den Wert aus", $empty === 'text!' && $inputs() === 'text', [$empty, $inputs()]);

    $shapes = [$shape()];
    $click = function(string $selector) use ( $tab, $shape, &$shapes ): void {
        $tab->click($selector);
        $tab->settle();
        $shapes[] = $shape();
    };
    $click('.card-search-action .btn');
    $click('.card-footer .buttons .btn');
    $and = $tab->count('.card-search-and');
    $click('.card-search .card-search-row:nth-child(2) .card-search-action .icon');
    $click('.card-body > .card-search:last-child .card-search-action .icon');
    tCheck("$label: ODER und UND hinzufügen und löschen", $shapes === ['1', '2', '2,1', '1,1', '1'] && $and === 1 && $tab->count('.card-search-and') === 0, [$shapes, $and]);

    $tab->follow(fn() => $tab->click('[data-submit="formSubmit"]'));
    tCheck("$label: Treffer", $tab->count('tr[data-item-id]') === 1, $tab->url());
    $open('content/?action=search&container=1');
    $click('.card-search-action .icon');
    tCheck("$label: Löschen der letzten Zeile leert sie", $shape() === '1' && $value($row .'.card-search-field select') === $tab->js('document.querySelector(".card-search-field select").options[0].value') && $chosen() === 'equal' && $tab->js('document.querySelector(".card-search-value input")?.value ?? ""') === '', [$shape(), $chosen(), $inputs()]);
});
$part('Suchmasken aller Bereiche', function(string $label) use ( $tab, $open ): void
{
    foreach( ['settingsContent/?action=search', 'role/?action=search', 'group/?action=search', 'apis/?action=search', 'workflow/?action=search', 'content/?action=searchGlobal'] as $path ) {
        $open($path);
        if( !$tab->count('.card-search') ) {
            continue;
        }
        $tab->click('.card-footer .buttons .btn');
        $tab->settle();
        $tab->click('.card-search-action .btn');
        $tab->settle();
        $rows = $tab->js('[...document.querySelectorAll(".card-search")].map(set => set.querySelectorAll(".card-search-row").length).join()');
        $tab->click('.card-search-action .icon');
        $tab->settle();
        tCheck("$label: $path", $rows === '2,1' && $tab->count('.card-search-row') === 2 && !$tab->errors(), [$rows, $tab->errors()]);
    }
});

/* 6. Einstellungen eines Felds */

$part('Feld: Eingabemaske', function(string $label) use ( $tab, $open, $hidden, $field ): void
{
    $open('fields/?action=new&container=1&type=relation');
    $states = [];
    foreach( ['embed', 'select', 'radio', 'checkbox', 'lookup'] as $mode ) {
        $tab->js('(list => { if( ![...list.options].some(o => o.value === "'. $mode .'") ) list.add(new Option("'. $mode .'", "'. $mode .'")); })(document.querySelector("#_mode"))');
        $tab->choose('#_mode', $mode);
        $states[$mode] = implode(array_map($hidden, ['.card-field._subfield', '.card-field._selectAllOption', '.card-field._emptyOption', '.card-field._sortable', '.card-field._inherit']));
    }
    tCheck("$label: passende Einstellungen", $states === ['embed' => 'xxx--', 'select' => '-x-xx', 'radio' => '-xxxx', 'checkbox' => '--xxx', 'lookup' => '-xx-x'], $states);
    $states = [];
    foreach( ['_edit' => '._readonly', '_view' => '._hideEmpty'] as $list => $target ) {
        foreach( ['0', '1'] as $choice ) {
            $tab->choose("#$list", $choice);
            $states[] = $hidden($target .'.card-field');
        }
    }
    tCheck("$label: Nur lesen und Ausblenden", $states === ['x', '-', 'x', '-'], $states);
    $before = $tab->js('document.querySelector("#_subfield").innerHTML');
    $tab->choose('#_container', $tab->js('[...document.querySelector("#_container").options].find(o => o.value === "3").value'));
    $tab->settle();
    tCheck("$label: Felder des gewählten Containers", $tab->js('document.querySelector("#_subfield").innerHTML') !== $before && $tab->count("#_subfield option[value=\"{$field[3]['title']}\"]") === 1);
});
foreach( ['coordinates' => 'showMap', 'text' => 'counter', 'thumbnail' => 'watermark'] as $type => $switch ) {
    $part("Feld: Schalter $switch", function(string $label) use ( $tab, $open, $hidden, $type, $switch ): void {
        $open("fields/?action=new&container=1&type=$type");
        if( !$tab->visible("label[for=_$switch]") ) {
            $number = $tab->js("document.querySelector('#_$switch').closest('.card-fieldset').className.match(/_tab-(\\d+)/)[1]");
            $tab->click(".card-tabs [data-tab=\"$number\"]");
        }
        $states = [$hidden("._$switch")];
        foreach( [1, 2] as $_ ) {
            $tab->click("#_$switch");
            $states[] = $hidden("._$switch");
        }
        tCheck("$label blendet ein und aus", !str_contains($states[1], 'x') && str_contains($states[2], 'x') && !str_contains($states[2], '-'), $states);
    });
}

/* 7. Rolle: Spalten und Zeilen */

$part('Rolle', function(string $label) use ( $tab, $open ): void
{
    $open('role/?action=new');
    $tab->click('.card-tabs [data-tab="2"]');
    $boxes = '.card-rights-role:first-child input[data-column]';
    $state = fn() => $tab->js('[...document.querySelectorAll("tr[class^=_content] input[data-column]")].map(e => +e.checked).join("")');
    $all = strlen($state());
    $tab->click('#contentEdit, label[for=contentEdit]');
    $column = $state();
    $row = $tab->js('document.querySelector("tr[class^=_content] ._row").id');
    $tab->click("#$row, label[for=$row]");
    $both = $state();
    $tab->click('#contentEdit, label[for=contentEdit]');
    $rest = $state();
    tCheck("$label: ganze Spalte, ganze Zeile", $all >= 12 && $column === str_repeat('010000', $all / 6) && $both === '111111'. str_repeat('010000', $all / 6 - 1) && $rest === '101111'. str_repeat('0', $all - 6), [$column, $both, $rest]);
});

/* 8. Regeln eines Containers */

$rules = tInsert($pdo, 'rule_container', ['clientId' => $clientId, 'name' => 'Regeln', 'itemsPerPage' => 25, 'visibility' => 'visible', 'trash' => 'enabled', 'sort' => 'name']);
tInsert($pdo, 'rule', $own + ['containerId' => $rules, 'name' => 'Regel', 'function' => 'testRegel', 'status' => 'active', 'available' => '[1]']);
$part('Regeln', function(string $label) use ( $tab, $open ): void
{
    $open('rules/?action=edit&container=1');
    $counts = [];
    foreach( ['.card-footer .buttons .btn', '.card-footer .buttons .btn', '.rulesDelete'] as $selector ) {
        $tab->click($selector);
        $tab->settle();
        $counts[] = $tab->count('.rulesDelete');
    }
    tCheck("$label: Zeilen hinzufügen und löschen", $counts === [1, 2, 1], $counts);
});

/* 9. Beitrag: Eingabemaske, Absätze, Dateien */

$edit = "content/?action=edit&id=$article";
$part('Eingabemaske', function(string $label) use ( $tab, $open, $edit, $extra, $value ): void
{
    $open($edit);
    $name = $tab->js('document.querySelector("[data-cb=mask]").nextElementSibling.name');
    $visible = '[data-cb=mask]';
    tCheck("$label: Name am versteckten Feld", str_ends_with($name, "[{$extra['preis']}]") && $tab->count("[name=\"$name\"]") === 1 && $tab->js('document.querySelector("[data-cb=mask]").hasAttribute("name")') === false);
    $tab->type($visible, '1234,5', true);
    tCheck("$label: Zahl gegliedert, übertragen wird sie roh", $value($visible) === '1.234,5' && $value("[name=\"$name\"]") === '1234.5', [$value($visible), $value("[name=\"$name\"]")]);
});
$part('Absätze', function(string $label) use ( $tab, $open, $edit, $hidden ): void
{
    $open($edit);
    $start = $hidden('.card-embed > .toggle-class');
    $tab->click('.card-embed:first-child .open-close');
    $tab->settle();
    $closed = $hidden('.card-embed > .toggle-class');
    $open($edit);
    tCheck("$label: zugeklappt, auch nach dem Neuladen", $start === '--' && $closed === 'x-' && $hidden('.card-embed > .toggle-class') === $closed && $tab->js('document.querySelector(".open-close").classList.contains("close")') === false, [$start, $closed]);
    $tab->click('.card-embed:first-child .open-close');
    $tab->settle();
    $tab->click('.card-embed-controls .delete');
    $one = $tab->count('.card-embed');
    $tab->click('.card-embed-controls .delete');
    tCheck("$label: löschen, ohne Absatz verschwindet auch die Liste", $one === 1 && $tab->count('.card-embeds') === 0);
    $tab->click('.addRelation[data-target]');
    $tab->settle();
    tCheck("$label: danach wieder hinzufügen", $tab->count('.card-embeds > .card-embed') === 1);
});
$part('Datei', function(string $label) use ( $tab, $open, $edit, $upload, $text, $value, $extra ): void
{
    $open($edit);
    $input = '.file-input';
    $upload($input, 'brief.txt', 'Hallo');
    tCheck("$label: Name, Hinweis weg", $text('.file-name') === 'brief.txt' && $tab->visible('.file-item') && !$tab->visible('.default-text'));
    $tab->click('.remove-file-button');
    tCheck("$label: entfernen", $tab->js("document.querySelector('$input').files.length") === 0 && !$tab->visible('.file-item') && $tab->visible('.default-text'));
    $tab->js('(form => { form.dataset.uploadFile = 100; })(document.querySelector("form[data-upload-text]"))');
    $upload($input, 'gross.txt', str_repeat('x', 200));
    $message = $text('.upload-error');
    $tab->click('[data-submit="formSubmit"]');
    tCheck("$label: zu groß, Meldung am Feld und beim Speichern", str_contains($message, 'gross.txt') && $text('#uploadError') === $message && str_contains($tab->url(), 'action=edit'), [$message, $text('#uploadError')]);
    $tab->key('s', true);
    $tab->key('s', true);
    tCheck("$label: auch mit Strg+S", $tab->count('#uploadError') === 1 && str_contains($tab->url(), 'action=edit'));
    $tab->click('.remove-file-button');
    tCheck("$label: Meldung verschwindet", $tab->count('.upload-error') === 0 && $tab->count('#uploadError') === 0);

    // Kleinste PDF mit einer Seite, 200 x 100 Punkte
    $objects = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>', '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 100] >>'];
    $pdf = "%PDF-1.4\n";
    $offsets = [];
    foreach( $objects as $i => $object ) {
        $offsets[] = strlen($pdf);
        $pdf .= ( $i + 1 ) ." 0 obj\n$object\nendobj\n";
    }
    $start = strlen($pdf);
    $pdf .= "xref\n0 4\n0000000000 65535 f \n". implode(array_map(fn($offset) => sprintf("%010d 00000 n \n", $offset), $offsets)) ."trailer << /Size 4 /Root 1 0 R >>\nstartxref\n$start\n%%EOF";
    $open($edit);
    $upload($input, 'heft.pdf', $pdf);
    $preview = $tab->js('new Promise(done => { const end = Date.now() + 8000; (function look() { const input = document.querySelector(".pdf-preview-input"); if( input || Date.now() > end ) done(input && [input.name, input.files[0].type]); else setTimeout(look, 50); })(); })');
    tCheck("$label: Vorschau der PDF", str_ends_with($preview[0] ?? '', "[{$extra['datei']}][pdfPreview]") && $preview[1] === 'image/jpeg', $preview);
    $tab->click('.remove-file-button');
    tCheck("$label: Vorschau wieder weg", $tab->count('.pdf-preview-input') === 0);

    // Speichern wartet auf die Vorschau
    $upload($input, 'heft.pdf', $pdf);
    $tab->follow(fn() => $tab->click('[data-submit="formSubmit"]'));
    tCheck("$label: PDF mit Vorschau gespeichert", !str_contains($tab->url(), 'action=edit') && $tab->count('a[href$=".pdf"]') > 0, $tab->url());
});

/* 10. Arbeitskopie: Auswahl der Änderungen */

$part('Arbeitskopie', function(string $label) use ( $tab, $open, $page, $field, $text, $pdo ): void
{
    $tab->accept = true;
    $open("content/?id=$page");
    $tab->follow(fn() => $tab->key('e'));
    if( !str_contains($tab->url(), 'action=edit') ) {
        $open("content/?action=edit&id=$page");
    }
    $tab->type("[name$=\"[{$field[3]['title']}]\"]", 'Neu', true);
    $tab->type("[name$=\"[{$field[3]['text']}]\"]", 'Neuer Text', true);
    $tab->follow(fn() => $tab->click('[data-submit="formSubmit"]'));
    $count = $text('.approval-take');
    tCheck("$label: Anzahl der Änderungen", $tab->count('input[name="changeTake[]"]') === 2 && str_contains($count, '2'), $count);
    $tab->click('a[data-change-link]');
    tCheck("$label: Link springt zum Feld", !str_contains($tab->url(), '#change'), $tab->url());
    $id = $tab->js('document.querySelector(\'input[name="changeTake[]"]\').value');
    $tab->js('document.querySelector(\'input[name="changeTake[]"]\').click()');
    tCheck("$label: abgewählt", $text('.approval-take') !== $count && $tab->count('.card-field-excluded') === 1 && $tab->count("a[data-change-link].excluded[href=\"#change-$id\"]") === 1, $text('.approval-take'));
    $tab->accept = false;
    $tab->js('window.stays = 1');
    $tab->click('[data-submit="formApprovalCheckin"], button[form="formApprovalCheckin"]');
    tCheck("$label: Rückfrage, abgelehnt", count($tab->dialogs) === 1 && $tab->js('window.stays') === 1, $tab->dialogs);
    $tab->accept = true;
    $tab->follow(fn() => $tab->click('[data-submit="formApprovalCheckin"], button[form="formApprovalCheckin"]'));
    tCheck("$label: Rückfrage, bestätigt", (int)$pdo->query("SELECT COUNT(*) FROM `cube_approval_request` WHERE `postId` = $page")->fetchColumn() === 1, $tab->url());
});

/* 11. Struktur eines Containers */

$part('Struktur', function(string $label) use ( $tab, $open, $text, $structure, $field, $extra, $pdo ): void
{
    $path = 'structure/?action=edit&container=1';
    $serial = fn() => json_decode($tab->js('document.querySelector("#serial").value'), true);
    $blocks = fn(string $tabId = 'a') => array_column($serial()['fieldsets'][$tabId]['rows'], 'blocks');
    $open($path);
    $clean = $structure;
    $clean['fieldsets']['b']['rows'][0]['headline'] = '';
    tCheck("$label: unverändert", $serial() === $clean, $serial());
    $f = $field[1] + $extra;
    $row = '#structure .card-fieldset:not(.x) .card-inside';
    $item = fn(int $id) => "#structure [data-id=\"$id\"]";

    $tab->drag($item($f['workflow']), $item($f['title']), 0, -5);
    tCheck("$label: Feld in einen anderen Block", in_array($f['workflow'], $blocks()[0][0]) && $blocks()[0][1] === [], $blocks());
    $tab->click($item($f['preis']) .' .removeField');
    $names = $tab->js('[...document.querySelectorAll(".structure-fields .field")].map(e => e.textContent.trim().toLowerCase())');
    $sorted = $names;
    sort($sorted);
    tCheck("$label: Feld entfernen, Liste sortiert", !in_array($f['preis'], $blocks()[0][0]) && in_array('preis', $names) && $names === $sorted, $names);
    $tab->drag(".structure-fields [data-id=\"{$f['preis']}\"]", "$row + .card-inside .field", 0, 5);
    tCheck("$label: Feld aus der Liste einfügen", in_array($f['preis'], $blocks()[1][0]), $blocks());

    $tab->click("$row .addBlock");
    $three = count($blocks()[0]);
    $tab->click("$row .block:last-child .deleteBlock");
    tCheck("$label: Block hinzufügen und löschen", $three === 3 && count($blocks()[0]) === 2, $blocks());
    $tab->type("$row .headline", 'Neue Überschrift', true);
    tCheck("$label: Überschrift", $serial()['fieldsets']['a']['rows'][0]['headline'] === 'Neue Überschrift');

    $tab->click('.addRow');
    $rows = count($blocks());
    $tab->type("$row:last-child .headline", 'Dritte');
    // Unterwegs wächst die Reihe darüber und schiebt das Ziel nach unten
    $tab->drag('.structure-fields .field', "$row:last-child .block", 0, 30);
    $filled = $blocks()[2] ?? null;
    tCheck("$label: Reihe hinzufügen und füllen", $rows === 3 && $serial()['fieldsets']['a']['rows'][2]['headline'] === 'Dritte' && count($filled[0] ?? []) === 1, $serial());
    $tab->click("$row:last-child .deleteRow");
    tCheck("$label: Reihe löschen, das Feld ist wieder in der Liste", count($blocks()) === 2 && $tab->count(".structure-fields [data-id=\"{$filled[0][0]}\"]") === 1);

    $tab->type('.tabText', 'Umbenannt', true);
    $tab->click('.addTab');
    $tabs = $serial()['tabs'];
    $new = array_key_last($tabs);
    tCheck("$label: Tab umbenennen und hinzufügen", count($tabs) === 3 && $tabs['a'] === 'Umbenannt' && $tabs[$new] !== '' && $blocks((string)$new) === [[[]]], $serial());
    $tab->click("#structure .card-tabs [data-tab=\"$new\"]");
    $tab->settle();
    $tab->type("#_tabName$new", 'Dritter Tab', true);
    $tab->click('.addRow');
    tCheck("$label: neuer Tab, Name und zweite Reihe", $serial()['tabs'][$new] === 'Dritter Tab' && count($blocks((string)$new)) === 2 && $text("#structure .card-tabs [data-tab=\"$new\"]") === 'Dritter Tab', $serial());
    $tab->click('#structure .card-tabs li:nth-child(2) .deleteTab');
    $left = $serial();
    tCheck("$label: Tab löschen", array_keys($left['tabs']) === ['a', $new] && $tab->count(".structure-fields [data-id=\"{$f['text']}\"]") === 1 && $tab->visible("._tab-$new") && !$tab->visible('._tab-a'), [$left, $tab->js('[...document.querySelectorAll(".card-fieldset")].map(e => e.className)')]);

    // Tabs ohne Felder speichert der Server nicht
    $tab->drag(".structure-fields [data-id=\"{$f['text']}\"]", "$row .block");
    $tab->follow(fn() => $tab->click('[data-submit="formSubmit"]'));
    $saved = json_decode($pdo->query('SELECT `structure` FROM `cube_content_container` WHERE `id` = 1')->fetchColumn(), true);
    tCheck("$label: gespeichert", array_values($saved['tabs'] ?? []) === ['Umbenannt', 'Dritter Tab'] && !str_contains($tab->url(), 'action=edit'), [$tab->url(), $saved]);
});

/* 12. Abmeldung während der Arbeit */

$part('Abgemeldet', function(string $label) use ( $tab, $open ): void
{
    $open('content/?container=1');
    $tab->forget();
    $tab->js('$.get("../ajax/ajax.php", { action: "tab" }); $.get("../ajax/ajax.php", { action: "tab" }); 0');
    $tab->settle();
    tCheck("$label: eine Meldung", count($tab->dialogs) === 1, $tab->dialogs);
    // Der Browser meldet den Status 401 selbst
    $open('');
});

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();