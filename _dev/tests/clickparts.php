<?php

/* Bedienung im echten Browser: Bausteine aus admin/js/cb anklicken und prüfen, was sich ändert */

include __DIR__ .'/click_setup.php';
$enter($email);

/* 1. Alle auswählen */

// Je zwei Listen auf einer Seite, damit auffällt, wenn eine die andere mit ankreuzt
$pdo->exec('UPDATE `cube_content_container` SET `checkout` = NULL');
foreach( ['Bilder', 'Logos'] as $name ) {
    tInsert($pdo, 'content_container', ['clientId' => $clientId, 'type' => 'media', 'name' => $name, 'depth' => 1, 'itemsPerPage' => 25, 'sort' => 'title']);
}
$create(3, 'Zweite Seite');
$templateFolder = tInsert($pdo, 'template_container', ['clientId' => $clientId, 'name' => 'Ordner', 'depth' => 1, 'itemsPerPage' => 25, 'sort' => 'label', 'visibility' => 'visible']);

// Verknüpfung als Kästchen, im Artikel und im Absatz
$settings = ['clientId' => $clientId, 'type' => 'link', 'mode' => 'checkbox', 'containers' => '["3"]', 'selectAllOption' => 1, 'view' => 1, 'edit' => 1];
foreach( [1, 2] as $containerId ) {
    foreach( ['eins', 'zwei'] as $name ) {
        $new = tInsert($pdo, 'fields', $settings + ['containerId' => $containerId, 'fieldname' => $name, 'label' => $name]);
        $pdo->exec("UPDATE `cube_content_container` SET `structure` = JSON_ARRAY_APPEND(`structure`, '$.fieldsets.a.rows[0].blocks[0]', $new) WHERE `id` = $containerId");
    }
}

// Zustand der Listen mit "Alle": je Liste ein Text, erstes Zeichen = "Alle", danach die übrigen Kästchen
$boxes = fn(string $area = 'body') => $tab->js('[...document.querySelectorAll('. json_encode("$area .card-content-checkbox") .')].filter(list => list.querySelector("input[value=all]") && list.checkVisibility())
    .map(list => [...list.querySelectorAll("input[type=checkbox]")].map(box => box.checked ? "x" : "-").join(""))');

// Erste Liste ankreuzen, eins einzeln weg, wieder alle an und alle aus. Die zweite bleibt unberührt.
$run = function(string $label, string $area = 'body') use ( $tab, $boxes ): void
{
    // Knopf nur über das Gerüst der Liste ansprechen, das bleibt auch nach einem Umbau
    $tab->js('[...document.querySelectorAll('. json_encode("$area .card-content-checkbox") .')].filter(list => list.querySelector("input[value=all]") && list.checkVisibility()).slice(0, 1).forEach(list => list.id = "testliste")');
    $before = $boxes($area);
    $size = strlen($before[0] ?? '');
    $states = [];
    foreach( ['label:has(input[value=all])', 'label:last-of-type', 'label:has(input[value=all])', 'label:has(input[value=all])'] as $target ) {
        $tab->click("#testliste $target");
        $states[] = $boxes($area)[0];
    }
    $rest = $size > 1 ? $size - 2 : 0;
    tCheck("$label: alle an, eins ab, alle aus, alle an", $size > 2 && $states === [str_repeat('x', $size), str_repeat('x', $size - 1) .'-', str_repeat('-', $size), str_repeat('x', $size)], [$before, $states]);
    tCheck("$label: andere Listen unverändert", array_slice($boxes($area), 1) === array_slice($before, 1), [$before, $boxes($area)]);
    tCheck("$label: keine JavaScript-Fehler", !$tab->errors(), $tab->errors());
    $tab->js('document.getElementById("testliste").removeAttribute("id")');
};

// Tab öffnen, auf dem die erste Liste steht
$show = function() use ( $tab ): void {
    $number = $tab->js('document.querySelector(".card-content-checkbox:has(input[value=all])").closest(".card-fieldset").className.match(/_tab-(\\d+)/)[1]');
    $tab->click(".card-tabs a[data-tab=\"$number\"]");
};

$pdo->exec("INSERT INTO `cube_group` (`clientId`, `name`, `status`, `valid`) VALUES ($clientId, 'Zweite Gruppe', 'active', 'permanent')");
$tab->open("{$url}admin/apis/?action=new");
$show();
$run('API-Zugang, Gruppen');

$tab->open("{$url}admin/fields/?action=new&container=1&type=index");
$show();
$run('Index-Feld, Felder');

$tab->open("{$url}admin/fields/?action=new&container=1&type=link");
$show();
$run('Link-Feld, Container');
tCheck('Link-Feld: zwei Listen auf der Seite', count($boxes()) === 2, $boxes());

$tab->open("{$url}admin/template/?action=newQuery&container=$templateFolder");
$show();
$run('Abfrage, Container');

$tab->open("{$url}admin/content/?action=edit&id=$article");
$run('Beitrag, Verknüpfung');
$count = count($boxes());
$tab->click('.addRelation[data-target]');
$tab->settle();
tCheck('Neuer Absatz hat eigene Listen', count($boxes('.card-embeds > :last-child')) === 2 && count($boxes()) === $count + 2, [$boxes('.card-embeds > :last-child'), $boxes()]);
$run('Neuer Absatz, Verknüpfung', '.card-embeds > :last-child');

// Gespeichert wird, was angekreuzt ist, ohne das Kästchen "Alle"
$tab->open("{$url}admin/content/?action=edit&id=$article");
$run('Beitrag vor dem Speichern');
$tab->follow(fn() => $tab->click('a[data-submit="formSubmit"]'));
// Die erste Liste der Seite gehört zum ersten Absatz
$first = (int)$one("SELECT `id` FROM `cube_fields` WHERE `fieldname` = 'eins' AND `containerId` = 2");
$saved = $pdo->query("SELECT `targetId` FROM `cube_relation` WHERE `fieldId` = $first ORDER BY `targetId`")->fetchAll(PDO::FETCH_COLUMN);
tCheck('Beitrag: alle Verknüpfungen gespeichert', $tab->url() === "{$url}admin/content/?id=$article" && array_map('intval', $saved) === array_map('intval', $pdo->query('SELECT `id` FROM `cube_posts` WHERE `containerId` = 3 ORDER BY `id`')->fetchAll(PDO::FETCH_COLUMN)), [$tab->url(), $saved]);

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();