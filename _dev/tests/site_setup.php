<?php

/* Kopie des CMS mit Beispieldaten und angemeldetem Browser (gemeinsam für site.php und versions.php) */

// Stellt bereit: $pdo, $one, $request, $form, $forms, $set, $shows, $brief, $snapshot, $failing, $action, $api sowie
// $article (mit zwei Absätzen und einem Link auf $page), $page, $field[Container][Feldname]

/* Installation */

$site = T_WORK .'site/';
tCopy(T_ROOT .'admin', $site .'admin', ['css', 'js', 'img', 'include/config.php']);
mkdir($site .'admin/js');
tCopy(T_ROOT .'admin/js/cb', $site .'admin/js/cb');
tCopy(T_ROOT .'admin/js/page', $site .'admin/js/page');
tCopy(T_ROOT .'install', $site .'install', ['install.lock']);
foreach( ['cache', 'media', 'rules', 'templates'] as $directory ) {
    mkdir($site . $directory);
}
$url = tServer($site, $siteOptions ?? ['-d', 'upload_max_filesize=40M', '-d', 'post_max_size=40M'], __DIR__ .'/site_router.php');

ini_set('error_log', T_WORK .'php.log');
include $site .'install/inc/functions.php';

$email = 'admin@example.test';
$password = bin2hex(random_bytes(12));
$hash = password_hash($password, PASSWORD_DEFAULT);
$installed = ciInstall([
    'db' => ['host' => T_DBHOST, 'user' => T_DBUSER, 'password' => T_DBPASSWORD, 'name' => T_DB, 'prefix' => 'cube_', 'create' => true],
    'account' => [
        'clientName' => 'Testmandant', 'clientDomain' => '',
        'email' => 'super@example.test', 'passwordHash' => $hash, 'firstname' => 'Super', 'lastname' => 'Test',
        'adminEmail' => $email, 'adminPasswordHash' => $hash, 'adminFirstname' => 'Admin', 'adminLastname' => 'Test',
    ],
    'settings' => [
        'frontendUrl' => $url, 'frontendPath' => $site, 'language' => 'de-DE', 'timezone' => 'Europe/Berlin', 'sslPath' => '', 'mapsKey' => '',
        'mailHost' => '127.0.0.1', 'mailPort' => 9, 'mailSecure' => '', 'mailUser' => '', 'mailPassword' => '', 'mailFrom' => $email, 'mailFromName' => 'Test',
    ],
]);
tCheck('Installation', is_null($installed['error']) && $installed['configWritten'], $installed['error'] ?? '');
if( $installed['error'] ) {
    tDone();
}

$pdo = tConnect(T_DB);
$one = fn(string $sql) => $pdo->query($sql)->fetchColumn();
$admin = $pdo->query("SELECT u.* FROM `cube_user_group_client` u WHERE u.`type` = 'admin'")->fetch();
[$clientId, $ugcId, $userId] = [$admin['clientId'], $admin['id'], $admin['userId']];

file_put_contents($site .'admin/api/v2/auth.php', '<?php
function authenticate(PDO $pdo): array {
    include C_BACKEND_PATH ."lang/de-DE/language.php";
    $permission = ["clientId" => '. $clientId .', "ugcId" => '. $ugcId .', "userId" => '. $userId .', "type" => "admin"];
    return ["userId" => '. $userId .', "clientId" => '. $clientId .', "groupId" => '. $admin['groupId'] .', "role" => "admin", "ugcId" => '. $ugcId .', "permission" => $permission, "lang" => $lang];
}');

/* Beispieldaten: Freigabe-Prozess, Workflow, Container, Beiträge */

// Workflow: 1 = erlaubt, 2 = nur mit Freigabe
$process = tInsert($pdo, 'approval_process', ['clientId' => $clientId, 'name' => 'Freigabe']);
$step = tInsert($pdo, 'approval_step', ['processId' => $process, 'name' => 'Redaktion', 'mode' => 'any', 'selfApproval' => 1, 'onReject' => 'author']);
tInsert($pdo, 'approval_step_approver', ['stepId' => $step, 'type' => 'user', 'userId' => $userId]);
$workflow = ['clientId' => $clientId, 'name' => 'Mit Freigabe', 'newActive' => 2, 'checkin' => 2];
foreach( ['newPrivate', 'newDraft', 'newInactive', 'privateDraft', 'privateActive', 'privateInactive', 'draftActive', 'draftInactive', 'activeDraft', 'activeInactive', 'inactiveDraft', 'inactiveActive'] as $transition ) {
    $workflow[$transition] = 1;
}
$workflow = tInsert($pdo, 'workflow', $workflow);
foreach( ['newActive', 'checkin'] as $transition ) {
    tInsert($pdo, 'workflow_approval', ['workflowId' => $workflow, 'transition' => $transition, 'processId' => $process]);
}

// Container 1 = Artikel mit Absätzen, 2 = Absatz, 3 = Seite mit Auschecken
$field = [];
foreach( [1 => ['Artikel', null], 2 => ['Absatz', null], 3 => ['Seite', 1]] as $containerId => [$name, $checkout] )
{
    tInsert($pdo, 'content_container', ['id' => $containerId, 'clientId' => $clientId, 'type' => 'content', 'name' => $name, 'itemsPerPage' => 25, 'sort' => 'changed', 'order' => 'desc',
        'overviewColumns' => '["id","title","workflow"]', 'cachedrop' => 'disabled', 'defaultWorkflow' => $workflow, 'checkout' => $checkout, 'createdBy' => $ugcId]);

    $list = ['title' => ['text', []], 'url' => ['text', ['notEmpty' => 1, 'unique' => 1]], 'text' => ['text', []], 'workflow' => ['select', ['mode' => 'select']], 'template' => ['select', ['mode' => 'select', 'emptyOption' => 1]], 'onlinedate' => ['date', ['time' => 1]]];
    if( $containerId == 1 ) {
        $list['absatz'] = ['relation', ['mode' => 'embed', 'containers' => '["2"]', 'inherit' => 1, 'sortable' => 1]];
        $list['verweis'] = ['link', ['mode' => 'lookup', 'containers' => '["3"]']];
    }
    if( $containerId == 2 ) {
        $list['eltern'] = ['relation', ['mode' => 'lookup', 'containers' => '["1"]', 'edit' => null, 'view' => null]];
    }
    foreach( $list as $fieldname => [$type, $settings] ) {
        $field[$containerId][$fieldname] = tInsert($pdo, 'fields', $settings + ['clientId' => $clientId, 'containerId' => $containerId, 'type' => $type, 'fieldname' => $fieldname, 'label' => ucfirst($fieldname), 'view' => 1, 'edit' => 1]);
    }
    $visible = array_values(array_diff_key($field[$containerId], ['eltern' => 0]));
    $pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = ?')
        ->execute([json_encode(['tabs' => ['a' => 'Inhalt'], 'fieldsets' => ['a' => ['rows' => [['headline' => null, 'blocks' => [$visible]]]]]]), $containerId]);
}
$pdo->exec("UPDATE `cube_fields` SET `targetField` = {$field[2]['eltern']} WHERE `id` = {$field[1]['absatz']}");
$pdo->exec("UPDATE `cube_fields` SET `targetField` = {$field[1]['absatz']} WHERE `id` = {$field[2]['eltern']}");

$templates = tInsert($pdo, 'template_container', ['clientId' => $clientId, 'name' => 'Vorlagen']);
$template = tInsert($pdo, 'template', ['clientId' => $clientId, 'containerId' => $templates, 'type' => 'code', 'random' => 'r', 'filename' => 'artikel', 'label' => 'Artikel', 'available' => '["1"]', 'selectable' => '[1]']);

$create = function(int $containerId, string $title, array $values = []) use ( $pdo, $field, $clientId, $ugcId ): int
{
    $slug = strtolower(str_replace(' ', '-', $title));
    $id = tInsert($pdo, 'posts', ['clientId' => $clientId, 'containerId' => $containerId, 'depth' => 1, 'title' => $title, 'url' => $slug, 'workflow' => 'active', 'online' => '2026-01-01 10:00:00', 'created' => '2026-01-01 10:00:00', 'createdBy' => $ugcId]);
    foreach( $values + ['title' => $title, 'url' => $slug, 'text' => "Text von $title", 'workflow' => '["active"]', 'onlinedate' => '2026-01-01 10:00:00'] as $fieldname => $value ) {
        $type = ['workflow' => 'select', 'template' => 'select', 'onlinedate' => 'date', 'absatz' => 'relation', 'verweis' => 'link'][$fieldname] ?? 'text';
        tInsert($pdo, 'content', ['clientId' => $clientId, 'containerId' => $containerId, 'postId' => $id, 'fieldId' => $field[$containerId][$fieldname], 'fieldname' => $fieldname, 'type' => $type, 'content' => $value]);
    }
    return $id;
};
$page = $create(3, 'Seite');
$article = $create(1, 'Artikel', ['template' => json_encode([(string)$template]), 'absatz' => null, 'verweis' => null]);
$pdo->exec("UPDATE `cube_posts` SET `templateId` = $template WHERE `id` = $article");
foreach( ['Absatz eins', 'Absatz zwei'] as $i => $title ) {
    $paragraph = $create(2, $title);
    tInsert($pdo, 'relation', ['fieldId' => $field[1]['absatz'], 'fieldname' => 'absatz', 'postId' => $article, 'targetId' => $paragraph, 'order' => $i + 1]);
    tInsert($pdo, 'relation', ['fieldId' => $field[2]['eltern'], 'fieldname' => 'eltern', 'postId' => $paragraph, 'targetId' => $article, 'order' => 1]);
}
tInsert($pdo, 'relation', ['fieldId' => $field[1]['verweis'], 'fieldname' => 'verweis', 'postId' => $article, 'targetId' => $page, 'order' => 1]);

/* Hilfen: Abrufe, Formulare, Fehler auslösen */

// Ein Browser mit eigener Anmeldung. $defer: Anfrage nur vorbereiten (für gleichzeitige Anfragen)
$browser = function(string $url): callable { $curl = curl_init(); return function(string $path, ?array $post = null, ?array $json = null, string $method = 'GET', bool $defer = false) use ( $curl, $url ): array|CurlHandle
{
    curl_reset($curl);
    curl_setopt_array($curl, [CURLOPT_URL => $url .'admin/'. $path, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 60, CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0) Chrome/140']);
    if( $post !== null ) {
        curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($post)]);
    }
    if( $json !== null ) {
        curl_setopt_array($curl, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_POSTFIELDS => json_encode($json), CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
    }
    if( $defer ) {
        return $curl;
    }
    $response = (string)curl_exec($curl);
    $size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    preg_match('/^Location: (.*)$/mi', substr($response, 0, $size), $m);
    return ['code' => curl_getinfo($curl, CURLINFO_RESPONSE_CODE), 'html' => substr($response, $size), 'location' => trim($m[1] ?? ''), 'headers' => substr($response, 0, $size)];
}; };
$request = $browser($url);

// Alle Formulare einer Seite mit den Werten, die ein Browser abschicken würde
$forms = function(string $html): array
{
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="utf-8"?>'. $html);
    $xpath = new DOMXPath($document);
    $forms = [];
    foreach( $document->getElementsByTagName('form') as $form )
    {
        $pairs = [];
        foreach( $xpath->query('.//input|.//textarea|.//select', $form) as $element )
        {
            $name = $element->getAttribute('name');
            $type = $element->getAttribute('type');
            if( $name === '' || $element->hasAttribute('disabled') || in_array($type, ['file', 'submit', 'button']) || ( in_array($type, ['checkbox', 'radio']) && !$element->hasAttribute('checked') ) ) {
                continue;
            }
            $values = match( $element->nodeName ) {
                'textarea' => [$element->textContent],
                'select'   => array_map(fn($option) => $option->getAttribute('value'), iterator_to_array($xpath->query('.//option[@selected]', $element))),
                default    => [$element->hasAttribute('value') ? $element->getAttribute('value') : ( $type === 'checkbox' ? 'on' : '' )],
            };
            foreach( $values as $value ) {
                $pairs[] = urlencode($name) .'='. urlencode($value);
            }
        }
        parse_str(implode('&', $pairs), $forms[]);
    }
    return $forms;
};
$form = function(string $html, string $key) use ( $forms ): ?array {
    foreach( $forms($html) as $values ) {
        if( isset($values[$key]) ) {
            return $values;
        }
    }
    return null;
};
$shows = fn(array $response, string $text) => str_contains(html_entity_decode($response['html'], ENT_QUOTES | ENT_HTML5, 'UTF-8'), $text);
$brief = fn(array $response) => $response['code'] .' '. $response['location'] .' '. mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags(stristr($response['html'], 'class="error') ?: $response['html']))), 0, 250);

$snapshot = function() use ( $pdo ): array {
    $tables = [];
    foreach( ['posts', 'content', 'relation', 'post_checkout', 'approval_request', 'approval_decision', 'post_version'] as $table ) {
        $tables[$table] = $pdo->query("SELECT * FROM `cube_$table` ORDER BY `id`")->fetchAll();
    }
    return $tables;
};

// Aktion ausführen, während die Datenbank einen bestimmten Schreibbefehl ablehnt. Danach muss alles unverändert sein.
$failing = function(string $label, string $table, string $event, callable $action, int $code, string $message, string $condition = 'TRUE') use ( $pdo, $snapshot, $shows, $brief ): array
{
    $before = $snapshot();
    $errors = count(preg_grep('/TESTFEHLER/', @file(T_WORK .'php.log') ?: []));
    $pdo->exec("CREATE TRIGGER `testfehler` BEFORE $event ON `cube_$table` FOR EACH ROW BEGIN IF $condition THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'; END IF; END");
    $response = $action();
    $pdo->exec('DROP TRIGGER `testfehler`');
    $triggered = count(preg_grep('/TESTFEHLER/', @file(T_WORK .'php.log') ?: [])) > $errors;

    tCheck("$label: Fehler wird gemeldet", $triggered && $response['code'] === $code && $shows($response, $message), ( $triggered ? '' : 'nicht ausgelöst, ' ) . $brief($response));
    $after = $snapshot();
    tCheck("$label: nichts gespeichert", $after === $before, array_keys(array_filter($after, fn($rows, $table) => $rows !== $before[$table], ARRAY_FILTER_USE_BOTH)));
    return $response;
};

/* 1. Anmeldung */

$signIn = function(callable $request, string $email) use ( $form, $password ): array {
    $login = $form($request('')['html'], 'loginToken') ?? [];
    foreach( $login as $key => $value ) {
        if( preg_match('/mail/i', $key) ) {
            $login[$key] = $email;
        }
        elseif( preg_match('/pass/i', $key) ) {
            $login[$key] = $password;
        }
    }
    return $request('', ['submitForm' => 1] + $login);
};
$response = $signIn($request, $email);
tCheck('Anmeldung', $response['code'] === 302, $brief($response));

/* Werte im Formular, Aktionen, API */

$title = $field[1]['title'];
$set = function(array &$fields, int $fieldId, string $value): void {
    if( is_array($fields[$fieldId] ?? null) ) {
        $fields[$fieldId]['content'] = $value;
    } else {
        $fields[$fieldId] = $value;
    }
};
$contains = fn(?array $values, int|string $postId, int $fieldId, string $text) => str_contains(json_encode($values['content'][$postId][$fieldId] ?? '', JSON_UNESCAPED_UNICODE), $text);

// Schaltfläche auf der Beitragsseite: checkout, checkin, discard, approve, reject, return
$action = function(int $postId, string $name, array $extra = []) use ( $request, $forms ): array {
    foreach( $forms($request("content/?id=$postId")['html']) as $values ) {
        if( isset($values['hash'], $values['id']) && ( ( $values['approvalAction'] ?? null ) === $name || ( in_array($name, ['approve', 'reject', 'return']) && array_key_exists('approvalComment', $values) ) ) ) {
            return $request("content/?id=$postId", $extra + ['approvalAction' => $name] + $values);
        }
    }
    return ['code' => 0, 'html' => "Schaltfläche $name fehlt", 'location' => ''];
};
$api = fn(string $method, string $query, array $data) => $request("api/v2/post.php$query", null, $data, $method);
