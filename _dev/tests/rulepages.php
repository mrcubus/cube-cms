<?php

/* Bereich Regeln: HTML und Weiterleitungen jeder Seite, Zeichen für Zeichen mit rulepages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\rulepages.php neu
// schreibt rulepages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Was gespeichert wird, prüft rules.php. Hier geht es nur darum, was die Seiten anzeigen.
include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';

/* Beispieldaten */

$time = ['created' => '2026-01-02 03:04:05', 'createdBy' => $ugcId];
$folder = fn(string $name, array $data = []) => tInsert($pdo, 'rule_container', $data + ['clientId' => $clientId, 'name' => $name, 'itemsPerPage' => 25, 'sort' => 'name', 'order' => 'asc', 'visibility' => 'visible', 'trash' => 'enabled']);
$rule = fn(string $name, int $folder, array $data = []) => tInsert($pdo, 'rule', $data + $time + ['clientId' => $clientId, 'containerId' => $folder, 'name' => $name, 'function' => 'testRegel', 'status' => 'active']);

$main = $folder('Haupt <b>');
$child = $folder('Unterordner', ['parentId' => $main, 'depth' => 2, 'sort' => 'createdBy', 'order' => 'desc', 'itemsPerPage' => 10]);
$direct = $folder('Ohne Papierkorb', ['trash' => 'disabled']);
$folder('Ausgeblendet', ['visibility' => 'hidden']);
$folder('Gelöscht', ['deleted' => 1]);

$pdo->exec("UPDATE `cube_content_container` SET `parentId` = 1, `type` = 'media' WHERE `id` = 2");

// Benutzer: Nina darf nur anlegen, Emil nur bearbeiten, Dora nur löschen, Otto nur eigene löschen, Sara nur suchen
$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$person = function(string $name, array $rights, array $other = []) use ( $pdo, $account, $clientId, $browser, $url, $signIn ): array {
    $role = tInsert($pdo, 'role', array_map(fn($ids) => json_encode(array_map('strval', $ids)), $rights) + $other + ['clientId' => $clientId, 'name' => "Rolle $name"]);
    $group = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => "Gruppe $name", 'roleId' => $role]);
    $user = tInsert($pdo, 'user', $account + ['email' => "$name@example.test", 'firstname' => ucfirst($name)]);
    $ugc = tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
    $request = $browser($url);
    tCheck("Anmeldung $name", $signIn($request, "$name@example.test")['code'] === 302);
    return [$request, $ugc];
};

$view = ['ruleView' => [$main]];
[$nina] = $person('nina', $view + ['ruleNew' => [$main]]);
[$emil, $emilUgc] = $person('emil', $view + ['ruleEdit' => [$main]]);
[$dora] = $person('dora', $view + ['ruleDelete' => [$main]], ['adminRuleEdit' => 1]);
[$otto, $ottoUgc] = $person('otto', $view + ['ruleDeleteOwn' => [$main]]);
[$sara] = $person('sara', $view + ['ruleSearchLocal' => [$main]]);
[$udo] = $person('udo', [], ['adminRoleEdit' => 1]);
$super = $browser($url);
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$signIn($super, 'super@example.test');
// Gelöschter Zugang eines eigenen Benutzers, damit beim Sortieren keine zwei Namen gleich sind
$goneUser = tInsert($pdo, 'user', $account + ['email' => 'zoe@example.test', 'firstname' => 'Zoe']);
$gone = tInsert($pdo, 'user_group_client', ['userId' => $goneUser, 'groupId' => $admin['groupId'], 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent', 'deleted' => 1]);

mkdir("{$site}rules/$clientId");
file_put_contents("{$site}rules/$clientId/zeigen.cube", "<?php\n\n// Kommentar\nfunction zeigen(array \$werte): string\n{\n    return '<b>'. \$werte['name'];\n}\n");

$full = $rule('Alles <b> & "mehr"', $main, ['function' => 'zeigen', 'comment' => "Siehe https://example.test/seite?a=1 <i>\nZeile 2", 'available' => '["2","3"]', 'changed' => '2026-02-03 14:05:06', 'changedBy' => $emilUgc]);
$off = $rule('Inaktiv', $main, ['function' => 'anders', 'status' => 'inactive', 'created' => '2026-01-03 03:04:05', 'createdBy' => $gone, 'changed' => '2026-02-01 14:05:06', 'changedBy' => $ugcId]);
$own = $rule('Von Otto', $main, ['created' => '2026-01-01 03:04:05', 'createdBy' => $ottoUgc, 'changed' => '2026-02-02 14:05:06', 'changedBy' => $ottoUgc]);
$below = $rule('Unten', $child);
$rule('Unten 2', $child, ['createdBy' => $emilUgc]);
$fast = $rule('Direkt', $direct);

/* Seiten abrufen */

$get = fn(string $name, callable $browse, string $query = '', ?array $post = null) => $case($name, $browse('rule/'. $query, $post));

// Formular öffnen, Angaben ändern und abschicken
$send = function(string $name, callable $browse, string $query, array $values, array $extra = []) use ( $form, $case ): void {
    $post = $form($browse('rule/'. $query)['html'], 'rule') ?? [];
    $post['rule'] = $values + ( $post['rule'] ?? [] );
    $case($name, $browse('rule/'. $query, $extra + $post));
};

// Formular einer Seite mit dieser Aktion abschicken, z.B. "delete" oder "recover"
$press = function(string $name, callable $browse, string $page, string $target, array $change = []) use ( $forms, $case ): void {
    $wanted = $target === 'recover' ? 'recover' : 'submitForm';
    foreach( $forms($browse('rule/'. $page)['html']) as $post ) {
        if( isset($post[$wanted], $post['hash']) ) {
            $case($name, $browse('rule/'. ( $target === 'recover' ? $page : "$page&action=$target" ), $change + $post));
            return;
        }
    }
    tCheck("Formular für $name", false);
};

/* 1. Übersicht eines Ordners */

$get('Ohne Ordner', $request);
$get('Übersicht', $request, "?container=$main");
$get('Übersicht: Unterordner mit eigenen Einstellungen', $request, "?container=$child");
foreach( ['active', 'inactive', 'unsinn'] as $filter ) {
    $get("Übersicht: Filter $filter", $request, "?container=$main&filter=$filter");
}
foreach( ['id', 'name', 'function', 'created', 'createdBy', 'changed', 'status', 'changedBy'] as $sort ) {
    $get("Übersicht: nach $sort", $request, "?container=$main&sort=$sort&order=desc");
}
$get('Übersicht: gemerkte Sortierung', $request, "?container=$main");
$get('Übersicht: anderer Ordner unabhängig davon', $request, "?container=$child");
$get('Übersicht zurücksetzen', $request, "?container=$main&action=resetOverview");
$get('Unerlaubtes Sortierfeld', $request, "?container=$main&sort=comment");
$get('Unerlaubte Reihenfolge und Anzahl', $request, "?container=$main&order=x&items=7");

/* 2. Lesen, neu, bearbeiten */

$get('Lesen: alle Angaben', $request, "?id=$full");
$get('Lesen: inaktiv, ohne Code, gelöschter Ersteller', $request, "?id=$off");
$get('Lesen: Ordner ohne Papierkorb', $request, "?id=$fast");
$get('Neu', $request, "?action=new&container=$main");
$get('Bearbeiten: alle Angaben', $request, "?action=edit&id=$full");
$get('Bearbeiten: Unterordner', $request, "?action=edit&id=$below");
$send('Neu: Fehler, Eingaben bleiben', $request, "?action=new&container=$main", ['name' => '', 'function' => 'a b', 'comment' => str_repeat('x', 1001), 'status' => 'active', 'available' => ['2']]);
$send('Bearbeiten: Name vergeben', $request, "?action=edit&id=$off", ['name' => 'VON OTTO', 'function' => 'cbTest', 'comment' => '<Neu>', 'status' => 'active']);
$send('Bearbeiten: gespeichert', $request, "?action=edit&id=$off", []);
$send('Bearbeiten: falscher Hash', $request, "?action=edit&id=$off", [], ['hash' => 'x']);
$pdo->exec("UPDATE `cube_rule` SET `changed` = '2026-02-03 14:05:06' WHERE `id` = $off");

/* 3. Benutzer ohne Admin-Status, Superadmin */

foreach( ['Nina' => $nina, 'Emil' => $emil, 'Dora' => $dora, 'Otto' => $otto, 'Sara' => $sara] as $name => $browse ) {
    $get("$name: Übersicht", $browse, "?container=$main");
    $get("$name: lesen", $browse, "?id=$full");
}
$get('Otto: eigene Regel lesen', $otto, "?id=$own");
$get('Nina: neu', $nina, "?action=new&container=$main");
$get('Emil: neu', $emil, "?action=new&container=$main");
$get('Emil: bearbeiten', $emil, "?action=edit&id=$full");
$get('Nina: bearbeiten', $nina, "?action=edit&id=$full");
$get('Nina: anderer Ordner', $nina, "?container=$child");
$get('Nina: Suche', $nina, "?action=search&container=$main");
$get('Sara: Suche', $sara, "?action=search&container=$main");
$get('Nina: ohne Ordner', $nina);
$get('Udo: ohne Ordner', $udo);
$get('Superadmin: ohne Ordner', $super);

/* 4. Suche */

$get('Suchergebnisse ohne Suche', $request, "?action=searchResult&container=$main");
$get('Suche', $request, "?action=search&container=$main");
$get('Suche: leer abgeschickt', $request, "?action=search&container=$main", ['submitForm' => 1]);
$search = fn(string $value) => ['submitForm' => 1, 'search' => ['abcde1' => ['fghij1' => ['condition' => 'include', 'field' => 'name', 'operator' => 'like', 'value' => $value]]]];
$get('Suche: abgeschickt', $request, "?action=search&container=$main", $search('a'));
$get('Suchergebnisse', $request, "?action=searchResult&container=$main");
$get('Suche: gespeicherte Suche', $request, "?action=search&container=$main");
$get('Übersicht mit aktiver Suche', $request, "?container=$main");
$get('Lesen mit aktiver Suche', $request, "?id=$full");
$get('Neu mit aktiver Suche', $request, "?action=new&container=$main");
$get('Anderer Ordner ohne aktive Suche', $request, "?container=$child");
$get('Suchergebnisse: Reihenfolge', $request, "?action=searchResult&container=$main&sort=name&order=desc");
$get('Suche: ohne Treffer abgeschickt', $request, "?action=search&container=$main", $search('Gibt es nicht'));
$get('Suchergebnisse: keine Treffer', $request, "?action=searchResult&container=$main");
$get('Suche zurücksetzen', $request, "?action=resetSearch&container=$main");
$get('Allgemeine Suche', $request, '?action=searchGlobal');

/* 5. Papierkorb */

$get('Papierkorb: leer', $request, "?action=trash&container=$main");
foreach( [$off, $own] as $i => $id ) {
    $pdo->exec("UPDATE `cube_rule` SET `deleted` = 1, `changed` = '2026-03-0". ( $i + 1 ) ." 10:00:00', `changedBy` = $ugcId WHERE `id` = $id");
}
$get('Papierkorb', $request, "?action=trash&container=$main");
$get('Papierkorb: nach Name', $request, "?action=trash&container=$main&sort=name&order=asc");
$get('Papierkorb: Regel lesen', $request, "?id=$off");
$get('Papierkorb: Regel bearbeiten', $request, "?action=edit&id=$off");
$get('Übersicht mit Papierkorb', $request, "?container=$main");
$get('Neu mit Papierkorb', $request, "?action=new&container=$main");
foreach( ['Nina' => $nina, 'Emil' => $emil, 'Dora' => $dora, 'Otto' => $otto] as $name => $browse ) {
    $get("$name: Papierkorb", $browse, "?action=trash&container=$main");
    $get("$name: Regel im Papierkorb", $browse, "?id=$own");
}

$same = $rule('Inaktiv', $child);
$press('Wiederherstellen: Name vergeben', $request, "?id=$off", 'recover');
$pdo->exec("DELETE FROM `cube_rule` WHERE `id` = $same");
$press('Wiederherstellen', $request, "?id=$off", 'recover');
$press('Löschen: falscher Hash', $request, "?id=$off", 'delete', ['hash' => 'x']);
$press('Löschen', $request, "?id=$off", 'delete');
$press('Endgültig löschen', $request, "?id=$off", 'deleteFinal');
$press('Papierkorb leeren: falscher Hash', $request, "?container=$main&action=trash", 'clear', ['hash' => 'x']);
$get('Papierkorb zurücksetzen', $request, "?action=resetTrash&container=$main");
$press('Papierkorb leeren', $request, "?container=$main&action=trash", 'clear');

/* 6. Sortieren und blättern */

for( $i = 1; $i <= 30; $i++ ) {
    $rule(sprintf('Viele %03d', $i), $direct);
}
$get('Seite 1 von mehreren', $request, "?container=$direct");
$get('Seite 3, 10 Einträge, absteigend nach ID', $request, "?container=$direct&items=10&page=3&sort=id&order=desc");
$get('Einstellungen bleiben beim nächsten Aufruf', $request, "?container=$direct");
$get('Seite 1 leitet um', $request, "?container=$direct&page=1&sort=id&filter=active");
$get('Seite, die es nicht gibt', $request, "?container=$direct&page=99");

/* 7. Ungültige Aufrufe */

$get('Unbekannte Aktion', $request, "?action=gibtesnicht&container=$main");
$get('Unbekannter Ordner', $request, '?container=999999');
$get('Aktion ohne Ordner', $request, '?action=search');
$get('Bearbeiten ohne ID', $request, '?action=edit');
$get('Unbekannte Regel', $request, '?id=999999');
$get('Abgemeldet', $browser($url));

$compare('rulepages');
