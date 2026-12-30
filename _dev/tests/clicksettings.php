<?php

/* Bedienung im echten Browser: Einstellungsseiten, Tastenkürzel, Dialoge */

include __DIR__ .'/click_setup.php';

/* Beispieldaten */

tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => 1, 'type' => 'upload', 'fieldname' => 'datei', 'label' => 'Datei', 'view' => 1, 'edit' => 1]);
$own = ['clientId' => $clientId, 'created' => '2026-01-02 03:04:05', 'createdBy' => $ugcId];
$folder = ['clientId' => $clientId, 'name' => 'Ordner', 'itemsPerPage' => 25, 'visibility' => 'visible', 'trash' => 'enabled'];
$templateFolder = tInsert($pdo, 'template_container', $folder + ['depth' => 1, 'sort' => 'label', 'versionControl' => 'optional', 'caching' => 'enabled', 'cachedrop' => 'optional']);
$code = tInsert($pdo, 'template', $own + ['containerId' => $templateFolder, 'type' => 'code', 'random' => 'abc', 'filename' => 'code', 'label' => 'Code']);
mkdir("{$site}templates/$clientId");
file_put_contents("{$site}templates/$clientId/{$code}_abc.cube", '<b>Vorlage</b>');
$role = tInsert($pdo, 'role', $own + ['name' => 'Rolle']);
$group = tInsert($pdo, 'group', $own + ['name' => 'Gruppe', 'roleId' => $role, 'status' => 'active', 'valid' => 'permanent']);
$user = tInsert($pdo, 'user', ['email' => 'nutzer@example.test', 'firstname' => 'Nina', 'lastname' => 'Test', 'verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1]);
tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'visible', `overviewColumns` = '[\"id\",\"title\"]'");
$pdo->exec('UPDATE `cube_content_container` SET `checkout` = NULL WHERE `id` = 1');

/* Hilfen */

$open = fn(string $path) => $tab->open("{$url}admin/$path");
$at = fn(string $path) => $tab->url() === "{$url}admin/$path";
$clean = fn(string $label) => tCheck("$label: keine JavaScript-Fehler", !$tab->errors(), $tab->errors());
// Sind die Elemente ausgeblendet? Ein Zeichen je Element: x = ausgeblendet
$hidden = fn(string $selector) => $tab->js('[...document.querySelectorAll('. json_encode($selector) .')].map(e => e.classList.contains("x") ? "x" : "-").join("")');
$value = fn(string $selector) => $tab->js('document.querySelector('. json_encode($selector) .').value');
$text = fn(string $selector) => trim((string)$tab->js('document.querySelector('. json_encode($selector) .')?.textContent'));
// Tab öffnen, auf dem ein Element steht
$show = function(string $selector) use ( $tab ): void {
    $number = $tab->js('document.querySelector('. json_encode($selector) .').closest(".card-fieldset").className.match(/_tab-(\\d+)/)[1]');
    $tab->click(".card-tabs [data-tab=\"$number\"]");
};
// Ein Test, der abbricht, soll die anderen nicht verhindern
$part = function(string $label, callable $run) use ( $clean ): void
{
    try {
        $run();
        $clean($label);
    } catch (RuntimeException $e) {
        tCheck($label, false, $e->getMessage());
    }
};

$enter($email);

/* 1. Auswahl blendet Felder ein und aus */

// Seite, Auswahl, abhängige Felder => je Wert, welche davon ausgeblendet sind
$switches = function(string $path, array $lists) use ( $open, $tab, $hidden, $part ): void {
    $part($path, function() use ( $path, $lists, $open, $tab, $hidden ): void {
        $open($path);
        foreach( $lists as $id => [$selector, $states] ) {
            $found = [];
            foreach( $states as $state => $expected ) {
                $tab->choose("#$id", $state);
                $found[$state] = $hidden($selector);
            }
            tCheck("$path: $id", $found === $states, $found);
        }
    });
};
$valid = ['_valid' => ['[data-parent=valid]', ['limited' => '--', 'permanent' => 'xx']]];
$trash = ['_trash' => ['[data-parent=trash]', ['disabled' => 'x', 'enabled' => '-']]];
$versions = ['_versionControl' => ['[data-parent=versionControl], [data-target=maxVersions]', ['forced' => 'x-', 'optional' => '--', 'disabled' => 'xx']]];
$switches('settingsContent/?action=new', $versions + $trash);
$switches('settingsTemplate/?action=new', $versions + ['_caching' => ['[data-parent=caching]', ['disabled' => 'xxx', 'enabled' => '---']], '_cachedrop' => ['[data-parent=cachedrop]', ['optional' => '-', 'disabled' => 'x']]] + $trash);
$switches('settingsRule/?action=new', $trash);
$switches('group/?action=new', $valid + $trash);
$switches("user/?action=new&group=$group", $valid);
$switches('apis/?action=new', $valid);

/* 2. Icon eines Containers */

$part('Icon-Auswahl', function() use ( $open, $tab, $hidden, $value, $text, $show ): void
{
    $open('settingsContent/?action=new');
    $show('#_iconPicker');
    $tab->click('#_iconPicker');
    tCheck('Icon-Auswahl: Fenster offen, Suche hat den Cursor', $tab->visible('#lightboxIcons') && $tab->js('document.activeElement.id') === 'iconPickerSearch', $tab->js('document.activeElement.id'));
    $all = strlen($hidden('#iconPickerList [data-icon]'));
    $tab->type('#iconPickerSearch', 'xyzxyz');
    tCheck('Icon-Auswahl: kein Treffer', !str_contains($hidden('#iconPickerList [data-icon]'), '-') && $hidden('#iconPickerEmpty') === '-');
    // Umlaute und Großschreibung zählen nicht
    $search = $tab->js('[...document.querySelectorAll("#iconPickerList [data-icon]")].map(e => e.dataset.search).find(t => /[äöü]/.test(t))');
    $word = strtr(mb_strtolower($search), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);
    $tab->type('#iconPickerSearch', $word, true);
    $found = substr_count($hidden('#iconPickerList [data-icon]'), '-');
    tCheck('Icon-Auswahl: Suche ohne Umlaute', $found >= 1 && $found < $all && $hidden('#iconPickerEmpty') === 'x', [$word, $found]);
    $first = $tab->js('(e => [e.dataset.icon, e.querySelector("span:last-of-type").textContent])(document.querySelector("#iconPickerList [data-icon]:not(.x)"))');
    $tab->key('Enter');
    tCheck('Icon-Auswahl: Enter übernimmt den ersten Treffer', $value('#_icon') === $first[0] && $text('#_iconPicker .icon-picker-name') === trim($first[1]) && $tab->count('#_iconPicker .icon-picker-preview svg') === 1 && !$tab->visible('#lightboxIcons'), [$first, $value('#_icon')]);
    $tab->click('#_iconPicker');
    tCheck('Icon-Auswahl: beim Öffnen ist die Suche leer', $value('#iconPickerSearch') === '' && !str_contains($hidden('#iconPickerList [data-icon]'), 'x') && $tab->js('document.querySelector("#iconPickerList .a").dataset.icon') === $first[0]);
    $tab->click('#iconPickerList [data-icon="0"]');
    tCheck('Icon-Auswahl: kein Icon', $value('#_icon') === '0' && $tab->count('#_iconPicker .icon-picker-preview svg') === 0, $value('#_icon'));
});

/* 3. Freigabe-Prozess: Stufen */

$part('Freigabe-Stufen', function() use ( $open, $tab, $hidden, $show ): void
{
    $open('approval/?action=new');
    $show('[data-step-add]');
    $steps = fn() => $tab->js('[...document.querySelectorAll("#approvalStepList > .approval-step")].map(e => e.querySelector(".approval-step-number").textContent.trim())');
    $keys = fn() => $tab->js('[...document.querySelectorAll("#approvalStepList [data-step-mode]")].map(e => e.name)');
    $one = $steps();
    tCheck('Freigabe-Stufen: eine Stufe, nicht löschbar', count($one) === 1 && $hidden('#approvalStepList [data-step-remove]') === 'x' && $hidden('#approvalStepList .approval-onreject') === 'x', $one);
    $tab->click('[data-step-add]');
    $tab->click('[data-step-add]');
    $three = $steps();
    $before = $keys();
    tCheck('Freigabe-Stufen: drei Stufen, fortlaufend, eigene Namen', $three === [$one[0], str_replace('1', '2', $one[0]), str_replace('1', '3', $one[0])] && count(array_unique($before)) === 3 && !str_contains(implode($before), '__KEY__')
        && $hidden('#approvalStepList [data-step-remove]') === '---' && $hidden('#approvalStepList .approval-onreject') === 'x--', [$three, $before]);
    $tab->choose('#approvalStepList > :nth-child(2) [data-step-mode]', 'min');
    $min = $hidden('#approvalStepList .approval-min');
    $tab->choose('#approvalStepList > :nth-child(2) [data-step-mode]', 'any');
    tCheck('Freigabe-Stufen: Anzahl nur bei "mindestens"', $min === 'x-x' && $hidden('#approvalStepList .approval-min') === 'xxx', $min);
    $tab->drag('#approvalStepList > :nth-child(3) .card-embed-controls', '#approvalStepList > :nth-child(1) .card-embed-controls', 0, -30);
    tCheck('Freigabe-Stufen: gezogen, neu nummeriert', $keys() === [$before[2], $before[0], $before[1]] && $steps() === $three && $hidden('#approvalStepList .approval-onreject') === 'x--', $keys());
    $moved = $keys();
    $tab->js('document.querySelector("#approvalStepList > :nth-child(1) .card-embed-controls").focus()');
    $tab->key('ArrowDown');
    $down = $keys();
    $focus = $tab->js('[...document.querySelectorAll("#approvalStepList .card-embed-controls")].indexOf(document.activeElement)');
    $tab->key('ArrowUp');
    $tab->key('ArrowUp');
    tCheck('Freigabe-Stufen: mit den Pfeiltasten verschoben, neu nummeriert', $down === [$moved[1], $moved[0], $moved[2]] && $focus === 1 && $keys() === $moved && $steps() === $three && $hidden('#approvalStepList .approval-onreject') === 'x--', [$moved, $down, $focus, $keys()]);
    $tab->click('#approvalStepList > :nth-child(1) [data-step-remove]');
    tCheck('Freigabe-Stufen: gelöscht', $keys() === [$before[0], $before[1]] && $steps() === array_slice($three, 0, 2), $keys());
});

/* 4. Workflow: Prozess nur bei "Mit Freigabe", Hilfetext */

$part('Workflow', function() use ( $open, $tab, $hidden, $show, $workflow, $text ): void
{
    $open("workflow/?action=edit&id=$workflow");
    $show('[data-transition-mode]');
    $all = $hidden('.workflow-process');
    $list = $tab->js('[...document.querySelectorAll("[data-transition-mode]")].findIndex(e => e.value !== "approval" && !e.querySelector("[value=approval]").disabled)');
    $id = $tab->js("document.querySelectorAll('[data-transition-mode]')[$list].id");
    $old = $tab->js("document.getElementById('$id').value");
    $tab->choose("#$id", 'approval');
    $with = $hidden('.workflow-process');
    $tab->choose("#$id", $old);
    tCheck('Workflow: Prozess erscheint nur bei dieser Zeile', $with === substr_replace($all, '-', $list, 1) && $hidden('.workflow-process') === $all, [$all, $with]);

    $tab->click('._fieldHelp');
    tCheck('Hilfe: Überschrift und Text', $tab->visible('#fieldHelpModal') && $text('#fieldHelpModal h5') === $tab->js('document.querySelector("._fieldHelp").dataset.title') && strlen($text('#fieldHelpModal .card-help-text')) > 20 && $tab->js('document.activeElement.className') === 'close focus');
    $tab->key('Escape');
    $tab->settle();
    tCheck('Hilfe: Escape schließt nur die Hilfe, Cursor zurück am Knopf', !$tab->visible('#fieldHelpModal') && str_contains($tab->url(), 'action=edit') && $tab->js('document.activeElement.classList.contains("_fieldHelp")'));
});

/* 5. Spalten einer Übersicht */

foreach( ['content/?container=1' => "cube_content_container", "user/?group=$group" => null] as $path => $unused )
{
    $part("Spalten $path", function() use ( $open, $tab, $path, $at, $value ): void
    {
        $open($path);
        $tab->click('[data-modal=lightboxColumns]');
        tCheck("Spalten $path: Ziehen vorbereitet", $tab->visible('#lightboxColumns') && $tab->js('Sortable.get(document.getElementById("overviewColumnsList"))?.options.handle') === '.handle');
        $order = fn() => $tab->js('[...document.querySelectorAll("#overviewColumnsList input")].map(e => e.value)');
        $before = $order();
        $tab->js('document.querySelector("#overviewColumnsList .handle").focus()');
        $tab->key('ArrowDown');
        $after = $order();
        $status = $tab->js('document.querySelector("#lightboxColumns > .reorder-status")?.textContent');
        $tab->key('ArrowUp');
        tCheck("Spalten $path: mit den Pfeiltasten verschoben und angesagt", $after === [$before[1], $before[0], ...array_slice($before, 2)] && $status === 'Position 2 von '. count($before) && $order() === $before, [$after, $status]);
        $boxes = fn() => $tab->js('[...document.querySelectorAll("#overviewColumnsList input")].map(e => e.checked)');
        $before = $boxes();
        $required = $tab->js('[...document.querySelectorAll("#overviewColumnsList li")].findIndex(e => e.querySelector("[data-required]")) + 1');
        $tab->click("#overviewColumnsList li:nth-child($required) label");
        tCheck("Spalten $path: Pflichtspalte bleibt angekreuzt", $required > 0 && $boxes() === $before);
        $other = $tab->js('[...document.querySelectorAll("#overviewColumnsList li")].findIndex(e => !e.querySelector("[data-required]") && !e.querySelector("input").checked) + 1');
        $tab->click("#overviewColumnsList li:nth-child($other) label");
        $name = $value("#overviewColumnsList li:nth-child($other) input");
        $tab->follow(fn() => $tab->click('[data-columns-scope=user]'));
        $chosen = $tab->js('[...document.querySelectorAll("#overviewColumnsList input:checked")].map(e => e.value)');
        tCheck("Spalten $path: gespeichert", $at($path) && in_array($name, $chosen), [$tab->url(), $chosen]);
        $tab->click('[data-modal=lightboxColumns]');
        $tab->follow(fn() => $tab->click('[data-columns-scope=reset]'));
        tCheck("Spalten $path: zurückgesetzt", !in_array($name, $tab->js('[...document.querySelectorAll("#overviewColumnsList input:checked")].map(e => e.value)')));
    });
}

/* 6. Tastenkürzel */

$part('Tastenkürzel', function() use ( $open, $tab, $at, $value, $group ): void
{
    $open('group/');
    $tab->follow(fn() => $tab->key('n'));
    tCheck('Taste N: neuer Eintrag', $at('group/?action=new'), $tab->url());
    $tab->follow(fn() => $tab->key('Escape'));
    tCheck('Escape: Maske ohne Eingaben wird verlassen', $at('group/'), $tab->url());

    $open("group/?id=$group");
    $tab->key('/');
    $tab->key('e');
    tCheck('Taste /: Cursor in der Suche, dort sind es Buchstaben', $value('#globalSearch') === 'e' && $at("group/?id=$group"), [$value('#globalSearch'), $tab->url()]);
    $tab->js('document.activeElement.blur()');
    $tab->follow(fn() => $tab->key('e'));
    tCheck('Taste E: bearbeiten', $at("group/?action=edit&id=$group"), $tab->url());

    $tab->type('#_name', 'X');
    $tab->js('document.activeElement.blur()');
    $tab->key('Escape');
    tCheck('Escape: Rückfrage bei Änderungen', $tab->visible('#lightboxUnsaved') && $at("group/?action=edit&id=$group"));
    $tab->key('Escape');
    tCheck('Escape: schließt nur die Rückfrage', $tab->count('#lightboxUnsaved') === 0 && $at("group/?action=edit&id=$group"));
    $tab->key('Escape');
    $tab->follow(fn() => $tab->click('#lightboxUnsaved .discard'));
    tCheck('Rückfrage: verwerfen verlässt die Maske', $at("group/?id=$group"), $tab->url());

    $open("group/?action=edit&id=$group");
    $tab->type('#_name', 'Gruppe 2', true);
    $name = $value('#_name');
    $tab->follow(fn() => $tab->key('s', true));
    tCheck('Strg+S: speichert, auch aus einem Feld', $at("group/?id=$group") && str_contains($tab->js('document.querySelector("h1").textContent'), $name), [$tab->url(), $name]);
});

/* 7. Vorlage: Code-Editor */

$part('Code-Editor', function() use ( $open, $tab, $value, $code, $at, $site, $clientId ): void
{
    $open("template/?action=edit&id=$code");
    $shown = $tab->js('ace.edit("editor").getValue()');
    $tab->js('ace.edit("editor").setValue("<i>Neu</i>")');
    tCheck('Code-Editor: zeigt den Code und schreibt ihn ins Formular', $shown === '<b>Vorlage</b>' && $value('#_code') === '<i>Neu</i>' && $tab->js('ace.edit("editor").getOption("minLines")') === 5, [$shown, $value('#_code')]);
    $tab->click('#editor');
    $tab->follow(fn() => $tab->key('s', true));
    tCheck('Code-Editor: Strg+S im Editor speichert', $at("template/?id=$code") && str_contains(implode('', array_map('file_get_contents', glob("{$site}templates/$clientId/*.cube"))), '<i>Neu</i>'), $tab->url());
});

/* 8. Feld: Hilfetext, Wasserzeichen, Zuordnungen einer Aktion */

$part('Feld Hinweis', function() use ( $open, $tab, $show ): void
{
    $open('fields/?action=new&container=1&type=note');
    $show('#_note');
    $tab->js('document.querySelector("#_note + .ck-editor .ck-editor__editable").ckeditorInstance.setData("<h1>A</h1><p><u>B</u></p>")');
    tCheck('Feld Hinweis: Editor kennt H1 und Unterstreichen', $tab->js('document.querySelector("#_note + .ck-editor .ck-editor__editable").ckeditorInstance.getData()') === '<h1>A</h1><p><u>B</u></p>');
});
$part('Feld Hilfetext', function() use ( $open, $tab, $show ): void
{
    $open('fields/?action=new&container=1&type=text');
    $show('#_help');
    $tab->js('document.querySelector("#_help + .ck-editor .ck-editor__editable").ckeditorInstance.setData("<h1>A</h1><h3>B</h3>")');
    // Überschriften gibt es hier erst ab H3, H1 wird zum Absatz
    tCheck('Feld Hilfetext: Editor kennt H3, aber nicht H1', $tab->js('document.querySelector("#_help + .ck-editor .ck-editor__editable").ckeditorInstance.getData()') === '<p>A</p><h3>B</h3>', $tab->js('document.querySelector("#_help + .ck-editor .ck-editor__editable").ckeditorInstance.getData()'));
});
$part('Feld Wasserzeichen', function() use ( $open, $tab, $show, $text, $value, $hidden ): void
{
    $open('fields/?action=new&container=1&type=thumbnail');
    $show('#_watermark');
    $tab->click('label[for=_watermark]');
    // Dateien wählt hier das Skript, das Fenster des Systems lässt sich nicht bedienen
    $tab->js('(field => { const data = new DataTransfer(); data.items.add(new File(["x"], "zeichen.png")); field.files = data.files; field.dispatchEvent(new Event("change", { bubbles: true })); })(document.getElementById("_watermarkFile"))');
    $name = $text('._watermarkFile-wrapper .fake-field span');
    $button = $hidden('._watermarkFile-wrapper .fake-field button');
    $tab->js('HTMLInputElement.prototype.showPicker = HTMLInputElement.prototype.click = function() {}');
    $tab->js('document.querySelector("._watermarkFile-wrapper .fake-field button").dispatchEvent(new MouseEvent("click", { bubbles: true, cancelable: true }))');
    tCheck('Feld Wasserzeichen: Name der Datei, entfernen', $name === 'zeichen.png' && $button === '-' && $text('._watermarkFile-wrapper .fake-field span') === '' && $value('#_watermarkFile') === '' && $hidden('._watermarkFile-wrapper .fake-field button') === 'x', [$name, $button]);
});
$part('Feld Aktion', function() use ( $open, $tab, $show, $hidden ): void
{
    $open('fields/?action=new&container=1&type=action');
    $show('._mappingAdd');
    $required = fn() => $tab->js('[...document.querySelectorAll("._mappings ._mappingKey .card-label")].map(e => e.classList.contains("required") ? "r" : "-").join("")');
    $before = $required();
    $tab->choose('#_actionResponse', 'multiple');
    $tab->click('._mappingAdd');
    $names = $tab->js('[...document.querySelectorAll("._mappings ._mappingField")].map(e => e.name)');
    tCheck('Feld Aktion: neue Zuordnung, Schlüssel ist Pflicht', $before === '-' && $required() === 'rr' && $names === ['field[action][mappings][0][fieldId]', 'field[action][mappings][1][fieldId]'], [$before, $required(), $names]);
    $row = '._mappings > :nth-child(2)';
    $parts = fn() => $hidden("$row ._mappingValues, $row ._mappingPosition, $row ._mappingSeparator");
    $states = [$parts()];
    $tab->choose("$row ._mappingCondition", 'equals');
    $states[] = $parts();
    $text = $tab->js("[...document.querySelectorAll('$row ._mappingField option')].find(e => e.dataset.type === 'text').value");
    $tab->choose("$row ._mappingField", $text);
    $states[] = $parts();
    $tab->choose("$row ._mappingPositionSelect", 'after');
    $states[] = $parts();
    tCheck('Feld Aktion: Teile der Zuordnung', $states === ['xxx', '-xx', '--x', '---'], $states);
    $tab->click('._mappings > :nth-child(1) ._mappingRemove');
    $tab->click('._mappingAdd');
    $names = $tab->js('[...document.querySelectorAll("._mappings ._mappingField")].map(e => e.name)');
    $tab->choose('#_actionResponse', 'single');
    tCheck('Feld Aktion: löschen, danach eine neue Nummer', $names === ['field[action][mappings][1][fieldId]', 'field[action][mappings][2][fieldId]'] && $required() === '--', $names);
});

/* 9. Neuer API-Zugang: geheimen Schlüssel einmal herunterladen */

$part('Geheimer Schlüssel', function() use ( $open, $tab, $group, $text ): void
{
    $open('apis/?action=new');
    $tab->click('.card-tabs [data-tab="1"]');
    $tab->type('#_name', 'Neu');
    $tab->click('.card-tabs [data-tab="2"]');
    $tab->type('#_issuer', 'TestIssuer0000000001');
    $tab->click('.card-tabs [data-tab="5"]');
    $tab->click("label[for=_cb_$group]");
    $tab->follow(fn() => $tab->click('[data-submit="formSubmit"]'));
    $before = $text('#cbDownloadPrivateKey');
    $tab->click('#cbDownloadPrivateKey');
    $tab->settle();
    tCheck('Geheimer Schlüssel: Text wechselt, Download beginnt', $before !== '' && $text('#cbDownloadPrivateKey') !== $before && $tab->js('document.getElementById("cbDownloadPrivateKey").style.pointerEvents') === 'none' && $tab->downloads === ["{$GLOBALS['url']}admin/downloadPrivateKey/"], [$before, $text('#cbDownloadPrivateKey'), $tab->downloads]);
});

/* 10. Dialog zum Verknüpfen: Beitrag übernehmen */

$create(3, 'Zweite <b>Seite</b>');
$verweis = $field[1]['verweis'];
$pdo->exec("UPDATE `cube_fields` SET `emptyOption` = NULL WHERE `id` = $verweis");
$part('Verknüpfen', function() use ( $open, $tab, $article, $page ): void
{
    $open("content/?action=edit&id=$article");
    $inside = fn(string $code) => $tab->js('(d => '. $code .')(document.querySelector(".featherlight iframe").contentDocument)');
    $choose = function(string $title) use ( $tab, $inside ): void {
        $tab->click('.addRelation.openLightbox');
        for( $i = 0; $i < 100 && !$inside('d.readyState === "complete" && !!d.querySelector(".selectPost")'); $i++ ) {
            usleep(50000);
        }
        $tab->settle();
        $inside('[...d.querySelectorAll(".selectPost")].find(e => e.textContent.trim() === '. json_encode($title) .').click()');
        $tab->settle();
    };
    $state = fn() => $tab->js('(l => [l.previousElementSibling?.value ?? null, [...l.children].map(e => [String(e.dataset.article), e.querySelector(".name").textContent.trim()])])(document.querySelector("[class*=_lookup_]"))');
    $names = fn() => array_column($state()[1], 1);
    $before = $names();
    $choose('Zweite <b>Seite</b>');
    tCheck('Verknüpfen: Beitrag übernommen, Titel als Text, Fenster zu', $names() === [...$before, 'Zweite <b>Seite</b>'] && $tab->count('.featherlight') === 0, $state());
    $choose('Zweite <b>Seite</b>');
    tCheck('Verknüpfen: kein zweites Mal', count($names()) === count($before) + 1, $state());
});

/* 11. Freigabe: Rückfragen */

$part('Freigabe', function() use ( $open, $tab, $page, $pdo, $action, $request, $form, $url, $at ): void
{
    $open("content/?id=$page");
    $tab->follow(fn() => $tab->key('e'));
    tCheck('Taste E: auschecken', str_contains($tab->url(), 'action=edit') || $pdo->query("SELECT COUNT(*) FROM `cube_post_checkout` WHERE `postId` = $page")->fetchColumn() == 1, $tab->url());
    // Ändern und zur Freigabe einreichen
    $open("content/?action=edit&id=$page");
    $tab->type('#formSubmit .form-input', 'Geändert', true);
    $tab->follow(fn() => $tab->click('[data-submit="formSubmit"]'));
    $tab->follow(fn() => $tab->click('[data-submit="formApprovalCheckin"], button[form="formApprovalCheckin"]'));
    $open("content/?id=$page");
    $tab->click('#approvalComment');
    $tab->key('Enter');
    $tab->settle();
    tCheck('Freigabe: Enter im Kommentar entscheidet nichts', $at("content/?id=$page") && $tab->count('#approvalComment') === 1 && $pdo->query('SELECT COUNT(*) FROM `cube_approval_decision`')->fetchColumn() == 0);
    $tab->click('button[value=reject]');
    $tab->settle();
    tCheck('Ablehnen: ohne Kommentar keine Rückfrage', !$tab->dialogs && $tab->count('#approvalComment') === 1, $tab->dialogs);
    $tab->type('#approvalComment', 'Nein');
    $tab->accept = false;
    $tab->click('button[value=reject]');
    $tab->settle();
    tCheck('Ablehnen: Rückfrage, abgebrochen', count($tab->dialogs) === 1 && $pdo->query('SELECT COUNT(*) FROM `cube_approval_decision`')->fetchColumn() == 0, $tab->dialogs);
    $tab->accept = true;
    $tab->follow(fn() => $tab->click('button[value=reject]'));
    tCheck('Ablehnen: bestätigt', $pdo->query('SELECT COUNT(*) FROM `cube_approval_decision`')->fetchColumn() == 1);
});
// Eine fremde Sperre aufheben
$pdo->exec('DELETE FROM `cube_approval_request`');
$pdo->exec('DELETE FROM `cube_post_checkout`');
$super = (int)$one("SELECT `id` FROM `cube_user_group_client` WHERE `type` = 'superadmin'");
tInsert($pdo, 'post_checkout', ['clientId' => $clientId, 'postId' => $page, 'containerId' => 3, 'lockPostId' => $page, 'status' => 'open', 'checkedOutBy' => $super, 'checkedOut' => date('Y-m-d H:i:s')]);
$part('Sperre aufheben', function() use ( $open, $tab, $page, $pdo ): void
{
    $count = fn() => (int)$pdo->query("SELECT COUNT(*) FROM `cube_post_checkout` WHERE `status` = 'open'")->fetchColumn();
    $open("content/?id=$page");
    $tab->accept = false;
    $tab->click('button.approval-unlock');
    $tab->settle();
    tCheck('Sperre aufheben: abgebrochen', count($tab->dialogs) === 1 && $count() === 1, [$tab->dialogs, $count()]);
    $tab->accept = true;
    $tab->follow(fn() => $tab->click('button.approval-unlock'));
    tCheck('Sperre aufheben: bestätigt', $count() === 0, $count());
});

/* 12. Passwort: Kriterien, nur einmal abschicken */

$rules = fn(string $list) => $tab->js('[...document.querySelectorAll("'. $list .' [data-rule]")].filter(e => e.classList.contains("ok")).map(e => e.dataset.rule).sort().join(" ")');
$part('Passwort im Profil', function() use ( $open, $tab, $show, $rules ): void
{
    $open('profile/?action=edit');
    $show('#_passwordNew');
    $states = [$rules('#_passwordCriteria')];
    $tab->type('#_passwordNew', 'abc');
    $states[] = $rules('#_passwordCriteria');
    $tab->type('#_passwordNew', 'DEF-123-xyzQ!');
    $states[] = $rules('#_passwordCriteria');
    $tab->type('#_passwordNewRepeat', 'abcDEF-123-xyzQ!');
    $states[] = $rules('#_passwordCriteria');
    tCheck('Passwort im Profil: Kriterien', $states === ['', 'lowercase', 'length lowercase number strength symbol uppercase', 'length lowercase match number strength symbol uppercase'], $states);
});
$link = function(string $type) use ( $pdo, $user ): string {
    $token = bin2hex(random_bytes(32));
    tInsert($pdo, 'user_token', ['userId' => $user, 'type' => $type, 'tokenHash' => hash('sha256', $token), 'expires' => date('Y-m-d H:i:s', time() + 3600), 'created' => date('Y-m-d H:i:s')]);
    return $token;
};
// Absenden zählen statt ausführen
$twice = fn() => $tab->js('(form => { let sent = 0; form.addEventListener("submit", e => { if( !e.defaultPrevented ) sent++; e.preventDefault(); }); form.requestSubmit(); const off = form.querySelector("[type=submit]").disabled; form.requestSubmit(); dispatchEvent(new Event("pageshow")); return [sent, off, form.querySelector("[type=submit]").disabled]; })(document.querySelector(".login form"))');
$part('Neues Passwort', function() use ( $open, $tab, $rules, $link, $twice ): void
{
    $open('password/?token='. $link('passwordReset'));
    $tab->type('#password', 'abcDEF-123-xyzQ!');
    $tab->type('#passwordRepeat', 'abcDEF-123-xyzQ!');
    tCheck('Neues Passwort: Kriterien', $rules('#passwordCriteria') === 'length lowercase match number strength symbol uppercase', $rules('#passwordCriteria'));
    tCheck('Neues Passwort: nur einmal abgeschickt', $twice() === [1, true, false]);
});
$pdo->exec("UPDATE `cube_user` SET `emailPending` = 'neu@example.test' WHERE `id` = $user");
$part('E-Mail bestätigen', function() use ( $open, $link, $twice ): void
{
    $open('emailConfirm/?token='. $link('emailConfirm'));
    tCheck('E-Mail bestätigen: nur einmal abgeschickt', $twice() === [1, true, false]);
});

/* 13. Seiten des Superadmins */

$enter('super@example.test');
$switches('client/?action=new', $valid);
$switches('superadmin/?action=new', $valid);

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();