<?php

/* Ganzer Ablauf in einer Kopie des CMS: Installation, Anmeldung, Formulare, Freigaben, Einchecken, API */

// Fehler werden mit Datenbank-Triggern ausgelöst, das CMS selbst läuft unverändert. Einzige Ausnahme: Die Anmeldung
// der API wird ersetzt, weil sie Schlüsseldateien braucht.

include __DIR__ .'/lib.php';

include __DIR__ .'/site_setup.php';

/* 2. Bearbeiten */

$response = $request("content/?action=edit&id=$article");
$values = $form($response['html'], 'submitForm');
tCheck('Backend: nicht in fremden Frames, eigene Lightbox erlaubt', preg_match('/^X-Frame-Options: SAMEORIGIN\r?$/mi', $response['headers']) && str_contains($response['headers'], "frame-ancestors 'self'"), $response['headers']);
tCheck('Bearbeiten: Formular', isset($values['content'][$article][$title]), $brief($response));
$set($values['content'][$article], $title, 'Neuer Titel <Test>');
$response = $failing('Bearbeiten', 'content', 'UPDATE', fn() => $request("content/?action=edit&id=$article", $values), 200, 'Es wurde nichts geändert');
$values = $form($response['html'], 'submitForm');
tCheck('Bearbeiten: Eingabe steht noch im Formular', $contains($values, $article, $title, 'Neuer Titel <Test>'), $values['content'][$article][$title] ?? 'fehlt');
$response = $request("content/?action=edit&id=$article", $values ?? []);
tCheck('Bearbeiten: erneut absenden speichert', $response['code'] === 302 && $one("SELECT `title` FROM `cube_posts` WHERE `id` = $article") === 'Neuer Titel <Test>', $brief($response));
tCheck('Bearbeiten: Absätze bleiben erhalten', $pdo->query("SELECT p.`title` FROM `cube_relation` r JOIN `cube_posts` p ON p.`id` = r.`targetId` WHERE r.`postId` = $article AND r.`fieldname` = 'absatz' ORDER BY r.`order`")->fetchAll(PDO::FETCH_COLUMN) === ['Absatz eins', 'Absatz zwei']);

/* 3. Neuer Beitrag mit Freigabe */

$response = $request('content/?action=new&container=1');
$values = $form($response['html'], 'submitForm');
$key = array_key_first($values['content'] ?? []) ?? 0;
$set($values['content'][$key], $title, 'Ganz neu');
$set($values['content'][$key], $field[1]['url'], 'ganz-neu');
$set($values['content'][$key], $field[1]['workflow'], 'active');
$response = $failing('Neu mit Freigabe', 'approval_request', 'INSERT', fn() => $request('content/?action=new&container=1', $values), 200, 'Es wurde nichts geändert');
$values = $form($response['html'], 'submitForm');
$key = array_key_first($values['content'] ?? []) ?? 0;
tCheck('Neu mit Freigabe: Eingaben und Status stehen noch im Formular', $contains($values, $key, $title, 'Ganz neu') && $contains($values, $key, $field[1]['workflow'], 'active'), $values['content'][$key] ?? 'fehlt');
$response = $request('content/?action=new&container=1', $values ?? []);
parse_str((string)parse_url($response['location'], PHP_URL_QUERY), $query);
$new = (int)( $query['id'] ?? 0 );
$status = fn() => [$one("SELECT `workflow` FROM `cube_posts` WHERE `id` = $new"), $one("SELECT `status` FROM `cube_approval_request` WHERE `postId` = $new")];
tCheck('Neu mit Freigabe: Entwurf mit offener Anfrage', $status() === ['draft', 'open'], $brief($response) . json_encode($status()));

/* 4. Freigabe des Status */

$notApplied = 'deshalb wurde auch die Freigabe nicht gespeichert';

$failing('Status freigeben', 'posts', 'UPDATE', fn() => $action($new, 'approve'), 200, $notApplied, 'NOT ( NEW.`workflow` <=> OLD.`workflow` )');
$response = $action($new, 'approve');
tCheck('Status freigeben: Beitrag ist aktiv', $response['code'] === 302 && $status() === ['active', 'approved'], $brief($response) . json_encode($status()));

/* 5. Arbeitskopie mit Freigabe */

$pageTitle = fn() => $one("SELECT `title` FROM `cube_posts` WHERE `id` = $page");
$copyStatus = fn() => $one("SELECT `status` FROM `cube_post_checkout` WHERE `postId` = $page ORDER BY `id` DESC LIMIT 1");
$copy = function(string $newTitle) use ( $action, $request, $form, $set, $field, $page, $brief, $copyStatus ): void {
    $action($page, 'checkout');
    $values = $form($request("content/?action=edit&id=$page")['html'], 'submitForm');
    if( isset($values['content'][$page]) ) {
        $set($values['content'][$page], $field[3]['title'], $newTitle);
    }
    $response = $request("content/?action=edit&id=$page", $values ?? []);
    tCheck("Arbeitskopie „{$newTitle}“ gespeichert", $response['code'] === 302 && $copyStatus() === 'open', $brief($response));
};
// Die Seite schickt beim Einchecken mit, welche Änderungen angezeigt und übernommen werden
$checkin = function() use ( $action, $request, $page ): array {
    preg_match_all('/name="changeShown\[\]"[^>]*value="(\d+)"/', $request("content/?id=$page")['html'], $m);
    return $action($page, 'checkin', $m[1] ? ['changeShown' => $m[1], 'changeTake' => $m[1]] : []);
};

$copy('Seite neu');
$response = $checkin();
tCheck('Einreichen', $response['code'] === 302 && $copyStatus() === 'submitted' && $pageTitle() === 'Seite', $brief($response));
foreach( ['content' => 'Inhalt', 'post_checkout' => 'Arbeitskopie', 'approval_request' => 'Anfrage'] as $table => $name ) {
    $failing("Änderung freigeben, Fehler bei $name", $table, 'UPDATE', fn() => $action($page, 'approve'), 200, $notApplied);
}
$failing('Ablehnen', 'post_checkout', 'UPDATE', fn() => $action($page, 'reject', ['approvalComment' => 'nein']), 200, '');
$response = $action($page, 'approve');
tCheck('Änderung freigeben: übernommen', $response['code'] === 302 && $pageTitle() === 'Seite neu' && $copyStatus() === 'applied', $brief($response));

$copy('Wird abgelehnt');
$checkin();
$response = $action($page, 'reject', ['approvalComment' => 'nein']);
tCheck('Ablehnen: Beitrag bleibt unverändert', $response['code'] === 302 && $copyStatus() === 'rejected' && $pageTitle() === 'Seite neu', $brief($response));

$copy('Wird zurückgegeben');
$checkin();
$response = $action($page, 'return', ['approvalComment' => 'bitte ändern']);
tCheck('Zur Überarbeitung: Arbeitskopie wieder offen', $response['code'] === 302 && $copyStatus() === 'open' && $pageTitle() === 'Seite neu', $brief($response));
$response = $action($page, 'discard');
tCheck('Arbeitskopie verwerfen', $response['code'] === 302 && $copyStatus() === 'discarded', $brief($response));

/* 6. Einchecken ohne Freigabe */

$pdo->exec("UPDATE `cube_workflow` SET `checkin` = 1 WHERE `id` = $workflow");
$copy('Seite direkt');
foreach( ['content' => 'Inhalt', 'post_checkout' => 'Arbeitskopie'] as $table => $name ) {
    $failing("Einchecken, Fehler bei $name", $table, 'UPDATE', $checkin, 200, 'die Arbeitskopie bleibt erhalten');
}
$response = $checkin();
tCheck('Einchecken: übernommen', $response['code'] === 302 && $pageTitle() === 'Seite direkt' && $copyStatus() === 'applied', $brief($response));

/* 7. Zwei Personen bearbeiten denselben Beitrag */

$otherUser = tInsert($pdo, 'user', ['email' => 'anna@example.test', 'verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'firstname' => 'Anna', 'lastname' => 'Muster',
    'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1]);
tInsert($pdo, 'user_group_client', ['userId' => $otherUser, 'groupId' => $admin['groupId'], 'clientId' => $clientId, 'type' => 'admin', 'status' => 'active', 'valid' => 'permanent']);

// Eigener Webserver, damit beide wirklich gleichzeitig speichern können (php -S bearbeitet eine Anfrage nach der anderen)
$anna = $browser(tServer($site, [], __DIR__ .'/site_router.php'));
$response = $signIn($anna, 'anna@example.test');
tCheck('Zweite Anmeldung', $response['code'] === 302, $brief($response));

$editPath = "content/?action=edit&id=$article";
$open = fn(callable $person, int $id = 0) => $form($person('content/?action=edit&id='. ( $id ?: $article ))['html'], 'submitForm') ?? [];
$articleTitle = fn() => $one("SELECT `title` FROM `cube_posts` WHERE `id` = $article");
$with = function(array $values, int $fieldId, string $value) use ( $set, $article ): array {
    $set($values['content'][$article], $fieldId, $value);
    return $values;
};
$text = $field[1]['text'];

// Damit "geändert von" zur Änderung passt, muss sich die Uhrzeit (Sekunden) unterscheiden
$pdo->exec("UPDATE `cube_posts` SET `changed` = '2026-01-01 10:00:00'");

$mine = $open($request);
$annas = $open($anna);
$response = $anna($editPath, $with($annas, $text, 'Text von Anna'));
tCheck('Konflikt: erste Person speichert ohne Meldung', $response['code'] === 302, $brief($response));

$before = $snapshot();
$response = $request($editPath, $with($mine, $title, 'Mein Titel'));
tCheck('Konflikt: zweite Person wird gewarnt', $response['code'] === 200 && $shows($response, 'inzwischen von Anna Muster geändert'), $brief($response));
tCheck('Konflikt: nichts gespeichert', $snapshot() === $before);
$box = html_entity_decode(strip_tags(stristr($response['html'], 'id="conflict"') ?: ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
tCheck('Konflikt: Unterschiede mit gespeichertem Wert', str_contains($box, 'Text: Text von Anna') && str_contains($box, 'Titel: Neuer Titel <Test>') && !str_contains($box, 'Absatz:'), mb_substr($box, 0, 400));
$again = $form($response['html'], 'submitForm') ?? [];
tCheck('Konflikt: Eingaben stehen noch im Formular', $contains($again, $article, $title, 'Mein Titel'));
$response = $request($editPath, $again);
tCheck('Konflikt: erneut normal speichern warnt weiter', $response['code'] === 200 && $snapshot() === $before, $brief($response));

// „Trotzdem speichern“ gilt nur für den Stand, der angezeigt wurde
$accept = preg_match('/name="stateAccept" value="([^"]+)"/', $response['html'], $m) ? ['stateAccept' => $m[1]] : [];
$anna($editPath, $with($open($anna), $text, 'Noch ein Text von Anna'));
$response = $request($editPath, $accept + $again);
tCheck('Trotzdem speichern: dritte Änderung wird wieder gemeldet', $accept && $response['code'] === 200 && $shows($response, 'Noch ein Text von Anna'), $brief($response));

$accept = preg_match('/name="stateAccept" value="([^"]+)"/', $response['html'], $m) ? ['stateAccept' => $m[1]] : [];
$response = $request($editPath, $with($accept + $again, $field[1]['url'], ''));
tCheck('Trotzdem speichern mit Eingabefehler: Formular bleibt', $response['code'] === 200 && !$shows($response, 'id="conflict"'), $brief($response));
$response = $request($editPath, $with($form($response['html'], 'submitForm') ?? [], $field[1]['url'], 'artikel'));
tCheck('Trotzdem speichern: danach gespeichert', $response['code'] === 302 && $articleTitle() === 'Mein Titel', $brief($response));

// Ein Eingabefehler darf den Schutz nicht aufheben
$mine = $open($request);
$anna($editPath, $with($open($anna), $title, 'Titel von Anna'));
$response = $request($editPath, $with($mine, $field[1]['url'], ''));
$response = $request($editPath, $with($form($response['html'], 'submitForm') ?? [], $field[1]['url'], 'artikel'));
tCheck('Konflikt nach Eingabefehler wird erkannt', $response['code'] === 200 && $shows($response, 'id="conflict"') && $articleTitle() === 'Titel von Anna', $brief($response));

// Ohne Stand (z. B. Formular aus einer älteren Version) nie stillschweigend überschreiben
$mine = $open($request);
unset($mine['state']);
$response = $request($editPath, $mine);
tCheck('Formular ohne Stand wird nicht gespeichert', $response['code'] === 200 && $shows($response, 'id="conflict"'), $brief($response));

// Änderungen, die am Beitrag selbst keine Uhrzeit hinterlassen
$paragraphId = (int)$one("SELECT `targetId` FROM `cube_relation` WHERE `postId` = $article AND `fieldname` = 'absatz' ORDER BY `order` LIMIT 1");
$mine = $open($request);
$annas = $open($anna, $paragraphId);
$set($annas['content'][$paragraphId], $field[2]['text'], 'Absatz einzeln geändert');
$saved = $anna("content/?action=edit&id=$paragraphId", $annas);
$response = $request($editPath, $mine);
tCheck('Konflikt: Absatz einzeln geändert', $saved['code'] === 302 && $response['code'] === 200 && $shows($response, 'geändert, seit Sie ihn geöffnet haben') && $shows($response, 'Absatz'), $brief($saved) .' / '. $brief($response));

$mine = $open($request);
$pdo->exec("INSERT INTO `cube_relation` (`fieldId`, `fieldname`, `postId`, `targetId`, `order`) VALUES ({$field[1]['verweis']}, 'verweis', $article, $new, 2)");
$response = $request($editPath, $mine);
tCheck('Konflikt: Verknüpfung geändert', $response['code'] === 200 && $shows($response, 'id="conflict"'), $brief($response));
$pdo->exec("DELETE FROM `cube_relation` WHERE `postId` = $article AND `targetId` = $new");

// Eigene Änderung in einem zweiten Fenster
$pdo->exec("UPDATE `cube_posts` SET `changed` = '2026-01-01 10:00:00'");
$mine = $open($request);
$request($editPath, $with($mine, $title, 'Fenster eins'));
$response = $request($editPath, $with($mine, $title, 'Fenster zwei'));
tCheck('Konflikt: eigene Änderung im zweiten Fenster', $response['code'] === 200 && $shows($response, 'Sie haben den Beitrag inzwischen an anderer Stelle geändert') && $articleTitle() === 'Fenster eins', $brief($response));

// Kein falscher Alarm
$mine = $open($request);
$anna($editPath, $open($anna));
$response = $request($editPath, $with($mine, $title, 'Ohne Konflikt'));
tCheck('Kein Konflikt, wenn jemand ohne Änderung speichert', $response['code'] === 302 && $articleTitle() === 'Ohne Konflikt', $brief($response));

// Gleichzeitig speichern: genau eine Person kommt durch
$results = [];
for( $round = 1; $round <= 5; $round++ )
{
    $handles = [
        $request($editPath, $with($open($request), $title, "Admin $round"), null, 'GET', true),
        $anna($editPath, $with($open($anna), $title, "Anna $round"), null, 'GET', true),
    ];
    $multi = curl_multi_init();
    foreach( $handles as $handle ) {
        curl_multi_add_handle($multi, $handle);
    }
    do {
        curl_multi_exec($multi, $active);
        curl_multi_select($multi, 0.1);
    } while( $active );

    $codes = array_map(fn($handle) => curl_getinfo($handle, CURLINFO_RESPONSE_CODE), $handles);
    $winner = $codes[0] === 302 ? "Admin $round" : "Anna $round";
    foreach( $handles as $handle ) {
        curl_multi_remove_handle($multi, $handle);
    }
    sort($codes);
    $results[] = $codes === [200, 302] && $articleTitle() === $winner ? 'ok' : json_encode($codes) . $articleTitle();
}
tCheck('Gleichzeitig speichern: immer nur eine Person kommt durch', array_unique($results) === ['ok'], $results);

/* 8. API */

$put = fn(string $newTitle) => $api('PUT', "?id=$article", ['data' => [$title => $newTitle]]);
$post = fn() => $api('POST', '', ['cid' => 1, 'data' => ['new-1' => [$title => 'API neu', $field[1]['url'] => 'api-neu', $field[1]['workflow'] => 'draft']]]);

$failing('API ändern', 'content', 'UPDATE', fn() => $put('API-Titel'), 500, '');
$before = $snapshot();
$response = $put('API-Titel');
$after = $snapshot();
tCheck('API ändern: gespeichert', $response['code'] === 200 && $one("SELECT `title` FROM `cube_posts` WHERE `id` = $article") === 'API-Titel', $brief($response));
$others = fn(array $tables) => [array_values(array_filter($tables['content'], fn($row) => $row['postId'] != $article || $row['fieldId'] != $title)), $tables['relation'], array_values(array_filter($tables['posts'], fn($row) => $row['id'] != $article))];
tCheck('API ändern: Absätze, Verknüpfungen und andere Felder unverändert', $others($after) === $others($before), array_map(fn($a, $b) => array_slice(array_udiff($a, $b, fn($x, $y) => $x <=> $y), 0, 2), $others($after), $others($before)));

// Freiwilliger Schutz: "state" aus GET beim PUT mitschicken
$read = fn() => json_decode($request("api/v2/post.php?id=$article")['html'], true)['state'] ?? null;
$state = $read();
$guarded = fn(string $newTitle, mixed $state) => $api('PUT', "?id=$article", ['data' => [$title => $newTitle], 'state' => $state]);
$response = $guarded('API mit Stand', $state);
tCheck('API ändern mit aktuellem Stand: gespeichert', is_string($state) && $response['code'] === 200 && $articleTitle() === 'API mit Stand', $brief($response));
$before = $snapshot();
$response = $guarded('API veraltet', $state);
tCheck('API ändern mit veraltetem Stand: 409, nichts gespeichert', $response['code'] === 409 && $snapshot() === $before, $brief($response));
$response = $guarded('API ungültig', 5);
tCheck('API ändern mit ungültigem Stand: 400', $response['code'] === 400 && $snapshot() === $before, $brief($response));
$mine = $open($request);
$put('API dazwischen');
$response = $request($editPath, $mine);
tCheck('Konflikt: Änderung über die API wird im Formular erkannt', $response['code'] === 200 && $shows($response, 'id="conflict"') && $articleTitle() === 'API dazwischen', $brief($response));

$failing('API anlegen', 'content', 'INSERT', $post, 500, '');
$response = $post();
tCheck('API anlegen: gespeichert', $response['code'] >= 200 && $response['code'] < 300 && $one("SELECT `workflow` FROM `cube_posts` WHERE `title` = 'API neu'") === 'draft', $brief($response));

// Container im Papierkorb: Antwort wie bei etwas, das es nicht gibt, sonst verriete sie ihn
$calls = fn(int $id, int $containerId) => [
    'Beitrag lesen' => $api('GET', "?id=$id", []),
    'Liste lesen' => $api('GET', "?cid=$containerId", []),
    'Beitrag anlegen' => $api('POST', '', ['cid' => $containerId, 'data' => ['new-1' => [$title => 'API Papierkorb', $field[1]['url'] => 'api-papierkorb', $field[1]['workflow'] => 'draft']]]),
    'Beitrag ändern' => $api('PUT', "?id=$id", ['data' => [$title => 'Aus dem Papierkorb']]),
    'Beitrag löschen' => $api('DELETE', "?id=$id", []),
    'Beitrag endgültig löschen' => $api('DELETE', "?id=$id&final=1", [])
];
$missing = $calls(999999, 999999);
$before = $snapshot();
$pdo->exec('UPDATE `cube_content_container` SET `deleted` = 1 WHERE `id` = 1');
foreach( $calls($article, 1) as $name => $response ) {
    tCheck("API, Container im Papierkorb: $name", $response['code'] === 404 && $response['html'] === $missing[$name]['html'], $brief($response));
}
tCheck('API, Container im Papierkorb: nichts geändert', $snapshot() === $before);
$pdo->exec('UPDATE `cube_content_container` SET `deleted` = NULL WHERE `id` = 1');
tCheck('API, Container wiederhergestellt: Beitrag wieder lesbar', $request("api/v2/post.php?id=$article")['code'] === 200);
$pdo->exec('UPDATE `cube_content_container` SET `deleted` = 1 WHERE `id` = 2');
$response = $put('Absätze im Papierkorb');
tCheck('API, Container der Absätze im Papierkorb: Beitrag lässt sich weiter speichern', $response['code'] === 200 && $articleTitle() === 'Absätze im Papierkorb', $brief($response));
$pdo->exec('UPDATE `cube_content_container` SET `deleted` = NULL WHERE `id` = 2');

// Lässt sich der gespeicherte Beitrag nicht vollständig lesen, darf es keine Maske mit leeren Feldern geben und die API
// die nicht mitgeschickten Felder nicht leeren
$stored = fn() => $pdo->query("SELECT `fieldId`, `content` FROM `cube_content` WHERE `postId` = $article ORDER BY `id`")->fetchAll(PDO::FETCH_NUM);
$before = $stored();
$pdo->exec('RENAME TABLE `cube_relation` TO `cube_relation_weg`');
$codes = [
    'Lesen-Ansicht' => $request("content/?id=$article")['code'],
    'Maske' => $request("content/?action=edit&id=$article")['code'],
    'API lesen' => $request("api/v2/post.php?id=$article")['code'],
    'API ändern' => $put('Nicht lesbar')['code']
];
$pdo->exec('RENAME TABLE `cube_relation_weg` TO `cube_relation`');
foreach( $codes as $name => $code ) {
    tCheck("Beitrag nicht lesbar: $name", $code === 500, $code);
}
tCheck('Beitrag nicht lesbar: nichts geändert', $before && $stored() === $before);

/* 9. Fremde Änderungen, während ein Beitrag ausgecheckt ist */

// Der Artikel braucht jetzt eine Arbeitskopie, seine Absätze lassen sich weiter einzeln ändern
$checkoutMode = fn(int $containerId, ?int $mode) => $pdo->exec("UPDATE `cube_content_container` SET `checkout` = ". ( $mode ?? 'NULL' ) ." WHERE `id` = $containerId");
$checkinMode = fn(int $mode) => $pdo->exec("UPDATE `cube_workflow` SET `checkin` = $mode WHERE `id` = $workflow");
$copyRow = fn(int $id) => $pdo->query("SELECT * FROM `cube_post_checkout` WHERE `postId` = $id ORDER BY `id` DESC LIMIT 1")->fetch();
$value = fn(int $id, string $fieldname) => $one("SELECT `content` FROM `cube_content` WHERE `postId` = $id AND `fieldname` = '$fieldname'");
$paragraphText = fn() => $value($paragraphId, 'text');
$putParagraph = fn(string $newText) => $api('PUT', "?id=$paragraphId", ['data' => [$field[2]['text'] => $newText]]);
$start = function(int $id, int $fieldId, string $newValue) use ( $action, $open, $set, $request, $copyRow, $brief ): void {
    $action($id, 'checkout');
    $values = $open($request, $id);
    if( isset($values['content'][$id]) ) {
        $set($values['content'][$id], $fieldId, $newValue);
    }
    $response = $request("content/?action=edit&id=$id", $values);
    tCheck("Arbeitskopie „{$newValue}“ mit Stand gespeichert", $response['code'] === 302 && !empty($copyRow($id)['state']), $brief($response));
};
// $without: Felder, die abgewählt werden
$take = function(int $id, array $without = []) use ( $request ): array {
    preg_match_all('/name="changeShown\[\]"[^>]*value="(\d+)"/', $request("content/?id=$id")['html'], $m);
    return ['changeShown' => $m[1], 'changeTake' => array_values(array_diff($m[1], $without))];
};
$accepted = fn(array $response) => preg_match('/name="stateAccept" value="([^"]+)"/', $response['html'], $m) ? ['stateAccept' => $m[1]] : [];
$checkoutMode(1, 1);
$checkinMode(1);

// Der Beitrag selbst ist für die API gesperrt
$start($article, $title, 'Kopie API');
$before = $snapshot();
$response = $put('Von außen');
tCheck('Ausgecheckt: API lehnt Änderungen am Beitrag ab', $response['code'] === 403 && $snapshot() === $before, $brief($response));
tCheck('Ausgecheckt: kein Hinweis ohne fremde Änderung', !$shows($request("content/?id=$article"), 'Der Beitrag wurde inzwischen geändert'));

// Direkt einchecken
$putParagraph('Absatz von außen');
$before = $snapshot();
$response = $action($article, 'checkin', $take($article));
tCheck('Einchecken nach fremder Änderung: nichts übernommen', $response['code'] === 200 && $shows($response, 'Es wurde nichts eingecheckt') && $snapshot() === $before, $brief($response));
$accept = $accepted($response);
tCheck('Einchecken nach fremder Änderung: Hinweis und Auswahl', $accept && $shows($response, 'Der Beitrag wurde inzwischen geändert') && $shows($response, 'Trotzdem einchecken'));
$putParagraph('Noch einmal von außen');
$response = $action($article, 'checkin', $accept + $take($article));
tCheck('Trotzdem einchecken gilt nur für den angezeigten Stand', $response['code'] === 200 && $paragraphText() === 'Noch einmal von außen' && $copyRow($article)['status'] === 'open', $brief($response));
$response = $action($article, 'checkin', $accepted($response) + $take($article, [$field[1]['absatz']]));
tCheck('Trotzdem einchecken: abgewähltes Feld behält die fremde Änderung', $response['code'] === 302 && $articleTitle() === 'Kopie API' && $paragraphText() === 'Noch einmal von außen', $brief($response));

$start($article, $title, 'Kopie überschreibt');
$putParagraph('Wird überschrieben');
$response = $action($article, 'checkin', $accepted($request("content/?id=$article")) + $take($article));
tCheck('Trotzdem einchecken: Arbeitskopie vollständig übernommen', $response['code'] === 302 && $articleTitle() === 'Kopie überschreibt' && $paragraphText() === 'Noch einmal von außen', $brief($response));

// Es zählt der Stand beim Öffnen des Formulars, und er bleibt beim erneuten Speichern erhalten
$action($article, 'checkout');
$mine = $open($request);
$putParagraph('Zwischen Öffnen und Speichern');
$request($editPath, $with($mine, $title, 'Kopie spät'));
$request($editPath, $with($open($request), $title, 'Kopie später'));
$response = $action($article, 'checkin', $take($article));
tCheck('Änderung zwischen Öffnen und erstem Speichern wird erkannt', $response['code'] === 200 && $paragraphText() === 'Zwischen Öffnen und Speichern', $brief($response));
$action($article, 'discard');

// Auschecken im Container vorübergehend abgeschaltet
$start($article, $title, 'Kopie Schalter');
$checkoutMode(1, null);
$saved = $put('Ohne Auschecken');
$checkoutMode(1, 1);
$response = $action($article, 'checkin', $take($article));
tCheck('Änderung bei abgeschaltetem Auschecken wird erkannt', $saved['code'] === 200 && $response['code'] === 200 && $articleTitle() === 'Ohne Auschecken', $brief($response));
$action($article, 'discard');

// Ausgecheckter Absatz, geändert über den Elternbeitrag
$checkoutMode(1, null);
$checkoutMode(2, 1);
$old = $paragraphText();
$start($paragraphId, $field[2]['title'], 'Absatz-Kopie');
$values = $open($request);
array_walk_recursive($values, function(&$item) use ( $old ) { $item = $item === $old ? 'Über den Elternbeitrag' : $item; });
$saved = $request($editPath, $values);
$response = $action($paragraphId, 'checkin', $take($paragraphId));
tCheck('Änderung über den Elternbeitrag wird erkannt', $saved['code'] === 302 && $response['code'] === 200 && $paragraphText() === 'Über den Elternbeitrag', $brief($saved) .' / '. $brief($response));
$action($paragraphId, 'discard');
$checkoutMode(2, null);
$checkoutMode(1, 1);

// Arbeitskopie von vor Migration 012: einmal bestätigen, auch nach erneutem Speichern
$start($article, $title, 'Kopie alt');
$pdo->exec("UPDATE `cube_post_checkout` SET `state` = NULL WHERE `id` = ". $copyRow($article)['id']);
$request($editPath, $open($request));
tCheck('Unbekannter Stand bleibt beim Speichern unbekannt', $copyRow($article)['state'] === null);
$response = $action($article, 'checkin', $take($article));
tCheck('Unbekannter Stand: nichts übernommen, Hinweis', $response['code'] === 200 && $shows($response, 'Stand des Beitrags unbekannt') && $articleTitle() === 'Ohne Auschecken', $brief($response));
$response = $action($article, 'checkin', ['stateAccept' => 'unsinn'] + $take($article));
tCheck('Ungültige Bestätigung zählt nicht', $response['code'] === 200 && $articleTitle() === 'Ohne Auschecken', $brief($response));
$response = $action($article, 'checkin', $accepted($response) + $take($article));
tCheck('Unbekannter Stand: nach Bestätigung übernommen', $response['code'] === 302 && $articleTitle() === 'Kopie alt', $brief($response));

// Einreichen zur Freigabe
$checkinMode(2);
$requestStatus = fn() => $one("SELECT `status` FROM `cube_approval_request` WHERE `postId` = $article ORDER BY `id` DESC LIMIT 1");
$start($article, $title, 'Kopie Freigabe');
$putParagraph('Vor dem Einreichen');
$before = $snapshot();
$response = $action($article, 'checkin', $take($article));
tCheck('Einreichen nach fremder Änderung: nichts eingereicht', $response['code'] === 200 && $snapshot() === $before, $brief($response));
$response = $action($article, 'checkin', $accepted($response) + $take($article));
tCheck('Trotzdem einreichen: bestätigter Stand wird gemerkt', $response['code'] === 302 && $copyRow($article)['status'] === 'submitted' && !$shows($request("content/?id=$article"), 'Der Beitrag wurde inzwischen geändert'), $brief($response));

// Letzte Freigabe. Der alte Stand der Seite ($values) kennt die Änderung noch nicht.
$approve = $form($request("content/?id=$article")['html'], 'approvalComment') ?? [];
$putParagraph('Vor der Freigabe');
$before = $snapshot();
$response = $request("content/?id=$article", ['approvalAction' => 'approve'] + $approve);
tCheck('Freigeben nach fremder Änderung: nichts übernommen, keine Zustimmung', $response['code'] === 200 && $shows($response, 'die Freigabe nicht gespeichert') && $snapshot() === $before, $brief($response));
tCheck('Freigeben nach fremder Änderung: Auswahl für Prüfer', $shows($response, 'Trotzdem freigeben') && $accepted($response) && !$shows($response, 'Zustimmen</button>'));
$failing('Trotzdem freigeben', 'content', 'UPDATE', fn() => $action($article, 'approve'), 200, $notApplied);
$response = $action($article, 'approve', $take($article, [$field[1]['absatz']]));
tCheck('Trotzdem freigeben: übernommen, abgewähltes Feld bleibt', $response['code'] === 302 && $requestStatus() === 'approved' && $articleTitle() === 'Kopie Freigabe' && $paragraphText() === 'Vor der Freigabe', $brief($response));

// Zwei Stufen: Die erste Zustimmung ist trotz Änderung möglich und bleibt gültig
$secondStep = tInsert($pdo, 'approval_step', ['processId' => $process, 'name' => 'Leitung', 'mode' => 'any', 'selfApproval' => 1, 'onReject' => 'author', 'sort' => 2]);
tInsert($pdo, 'approval_step_approver', ['stepId' => $secondStep, 'type' => 'user', 'userId' => $userId]);
$start($article, $title, 'Kopie zwei Stufen');
$action($article, 'checkin', $take($article));
$putParagraph('Während Stufe 1');
$response = $request("content/?id=$article");
tCheck('Stufe 1: Hinweis, normale Zustimmung', $shows($response, 'Der Beitrag wurde inzwischen geändert') && $shows($response, 'Zustimmen</button>') && !$accepted($response));
$response = $action($article, 'approve');
$step = fn() => (int)$one("SELECT `stepNumber` FROM `cube_approval_request` WHERE `postId` = $article ORDER BY `id` DESC LIMIT 1");
tCheck('Stufe 1: Zustimmung gespeichert', $response['code'] === 302 && $step() === 2 && $requestStatus() === 'open', $brief($response));
$response = $action($article, 'approve', ['stateAccept' => '']);
tCheck('Stufe 2: ohne Bestätigung nichts übernommen, Stufe 1 bleibt gültig', $response['code'] === 200 && $step() === 2 && $requestStatus() === 'open' && $paragraphText() === 'Während Stufe 1', $brief($response));
$response = $action($article, 'return', ['approvalComment' => 'bitte abgleichen']);
tCheck('Stufe 2: zurückgeben, Hinweis für die einreichende Person', $response['code'] === 302 && $copyRow($article)['status'] === 'open' && $shows($request("content/?id=$article"), 'Trotzdem einchecken'), $brief($response));
$action($article, 'discard');

/* Karte im Formular */

$place = tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => 3, 'type' => 'coordinates', 'fieldname' => 'ort', 'label' => 'Ort', 'view' => 1, 'edit' => 1, 'showMap' => 1, 'zoom' => 7, 'width' => 100, 'height' => 300]);
$structure = json_decode($one('SELECT `structure` FROM `cube_content_container` WHERE `id` = 3'), true);
$structure['fieldsets']['a']['rows'][0]['blocks'][0][] = $place;
$pdo->prepare('UPDATE `cube_content_container` SET `structure` = ?, `checkout` = NULL WHERE `id` = 3')->execute([json_encode($structure)]);
foreach( ['Längengrad 0' => [51.5, 0, [51.5, 0]], 'Breitengrad 0' => [0, 32.5, [0, 32.5]], 'ohne Koordinaten' => [null, null, [48.78, 9.18]]] as $name => [$lat, $lng, $expected] ) {
    $id = $create(3, "Karte $name");
    tInsert($pdo, 'content', ['clientId' => $clientId, 'containerId' => 3, 'postId' => $id, 'fieldId' => $place, 'fieldname' => 'ort', 'type' => 'coordinates', 'lat' => $lat, 'lng' => $lng, 'zoom' => 7]);
    $html = $request("content/?action=edit&id=$id")['html'];
    $options = preg_match('/data-cb="map" data-cb-options="([^"]+)"/', $html, $m) ? json_decode(html_entity_decode($m[1]), true) : [];
    tCheck("Karte im Formular: $name", [$options['lat'] ?? null, $options['lng'] ?? null] == $expected, $options ?: 'keine Karte');
}

$log = tLog('/TESTFEHLER|relation\' doesn\'t exist|(konnte|wurde) nicht (gespeichert|übernommen|angelegt|abgeschlossen)|Teilschritt/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', $log));
tDone();
