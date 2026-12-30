<?php

/* Auswahl-Dialog für Links und Relationen: HTML und Weiterleitungen, Zeichen für Zeichen mit relationpages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\relationpages.php neu
// schreibt relationpages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Welche Container der Dialog für wen zeigt, prüft toggle.php.
include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';

/* Beispieldaten */

$time = ['created' => '2026-01-02 03:04:05', 'createdBy' => $ugcId];
$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'visible', `itemsPerPage` = 10, `sort` = 'title', `order` = 'asc' WHERE `id` = 1");
$container = fn(string $name, array $data = []) => tInsert($pdo, 'content_container', $data + $time + ['clientId' => $clientId, 'type' => 'content', 'name' => $name, 'depth' => 1, 'itemsPerPage' => 10, 'sort' => 'title', 'order' => 'desc', 'visibility' => 'visible']);
$empty = $container('Leer');
$images = $container('Bilder', ['type' => 'media']);
$films = $container('Filme', ['type' => 'media']);

$post = [];
foreach( range(1, 12) as $i ) {
    $post[$i] = $create(1, sprintf('Beitrag %02d', $i));
}
$state = fn(int $id, string $set) => $pdo->exec("UPDATE `cube_posts` SET $set WHERE `id` = $id");
$state($post[2], "`workflow` = 'draft', `title` = '<img src=x onerror=alert(1)>'");
$state($post[3], "`workflow` = 'inactive', `title` = NULL");
$state($post[4], "`parentId` = {$post[1]}, `depth` = 2");
$state($post[5], '`deleted` = 1');
foreach( [$images => ['Bild eins', 'Bild <zwei>'], $films => ['Film']] as $id => $titles ) {
    foreach( $titles as $title ) {
        tInsert($pdo, 'posts', ['clientId' => $clientId, 'containerId' => $id, 'depth' => 1, 'title' => $title, 'workflow' => 'active', 'online' => '2026-01-01 10:00:00'] + $time);
    }
}

$number = 0;
$field = function(string $type, ?array $containers, array $data = []) use ( $pdo, $clientId, &$number ): int {
    return tInsert($pdo, 'fields', $data + ['clientId' => $clientId, 'containerId' => 1, 'type' => $type, 'mode' => 'lookup', 'fieldname' => 'dialog'. ++$number, 'label' => 'Dialog', 'containers' => $containers === null ? null : json_encode(array_map('strval', $containers))]);
};
$one = $field('relation', [1]);
$single = $field('relation', [1], ['itemsMax' => 1]);
$both = $field('link', [1, 3]);
$mixed = $field('link', [1, $images]);
$gallery = $field('relation', [$images]);
$galleries = $field('link', [$images, $films]);
$nothing = $field('relation', [$empty]);

// Rita darf in beiden Beitragsarten suchen, Leo nur lesen, Mia nur in Artikeln suchen
$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$person = function(string $name, array $rights) use ( $pdo, $account, $clientId, $browser, $url, $signIn ): callable {
    $role = tInsert($pdo, 'role', $rights + ['clientId' => $clientId, 'name' => "Rolle $name"]);
    $group = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => "Gruppe $name", 'roleId' => $role]);
    $user = tInsert($pdo, 'user', $account + ['email' => "$name@example.test", 'firstname' => ucfirst($name)]);
    tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
    $browse = $browser($url);
    tCheck("Anmeldung $name", $signIn($browse, "$name@example.test")['code'] === 302);
    return $browse;
};
$rita = $person('rita', ['contentView' => '["1","3"]', 'contentSearchLocal' => '["1","3"]']);
$leo = $person('leo', ['contentView' => '["1","3"]']);
$mia = $person('mia', ['contentView' => '["1","3"]', 'contentSearchLocal' => '["1"]']);
$super = $browser($url);
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$signIn($super, 'super@example.test');

/* Seiten abrufen */

$get = function(string $name, callable $browse, string $path, ?array $data = null) use ( $case ): void {
    $response = $browse($path, $data);
    // Der Dialog hat kein <div class="body">, den Kopf der Seite hält postpages.php fest
    $response['html'] = preg_replace('~^.*?(?=<(?:main|div) class="page page-lightbox">)~s', '', $response['html']);
    $case($name, $response);
};
$dialog = fn(int $id, string $query = '') => "relation/?field=$id&hash=_abc&lightbox=1$query";
$search = fn(string $title) => ['submitForm' => 1, 'search' => ['aaaaa' => ['bbbbb' => ['condition' => 'include', 'field' => 'title', 'operator' => 'contains', 'type' => 'text', 'value' => $title]]]];

/* 1. Übersicht */

$get('Ein Container', $request, "relation/?container=1&field=$one&hash=_abc&lightbox=1");
$get('Nur ein Eintrag erlaubt', $request, $dialog($single));
$get('Zwei Container', $request, "relation/?container=1&field=$both&hash=_abc&lightbox=1");
$get('Beiträge und Medien', $request, $dialog($mixed));
$get('Medien', $request, $dialog($gallery));
$get('Medien als Liste', $request, $dialog($gallery, '&view=list'));
$get('Zwei Medien-Ordner', $request, $dialog($galleries));
$get('Ohne Beiträge', $request, $dialog($nothing));
foreach( ['active', 'inactive', 'draft'] as $filter ) {
    $get("Filter $filter", $request, $dialog($one, "&filter=$filter"));
}

$get('Seite 2', $request, $dialog($one, '&page=2'));
$get('Seite 2 gemerkt', $request, $dialog($one));
$get('Anderes Feld: Seite 1', $request, $dialog($single));
$get('Seite 1 aus der Seitenzahl', $request, $dialog($one, '&page=1'));
$get('Seite, die es nicht gibt', $request, $dialog($one, '&page=99'));
$get('Sortierung', $request, $dialog($one, '&sort=id&order=desc'));
$get('Sortierung gemerkt', $request, $dialog($one));
$get('Ungültige Sortierung', $request, $dialog($one, '&sort=clientId'));
$get('Einträge pro Seite', $request, $dialog($one, '&items=25'));
$get('Zurücksetzen', $request, $dialog($one, '&action=resetOverview'));
$get('Zurücksetzen: danach', $request, $dialog($one));

/* 2. Suche */

$get('Suche', $request, $dialog($one, '&action=search'));
$get('Suche: zwei Container', $request, $dialog($both, '&action=search'));
$get('Suche: Medien', $request, $dialog($gallery, '&action=search'));
$get('Ergebnisse ohne Suche', $request, $dialog($one, '&action=searchResult'));
$get('Suche: leer', $request, $dialog($one, '&action=search'), $search(''));
$get('Suche: abgeschickt', $request, $dialog($one, '&action=search'), $search('Beitrag 1'));
$get('Suche: Ergebnisse', $request, $dialog($one, '&action=searchResult'));
$get('Suche: Ergebnisse sortiert', $request, $dialog($one, '&action=searchResult&sort=id&order=desc'));
$get('Suche: letzte Suche in der Maske', $request, $dialog($one, '&action=search'));
$get('Suche: Reiter in der Übersicht', $request, $dialog($one));
$request($dialog($both, '&action=search'), $search('Beitrag 1'));
$get('Suche: zwei Container, Ergebnisse', $request, $dialog($both, '&action=searchResult'));
$get('Suche: zurücksetzen', $request, $dialog($one, '&action=resetSearch'));
$get('Suche: Ergebnisse nach dem Zurücksetzen', $request, $dialog($one, '&action=searchResult'));
$get('Suche: anderes Feld nach dem Zurücksetzen', $request, $dialog($both, '&action=searchResult'));

/* 3. Benutzer mit weniger Rechten */

foreach( ['Rita' => $rita, 'Leo' => $leo, 'Mia' => $mia] as $name => $browse ) {
    foreach( ['ein Container' => $one, 'zwei Container' => $both] as $label => $id ) {
        $get("$name, $label", $browse, $dialog($id));
        $get("$name, $label: Suche", $browse, $dialog($id, '&action=search'));
        $browse($dialog($id, '&action=search'), $search('Beitrag 1'));
        $get("$name, $label: Ergebnisse", $browse, $dialog($id, '&action=searchResult'));
    }
}
$get('Rita: Medien', $rita, $dialog($gallery));
$get('Superadmin', $super, $dialog($one));
$get('Nicht angemeldet', $browser($url), $dialog($one));

/* 4. Ungültige Aufrufe */

$get('Unbekannte Aktion', $request, $dialog($one, '&action=trash'));
$get('Ohne Feld', $request, 'relation/');
$get('Feld gibt es nicht', $request, $dialog(99999));
$get('Feld ohne Ziel', $request, $dialog($field('relation', null)));
$get('Kein Auswahl-Feld', $request, $dialog($field('link', [1], ['mode' => 'select'])));
$get('Textfeld', $request, $dialog($field('text', [1])));

/* 5. Regeln, die für jede Seite gelten */

// Ohne Feld und Kennung landet der nächste Klick auf dem Dashboard
$lost = [];
foreach( $cases as $name => $html ) {
    preg_match_all('~(?:href|action)="http://test/admin/relation/([^"]*)"~', $html, $links);
    foreach( $links[1] as $link ) {
        if( !preg_match('~[?&;]field=\d+~', $link) || !str_contains($link, 'hash=_abc') || !str_contains($link, 'lightbox=1') ) {
            $lost[] = "$name: $link";
        }
    }
}
tCheck('Jede Adresse behält Feld, Kennung und Lightbox', !$lost, array_slice($lost, 0, 5));

// Das Zurücksetzen vergisst nur das eigene Feld
$request($dialog($one, '&action=search'), $search('Beitrag 1'));
$request($dialog($both, '&action=search'), $search('Beitrag 1'));
$request($dialog($one, '&sort=id&order=desc'));
$request($dialog($both, '&action=resetSearch'));
$request($dialog($both, '&action=resetOverview'));
tCheck('Zurücksetzen: Suche des anderen Felds bleibt', $request($dialog($one, '&action=searchResult'))['code'] === 200);
tCheck('Zurücksetzen: eigene Suche ist weg', $request($dialog($both, '&action=searchResult'))['code'] === 302);
tCheck('Zurücksetzen: Sortierung des anderen Felds bleibt', str_contains($request($dialog($one))['html'], 'class="sort">ID</button>'));

// Das JavaScript der Übersicht wiederholt sich: nur beim ersten Mal ausgeben
$known = [];
foreach( $cases as $name => $html ) {
    $cases[$name] = preg_replace_callback('~<script>.*?</script>~s', function(array $m) use ( &$known, $name ): string {
        $first = $known[$m[0]] ?? null;
        $known[$m[0]] ??= $name;
        return $first === null ? $m[0] : "[JavaScript wie in: $first]";
    }, $html);
}

$compare('relationpages');
