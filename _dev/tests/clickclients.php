<?php

/* Mehrere Mandanten: Formulare, Hinweis und Links, wenn in einem anderen Tab gewechselt wurde */

include __DIR__ .'/click_setup.php';

$valid = ['status' => 'active', 'valid' => 'permanent'];
$second = tInsert($pdo, 'client', $valid + ['name' => 'Zweiter & Co', 'created' => '2026-01-01 00:00:00']);
$foreign = tInsert($pdo, 'client', $valid + ['name' => 'Fremd', 'created' => '2026-01-01 00:00:00']);
$group = tInsert($pdo, 'group', $valid + ['clientId' => $second, 'name' => 'Gruppe']);
$assigned = tInsert($pdo, 'user_group_client', $valid + ['userId' => $userId, 'groupId' => $group, 'clientId' => $second, 'type' => 'admin']);
$pdo->exec("UPDATE `cube_content_container` SET `checkout` = NULL");
$foreignRole = tInsert($pdo, 'role', ['clientId' => $foreign, 'name' => 'Fremde Rolle']);
$role = tInsert($pdo, 'role', ['clientId' => $clientId, 'name' => 'Rolle']);
$deleted = tInsert($pdo, 'role', ['clientId' => $clientId, 'name' => 'Papierkorb', 'deleted' => 1]);

$open = fn(string $path) => $tab->open("{$url}admin/$path");
$shown = fn() => $tab->js('document.querySelector("header .clients > button").innerText.trim()');
$switch = '.page-empty .buttons .btn-blue';

// Ein anderer Tab wechselt den Mandanten: ein Rahmen hat seine eigene Seite und löst in dieser dieselben Ereignisse aus
$elsewhere = function(int $id) use ( $tab, $url ): void {
    $tab->js('new Promise(done => { const frame = document.createElement("iframe"); frame.onload = () => setTimeout(done, 500); frame.src = '. json_encode("{$url}admin/changeClient/?id=$id") .'; document.body.append(frame); })');
};
$submit = fn() => $tab->follow(fn() => $tab->js('document.getElementById("formSubmit").submit()'));
$roles = fn(string $name) => array_map('intval', $pdo->query('SELECT `clientId` FROM `cube_role` WHERE `name` = '. $pdo->quote($name))->fetchAll(PDO::FETCH_COLUMN));

$enter($email);

/* Formulare */

$open('role/?action=new');
tCheck('Hinweis: anfangs keiner', !$tab->count('#otherClient'));
$tab->type('input[name="role[name]"]', 'Im alten Tab');
$elsewhere($second);
$notice = $tab->js('document.querySelector("#otherClient")?.innerText ?? ""');
tCheck('Hinweis: nennt beide Mandanten', str_contains($notice, '„Zweiter & Co“') && str_contains($notice, 'Testmandant') && !str_contains($notice, '{'), $notice);
tCheck('Hinweis: nicht rot wie ein Fehler', $tab->js('getComputedStyle(document.querySelector("#otherClient li")).backgroundColor') === 'rgb(230, 240, 250)');
tCheck('Hinweis: Eingabe ist noch da', $tab->js('document.querySelector("input[name=\"role[name]\"]").value') === 'Im alten Tab');
$submit();
tCheck('Formular: gespeichert im Mandanten der Seite', $roles('Im alten Tab') === [$clientId], [$roles('Im alten Tab'), $tab->url()]);
tCheck('Formular: danach ist dieser Mandant geöffnet', $shown() === 'Testmandant' && !$tab->count('#otherClient'), $shown());

$open('role/?action=new');
$elsewhere($second);
$elsewhere($clientId);
tCheck('Hinweis: verschwindet nach dem Zurückwechseln', !$tab->count('#otherClient'));

// Der Zugang zum Mandanten der Seite geht verloren: nirgends speichern
$tab->type('input[name="role[name]"]', 'Ohne Zugang');
$elsewhere($second);
$pdo->exec("UPDATE `cube_user_group_client` SET `status` = 'inactive' WHERE `id` = $ugcId");
$submit();
tCheck('Formular: ohne Zugang nichts gespeichert', $roles('Ohne Zugang') === [] && str_ends_with($tab->url(), '/admin/dashboard/') && $pdo->query("SELECT `session` IS NOT NULL FROM `cube_user_group_client` WHERE `id` = $assigned")->fetchColumn() == 1, [$roles('Ohne Zugang'), $tab->url()]);
$pdo->exec("UPDATE `cube_user_group_client` SET `status` = 'active' WHERE `id` = $ugcId");

/* Links */

foreach( [
    "content/?id=$article" => "content/?id=$article",
    "content/?action=edit&id=$article" => "content/?action=edit&id=$article",
    'content/?container=1' => 'content/?container=1',
    'fields/?container=1' => 'fields/?container=1',
    "role/?id=$role&action=delete" => "role/?id=$role"
] as $path => $target ) {
    $open("changeClient/?id=$second");
    $open($path);
    tCheck("Link $path: fragt nach", $tab->count($switch) === 1 && $shown() === 'Zweiter & Co', $tab->url());
    $tab->follow(fn() => $tab->click($switch));
    tCheck("Link $path: führt nach dem Wechsel zum Eintrag", $tab->url() === "{$url}admin/$target" && $shown() === 'Testmandant' && !$tab->count($switch), $tab->url());
}
$tab->size(390, 800, true);
$open("changeClient/?id=$second");
$open("content/?id=$article");
tCheck('Link: passt auf ein Handy', $tab->js('document.documentElement.scrollWidth <= innerWidth'));
$tab->size();
foreach( ['fremd' => $foreignRole, 'Papierkorb' => $deleted, 'unbekannt' => 999999] as $name => $id ) {
    $open("role/?id=$id");
    tCheck("Link $name: verrät nichts", !$tab->count($switch), $tab->url());
}
$open("role/?action=new");
tCheck('Link ohne Eintrag: fragt nicht', !$tab->count($switch));

// Weiterleiten nur auf Seiten des Backends
foreach( ['https://example.test/', '//example.test/?id=1', 'role/?id=1&action=delete', 'logout/?id=1', '../?id=1', "role/?id=1\n"] as $to ) {
    $open("changeClient/?id=$clientId&to=". urlencode($to));
    tCheck('Ziel abgelehnt: '. trim($to), $tab->url() === "{$url}admin/dashboard/", $tab->url());
}

/* Superadmin: dieselbe Zuordnung in allen Mandanten, das Formular selbst bemerkt den Wechsel nicht */

$open("changeClient/?id=$clientId");
$open("role/?id=". tInsert($pdo, 'role', ['clientId' => $second, 'name' => 'Rolle']));
tCheck('Link: Sonderzeichen im Namen stimmen', $tab->js('document.querySelector(".page-empty").innerText.split("„Zweiter & Co“").length') === 3);

$enter('super@example.test');
$open("changeClient/?id=$clientId");
$open('group/?action=new');
$tab->js('document.querySelector("input[name=\"group[name]\"]").value = "Vom Superadmin"');
$elsewhere($second);
$submit();
$saved = $pdo->query("SELECT `clientId` FROM `cube_group` WHERE `name` = 'Vom Superadmin'")->fetchAll(PDO::FETCH_COLUMN);
tCheck('Superadmin: Gruppe im Mandanten der Seite', array_map('intval', $saved) === [$clientId], [$saved, $tab->url(), $tab->js('document.querySelector(".page-error")?.innerText ?? ""')]);
$open("changeClient/?id=$second");
$open("content/?id=$article");
tCheck('Superadmin: kein Wechsel zu gesperrten Inhalten', !$tab->count($switch));

tCheck('Keine JavaScript-Fehler', !$tab->errors(), $tab->errors());
$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', $log));

tDone();
