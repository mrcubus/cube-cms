<?php

/* Dashboard: HTML der Seite für verschiedene Personen, Zeichen für Zeichen mit dashboardpages.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\dashboardpages.php neu
// schreibt dashboardpages.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include __DIR__ .'/pages.php';

$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'visible' WHERE `id` IN(1, 3)");
$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'hidden' WHERE `id` = 2");
$pdo->exec("UPDATE `cube_posts` SET `created` = '2020-01-01 10:00:00', `online` = '2020-01-01 10:00:00'");

// Zeitpunkte rund um heute. Auf den Seiten steht dann der Abstand in Tagen, siehe $get
$at = fn(int $days) => date('Y-m-d', strtotime("$days days")) .' 12:34:00';

/* Personen */

$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$person = function(string $name, array $rights) use ( $pdo, $account, $clientId ): array {
    $role = tInsert($pdo, 'role', $rights + ['clientId' => $clientId, 'name' => "Rolle $name"]);
    $group = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => "Gruppe $name", 'roleId' => $role]);
    $user = tInsert($pdo, 'user', $account + ['email' => strtolower($name) .'@example.test', 'firstname' => $name, 'lastname' => '<i>Test</i>']);
    return [$user, tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent'])];
};
$media = tInsert($pdo, 'content_container', ['clientId' => $clientId, 'type' => 'media', 'name' => 'Bilder & Co', 'visibility' => 'visible']);
[$ben, $benUgc] = $person('Ben', ['contentView' => '["1"]', 'mediaView' => json_encode([(string)$media])]);
$person('Cora', []);
$person('Dora', ['contentView' => '["1"]']);

$login = function(string $email) use ( $browser, $url, $signIn ): callable {
    $browse = $browser($url);
    tCheck("Anmeldung $email", $signIn($browse, $email)['code'] === 302);
    return $browse;
};
$people = ['Admin' => $request, 'Ben' => $login('ben@example.test'), 'Cora' => $login('cora@example.test'), 'Dora' => $login('dora@example.test'), 'Superadmin' => $login('super@example.test')];

$get = function(string $name, callable $browse, string $path = 'dashboard/') use ( $case ): array {
    $response = $browse($path);
    $page = $response;
    $page['html'] = preg_replace('~^\s*<path [^>]*>(</path>)?\R~m', '', $page['html']);
    $page['html'] = preg_replace_callback('~(\d\d\.\d\d\.\d{4}) 12:34~', fn(array $m) => '['. round(( strtotime($m[1]) - strtotime('today') ) / 86400) .' Tage]', $page['html']);
    $case($name, $page);
    return $response;
};

/* 1. Beiträge ohne Freigaben */

$get('Nur alte Beiträge', $request);
$get('Ohne Rechte', $people['Cora']);
$get('Unbekannte Aktion', $request, 'dashboard/?action=edit&id=1');
$get('Nicht angemeldet', $browser($url));

$post = fn(?string $title, int $container = 1, array $data = []) => tInsert($pdo, 'posts', $data + ['clientId' => $clientId, 'containerId' => $container, 'depth' => 1, 'title' => $title, 'workflow' => 'active', 'online' => '2020-01-01 10:00:00', 'created' => '2020-01-02 10:00:00', 'createdBy' => $ugcId]);
$post('Titel <b>fett</b> & mehr', 1, ['changed' => '2020-02-01 10:00:00', 'changedBy' => $benUgc]);
$post(null, 1, ['changed' => '2020-02-02 10:00:00', 'changedBy' => null]);
$post('Bild', $media, ['workflow' => 'draft', 'online' => null, 'created' => '2020-02-03 10:00:00', 'createdBy' => $benUgc]);
$post('Bild & Termin', $media, ['online' => $at(2), 'offline' => $at(5)]);
$post('Geht <b>offline</b>', 1, ['offline' => $at(3)]);
$post('Zu spät', 1, ['online' => $at(16)]);

/* 2. Freigaben: zwei Stufen, zuerst Admin, dann Ben (dürfen die eigene Anfrage nicht freigeben) */

$process = tInsert($pdo, 'approval_process', ['clientId' => $clientId, 'name' => 'Zwei Stufen']);
foreach( [[1, 'Fach & Prüfung', $userId], [2, null, $ben]] as [$sort, $name, $approver] ) {
    $step = tInsert($pdo, 'approval_step', ['processId' => $process, 'sort' => $sort, 'name' => $name, 'mode' => 'any', 'onReject' => 'author']);
    tInsert($pdo, 'approval_step_approver', ['stepId' => $step, 'type' => 'user', 'userId' => $approver]);
}
$ask = fn(int $post, array $data = []) => tInsert($pdo, 'approval_request', $data + ['clientId' => $clientId, 'postId' => $post, 'processId' => $process, 'transition' => 'draftActive', 'fromStatus' => 'draft', 'toStatus' => 'active', 'stepNumber' => 1, 'status' => 'open', 'requested' => '2020-03-01 10:00:00', 'requestedBy' => $ugcId, 'requestedByUserId' => $userId]);
$fromBen = ['requestedBy' => $benUgc, 'requestedByUserId' => $ben];
$copy = fn(int $post, array $data = []) => tInsert($pdo, 'post_checkout', $data + ['clientId' => $clientId, 'postId' => $post, 'containerId' => 1, 'status' => 'open', 'checkedOut' => '2020-04-01 10:00:00', 'checkedOutBy' => $ugcId, 'userId' => $userId]);
$decide = fn(int $request, string $decision, array $data = []) => tInsert($pdo, 'approval_decision', $data + ['requestId' => $request, 'stepNumber' => 1, 'decision' => $decision, 'ugcId' => $benUgc, 'userId' => $ben, 'created' => '2020-03-02 10:00:00']);

$post1 = $post('Inhalt und Status');
$ask($post1, $fromBen + ['checkoutId' => $copy($post1, ['status' => 'submitted', 'checkedOutBy' => $benUgc])]);
$post2 = $post('Nur Inhalt');
$ask($post2, ['requested' => '2020-03-02 10:00:00', 'fromStatus' => 'active', 'stepNumber' => 2, 'checkoutId' => $copy($post2, ['status' => 'submitted'])]);
$ask($post(null, $media), $fromBen + ['requested' => '2020-03-03 10:00:00', 'fromStatus' => null]);
$ask($post('Prozess gelöscht'), ['requested' => '2020-03-04 10:00:00', 'processId' => null, 'fromStatus' => 'active']);
$ask($post('Person gelöscht'), ['requested' => '2020-03-05 10:00:00', 'requestedBy' => null, 'requestedByUserId' => null]);
$ask($post('Stufe entschieden'), ['requested' => '2020-03-06 10:00:00', 'stepNumber' => 2]);
$decide((int)$one('SELECT MAX(`id`) FROM `cube_approval_request`'), 'approve', ['stepNumber' => 2]);
$ask($post('Ohne Recht für Ben', 3), ['requested' => '2020-03-07 10:00:00', 'stepNumber' => 2]);
$ask($post('GEHEIM', 1, ['deleted' => 1]));

$decided = function(string $title, string $status, int $days, array $data = []) use ( $ask, $post, $at ): int {
    return $ask($post($title), $data + ['status' => $status, 'finished' => $at($days)]);
};
$request1 = $decided('Freigegeben', 'approved', -1, ['checkoutId' => $copy($post1, ['status' => 'applied'])]);
$decide($request1, 'approve', ['excluded' => json_encode(['1' => 'Titel <b>', '2' => 'Text'])]);
$decide($request1, 'approve', ['comment' => 'Sieht <b>gut</b> aus', 'ugcId' => $ugcId, 'userId' => $userId]);
$decide($decided('Abgelehnt', 'rejected', -2), 'reject', ['userId' => null, 'ugcId' => null]);
$decide($decided('Zurückgegeben', 'returned', -3), 'return', ['comment' => 'Bitte kürzen']);
$decided('Ohne Entscheidung', 'approved', -4);
$decided('Zurückgezogen', 'withdrawn', -1);
$decided('Zu lange her', 'approved', -16);

$copy($post('Unverändert'));
$copy($post('Geändert'), ['data' => '{}', 'changed' => '2020-04-03 11:12:00', 'checkedOut' => '2020-04-02 10:00:00']);
$copy($post('Geändert ohne Datum'), ['data' => '{}', 'checkedOut' => '2020-04-03 10:00:00']);
$returned = $post('Überarbeiten');
$ask($returned, ['status' => 'returned', 'finished' => '2020-04-04 10:00:00', 'checkoutId' => $copy($returned, ['data' => '{}', 'checkedOut' => '2020-04-04 10:00:00'])]);
$copy($post('GEHEIM', 1, ['deleted' => 1]));

// Anderer Mandant
$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);
$foreign = tInsert($pdo, 'content_container', ['clientId' => $second, 'type' => 'content', 'name' => 'GEHEIM', 'visibility' => 'visible']);
$secret = $post('GEHEIM', $foreign, ['clientId' => $second, 'online' => $at(1)]);
$ask($secret, ['clientId' => $second]);
$copy($secret, ['clientId' => $second]);

$pages = '';
foreach( $people as $name => $browse ) {
    $pages .= $get("Alles: $name", $browse)['html'];
}
tCheck('Nichts aus Papierkorb und anderen Mandanten', !str_contains($pages, 'GEHEIM'));

/* 3. Nur Beiträge, deren Seite sich auch öffnen lässt */

$hidden = $post('Verborgen', 2);
$private = $post('Privat', 1, ['workflow' => 'private']);
foreach( [$hidden, $private] as $id ) {
    $ask($id, ['stepNumber' => 2, 'requested' => '2020-01-01 10:00:00']);
    $ask($id, ['status' => 'approved', 'finished' => $at(0)]);
    $copy($id);
}
$html = ['Admin' => $request('dashboard/')['html'], 'Ben' => $people['Ben']('dashboard/')['html']];
tCheck('Ausgeblendeter Container: Beitrag nirgends', !str_contains($html['Admin'] . $html['Ben'], '>Verborgen<') && $request("content/?id=$hidden")['code'] === 302);
tCheck('Privater Beitrag: beim Ersteller in jeder Karte', substr_count($html['Admin'], '>Privat</a>') === 4, substr_count($html['Admin'], '>Privat</a>'));
tCheck('Privater Beitrag: andere sehen ihn auch nicht als Prüfer', !str_contains($html['Ben'], '>Privat<') && $people['Ben']("content/?id=$private")['code'] === 302);

// Viele ältere Anfragen verdrängen die eigenen nicht
$pdo->exec('DELETE FROM `cube_approval_request`');
$many = $post('Viele');
foreach( range(1, 105) as $i ) {
    $ask($many, $fromBen + ['requested' => '2020-01-01 10:00:00']);
}
$ask($post('Neueste eigene'), ['stepNumber' => 2]);
$html = ['Admin' => $request('dashboard/')['html'], 'Ben' => $people['Ben']('dashboard/')['html']];
tCheck('Über 100 Anfragen: 100 zu entscheiden, die eigene steht trotzdem da', substr_count($html['Admin'], '>Viele</a>') >= 100 && str_contains($html['Admin'], '<span class="badge badge-grey">100</span>') && substr_count($html['Admin'], '>Neueste eigene</a>') === 2, substr_count($html['Admin'], '>Neueste eigene</a>'));
tCheck('Über 100 Anfragen: Prüfer der neuesten findet sie', substr_count($html['Ben'], '>Neueste eigene</a>') === 2, substr_count($html['Ben'], '>Neueste eigene</a>'));

$compare('dashboardpages');
