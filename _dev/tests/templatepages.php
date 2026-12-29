<?php

/* Bereich Templates: HTML und Weiterleitungen jeder Seite, Zeichen für Zeichen mit templatepages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\templatepages.php neu
// schreibt templatepages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Was gespeichert wird, prüft templates.php. Hier geht es nur darum, was die Seiten anzeigen.
include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';

/* Beispieldaten */

$time = ['created' => '2026-01-02 03:04:05', 'createdBy' => $ugcId];
$pdo->exec("DELETE FROM `cube_template_container` WHERE `id` = $templates");
$folder = fn(string $name, array $data = []) => tInsert($pdo, 'template_container', $data + ['clientId' => $clientId, 'name' => $name, 'depth' => 1, 'itemsPerPage' => 25, 'sort' => 'label', 'order' => 'asc', 'visibility' => 'visible', 'trash' => 'enabled']);
$template = function(string $label, int $folder, array $data = [], ?string $code = null) use ( $pdo, $time, $clientId, $site ): int {
    static $number = 0;
    $type = $data['type'] ?? 'code';
    $id = tInsert($pdo, 'template', $data + $time + ['clientId' => $clientId, 'containerId' => $folder, 'type' => $type, 'random' => $type === 'code' ? 'abc' : null, 'filename' => 'datei_'. ++$number, 'label' => $label, 'version' => 1,
        'sort' => $type === 'query' ? 'title' : null, 'order' => $type === 'query' ? 'asc' : null]);
    if( $code !== null ) {
        @mkdir("{$site}templates/$clientId");
        file_put_contents("{$site}templates/$clientId/{$id}_abc.cube", $code);
    }
    return $id;
};
$main = $folder('Haupt <b>', ['versionControl' => 'optional', 'versionControlDefault' => 'new', 'maxVersions' => 10, 'caching' => 'enabled', 'cachetime' => 1500, 'cacheChange' => 1, 'cachedrop' => 'optional', 'cachedropDefault' => 'drop']);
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

$view = ['templateView' => [$main]];
[$nina] = $person('nina', $view + ['templateNew' => [$main]]);
[$emil, $emilUgc] = $person('emil', $view + ['templateEdit' => [$main]]);
[$dora] = $person('dora', $view + ['templateDelete' => [$main]], ['adminTemplateEdit' => 1]);
[$otto, $ottoUgc] = $person('otto', $view + ['templateDeleteOwn' => [$main]]);
[$sara] = $person('sara', $view + ['templateSearchLocal' => [$main]]);
[$udo] = $person('udo', [], ['adminRoleEdit' => 1]);
$super = $browser($url);
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$signIn($super, 'super@example.test');
// Gelöschter Zugang eines eigenen Benutzers, damit beim Sortieren keine zwei Namen gleich sind
$goneUser = tInsert($pdo, 'user', $account + ['email' => 'zoe@example.test', 'firstname' => 'Zoe']);
$gone = tInsert($pdo, 'user_group_client', ['userId' => $goneUser, 'groupId' => $admin['groupId'], 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent', 'deleted' => 1]);

$kopf = $template('Kopf', $child, ['filename' => 'kopf'], 'x');
$list = $template('Neueste <b>', $main, ['type' => 'query', 'filename' => 'neueste', 'comment' => "Zeile 1 <i>\nZeile 2", 'containers' => '["1","2"]', 'sort' => 'created', 'order' => 'desc', 'created' => '2026-01-04 03:04:05', 'createdBy' => $ugcId, 'changed' => '2026-02-04 14:05:06', 'changedBy' => $ugcId]);
$full = $template('Alles <b> & "mehr"', $main, ['filename' => 'alles', 'comment' => "Siehe https://example.test/seite?a=1 <i>\nZeile 2", 'available' => '["2","3"]', 'selectable' => '["3"]', 'default' => '["3"]', 'cachetime' => 90, 'version' => 3, 'changed' => '2026-02-03 14:05:06', 'changedBy' => $emilUgc],
    "<?php\n\n// Kommentar <b>\ncbTemplate(['template' => 'kopf']);\ncbData([\"query\"=>\"neueste\"]);\n?>\n<h1><?= \$titel ?></h1>\n");
$off = $template('Leer', $main, ['filename' => 'leer', 'created' => '2026-01-03 03:04:05', 'createdBy' => $gone, 'changed' => '2026-02-01 14:05:06', 'changedBy' => $ugcId], '');
$own = $template('Von Otto', $main, ['filename' => 'otto', 'created' => '2026-01-01 03:04:05', 'createdBy' => $ottoUgc, 'changed' => '2026-02-02 14:05:06', 'changedBy' => $ottoUgc]);
$below = $template('Unten', $child, ['filename' => 'unten']);
$template('Unten 2', $child, ['filename' => 'unten_2', 'createdBy' => $emilUgc]);
$fast = $template('Direkt', $direct, ['filename' => 'direkt']);
$fastList = $template('Direkte Abfrage', $direct, ['filename' => 'direkte_abfrage', 'type' => 'query']);

foreach( [1 => ['Alt <1>', $gone, 'Alter Code <b>'], 2 => ['Alt 2', $emilUgc, "<?php cbTemplate(['template' => 'kopf']);"]] as $version => [$label, $by, $code] ) {
    tInsert($pdo, 'template_version', $time + ['templateId' => $full, 'version' => $version, 'clientId' => $clientId, 'containerId' => $main, 'type' => 'code', 'code' => $code, 'random' => 'abc', 'filename' => "alt_$version", 'label' => $label, 'available' => '["1"]', 'cachetime' => 5, 'changed' => "2026-01-1$version 10:00:00", 'changedBy' => $by]);
}
tInsert($pdo, 'template_version', $time + ['templateId' => $list, 'version' => 1, 'clientId' => $clientId, 'containerId' => $main, 'type' => 'query', 'filename' => 'alte_abfrage', 'label' => 'Alte Abfrage', 'containers' => '["3"]', 'sort' => 'title', 'order' => 'asc']);

/* Seiten abrufen */

$get = fn(string $name, callable $browse, string $query = '', ?array $post = null) => $case($name, $browse('template/'. $query, $post));

// Formular öffnen, Angaben ändern und abschicken
$send = function(string $name, callable $browse, string $query, array $values, array $extra = []) use ( $form, $case ): void {
    $post = $form($browse('template/'. $query)['html'], 'template') ?? [];
    $post['template'] = $values + ( $post['template'] ?? [] );
    $case($name, $browse('template/'. $query, $extra + $post));
};

// Formular einer Seite mit dieser Aktion abschicken, z.B. "delete" oder "recover"
$press = function(string $name, callable $browse, string $page, string $target, array $change = []) use ( $forms, $case ): void {
    $wanted = $target === 'recover' ? 'recover' : 'submitForm';
    foreach( $forms($browse('template/'. $page)['html']) as $post ) {
        if( isset($post[$wanted], $post['hash']) ) {
            $case($name, $browse('template/'. ( $target === 'recover' ? $page : "$page&action=$target" ), $change + $post));
            return;
        }
    }
    tCheck("Formular für $name", false);
};

/* 1. Übersicht eines Ordners */

$get('Ohne Ordner', $request);
$get('Übersicht', $request, "?container=$main");
$get('Übersicht: Unterordner mit eigenen Einstellungen', $request, "?container=$child");
foreach( ['code', 'query', 'unsinn'] as $filter ) {
    $get("Übersicht: Filter $filter", $request, "?container=$main&filter=$filter");
}
foreach( ['id', 'label', 'filename', 'created', 'createdBy', 'changed', 'type', 'changedBy'] as $sort ) {
    $get("Übersicht: nach $sort", $request, "?container=$main&sort=$sort&order=desc");
}
$get('Übersicht: gemerkte Sortierung', $request, "?container=$main");
$get('Übersicht: anderer Ordner unabhängig davon', $request, "?container=$child");
$get('Übersicht zurücksetzen', $request, "?container=$main&action=resetOverview");
$get('Unerlaubtes Sortierfeld', $request, "?container=$main&sort=comment");
$get('Unerlaubte Reihenfolge und Anzahl', $request, "?container=$main&order=x&items=7");

/* 2. Lesen, neu, bearbeiten */

$get('Lesen: alle Angaben', $request, "?id=$full");
$get('Lesen: leere Datei, gelöschter Ersteller', $request, "?id=$off");
$get('Lesen: Abfrage', $request, "?id=$list");
$get('Lesen: Abfrage im Ordner ohne Papierkorb', $request, "?id=$fastList");
$get('Lesen: Ordner ohne Papierkorb', $request, "?id=$fast");
$get('Neu', $request, "?action=newTemplate&container=$main");
$get('Neu: Abfrage', $request, "?action=newQuery&container=$main");
$get('Neu: Ordner ohne Cache', $request, "?action=newTemplate&container=$direct");
$get('Bearbeiten: alle Angaben', $request, "?action=edit&id=$full");
$get('Bearbeiten: Abfrage', $request, "?action=edit&id=$list");
$get('Bearbeiten: Unterordner', $request, "?action=edit&id=$below");
$send('Neu: Fehler, Eingaben bleiben', $request, "?action=newTemplate&container=$main", ['label' => '', 'filename' => 'A b', 'comment' => str_repeat('x', 1001), 'code' => '<b>Code</b>', 'cachetime' => '1h', 'available' => ['2'], 'selectable' => ['2'], 'default' => ['1']]);
$send('Neu: Abfrage mit Fehler, Eingaben bleiben', $request, "?action=newQuery&container=$main", ['label' => '', 'filename' => '', 'comment' => str_repeat('x', 1001), 'containers' => ['2', '3'], 'sort' => 'changed', 'order' => 'asc']);
$send('Bearbeiten: Dateiname vergeben', $request, "?action=edit&id=$off", ['label' => 'Neu', 'filename' => 'otto', 'comment' => '<Neu>']);
$send('Bearbeiten: Dateiname einer Abfrage vergeben', $request, "?action=edit&id=$off", ['label' => 'Neu', 'filename' => 'neueste']);
$send('Bearbeiten: gespeichert', $request, "?action=edit&id=$fast", []);
$send('Bearbeiten: falscher Hash', $request, "?action=edit&id=$off", [], ['hash' => 'x']);
$send('Emil: Dateiname in einem fremden Ordner vergeben', $emil, "?action=edit&id=$off", ['filename' => 'kopf']);

$get('Versionen', $request, "?action=versions&id=$full");
$get('Version lesen', $request, "?action=version&id=$full&version=1");
$get('Version lesen: mit eingebettetem Template', $request, "?action=version&id=$full&version=2");
$get('Version, die es nicht gibt', $request, "?action=version&id=$full&version=9");
$get('Versionen: keine vorhanden', $request, "?action=versions&id=$off");
$get('Versionen einer Abfrage', $request, "?action=versions&id=$list");
$pdo->exec("UPDATE `cube_template` SET `changed` = '2026-02-03 14:05:06' WHERE `id` = $fast");

/* 3. Benutzer ohne Admin-Status, Superadmin */

foreach( ['Nina' => $nina, 'Emil' => $emil, 'Dora' => $dora, 'Otto' => $otto, 'Sara' => $sara] as $name => $browse ) {
    $get("$name: Übersicht", $browse, "?container=$main");
    $get("$name: lesen", $browse, "?id=$full");
}
$get('Otto: eigenes Template lesen', $otto, "?id=$own");
$get('Nina: neu', $nina, "?action=newTemplate&container=$main");
$get('Nina: neue Abfrage', $nina, "?action=newQuery&container=$main");
$get('Emil: neu', $emil, "?action=newTemplate&container=$main");
$get('Emil: bearbeiten', $emil, "?action=edit&id=$full");
$get('Emil: Versionen', $emil, "?action=versions&id=$full");
$get('Emil: Version lesen', $emil, "?action=version&id=$full&version=2");
$get('Nina: Versionen', $nina, "?action=versions&id=$full");
$get('Nina: Abfrage lesen', $nina, "?id=$list");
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
$search = fn(string $value) => ['submitForm' => 1, 'search' => ['abcde1' => ['fghij1' => ['condition' => 'include', 'field' => 'label', 'operator' => 'like', 'value' => $value]]]];
$get('Suche: abgeschickt', $request, "?action=search&container=$main", $search('a'));
$get('Suchergebnisse', $request, "?action=searchResult&container=$main");
$get('Suche: gespeicherte Suche', $request, "?action=search&container=$main");
$get('Übersicht mit aktiver Suche', $request, "?container=$main");
$get('Lesen mit aktiver Suche', $request, "?id=$full");
$get('Neu mit aktiver Suche', $request, "?action=newTemplate&container=$main");
$get('Anderer Ordner ohne aktive Suche', $request, "?container=$child");
$get('Suchergebnisse: Reihenfolge', $request, "?action=searchResult&container=$main&sort=label&order=desc");
$get('Suche: ohne Treffer abgeschickt', $request, "?action=search&container=$main", $search('Gibt es nicht'));
$get('Suchergebnisse: keine Treffer', $request, "?action=searchResult&container=$main");
$get('Suche zurücksetzen', $request, "?action=resetSearch&container=$main");
$get('Allgemeine Suche', $request, '?action=searchGlobal');

/* 5. Papierkorb */

$get('Papierkorb: leer', $request, "?action=trash&container=$main");
foreach( [$off, $own] as $i => $id ) {
    $pdo->exec("UPDATE `cube_template` SET `deleted` = 1, `changed` = '2026-03-0". ( $i + 1 ) ." 10:00:00', `changedBy` = $ugcId WHERE `id` = $id");
}
$get('Papierkorb', $request, "?action=trash&container=$main");
$get('Papierkorb: nach Name', $request, "?action=trash&container=$main&sort=label&order=asc");
$get('Papierkorb: Template lesen', $request, "?id=$off");
$get('Papierkorb: Template bearbeiten', $request, "?action=edit&id=$off");
$get('Übersicht mit Papierkorb', $request, "?container=$main");
$get('Neu mit Papierkorb', $request, "?action=newTemplate&container=$main");
foreach( ['Nina' => $nina, 'Emil' => $emil, 'Dora' => $dora, 'Otto' => $otto] as $name => $browse ) {
    $get("$name: Papierkorb", $browse, "?action=trash&container=$main");
    $get("$name: Template im Papierkorb", $browse, "?id=$own");
}

$same = $template('Gleich', $child, ['filename' => 'leer']);
$press('Wiederherstellen: Name vergeben', $request, "?id=$off", 'recover');
$pdo->exec("DELETE FROM `cube_template` WHERE `id` = $same");
$press('Wiederherstellen', $request, "?id=$off", 'recover');
$press('Löschen: falscher Hash', $request, "?id=$off", 'delete', ['hash' => 'x']);
$press('Löschen', $request, "?id=$off", 'delete');
$press('Endgültig löschen', $request, "?id=$off", 'deleteFinal');
$press('Papierkorb leeren: falscher Hash', $request, "?container=$main&action=trash", 'clear', ['hash' => 'x']);
$get('Papierkorb zurücksetzen', $request, "?action=resetTrash&container=$main");
$press('Papierkorb leeren', $request, "?container=$main&action=trash", 'clear');

/* 6. Sortieren und blättern */

for( $i = 1; $i <= 30; $i++ ) {
    $template(sprintf('Viele %03d', $i), $direct);
}
$get('Seite 1 von mehreren', $request, "?container=$direct");
$get('Seite 3, 10 Einträge, absteigend nach ID', $request, "?container=$direct&items=10&page=3&sort=id&order=desc");
$get('Einstellungen bleiben beim nächsten Aufruf', $request, "?container=$direct");
$get('Seite 1 leitet um', $request, "?container=$direct&page=1&sort=id&filter=code");
$get('Seite, die es nicht gibt', $request, "?container=$direct&page=99");

/* 7. Ungültige Aufrufe */

$get('Unbekannte Aktion', $request, "?action=gibtesnicht&container=$main");
$get('Unbekannter Ordner', $request, '?container=999999');
$get('Aktion ohne Ordner', $request, '?action=search');
$get('Bearbeiten ohne ID', $request, '?action=edit');
$get('Unbekanntes Template', $request, '?id=999999');
$get('Abgemeldet', $browser($url));

$compare('templatepages');
