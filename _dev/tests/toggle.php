<?php

/* Aufklappen in Übersichten (ajax.php, toggleItem) und Auswahl-Dialog (relation.php): nur mit Zugriff auf den Bereich oder Container */

// Das Aufklappen von Gruppen prüft groups.php

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';

$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);
$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$person = function(string $name, array $rights) use ( $pdo, $account, $clientId, $browser, $url, $signIn ): callable {
    $role = tInsert($pdo, 'role', $rights + ['clientId' => $clientId, 'name' => "Rolle $name"]);
    $group = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => "Gruppe $name", 'roleId' => $role]);
    $user = tInsert($pdo, 'user', $account + ['email' => "$name@example.test", 'firstname' => $name]);
    tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
    $request = $browser($url);
    tCheck("Anmeldung $name", $signIn($request, "$name@example.test")['code'] === 302);
    return $request;
};

/* 1. Einstellungen */

// Bereich => [Tabelle, Angaben, Recht]
$areas = [
    'settingsContent'  => ['content_container', ['type' => 'content'], 'adminContentEdit'],
    'settingsMedia'    => ['content_container', ['type' => 'media'], 'adminMediaEdit'],
    'settingsTemplate' => ['template_container', [], 'adminTemplateEdit'],
    'settingsRule'     => ['rule_container', [], 'adminRuleEdit'],
];

// Je Bereich ein Ordner mit einem Unterordner, dazu dasselbe in einem anderen Mandanten
$own = $foreign = [];
foreach( $areas as $area => [$table, $data] ) {
    foreach( [[&$own, $clientId], [&$foreign, $second]] as [&$ids, $client] ) {
        $ids[$area] = tInsert($pdo, $table, $data + ['clientId' => $client, 'name' => 'Oben', 'depth' => 1]);
        tInsert($pdo, $table, $data + ['clientId' => $client, 'name' => 'GEHEIM', 'parentId' => $ids[$area], 'depth' => 2]);
    }
    unset($ids);
}

// Bereiche, in denen jemand den Unterordner zu sehen bekommt
$sees = fn(callable $browse, array $ids) => array_keys(array_filter($ids, fn($id, $area) => str_contains($browse("ajax/ajax.php?action=toggleItem&area=$area&set=open&id=$id")['html'], 'GEHEIM'), ARRAY_FILTER_USE_BOTH));

// Zum Vergleich: Bereiche, deren Seite sich öffnen lässt
$opens = fn(callable $browse) => array_keys(array_filter($areas, fn($area) => $browse("$area/")['code'] === 200, ARRAY_FILTER_USE_KEY));

tCheck('Admin: alle Bereiche', $sees($request, $own) === array_keys($areas), $sees($request, $own));
tCheck('Admin: nichts aus einem anderen Mandanten', $sees($request, $foreign) === [], $sees($request, $foreign));

foreach( $areas as $area => [, , $right] ) {
    $browse = $person(strtolower($area), [$right => 1]);
    tCheck("Nur Recht für $area: nur dieser Bereich", $sees($browse, $own) === [$area] && $opens($browse) === [$area], [$sees($browse, $own), $opens($browse)]);
}

$browse = $person('ohne', ['adminRoleEdit' => 1]);
tCheck('Ohne Recht: kein Bereich', $sees($browse, $own) === [] && $opens($browse) === [], $sees($browse, $own));

// Superadmins sehen diese Bereiche auch sonst nicht
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$super = $browser($url);
tCheck('Anmeldung als Superadmin', $signIn($super, 'super@example.test')['code'] === 302);
tCheck('Superadmin: kein Bereich', $sees($super, $own) === [] && $opens($super) === [], [$sees($super, $own), $opens($super)]);

/* 2. Beiträge und Medien */

// Container mit einem Beitrag und einem Unterbeitrag, Rückgabe: [Bereich, Container, Beitrag]
$fill = function(string $zone, int $client, ?int $deleted = null) use ( $pdo, $ugcId ): array {
    $container = tInsert($pdo, 'content_container', ['clientId' => $client, 'type' => $zone, 'name' => 'Beiträge', 'itemsPerPage' => 25, 'sort' => 'title', 'order' => 'asc', 'structure' => '{"tabs":{"a":"Allgemein"},"fieldsets":{"a":{"rows":[]}}}', 'deleted' => $deleted]);
    $post = ['clientId' => $client, 'containerId' => $container, 'workflow' => 'active', 'online' => '2026-01-01 10:00:00', 'created' => '2026-01-01 10:00:00', 'createdBy' => $ugcId];
    $top = tInsert($pdo, 'posts', $post + ['title' => 'Oben', 'depth' => 1]);
    tInsert($pdo, 'posts', $post + ['title' => 'GEHEIM', 'parentId' => $top, 'depth' => 2]);
    return [$zone, $container, $top];
};
$shows = fn(callable $browse, array $target) => str_contains($browse("ajax/ajax.php?action=toggleItem&area={$target[0]}&set=open&id={$target[2]}&container={$target[1]}")['html'], 'GEHEIM');

foreach( ['content' => 'media', 'media' => 'content'] as $zone => $otherZone )
{
    $target = $fill($zone, $clientId);
    $closed = $fill($zone, $clientId);
    $allowed = $person("darf-$zone", ["{$zone}View" => json_encode([(string)$target[1]])]);

    tCheck("$zone: Admin", $shows($request, $target));
    tCheck("$zone: Benutzer nur im erlaubten Container", $shows($allowed, $target) && !$shows($allowed, $closed));
    tCheck("$zone: Benutzer ohne Recht", !$shows($browse, $target));
    tCheck("$zone: fremder Beitrag über den erlaubten Container", !$shows($allowed, [$zone, $target[1], $closed[2]]));
    tCheck("$zone: Superadmin", !$shows($super, $target));
    tCheck("$zone: auch ein Admin nicht in einem anderen Mandanten", !$shows($request, $fill($zone, $second)));
    tCheck("$zone: gelöschter Container", !$shows($request, $fill($zone, $clientId, 1)));
    tCheck("$zone: Container des anderen Bereichs", !$shows($request, [$otherZone, $target[1], $target[2]]));
}

/* 3. Auswahl-Dialog für Links und Relationen */

$pdo->exec("UPDATE `cube_posts` SET `title` = CONCAT('Titel-', `containerId`, '-') WHERE `title` = 'Oben'");
$lookup = function(string $type, array $containers) use ( $pdo, $clientId ): int {
    static $number = 0;
    return tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => 1, 'type' => $type, 'mode' => 'lookup', 'fieldname' => 'dialog'. ++$number, 'label' => 'Dialog', 'containers' => json_encode(array_map('strval', $containers))]);
};

// Container, deren Beiträge der Dialog zeigt. null = Weiterleitung zum Dashboard
$dialog = function(callable $browse, int $field, string $query = '') use ( $pdo ): ?array {
    $first = json_decode($pdo->query("SELECT `containers` FROM `cube_fields` WHERE `id` = $field")->fetchColumn())[0];
    $response = $browse("relation/?container=$first&field=$field&hash=_x&lightbox=1$query");
    preg_match_all('~Titel-(\d+)-~', $response['html'], $m);
    $ids = array_map('intval', array_unique($m[1]));
    sort($ids);
    return $response['code'] === 302 && str_ends_with($response['location'], '/dashboard/') ? null : $ids;
};

[, $open] = $fill('content', $clientId);
[, $closed] = $fill('content', $clientId);
[, $image] = $fill('media', $clientId);
[, $closedImage] = $fill('media', $clientId);
[, $foreignId] = $fill('content', $second);
[, $deletedId] = $fill('content', $clientId, 1);
$pdo->exec("UPDATE `cube_posts` SET `title` = CONCAT('Titel-', `containerId`, '-') WHERE `title` = 'Oben'");
$editor = $person('dialog', ['contentView' => json_encode([(string)$open]), 'mediaView' => json_encode([(string)$image])]);

foreach( [
    'erlaubter Container'          => ['relation', [$open], [$open], [$open]],
    'Container ohne Recht'         => ['relation', [$closed], [$closed], null],
    'Link, ein Container'          => ['link', [$closed], [$closed], null],
    'Link, einer von zwei erlaubt' => ['link', [$closed, $open], [$open, $closed], [$open]],
    'Link, beide erlaubt'          => ['link', [$open, $image], [$open, $image], [$open, $image]],
    'Link, keiner erlaubt'         => ['link', [$closed, $closedImage], [$closed, $closedImage], null],
    'Medien erlaubt'               => ['relation', [$image], [$image], [$image]],
    'Medien ohne Recht'            => ['relation', [$closedImage], [$closedImage], null],
    'anderer Mandant'              => ['relation', [$foreignId], null, null],
    'gelöschter Container'         => ['relation', [$deletedId], null, null],
] as $label => [$type, $containers, $forAdmin, $forEditor] ) {
    $field = $lookup($type, $containers);
    $is = [$dialog($request, $field), $dialog($editor, $field), $dialog($super, $field), $dialog($editor, $field, '&action=search')];
    tCheck("Dialog, $label", $is[0] === $forAdmin && $is[1] === $forEditor && $is[2] === null && is_null($is[3]) === is_null($forEditor), $is);
}
$field = $lookup('link', [$closed, $open]);
$html = $editor("relation/?container=$closed&field=$field&hash=_x&lightbox=1")['html'];
tCheck('Dialog: Aufklappen nutzt den erlaubten Container', str_contains($html, "data-container-id=\"$open\"") && !str_contains($html, "data-container-id=\"$closed\""));

/* 4. Link als Liste: nur erlaubte Beiträge zur Auswahl, verknüpfte überstehen das Speichern */

$postIn = fn(int $container) => (int)$pdo->query("SELECT `id` FROM `cube_posts` WHERE `containerId` = $container AND `depth` = 1")->fetchColumn();
[$openPost, $closedPost] = [$postIn($open), $postIn($closed)];
$notLinked = tInsert($pdo, 'posts', ['clientId' => $clientId, 'containerId' => $closed, 'title' => 'NICHT VERKNÜPFT', 'workflow' => 'active', 'createdBy' => $ugcId]);
$pdo->exec('UPDATE `cube_content_container` SET `checkout` = NULL');
$author = $person('liste', ['contentView' => json_encode(['3', (string)$open]), 'contentEdit' => '["3"]']);

foreach( ['checkbox' => [$openPost, $closedPost], 'radio' => [$closedPost], 'select' => [$closedPost]] as $mode => $targets )
{
    $field = tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => 3, 'type' => 'link', 'mode' => $mode, 'fieldname' => "liste$mode", 'label' => "Liste $mode", 'containers' => json_encode([(string)$open, (string)$closed]), 'view' => 1, 'edit' => 1]);
    $structure = json_decode($pdo->query('SELECT `structure` FROM `cube_content_container` WHERE `id` = 3')->fetchColumn(), true);
    $structure['fieldsets']['a']['rows'][0]['blocks'][0][] = $field;
    $pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = 3')->execute([json_encode($structure)]);

    $postId = (int)$pdo->query("SELECT `id` FROM `cube_posts` WHERE `containerId` = 3 AND `clientId` = $clientId AND `deleted` IS NULL ORDER BY `id` LIMIT 1")->fetchColumn();
    tInsert($pdo, 'content', ['clientId' => $clientId, 'containerId' => 3, 'postId' => $postId, 'fieldId' => $field, 'fieldname' => "liste$mode", 'type' => 'link']);
    foreach( $targets as $order => $target ) {
        tInsert($pdo, 'relation', ['fieldId' => $field, 'fieldname' => "liste$mode", 'postId' => $postId, 'targetId' => $target, 'order' => $order + 1]);
    }

    $path = "content/?action=edit&id=$postId";
    $page = $author($path);
    $response = $author($path, $form($page['html'], 'submitForm') ?? []);
    $links = $pdo->query("SELECT `targetId` FROM `cube_relation` WHERE `fieldId` = $field AND `postId` = $postId ORDER BY `targetId`")->fetchAll(PDO::FETCH_COLUMN);
    tCheck("Liste $mode: nicht verknüpfter Beitrag ohne Recht fehlt", str_contains($page['html'], "Titel-$closed-") && !str_contains($page['html'], 'NICHT VERKNÜPFT'));
    tCheck("Liste $mode: Admin sieht alle", str_contains($request($path)['html'], 'NICHT VERKNÜPFT'));
    tCheck("Liste $mode: Verknüpfung ohne Recht bleibt beim Speichern", $response['code'] === 302 && !str_ends_with($response['location'], '/dashboard/') && array_map('intval', $links) === $targets, [$response['code'], $response['location'], $links, $targets]);
}

/* 5. Speichern: nur erlaubte Beiträge neu verknüpfen, vorhandene Verknüpfungen bleiben */

// Letztes Feld aus Abschnitt 4 als Suche mit beliebig vielen Verknüpfungen
$pdo->exec("UPDATE `cube_fields` SET `mode` = 'lookup', `sortable` = 1 WHERE `id` = $field");
$secret = tInsert($pdo, 'posts', ['clientId' => $clientId, 'containerId' => $open, 'title' => 'PRIVAT', 'workflow' => 'private', 'createdBy' => $ugcId]);
$links = fn(int $postId) => array_map('intval', $pdo->query("SELECT `targetId` FROM `cube_relation` WHERE `fieldId` = $field AND `postId` = $postId ORDER BY `order`")->fetchAll(PDO::FETCH_COLUMN));
$link = function(array $targets) use ( $pdo, $field, $postId ): void {
    $pdo->exec("DELETE FROM `cube_relation` WHERE `fieldId` = $field AND `postId` = $postId");
    foreach( $targets as $order => $target ) {
        tInsert($pdo, 'relation', ['fieldId' => $field, 'fieldname' => 'listeselect', 'postId' => $postId, 'targetId' => $target, 'order' => $order + 1]);
    }
};
$send = function(callable $browse, string $value, array $other = []) use ( $form, $path, $postId, $field ): array {
    $values = $form($browse($path)['html'], 'submitForm') ?? [];
    $values['content'][$postId] = [$field => $value] + $other + ( $values['content'][$postId] ?? [] );
    return $browse($path, $values);
};

$link([$openPost]);
$response = $send($author, "$openPost,$closedPost,$secret");
tCheck('Speichern: eingeschleuste Verknüpfungen werden verworfen', $response['code'] === 302 && $links($postId) === [$openPost], $links($postId));
$response = $send($author, (string)$notLinked, [$pdo->query("SELECT `id` FROM `cube_fields` WHERE `containerId` = 3 AND `fieldname` = 'url'")->fetchColumn() => '']);
tCheck('Speichern mit Fehler: Titel ohne Recht erscheint nicht', $response['code'] === 200 && !str_contains($response['html'], 'NICHT VERKNÜPFT') && str_contains($response['html'], 'submitForm'), $brief($response));
$link([$closedPost, $secret]);
$response = $send($author, "$secret,$openPost,$closedPost");
tCheck('Speichern: vorhandene Verknüpfungen bleiben, neue Reihenfolge', $response['code'] === 302 && $links($postId) === [$secret, $openPost, $closedPost], $links($postId));
$response = $send($request, (string)$notLinked);
tCheck('Speichern: Admin darf jeden Container', $response['code'] === 302 && $links($postId) === [$notLinked], $links($postId));

foreach( ['checkbox', 'radio', 'select'] as $mode ) {
    $pdo->exec("UPDATE `cube_fields` SET `mode` = '$mode' WHERE `id` = $field");
    $link([$secret]);
    $page = $author($path);
    $response = $author($path, $form($page['html'], 'submitForm') ?? []);
    tCheck("Liste $mode: Verknüpfung zu fremdem privatem Beitrag bleibt", $response['code'] === 302 && str_contains($page['html'], 'PRIVAT') && $links($postId) === [$secret], $links($postId));
}

// Regel, die eine Verknüpfung setzt: Sie gilt auch ohne Recht, eine zugleich eingeschleuste nicht
$pdo->exec("UPDATE `cube_fields` SET `mode` = 'lookup' WHERE `id` = $field");
mkdir($site ."rules/$clientId");
file_put_contents($site ."rules/$clientId/testVerweis.cube", "<?php\nfunction testVerweis(\$pdo, \$value) { return trim(\$value .',$closedPost', ','); }\n");
$rules = tInsert($pdo, 'rule_container', ['clientId' => $clientId, 'name' => 'Regeln']);
$rule = tInsert($pdo, 'rule', ['clientId' => $clientId, 'containerId' => $rules, 'function' => 'testVerweis', 'status' => 'active']);
$assigned = tInsert($pdo, 'content_container_rules', ['clientId' => $clientId, 'containerId' => 3, 'fieldId' => $field, 'ruleId' => $rule, 'mode' => 'always', 'apply' => 'always', 'status' => 'active', 'order' => 1]);
$link([]);
$response = $send($author, "$openPost,$notLinked");
tCheck('Regel: gesetzte Verknüpfung gilt, eingeschleuste nicht', $response['code'] === 302 && $links($postId) === [$openPost, $closedPost], $links($postId));
$pdo->exec("DELETE FROM `cube_content_container_rules` WHERE `id` = $assigned");

// API als derselbe Benutzer: Die Rechte liest wie sonst cbPermission(), nur die Anmeldung per Token entfällt
$authorRow = $pdo->query("SELECT g.* FROM `cube_user_group_client` g JOIN `cube_user` u ON u.`id` = g.`userId` WHERE u.`email` = 'liste@example.test'")->fetch();
$pdo->exec("UPDATE `cube_role` SET `contentNew` = '[\"3\"]' WHERE `id` = (SELECT `roleId` FROM `cube_group` WHERE `id` = {$authorRow['groupId']})");
$adminAuth = file_get_contents($site .'admin/api/v2/auth.php');
file_put_contents($site .'admin/api/v2/auth.php', '<?php
function authenticate(PDO $pdo): array {
    include C_BACKEND_PATH ."lang/de-DE/language.php";
    include_once C_BACKEND_PATH ."function/function.cbPermission.php";
    $permission = cbPermission($pdo, "user", "api", '. "{$authorRow['id']}, {$authorRow['userId']}, {$authorRow['groupId']}, $clientId" .');
    return ["userId" => '. $authorRow['userId'] .', "clientId" => '. $clientId .', "groupId" => '. $authorRow['groupId'] .', "role" => "user", "ugcId" => '. $authorRow['id'] .', "permission" => $permission, "lang" => $lang];
}');
$fieldOf = $pdo->query('SELECT `fieldname`, `id` FROM `cube_fields` WHERE `containerId` = 3')->fetchAll(PDO::FETCH_KEY_PAIR);

$link([$openPost]);
$response = $api('PUT', "?id=$postId", ['data' => [$field => "$openPost,$closedPost,$secret,$notLinked"]]);
tCheck('API ändern: eingeschleuste Verknüpfungen werden verworfen', $response['code'] === 200 && $links($postId) === [$openPost], [$brief($response), $links($postId)]);
$link([$closedPost, $secret]);
$response = $api('PUT', "?id=$postId", ['data' => [$field => [$secret, $openPost, $closedPost]]]);
tCheck('API ändern: vorhandene Verknüpfungen bleiben, neue Reihenfolge', $response['code'] === 200 && $links($postId) === [$secret, $openPost, $closedPost], [$brief($response), $links($postId)]);
$response = $api('PUT', "?id=$postId", ['data' => [$fieldOf['text'] => 'Text per API']]);
tCheck('API ändern: anderes Feld lässt Verknüpfungen stehen', $response['code'] === 200 && $links($postId) === [$secret, $openPost, $closedPost] && $pdo->query("SELECT `content` FROM `cube_content` WHERE `postId` = $postId AND `fieldId` = {$fieldOf['text']}")->fetchColumn() === 'Text per API', [$brief($response), $links($postId)]);
$response = $api('POST', '', ['cid' => 3, 'data' => ['new-1' => [$fieldOf['title'] => 'Per API', $fieldOf['url'] => 'per-api', $fieldOf['workflow'] => 'draft', $field => "$closedPost,$openPost,$secret"]]]);
$createdId = (int)$pdo->query("SELECT `id` FROM `cube_posts` WHERE `title` = 'Per API'")->fetchColumn();
tCheck('API anlegen: nur die erlaubte Verknüpfung', $response['code'] === 201 && $createdId > 0 && $links($createdId) === [$openPost], [$brief($response), $links($createdId)]);
file_put_contents($site .'admin/api/v2/auth.php', $adminAuth);

// Version wiederherstellen: Was der Benutzer nicht neu verknüpfen darf, steht nicht im Formular, sondern in der Meldung darüber
$pdo->exec("UPDATE `cube_content_container` SET `versionControl` = 'forced' WHERE `id` = 3");
$link([$closedPost, $openPost, $secret]);
$send($request, '');
$versionPath = "$path&version=". (int)$pdo->query("SELECT MAX(`version`) FROM `cube_post_version` WHERE `postId` = $postId")->fetchColumn();
$restore = function(callable $browse) use ( $form, $versionPath, $postId, $field ): array {
    $page = $browse($versionPath);
    $values = $form($page['html'], 'submitForm') ?? [];
    $notice = preg_match('/<div class="[^"]*" id="restore">.*?<\/div>/s', $page['html'], $m) ? html_entity_decode(strip_tags($m[0])) : '';
    return [$values['content'][$postId][$field] ?? null, $notice, $values, $page];
};
tCheck('Wiederherstellen: Version enthält alle drei Verknüpfungen, der Beitrag keine', $links($postId) === [] && $restore($request)[0] === "$closedPost,$openPost,$secret", [$versionPath, $restore($request)[0]]);
[$value, $notice, $values, $page] = $restore($author);
tCheck('Wiederherstellen: nur die erlaubte Verknüpfung im Formular', $page['code'] === 200 && $value === (string)$openPost, [$value, $brief($page)]);
tCheck('Wiederherstellen: Meldung nennt das Feld', str_contains($notice, 'Liste select') && !str_contains($restore($request)[1], 'Liste select'), $notice);
$values['content'][$postId][$field] = "$closedPost,$openPost,$secret";
$response = $author($path, $values);
tCheck('Wiederherstellen: beim Speichern eingeschleuste werden verworfen', $response['code'] === 302 && $links($postId) === [$openPost], $links($postId));
$pdo->exec("UPDATE `cube_content_container` SET `versionControl` = 'disabled' WHERE `id` = 3");

// Arbeitskopie: Es zählt, was die Person sehen darf, die sie angelegt hat, nicht die freigebende
$link([$openPost]);
$pdo->exec('UPDATE `cube_content_container` SET `checkout` = 1 WHERE `id` = 3');
$own = tInsert($pdo, 'posts', ['clientId' => $clientId, 'containerId' => $open, 'title' => 'PRIVAT AUTOR', 'workflow' => 'private', 'createdBy' => $pdo->query("SELECT g.`id` FROM `cube_user_group_client` g JOIN `cube_user` u ON u.`id` = g.`userId` WHERE u.`email` = 'liste@example.test'")->fetchColumn()]);
$press = function(callable $browse, string $name) use ( $forms, $postId ): array {
    foreach( $forms($browse("content/?id=$postId")['html']) as $values ) {
        if( isset($values['hash'], $values['id']) && ( ( $values['approvalAction'] ?? null ) === $name || ( $name === 'approve' && array_key_exists('approvalComment', $values) ) ) ) {
            return $browse("content/?id=$postId", ['approvalAction' => $name] + $values);
        }
    }
    return ['code' => 0, 'location' => '', 'html' => "Schaltfläche $name fehlt"];
};
$codes = [$press($author, 'checkout')['code'], $send($author, "$openPost,$own,$notLinked")['code'], $press($author, 'checkin')['code']];
$response = $press($request, 'approve');
tCheck('Freigabe: Verknüpfungen nach dem Recht der einreichenden Person', $codes === [302, 302, 302] && $response['code'] === 302 && $links($postId) === [$openPost, $own], [$codes, $brief($response), $links($postId)]);

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
