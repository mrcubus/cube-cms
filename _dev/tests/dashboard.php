<?php

/* Dashboard: zuletzt bearbeitet, anstehende Termine, Freigaben, Arbeitskopien und wer was davon sieht */

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';

// Karten einer Seite: [Überschrift => [[Zelle, Zelle, …], …]]
$cards = function(array $response): array {
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="utf-8"?>'. $response['html']);
    $xpath = new DOMXPath($document);
    $cards = [];
    foreach( $xpath->query('//div[contains(@class, "dashboard-card")]') as $card ) {
        $rows = [];
        foreach( $xpath->query('.//tr[td]', $card) as $row ) {
            $rows[] = array_map(fn($cell) => trim($cell->textContent), iterator_to_array($xpath->query('./td', $row)));
        }
        $cards[trim($xpath->query('.//h2/text()', $card)[0]->textContent)] = $rows;
    }
    return $cards;
};
$titles = fn(callable $person, string $card) => array_column($cards($person('dashboard/'))[$card] ?? [], 0);
$put = function(int $id, array $data) use ( $pdo ): void {
    $pdo->prepare('UPDATE `cube_posts` SET '. implode(', ', array_map(fn($column) => "`$column` = ?", array_keys($data))) .' WHERE `id` = ?')->execute([...array_values($data), $id]);
};
$at = fn(string $time) => $one("SELECT DATE_ADD(NOW(), INTERVAL $time)");

/* Zweite Person: darf nur Artikel sehen */

$role = tInsert($pdo, 'role', ['clientId' => $clientId, 'name' => 'Leser', 'contentView' => '["1"]']);
$group = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => 'Leser', 'roleId' => $role]);
$user = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$readerId = tInsert($pdo, 'user', $user + ['email' => 'ben@example.test', 'firstname' => 'Ben', 'lastname' => 'Leser']);
$readerUgc = tInsert($pdo, 'user_group_client', ['userId' => $readerId, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
$reader = $browser($url);
$response = $signIn($reader, 'ben@example.test');
tCheck('Leser meldet sich an', $response['code'] === 302, $brief($response));

/* 1. Zuletzt bearbeitet */

$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'hidden' WHERE `id` = 2");
tInsert($pdo, 'content_container', ['id' => 4, 'clientId' => $clientId, 'type' => 'media', 'name' => 'Bilder', 'createdBy' => $ugcId]);
$image = tInsert($pdo, 'posts', ['clientId' => $clientId, 'containerId' => 4, 'depth' => 1, 'title' => 'Bild', 'workflow' => 'active', 'online' => '2026-01-01 10:00:00', 'created' => $at('-4 HOUR'), 'createdBy' => $ugcId]);
$put($article, ['title' => 'Artikel <b>fett</b>', 'changed' => $at('-1 HOUR'), 'changedBy' => $readerUgc]);
$put($page, ['created' => $at('-2 HOUR')]);

$recent = $cards($request('dashboard/'))['Zuletzt bearbeitet'] ?? [];
tCheck('Zuletzt bearbeitet: Neuestes zuerst, ohne ausgeblendete Absätze', array_column($recent, 0) === ['Artikel <b>fett</b>', 'Seite', 'Bild'], $recent);
tCheck('Zuletzt bearbeitet: wer geändert oder angelegt hat', array_column($recent, 3) === ['Ben Leser', 'Admin Test', 'Admin Test'], $recent);
tCheck('Zuletzt bearbeitet: Art und Status', array_slice($recent[0] ?? [], 1, 2) === ['Artikel', 'Aktiv'] && ( $recent[2][1] ?? '' ) === 'Bilder', $recent);
$html = $request('dashboard/')['html'];
tCheck('Zuletzt bearbeitet: Links auf Beitrag und Medium', str_contains($html, "admin/content/?id=$article\"") && str_contains($html, "admin/media/?id=$image\""));
tCheck('Leser: nur erlaubte Beitragsarten', $titles($reader, 'Zuletzt bearbeitet') === ['Artikel <b>fett</b>'], $cards($reader('dashboard/')));

$put($article, ['workflow' => 'private']);
tCheck('Privater Beitrag nur für die Person, die ihn angelegt hat', $titles($reader, 'Zuletzt bearbeitet') === [] && in_array('Artikel <b>fett</b>', $titles($request, 'Zuletzt bearbeitet')), $cards($reader('dashboard/')));
tCheck('Nichts anzuzeigen: Hinweis statt Karten', $shows($reader('dashboard/'), 'Hier erscheinen Ihre Freigaben') && !$cards($reader('dashboard/')));
$put($article, ['workflow' => 'active', 'deleted' => 1]);
tCheck('Gelöschter Beitrag fehlt', $titles($request, 'Zuletzt bearbeitet') === ['Seite', 'Bild'], $titles($request, 'Zuletzt bearbeitet'));
$put($article, ['deleted' => null, 'title' => 'Artikel']);

$otherClient = tInsert($pdo, 'client', ['name' => 'Fremd']);
tInsert($pdo, 'content_container', ['id' => 9, 'clientId' => $otherClient, 'type' => 'content', 'name' => 'Fremdes']);
tInsert($pdo, 'posts', ['clientId' => $otherClient, 'containerId' => 9, 'title' => 'Fremder Beitrag', 'workflow' => 'active', 'online' => $at('1 DAY'), 'created' => $at('0 DAY')]);
$pdo->exec("UPDATE `cube_role` SET `contentView` = '[\"1\",\"9\"]' WHERE `id` = $role");
tCheck('Anderer Mandant: nichts zu sehen, auch nicht mit falscher Rolle', !$shows($request('dashboard/'), 'Fremder Beitrag') && !$shows($reader('dashboard/'), 'Fremder Beitrag'));

/* 2. Geplant und bald ablaufend */

tCheck('Keine Termine: keine Karte', !isset($cards($request('dashboard/'))['Geplant und bald ablaufend']));
$past = $at('-9 DAY');
foreach( [
    'Geht online'      => ['active', $at('3 DAY'), null],
    'Geht offline'     => ['active', $past, $at('2 DAY')],
    'Beides'           => ['active', $at('1 DAY'), $at('4 DAY')],
    'Zu weit weg'      => ['active', $at('15 DAY'), $at('30 DAY')],
    'Entwurf'          => ['draft', $at('3 DAY'), null],
    'Ohne Onlinedatum' => ['active', null, $at('3 DAY')],
    'Endet vor Beginn' => ['active', $at('6 DAY'), $at('5 DAY')],
    'Abgelaufen'       => ['active', $past, $at('-1 DAY')],
] as $title => [$status, $online, $offline] ) {
    $put($create(1, $title), ['workflow' => $status, 'online' => $online, 'offline' => $offline]);
}
$put($page, ['offline' => $at('7 DAY')]);

$upcoming = $cards($request('dashboard/'))['Geplant und bald ablaufend'] ?? [];
tCheck('Termine: nur aktive der nächsten 14 Tage, das Nächste zuerst', array_map(fn($row) => $row[0] .': '. $row[3], $upcoming) === ['Beides: Geht online', 'Geht offline: Geht offline', 'Geht online: Geht online', 'Beides: Geht offline', 'Seite: Geht offline'], $upcoming);
tCheck('Termine: Status und Zeitpunkt', ( $upcoming[0][2] ?? '' ) === 'Geplant' && ( $upcoming[1][2] ?? '' ) === 'Aktiv' && str_starts_with($upcoming[0][4] ?? '', date('d.m.Y', strtotime('+1 day'))), $upcoming);
tCheck('Leser: Termine nur aus erlaubten Beitragsarten', $titles($reader, 'Geplant und bald ablaufend') === ['Beides', 'Geht offline', 'Geht online', 'Beides'], $titles($reader, 'Geplant und bald ablaufend'));

foreach( range(1, 22) as $i ) {
    $put($create(1, "Viele $i"), ['online' => $at("$i HOUR")]);
}
tCheck('Höchstens 10 bearbeitete und 20 Termine', count($titles($request, 'Zuletzt bearbeitet')) === 10 && count($titles($request, 'Geplant und bald ablaufend')) === 20);

/* 3. Freigaben und Arbeitskopien */

$action($page, 'checkout');
tCheck('Eigene Arbeitskopie', $titles($request, 'Meine Arbeitskopien') === ['Seite'], $cards($request('dashboard/'))['Meine Arbeitskopien'] ?? 'fehlt');
$pdo->exec("UPDATE `cube_role` SET `contentView` = '[\"1\",\"3\"]' WHERE `id` = $role");
tCheck('Leser: fremde Arbeitskopie nicht', !isset($cards($reader('dashboard/'))['Meine Arbeitskopien']));

$values = $form($request("content/?action=edit&id=$page")['html'], 'submitForm');
$set($values['content'][$page], $field[3]['title'], 'Seite neu');
$request("content/?action=edit&id=$page", $values);
preg_match_all('/name="changeShown\[\]"[^>]*value="(\d+)"/', $request("content/?id=$page")['html'], $m);
$response = $action($page, 'checkin', $m[1] ? ['changeShown' => $m[1], 'changeTake' => $m[1]] : []);
tCheck('Eingereicht: wartet auf Freigabe', $titles($request, 'Zur Freigabe bei mir') === ['Seite'] && $titles($request, 'Meine offenen Anfragen') === ['Seite'], $brief($response));
tCheck('Leser: ist kein Prüfer', !isset($cards($reader('dashboard/'))['Zur Freigabe bei mir']));

/* 4. Superadmin hat keinen Zugriff auf Beiträge */

$super = $browser($url);
$response = $signIn($super, 'super@example.test');
$response = $super('dashboard/');
tCheck('Superadmin: Hinweis statt Karten', $response['code'] === 200 && $shows($response, 'Hier erscheinen Ihre Freigaben') && !$cards($response), $brief($response));

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
