<?php

/* Beitragsarten und Medien-Ordner: speichern, Standardfelder, Eltern und Tiefe, Papierkorb samt Beiträgen, Verweisen und Dateien, Rechte, Suche, Datenbankfehler */

// Beide Bereiche nutzen denselben Code, deshalb gelten alle Prüfungen für beide. Aufruf: containers.php [content|media],
// ohne Angabe nacheinander beide. run.php startet sie gleichzeitig. Das Aussehen der Seiten prüft containerpages.php.
include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include $site .'admin/function/function.cbFormHash.php';

/* Beispieldaten und Hilfen */

// Symbole zur Auswahl (site_setup.php kopiert den Ordner img nicht)
@mkdir($site .'admin/img/icon', 0777, true);
foreach( ['folder', 'photo'] as $icon ) {
    copy(T_ROOT ."admin/img/icon/$icon.svg", $site ."admin/img/icon/$icon.svg");
}

$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent']);
$ends = fn(array $response, string $path) => $response['code'] === 302 && str_ends_with($response['location'], "/admin/$path");
$row = fn(int $id) => $pdo->query("SELECT * FROM `cube_content_container` WHERE `id` = $id")->fetch() ?: [];
$exists = fn(string $table, int $id) => (bool)$one("SELECT COUNT(*) FROM `cube_$table` WHERE `id` = $id");
$all = fn() => array_map(fn($table) => $pdo->query("SELECT * FROM `cube_$table` ORDER BY `id`")->fetchAll(), array_combine($tables = ['content_container', 'fields', 'posts', 'content', 'relation', 'job', 'role_workflow', 'template'], $tables));
$hasFile = function(string $file) use ( $site ): bool {
    clearstatcache();
    return is_file("{$site}media/$file");
};
$addFile = function(string $file) use ( $site ): string {
    @mkdir(dirname("{$site}media/$file"), 0777, true);
    file_put_contents("{$site}media/$file", 'x');
    return $file;
};

$account = ['verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'lastname' => 'Test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1];
$ugcOf = [spl_object_id($request) => (int)$ugcId];

$person = function(string $name, array $rights) use ( $pdo, $clientId, $account, $browser, $url, $signIn, &$ugcOf ): callable {
    $role = tInsert($pdo, 'role', $rights + ['clientId' => $clientId, 'name' => "Rolle $name"]);
    $group = tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => "Gruppe $name", 'roleId' => $role]);
    $user = tInsert($pdo, 'user', $account + ['email' => "$name@example.test", 'firstname' => $name]);
    $ugc = tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
    $request = $browser($url);
    $ugcOf[spl_object_id($request)] = $ugc;
    tCheck("Anmeldung $name", $signIn($request, "$name@example.test")['code'] === 302);
    return $request;
};

$super = $browser($url);
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
$signIn($super, 'super@example.test');

$fail = function(string $event, string $table, callable $do, string $when = 'TRUE') use ( $pdo ): array {
    $pdo->exec("CREATE TRIGGER `testfehler` BEFORE $event ON `cube_$table` FOR EACH ROW BEGIN IF $when THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'TESTFEHLER'; END IF; END");
    $response = $do();
    $pdo->exec('DROP TRIGGER `testfehler`');
    return $response;
};

$rows = function(string $html): array {
    preg_match_all('~data-item-id="(\d+)"~', $html, $m);
    return array_map('intval', $m[1]);
};

$otherWorkflow = tInsert($pdo, 'workflow', ['clientId' => $clientId, 'name' => 'Anderer']);
$noWorkflow = [
    'Workflow im Papierkorb' => tInsert($pdo, 'workflow', ['clientId' => $clientId, 'name' => 'Gelöscht', 'deleted' => 1]),
    'Workflow eines anderen Mandanten' => tInsert($pdo, 'workflow', ['clientId' => $second, 'name' => 'Fremd'])
];

// Texte je Bereich: Adresse, Name der Angaben im Formular, Typ des anderen Bereichs, Rechte, Meldungen
$types = [
    'content' => ['settingsContent', 'contentContainer', 'media', 'adminContent', 'Die Beitragsart', 'eine Beitragsart', 'alle untergeordneten Beitragsarten', 'Beitragsarten im Papierkorb'],
    'media'   => ['settingsMedia', 'mediaContainer', 'content', 'adminMedia', 'Der Medien-Ordner', 'einen Medien-Ordner', 'alle untergeordneten Medien-Ordner', 'Medien-Ordner im Papierkorb']
];

foreach( isset($types[$argv[1] ?? '']) ? [$argv[1] => $types[$argv[1]]] : $types as $type => [$zone, $key, $otherType, $right, $the, $one1, $children, $inTrash] )
{
    $check = fn(string $name, bool $ok, mixed $info = null) => tCheck("$type: $name", $ok, $info);

    $add = fn(string $name, array $data = []) => tInsert($pdo, 'content_container', $data + ['clientId' => $clientId, 'type' => $type, 'name' => $name, 'depth' => 1, 'itemsPerPage' => 25, 'sort' => 'title', 'order' => 'asc', 'visibility' => 'visible']);
    $newId = fn(array $response) => preg_match("~/$zone/\?id=(\d+)$~", $response['location'], $m) ? (int)$m[1] : 0;

    // Gültigen Formular-Hash selbst berechnen. Damit lässt sich auch abschicken, wofür es keinen Knopf und keine Maske gibt.
    $sign = function(callable $as, string $action, ?int $id) use ( &$ugcOf, $one, $zone ): array {
        $ugc = $ugcOf[spl_object_id($as)];
        $_SESSION['sessionId'] = $one("SELECT `session` FROM `cube_user_group_client` WHERE `id` = $ugc");
        $id = $id === null ? null : (string)$id;
        return ( $id === null ? [] : ['id' => $id] ) + ['hash' => cbFormHash($zone, $action, $id, $ugc), 'submitForm' => '1'];
    };

    // Maske öffnen, einzelne Angaben ändern und abschicken
    $save = function(callable $browse, ?int $id, array $values, array $extra = []) use ( $form, $sign, $zone, $key ): array {
        $path = $id ? "$zone/?action=edit&id=$id" : "$zone/?action=new";
        $post = $form($browse($path)['html'], 'submitForm');
        if( !isset($post[$key]) ) {
            $post = $sign($browse, $id ? 'edit' : 'new', $id) + [$key => ['name' => 'Ohne Maske']];
        }
        $post[$key] = array_replace($post[$key], $values);
        return $browse($path, array_replace($post, $extra));
    };

    // Aktion abschicken, für "clear" ohne ID
    $press = fn(callable $as, ?int $id, string $action) => $as($action === 'recover' ? "$zone/?id=$id" : "$zone/?action=$action", ( $action === 'recover' ? ['recover' => '1'] : [] ) + $sign($as, $action, $id));

    // Meldung auf der Seite oder auf der, zu der sie weiterleitet
    $tells = fn(array $response, string $text) => $shows($response['code'] === 302 ? $request(substr($response['location'], strlen("{$url}admin/"))) : $response, $text);

    /* 1. Speichern: jede Angabe landet in ihrer Spalte */

    $parent = $add('Eltern');
    $values = ['name' => 'Alles "<b>"', 'comment' => "Zeile 1\nZeile 2", 'itemsPerPage' => '50', 'sort' => 'createdBy', 'order' => 'desc', 'visibility' => 'visible', 'parent' => (string)$parent, 'defaultWorkflow' => (string)$workflow, 'checkout' => '1',
        'cachedrop' => 'optional', 'icon' => 'folder.svg', 'export' => ['csv', 'json', 'xml'], 'versionControl' => 'optional', 'versionControlDefault' => 'new', 'maxVersions' => '25', 'trash' => 'enabled', 'recoverable' => '15'];
    $expected = ['parentId' => $parent, 'depth' => 2, 'clientId' => $clientId, 'type' => $type, 'name' => 'Alles "<b>"', 'itemsPerPage' => 50, 'sort' => 'createdBy', 'order' => 'desc', 'visibility' => 'visible',
        'defaultWorkflow' => $workflow, 'checkout' => $type === 'content' ? 1 : null, 'cachedrop' => 'optional', 'icon' => 'folder.svg', 'export' => 'json', 'defaultTemplate' => null, 'overviewColumns' => null,
        'versionControl' => 'optional', 'versionControlDefault' => 'new', 'maxVersions' => '25', 'trash' => 'enabled', 'recoverable' => 15, 'version' => 1, 'createdBy' => $ugcId, 'changed' => null, 'deleted' => null];

    $response = $save($request, null, $values);
    $id = $newId($response);
    $differences = array_filter($expected, fn($value, $key) => ( $row($id)[$key] ?? null ) != $value, ARRAY_FILTER_USE_BOTH);
    $check('Neu: alle Angaben gespeichert', $id > 0 && !$differences && preg_replace('/\R/', "\n", $row($id)['comment']) === $values['comment'], $differences ?: $brief($response));

    // Standardfelder: jede Spalte, die nicht leer ist
    $text = ['view' => 1, 'edit' => 1, 'width' => 100, 'widthUnit' => 'percent', 'height' => 1, 'heightUnit' => 'line'];
    $date = ['view' => 1, 'edit' => 1, 'time' => 1];
    $fields = [
        'title'       => ['type' => 'text'] + $text,
        'parent'      => ['type' => 'link', 'view' => 1, 'edit' => 1, 'widthUnit' => 'px', 'heightUnit' => 'line', 'mode' => 'select', 'emptyOption' => 1, 'containers' => "[$id]"],
        'cachedrop'   => ['type' => 'checkbox', 'view' => 1, 'edit' => 1],
        'changed'     => ['type' => 'date', 'readonly' => 1] + $date,
        'changedBy'   => ['type' => 'text', 'readonly' => 1] + $text,
        'created'     => ['type' => 'date', 'readonly' => 1] + $date,
        'createdBy'   => ['type' => 'text', 'readonly' => 1] + $text,
        'onlinedate'  => ['type' => 'date'] + $date,
        'offlinedate' => ['type' => 'date'] + $date,
        'template'    => ['type' => 'select', 'view' => 1, 'edit' => 1, 'time' => 1, 'mode' => 'select', 'emptyOption' => 1],
        'workflow'    => ['type' => 'select', 'view' => 1, 'edit' => 1, 'time' => 1, 'mode' => 'select'],
        'url'         => ['type' => 'text', 'notEmpty' => 1, 'unique' => 1] + $text
    ] + ( $type === 'content' ? [] : [
        'file'        => ['type' => 'upload', 'view' => 1, 'edit' => 1, 'notEmpty' => 1],
        'preview'     => ['type' => 'thumbnail', 'view' => 1, 'width' => 900, 'height' => 900, 'notEmpty' => 1, 'filetypeAllowed' => 'jpg, jpeg, gif, png, webp', 'filetype' => 'jpg', 'mode' => 'scale', 'keepRatio' => 1, 'quality' => 80, 'background' => '#000000',
            'targetField' => (int)$one("SELECT `id` FROM `cube_fields` WHERE `containerId` = $id AND `fieldname` = 'file'")]
    ] );
    $defaults = array_column($pdo->query("SHOW COLUMNS FROM `cube_fields`")->fetchAll(), 'Default', 'Field');
    $stored = $pdo->query("SELECT * FROM `cube_fields` WHERE `containerId` = $id ORDER BY `id`")->fetchAll();
    $check('Neu: Standardfelder in dieser Reihenfolge', array_column($stored, 'fieldname') === array_keys($fields), array_column($stored, 'fieldname'));
    foreach( $stored as $field1 ) {
        $wanted = ( $fields[$field1['fieldname']] ?? [] ) + ['clientId' => $clientId, 'containerId' => $id, 'createdBy' => $ugcId];
        $wrong = array_filter($field1, fn($value, $column) => !in_array($column, ['id', 'created', 'fieldname', 'label']) && $value != ( array_key_exists($column, $wanted) ? $wanted[$column] : ( in_array($value, [null, $defaults[$column]]) ? $value : null ) ), ARRAY_FILTER_USE_BOTH);
        $check("Neu: Feld {$field1['fieldname']}", !$wrong && $field1['label'] != '' && $field1['created'] !== null, $wrong);
    }
    $structure = json_decode($row($id)['structure'] ?? '', true);
    $tab = (string)array_key_first($structure['tabs'] ?? []);
    $check('Neu: Struktur mit einem leeren Tab', strlen($tab) === 10 && $structure === ['tabs' => [$tab => 'Allgemein'], 'fieldsets' => [$tab => ['rows' => []]]], $structure);

    $before = $row($id);
    $response = $save($request, $id, []);
    $changes = array_flip(['changed', 'changedBy']);
    $check('Unverändert gespeichert: Version bleibt', $newId($response) === $id && array_diff_key($row($id), $changes) == array_diff_key($before, $changes) && $row($id)['changedBy'] == $ugcId, $brief($response));

    // Templates zur Auswahl als Standard
    $templateId = tInsert($pdo, 'template', ['clientId' => $clientId, 'containerId' => $templates, 'type' => 'code', 'random' => 'r', 'filename' => "standard_$type", 'label' => 'Standard', 'default' => "[$id]"]);
    foreach( ['name' => 'Anders', 'comment' => 'Neu', 'itemsPerPage' => '10', 'sort' => 'id', 'order' => 'asc', 'visibility' => 'hidden', 'defaultWorkflow' => (string)$otherWorkflow, 'cachedrop' => 'forced', 'icon' => 'photo.svg', 'export' => [],
        'defaultTemplate' => (string)$templateId, 'versionControl' => 'forced', 'versionControlDefault' => 'keep', 'maxVersions' => '100', 'recoverable' => '1'] + ( $type === 'content' ? ['checkout' => '0'] : [] ) as $name => $value ) {
        $version = $row($id)['version'];
        $save($request, $id, [$name => $value]);
        $check("Nur $name geändert: gespeichert, Version steigt", $row($id)['version'] == $version + 1 && $row($id)[$name] == ( in_array($value, [[], '0'], true) ? null : $value ), $row($id)[$name]);
    }
    $check('Struktur und Felder bleiben beim Bearbeiten', $row($id)['structure'] === $before['structure'] && $pdo->query("SELECT * FROM `cube_fields` WHERE `containerId` = $id ORDER BY `id`")->fetchAll() == $stored);

    $save($request, $id, ['trash' => 'disabled', 'defaultWorkflow' => '0', 'defaultTemplate' => '0', 'cachedrop' => 'never', 'icon' => '0']);
    $is = $row($id);
    $check('Angaben entfernt', [$is['trash'], $is['recoverable'], $is['defaultWorkflow'], $is['defaultTemplate'], $is['cachedrop'], $is['icon']] === ['disabled', null, null, null, null, null], $is);

    /* 2. Eingabefehler */

    foreach( [
        'Name leer'            => [['name' => ''], 'Der Name darf nicht leer sein.'],
        'Name nur Leerzeichen' => [['name' => '   '], 'Der Name darf nicht leer sein.'],
        'Name zu lang'         => [['name' => str_repeat('x', 201)], 'Name darf max. 200 Zeichen haben.'],
        'Kommentar zu lang'    => [['name' => 'Neu', 'comment' => str_repeat('x', 1001)], 'max. 1000 Zeichen haben.'],
    ] as $label => [$wrong, $message] )
    {
        $before = $all();
        $responses = [$save($request, null, $wrong), $save($request, $id, $wrong)];
        $kept = $form($responses[0]['html'], 'submitForm')[$key]['name'] ?? null;
        $check("$label: Meldung bei neu und bearbeiten, nichts gespeichert", $shows($responses[0], $message) && $shows($responses[1], $message) && $all() === $before && $kept === $wrong['name'], $brief($responses[0]) .' | '. $brief($responses[1]));
    }

    $save($request, $id, ['name' => 'Eltern']);
    $check('Gleiche Namen sind erlaubt', $row($id)['name'] === 'Eltern' && $row($parent)['name'] === 'Eltern');

    $foreignParent = tInsert($pdo, 'content_container', ['clientId' => $clientId, 'type' => $otherType, 'name' => 'Anderer Bereich', 'depth' => 1]);
    $save($request, $id, ['itemsPerPage' => '7', 'sort' => 'password', 'order' => 'x', 'visibility' => 'x', 'parent' => (string)$foreignParent, 'defaultWorkflow' => '999999', 'defaultTemplate' => (string)$template, 'cachedrop' => 'x', 'icon' => '../config.svg',
        'export' => ['xml', 'json'], 'versionControl' => 'x', 'versionControlDefault' => 'x', 'maxVersions' => '7', 'trash' => 'enabled', 'recoverable' => '3', 'checkout' => 'x']);
    $is = $row($id);
    $check('Unerlaubte Werte: Standard gilt', [$is['itemsPerPage'], $is['sort'], $is['order'], $is['visibility'], $is['parentId'], $is['defaultWorkflow'], $is['defaultTemplate'], $is['cachedrop'], $is['icon'], $is['export'], $is['versionControl'], $is['versionControlDefault'], $is['maxVersions'], $is['trash'], $is['recoverable'], $is['checkout']]
        == [25, 'id', 'asc', 'visible', null, null, null, null, null, 'json', 'disabled', 'keep', '10', 'enabled', null, null], $is);

    foreach( $noWorkflow as $label => $workflowId ) {
        $save($request, $id, ['defaultWorkflow' => (string)$workflowId]);
        $check("$label ist nicht wählbar", $row($id)['defaultWorkflow'] === null);
    }

    $before = $all();
    $responses = [$save($request, $id, ['name' => 'Fremd'], ['hash' => 'x']), $save($request, $id, ['name' => 'Fremd'], ['id' => (string)$parent]), $save($request, null, ['name' => 'Fremd'], ['hash' => 'x'])];
    $check('Falscher Hash oder andere ID im Formular', array_column($responses, 'code') === [302, 302, 302] && $all() === $before);

    /* 3. Baum: Eltern und Tiefe */

    $a = $newId($save($request, null, ['name' => 'A']));
    $b = $newId($save($request, null, ['name' => 'B', 'parent' => (string)$a]));
    $c = $newId($save($request, null, ['name' => 'C', 'parent' => (string)$b]));
    $depth = fn() => [$row($a)['depth'], $row($b)['depth'], $row($c)['depth']];
    $check('Tiefe neuer Container', $depth() == [1, 2, 3], $depth());

    $save($request, $a, ['parent' => (string)$parent]);
    $check('Verschieben: Tiefe darunter folgt', $depth() == [2, 3, 4], $depth());

    $save($request, $b, ['parent' => '0']);
    $check('Zurück auf die oberste Ebene', $depth() == [2, 1, 2] && $row($b)['parentId'] === null, $depth());

    $save($request, $b, ['parent' => (string)$c]);
    $save($request, $c, ['parent' => (string)$c]);
    $check('Nicht unter sich selbst oder einen Container darunter', $row($b)['parentId'] === null && $row($c)['parentId'] === null, [$row($b)['parentId'], $row($c)['parentId']]);
    $save($request, $c, ['parent' => (string)$b]);

    /* 4. Papierkorb */

    $before = $all();
    $response = $press($request, $b, 'delete');
    $check('Mit Containern darunter nicht löschbar', $all() === $before && $tells($response, "$children gelöscht sind."), $brief($response));

    $response = $press($request, $c, 'delete');
    $check('In den Papierkorb', $row($c)['deleted'] == 1 && $row($c)['changedBy'] == $ugcId && $ends($response, "$zone/"), $brief($response));

    $version = $row($c)['version'];
    $response = $press($request, $c, 'recover');
    $check('Wiederherstellen: verborgen, Version steigt', $row($c)['deleted'] === null && $row($c)['parentId'] == $b && $row($c)['version'] == $version + 1 && $row($c)['visibility'] === 'hidden' && $newId($response) === $c, $brief($response));

    $press($request, $c, 'delete');
    $same = $add('C');
    $response = $press($request, $c, 'recover');
    $check('Wiederherstellen: Name inzwischen vergeben', $shows($response, "Es gibt bereits $one1 mit diesem Name.") && $row($c)['deleted'] == 1, $brief($response));
    $pdo->exec("UPDATE `cube_content_container` SET `type` = '$otherType' WHERE `id` = $same");
    $press($request, $c, 'recover');
    $check('Wiederherstellen: Name im anderen Bereich stört nicht', $row($c)['deleted'] === null);
    $pdo->exec("DELETE FROM `cube_content_container` WHERE `id` = $same");
    $press($request, $c, 'delete');

    $press($request, $b, 'delete');
    $response = $press($request, $c, 'recover');
    $check('Wiederherstellen: Eltern-Ordner im Papierkorb', $shows($response, 'Stelle zuerst den Eltern-Ordner wieder her.') && $row($c)['deleted'] == 1, $brief($response));

    $before = $all();
    $response = $press($request, $b, 'deleteFinal');
    $check('Endgültig löschen: nicht mit Containern darunter im Papierkorb', $all() === $before && $tells($response, "Das gilt auch für $inTrash."), $brief($response));
    $press($request, $a, 'deleteFinal');
    $check('Endgültig löschen: nur aus dem Papierkorb', $all() === $before);

    // Alles, was an einem Container hängt: Beiträge, Dateien, Aufträge, Workflows der Rollen, Verweise in Feldern und Abfragen
    $fill = function(int $container) use ( $pdo, $clientId, $ugcId, $workflow, $templates, $field, $page, $a, $addFile, $type ): array {
        $post = tInsert($pdo, 'posts', ['clientId' => $clientId, 'containerId' => $container, 'title' => 'Beitrag', 'workflow' => 'active', 'createdBy' => $ugcId]);
        $upload = tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => $container, 'type' => 'upload', 'fieldname' => 'datei', 'label' => 'Datei']);
        $thumbnail = tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => $container, 'type' => 'thumbnail', 'fieldname' => 'bild', 'label' => 'Bild', 'targetField' => $upload, 'watermarkFile' => $mark = $addFile("$type/zeichen$container.png")]);
        $content = tInsert($pdo, 'content', ['clientId' => $clientId, 'containerId' => $container, 'postId' => $post, 'fieldId' => $upload, 'fieldname' => 'datei', 'type' => 'upload', 'content' => $file = $addFile("$type/datei$container.pdf")]);
        $link = tInsert($pdo, 'fields', ['clientId' => $clientId, 'containerId' => 3, 'type' => 'link', 'fieldname' => "link$container", 'label' => 'Link', 'mode' => 'lookup', 'containers' => json_encode([(string)$container, (string)$a]), 'targetField' => $upload]);
        return [
            'gone' => ['posts' => $post, 'fields' => $upload, 'content' => $content,
                'job' => tInsert($pdo, 'job', ['clientId' => $clientId, 'containerId' => $container, 'fieldId' => $thumbnail]),
                'relation' => tInsert($pdo, 'relation', ['fieldId' => $link, 'fieldname' => "link$container", 'postId' => $page, 'targetId' => $post, 'order' => 1]),
                'role_workflow' => tInsert($pdo, 'role_workflow', ['roleId' => tInsert($pdo, 'role', ['clientId' => $clientId, 'name' => 'Rolle']), 'containerId' => $container, 'workflowId' => $workflow])],
            'files' => [$mark, $file],
            'link' => $link,
            'query' => tInsert($pdo, 'template', ['clientId' => $clientId, 'containerId' => $templates, 'type' => 'query', 'filename' => "abfrage$container", 'label' => 'Abfrage', 'containers' => json_encode([$container])])
        ];
    };
    $left = fn(array $data) => array_keys(array_filter($data['gone'], fn($id, $table) => $exists($table, $id), ARRAY_FILTER_USE_BOTH));

    $data = $fill($c);
    $other = $fill($a);
    $response = $press($request, $c, 'deleteFinal');
    $check('Endgültig löschen: Container samt Inhalt', !$row($c) && !$left($data) && $ends($response, "$zone/?action=trash"), [$brief($response), $left($data)]);
    $check('Endgültig löschen: Dateien weg', !array_filter($data['files'], $hasFile));
    $linkRow = $pdo->query("SELECT `containers`, `targetField` FROM `cube_fields` WHERE `id` = {$data['link']}")->fetch();
    $check('Endgültig löschen: Verweise in Feldern und Abfragen entfernt', $linkRow === ['containers' => "[\"$a\"]", 'targetField' => null] && $one("SELECT `containers` FROM `cube_template` WHERE `id` = {$data['query']}") === null, $linkRow);
    $check('Andere Container bleiben', $left($other) === array_keys($other['gone']) && count(array_filter($other['files'], $hasFile)) === 2);

    // Papierkorb leeren: B hat einen Container darunter, der nicht im Papierkorb liegt, und bleibt deshalb, samt dem darüber
    $grand = $add('Ganz oben', ['deleted' => 1]);
    $pdo->exec("UPDATE `cube_content_container` SET `parentId` = $grand WHERE `id` = $b");
    $live = $add('Lebt noch', ['parentId' => $b]);
    $pair = [$add('Papierkorb oben', ['deleted' => 1])];
    $pair[] = $add('Papierkorb unten', ['deleted' => 1, 'parentId' => $pair[0]]);
    $foreign = $add('Papierkorb fremd', ['clientId' => $second, 'deleted' => 1]);
    $area = $add('Papierkorb anderer Bereich', ['type' => $otherType, 'deleted' => 1]);
    $data = $fill($pair[1]);
    $response = $press($request, null, 'clear');
    $check('Papierkorb leeren: Container samt Inhalt', !$row($pair[0]) && !$row($pair[1]) && !$left($data) && !array_filter($data['files'], $hasFile) && $ends($response, "$zone/"), $brief($response));
    $check('Papierkorb leeren: Container über einem aktiven, andere Bereiche und Mandanten bleiben', $row($grand) && $row($b) && $row($live)['parentId'] == $b && $row($foreign) && $row($area) && $left($other) === array_keys($other['gone']));

    /* 5. Rechte je Aktion */

    $people = [
        'neu'    => $person("$type-neu", ["{$right}New" => 1]),
        'edit'   => $person("$type-edit", ["{$right}Edit" => 1]),
        'loesch' => $person("$type-loesch", ["{$right}Delete" => 1]),
        'nichts' => $person("$type-nichts", ['adminGroupEdit' => 1, 'admin'. ucfirst($otherType) .'Edit' => 1, "{$type}View" => json_encode([(string)$a]), "{$type}Edit" => json_encode([(string)$a])]),
    ];

    foreach( ['neu' => ['new', 'recover'], 'edit' => ['edit'], 'loesch' => ['delete', 'deleteFinal', 'clear'], 'nichts' => []] as $name => $allowed )
    {
        $browse = $people[$name];
        $live = $add("Ziel $name");
        $dead = $add("Papierkorb $name", ['deleted' => 1]);
        $tries = [
            'new'         => fn() => $newId($save($browse, null, ['name' => "Neu von $name"])) > 0,
            'edit'        => fn() => $newId($save($browse, $live, ['comment' => 'x'])) > 0 && $row($live)['comment'] === 'x',
            'delete'      => fn() => [$press($browse, $live, 'delete'), $row($live)['deleted'] == 1][1],
            'recover'     => fn() => [$press($browse, $dead, 'recover'), $row($dead)['deleted'] === null][1],
            'deleteFinal' => fn() => [$pdo->exec("UPDATE `cube_content_container` SET `deleted` = 1 WHERE `id` = $dead"), $press($browse, $dead, 'deleteFinal'), !$row($dead)][2],
            'clear'       => fn() => [$more = $add("Leeren $name", ['deleted' => 1]), $press($browse, null, 'clear'), !$row($more)][2],
        ];
        $done = array_keys(array_filter($tries, fn($try) => $try()));
        sort($done);
        sort($allowed);
        $check("Benutzer $name: ". ( implode(', ', $allowed) ?: 'gar nichts' ), $done === $allowed, $done);
        $pdo->exec("DELETE FROM `cube_content_container` WHERE `deleted` = 1 AND `name` LIKE '%$name'");
    }

    foreach( ['einen anderen Mandanten' => $add('Fremd', ['clientId' => $second]), 'den anderen Bereich' => $foreignParent] as $label => $foreign ) {
        $before = $all();
        $press($request, $foreign, 'delete');
        $save($request, $foreign, ['name' => 'Meiner']);
        $check("Auch ein Admin ändert hier nicht $label", $all() === $before && $ends($request("$zone/?id=$foreign"), 'dashboard/'));
    }
    $check('Superadmins haben keinen Zugriff', $ends($super("$zone/"), 'dashboard/'));

    /* 6. Datenbankfehler: Meldung, nichts gespeichert, Eingaben bleiben */

    foreach( ['INSERT' => null, 'UPDATE' => $parent] as $event => $target )
    {
        $before = $all();
        $path = $target ? "$zone/?action=edit&id=$target" : "$zone/?action=new";
        $post = $form($request($path)['html'], 'submitForm');
        $post[$key]['name'] = 'Bleibt stehen';
        $response = $fail($event, 'content_container', fn() => $request($path, $post));
        $check("$event scheitert", $shows($response, 'konnte wegen eines technischen Fehlers nicht gespeichert werden.') && ( $form($response['html'], 'submitForm')[$key]['name'] ?? '' ) === 'Bleibt stehen' && $all() === $before, $brief($response));
    }

    // Scheitert erst eines der Standardfelder, entsteht auch kein Container
    $before = $all();
    $response = $fail('INSERT', 'fields', fn() => $save($request, null, ['name' => 'Halb']), "NEW.`fieldname` = '". ( $type === 'media' ? 'preview' : 'url' ) ."'");
    $check('Neu: alles oder nichts', $shows($response, 'technischen Fehlers') && $all() === $before, $brief($response));

    $top = $add('Umzug', ['depth' => 1]);
    $below = $add('Umzug unten', ['parentId' => $top, 'depth' => 2]);
    $before = $all();
    $response = $fail('UPDATE', 'content_container', fn() => $save($request, $top, ['parent' => (string)$parent]), "OLD.`id` = $below");
    $check('Umzug: alles oder nichts', $shows($response, 'technischen Fehlers') && $all() === $before, $brief($response));

    $data = $fill($below);
    $before = $all();
    $response = $fail('UPDATE', 'content_container', fn() => $press($request, $below, 'delete'));
    $check('Löschen scheitert: Meldung', $all() === $before && $tells($response, "$the konnte wegen eines technischen Fehlers nicht gelöscht werden."), $brief($response));

    $pdo->exec("UPDATE `cube_content_container` SET `deleted` = 1 WHERE `id` = $below");
    $before = $all();
    $response = $fail('DELETE', 'content_container', fn() => $press($request, $below, 'deleteFinal'));
    $check('Endgültig löschen scheitert: Inhalt, Dateien und Verweise bleiben', $all() === $before && count(array_filter($data['files'], $hasFile)) === 2 && $tells($response, 'nicht gelöscht werden.'), $brief($response));
    $response = $fail('DELETE', 'content_container', fn() => $press($request, null, 'clear'));
    $check('Papierkorb leeren scheitert: alles bleibt', $all() === $before && count(array_filter($data['files'], $hasFile)) === 2 && $tells($response, 'nicht geleert werden.'), $brief($response));
    $response = $fail('UPDATE', 'content_container', fn() => $press($request, $below, 'recover'));
    $check('Wiederherstellen scheitert: Meldung', $all() === $before && $tells($response, 'nicht wiederhergestellt werden.'), $brief($response));

    /* 7. Suche und Übersicht */

    // Alles Bisherige gehört jetzt dem anderen Mandanten
    $pdo->exec("UPDATE `cube_content_container` SET `clientId` = $second WHERE `type` = '$type'");
    $old = ['created' => '2026-03-04 05:06:07', 'createdBy' => $ugcId];
    $red = $add('Rot 100%', $old + ['comment' => 'a_b', 'trash' => 'enabled', 'visibility' => 'hidden', 'versionControl' => 'forced']);
    $blue = $add('Rot blau', ['parentId' => $red, 'depth' => 2, 'created' => '2026-03-04 23:59:59', 'itemsPerPage' => 50, 'cachedrop' => 'forced', 'defaultWorkflow' => $workflow]);
    $green = $add('Grün', ['created' => '2026-03-05 00:00:00', 'defaultTemplate' => $templateId, 'order' => 'desc']);
    $foreign = $add('Rot fremd', ['clientId' => $second]);
    $add('Rot anderer Bereich', ['type' => $otherType]);

    $found = function(array $sets) use ( $request, $rows, $zone ): array {
        $search = [];
        foreach( $sets as $s => $lines ) {
            foreach( $lines as $l => [$field, $operator, $value, $condition] ) {
                $search["abcde$s"]["fghij$l"] = ['condition' => $condition ?? 'include', 'field' => $field, 'operator' => $operator, 'value' => $value];
            }
        }
        $response = $request("$zone/?action=search", ['submitForm' => 1, 'search' => $search]);
        return $response['code'] === 302 ? $rows($request("$zone/?action=searchResult&sort=id&order=asc")['html']) : ['nicht abgeschickt'];
    };

    foreach( [
        'Name enthält'            => [[[['name', 'like', 'ot', null]]], [$red, $blue]],
        'Prozentzeichen wörtlich' => [[[['name', 'like', '%', null]]], [$red]],
        'Unterstrich wörtlich'    => [[[['comment', 'like', 'a_', null]]], [$red]],
        'enthalten in'            => [[[['name', 'in', 'Grün, Rot blau', null]]], [$blue, $green]],
        'ID größer gleich'        => [[[['id', 'greaterEqual', (string)$blue, null]]], [$blue, $green]],
        'Sichtbarkeit'            => [[[['visibility', 'equal', 'hidden', null]]], [$red]],
        'Papierkorb'              => [[[['trash', 'equal', 'enabled', null]]], [$red]],
        'Versionierung'           => [[[['versionControl', 'equal', 'forced', null]]], [$red]],
        'Cache leeren'            => [[[['cachedrop', 'equal', 'forced', null]]], [$blue]],
        'Einträge pro Seite'      => [[[['itemsPerPage', 'equal', '50', null]]], [$blue]],
        'Reihenfolge'             => [[[['order', 'equal', 'desc', null]]], [$green]],
        'Standard-Workflow'       => [[[['defaultWorkflow', 'equal', (string)$workflow, null]]], [$blue]],
        'Standard-Template'       => [[[['defaultTemplate', 'equal', (string)$templateId, null]]], [$green]],
        'Datum ist der ganze Tag' => [[[['created', 'equal', ['date' => '2026-03-04', 'time' => ''], null]]], [$red, $blue]],
        'erstellt von'            => [[[['createdBy', 'equal', (string)$ugcId, null]]], [$red]],
        'ausschließen'            => [[[['comment', 'like', 'a', 'exclude']]], [$blue, $green]],
        'zwei Blöcke: und'        => [[[['name', 'like', 'Rot', null]], [['name', 'like', 'blau', null]]], [$blue]],
        'zwei Zeilen: oder'       => [[[['name', 'like', 'Grün', null], ['name', 'like', 'blau', null]]], [$blue, $green]],
        'versuchtes SQL'          => [[[['name', 'equal', "' OR 1=1 -- ", null]]], []],
    ] as $label => [$sets, $wanted] ) {
        $check("Suche: $label", ( $is = $found($sets) ) === $wanted, [$is, $wanted]);
    }

    $request("$zone/?action=resetSearch");
    $toggle = fn(int $id) => $request("ajax/ajax.php?action=toggleItem&area=$zone&set=open&id=$id")['html'];
    $check('Übersicht zeigt nur die oberste Ebene des Bereichs', ( $is = $rows($request("$zone/")['html']) ) === [$green, $red], $is);
    $check('Aufklappen liefert die Container darunter', $rows($toggle($red)) === [$blue] && $rows($request("$zone/")['html']) === [$green, $red, $blue]);
    $check('Container eines anderen Mandanten lässt sich nicht aufklappen', !$rows($toggle($foreign)));

    $pdo->exec("UPDATE `cube_content_container` SET `deleted` = 1 WHERE `id` = $red");
    $check('Liegt der Eltern-Ordner im Papierkorb, steht der Container darunter oben', ( $is = $rows($request("$zone/")['html']) ) === [$green, $blue], $is);
}

$log = tLog('/TESTFEHLER/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));

tDone();
