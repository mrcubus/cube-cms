<?php

/* Jede Seite des Backends im echten Browser öffnen: keine JavaScript-Fehler, jeder JavaScript-Block läuft */

// Damit keine Seite vergessen wird, melden sich in der Kopie jeder JavaScript-Block der PHP-Dateien und jeder Baustein aus
// admin/js/cb. Am Ende muss jeder davon mindestens einmal gelaufen sein. Ebenso muss jede Vorlage aus admin/tpl mindestens einmal benutzt worden
// sein. Ein neuer Baustein oder eine neue Vorlage ohne Seite in dieser Liste lässt den Test fehlschlagen.

include __DIR__ .'/click_setup.php';

// Mitschreiben, welche Vorlagen eine Seite benutzt
file_put_contents($site .'admin/include/config.php', '
register_shutdown_function(function() {
    file_put_contents('. var_export(T_WORK .'used.log', true) .', implode("\n", get_included_files()) ."\n", FILE_APPEND);
});', FILE_APPEND);

$blocks = [];
foreach( [...glob($site .'admin/tpl/*.php'), ...glob($site .'admin/tpl/*/*.php'), ...glob($site .'admin/function/*.php'), ...glob($site .'admin/*.php')] as $file ) {
    $code = preg_replace_callback('~<script(?: type="(?:module|text/javascript)")?>(?!</script>)~', function(array $m) use ( &$blocks, $file ): string {
        $name = basename($file);
        $number = count(preg_grep('/^'. preg_quote($name) .' /', $blocks)) + 1;
        $blocks[] = "$name $number";
        return "$m[0]console.debug(`Block $name $number`);";
    }, file_get_contents($file), -1, $found);
    if( $found ) {
        file_put_contents($file, $code);
    }
}

// Dasselbe für die Bausteine aus js/cb: Jeder muss auf mindestens einer Seite starten
foreach( glob($site .'admin/js/cb/*.js') as $file ) {
    $name = 'cb/'. basename($file);
    $code = preg_replace('~^export default (async )?function\([^\n]*\)\s*\{\R~m', "$0    console.debug('Block $name');\n", file_get_contents($file), -1, $found);
    if( $found ) {
        file_put_contents($file, $code);
    }
    // start.js selbst ist kein Baustein. Die Rückfragen einer Freigabe bedient clicksettings.php, die Auswahl der Änderungen clickgeneral.php
    if( !in_array($name, ['cb/start.js', 'cb/confirm.js', 'cb/noEnter.js', 'cb/changeTake.js']) ) {
        $blocks[] = $name;
    }
}

/* Beispieldaten: ein Container mit jedem Feldtyp, dazu je Bereich ein Eintrag */

$time = ['created' => '2026-01-02 03:04:05', 'createdBy' => $ugcId];
$own = ['clientId' => $clientId] + $time;
$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'visible'");
$pdo->exec('UPDATE `cube_content_container` SET `checkout` = NULL WHERE `id` = 1');
$media = tInsert($pdo, 'content_container', $own + ['type' => 'media', 'name' => 'Bilder', 'depth' => 1, 'itemsPerPage' => 25, 'sort' => 'title', 'visibility' => 'visible']);
$all = tInsert($pdo, 'content_container', $own + ['type' => 'content', 'name' => 'Alles', 'depth' => 1, 'itemsPerPage' => 25, 'sort' => 'title', 'visibility' => 'visible', 'overviewColumns' => '["id","title"]', 'trash' => 'enabled', 'versionControl' => 'forced', 'maxVersions' => 10, 'defaultWorkflow' => $workflow]);
$pdo->exec("UPDATE `cube_fields` SET `sortable` = 1 WHERE `id` = {$field[1]['verweis']}");

$add = fn(string $type, string $name, array $settings = [], int $container = 0) => tInsert($pdo, 'fields', $settings + ['clientId' => $clientId, 'containerId' => $container ?: $all, 'type' => $type, 'fieldname' => $name, 'label' => ucfirst($name), 'view' => 1, 'edit' => 1, 'width' => 100, 'widthUnit' => 'percent']);
$fields = ['title' => $add('text', 'title', ['height' => 1]), 'url' => $add('text', 'url', ['height' => 1])];
$fields['absatz'] = $add('text', 'absatz', ['height' => 5, 'rte' => 1]);
$fields['code'] = $add('text', 'code', ['height' => 5, 'code' => 1]);
foreach( ['zaehler' => [null, null], 'mindestens' => [3, null], 'hoechstens' => [null, 9], 'zwischen' => [3, 9]] as $name => [$min, $max] ) {
    $fields[$name] = $add('text', $name, ['height' => 1, 'counter' => 1, 'counterMin' => $min, 'counterMax' => $max]);
}
$map = ['showMap' => 1, 'height' => 200, 'mapType' => 'map', 'zoom' => 7];
$fields['ort'] = $add('coordinates', 'ort', $map);
$fields['festort'] = $add('coordinates', 'festort', $map + ['readonly' => 1]);
$fields['datei'] = $add('upload', 'datei');
$fields['bild'] = $add('thumbnail', 'bild', ['targetField' => $fields['datei'], 'width' => 10, 'height' => 10, 'filetype' => 'jpg', 'mode' => 'scale', 'quality' => 80]);
$fields['verweise'] = $add('link', 'verweise', ['mode' => 'lookup', 'containers' => '["3"]', 'sortable' => 1]);
$fields['suche'] = $add('search', 'suche', ['serpTitle' => $fields['title'], 'serpDescription' => $fields['absatz']]);
$fields['preis'] = $add('float', 'preis', ['mask' => '0.000,00', 'decimalsView' => 2, 'decimalsEdit' => 2]);
$fields['anzahl'] = $add('integer', 'anzahl', ['mask' => '000']);
$fields['datum'] = $add('date', 'datum', ['time' => 1]);
$fields['haken'] = $add('checkbox', 'haken');
$fields['auswahl'] = $add('select', 'auswahl', ['mode' => 'select', 'selectItems' => "a=A\nb=B"]);
$fields['geheim'] = $add('password', 'geheim');
$fields['hinweis'] = $add('note', 'hinweis', ['note' => 'Hinweis', 'help' => '<p>Hilfe</p>']);
$fields['ueberschrift'] = $add('headline', 'ueberschrift');
$fields['index'] = $add('index', 'index', ['index' => "[{$fields['title']}]"]);
$fields['aktion'] = $add('action', 'aktion', ['action' => json_encode(['buttonLabel' => 'Los', 'url' => 'https://example.test/', 'method' => 'GET', 'headers' => [], 'timeout' => 20, 'sourceFields' => [$fields['title']], 'response' => 'multiple',
    'mappings' => [['key' => 'a', 'fieldId' => $fields['absatz'], 'condition' => 'always', 'values' => [], 'position' => 'after', 'separator' => '']]])]);
$pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = ?')
    ->execute([json_encode(['tabs' => ['a' => 'Inhalt'], 'fieldsets' => ['a' => ['rows' => [['headline' => null, 'blocks' => [array_values($fields)]]]]]]), $all]);

mkdir($site .'media/test', 0777, true);
copy(T_ROOT .'admin/img/favicon.png', $site .'media/test/bild.png');
$post = tInsert($pdo, 'posts', $own + ['containerId' => $all, 'depth' => 1, 'title' => 'Alles', 'url' => 'alles', 'workflow' => 'active', 'online' => '2026-01-01 10:00:00']);
foreach( [
    ['title', 'text', ['content' => 'Alles']], ['url', 'text', ['content' => 'alles']], ['absatz', 'text', ['content' => '<p>Text</p>']], ['code', 'text', ['content' => '<b>Code</b>']], ['zwischen', 'text', ['content' => 'abc']],
    ['ort', 'coordinates', ['lat' => 48.1, 'lng' => 11.5, 'zoom' => 7]], ['festort', 'coordinates', ['lat' => 48.1, 'lng' => 11.5, 'zoom' => 7]],
    ['datei', 'upload', ['content' => 'test/bild.png', 'filesize' => 100, 'width' => 32, 'height' => 32]],
] as [$name, $type, $values] ) {
    tInsert($pdo, 'content', $values + ['clientId' => $clientId, 'containerId' => $all, 'postId' => $post, 'fieldId' => $fields[$name], 'fieldname' => $name, 'type' => $type]);
}

$folder = ['clientId' => $clientId, 'name' => 'Ordner', 'depth' => 1, 'itemsPerPage' => 25, 'visibility' => 'visible', 'trash' => 'enabled'];
$templateFolder = tInsert($pdo, 'template_container', $folder + ['sort' => 'label', 'versionControl' => 'optional', 'caching' => 'enabled', 'cachedrop' => 'optional']);
$code = tInsert($pdo, 'template', $own + ['containerId' => $templateFolder, 'type' => 'code', 'random' => 'abc', 'filename' => 'code', 'label' => 'Code']);
$query = tInsert($pdo, 'template', $own + ['containerId' => $templateFolder, 'type' => 'query', 'filename' => 'liste', 'label' => 'Liste', 'containers' => '["1"]', 'sort' => 'title', 'order' => 'asc']);
mkdir("{$site}templates/$clientId");
file_put_contents("{$site}templates/$clientId/{$code}_abc.cube", '<b>Vorlage</b>');
unset($folder['depth']);
$ruleFolder = tInsert($pdo, 'rule_container', $folder + ['sort' => 'name']);
$rule = tInsert($pdo, 'rule', $own + ['containerId' => $ruleFolder, 'name' => 'Regel', 'function' => 'testRegel', 'status' => 'active', 'available' => "[$all]"]);
mkdir("{$site}rules/$clientId");
file_put_contents("{$site}rules/$clientId/testRegel.cube", "<?php\nfunction testRegel() {}\n");

$role = tInsert($pdo, 'role', $own + ['name' => 'Rolle']);
$group = tInsert($pdo, 'group', $own + ['name' => 'Gruppe', 'roleId' => $role, 'status' => 'active', 'valid' => 'permanent']);
$user = tInsert($pdo, 'user', ['email' => 'nutzer@example.test', 'firstname' => 'Nina', 'lastname' => 'Test', 'verified' => 1, 'password' => $hash, 'passwordLastUpdate' => date('Y-m-d H:i:s'), 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'lastClient' => $clientId, 'version' => 1]);
$access = tInsert($pdo, 'user_group_client', ['userId' => $user, 'groupId' => $group, 'clientId' => $clientId, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);
$pdo->exec("UPDATE `cube_user` SET `lastClient` = $clientId WHERE `email` = 'super@example.test'");
tInsert($pdo, 'user_totp', ['userId' => $user, 'secret' => 'x', 'lastStep' => 0, 'created' => date('Y-m-d H:i:s')]);
// Zweiter Superadmin, den eigenen Zugang darf man dort nicht bearbeiten
$other = tInsert($pdo, 'user', ['email' => 'zweiter@example.test', 'firstname' => 'Zoe', 'lastname' => 'Test', 'verified' => 1, 'password' => $hash, 'language' => 1, 'version' => 1]);
$superAccess = tInsert($pdo, 'user_group_client', ['userId' => $other, 'type' => 'superadmin', 'status' => 'active', 'valid' => 'permanent']);
$link = function(string $type) use ( $pdo, $user ): string {
    $token = bin2hex(random_bytes(32));
    tInsert($pdo, 'user_token', ['userId' => $user, 'type' => $type, 'tokenHash' => hash('sha256', $token), 'expires' => date('Y-m-d H:i:s', time() + 3600), 'created' => date('Y-m-d H:i:s')]);
    return $token;
};

/* Seiten */

// Eine Seite muss mit Status 200 und ohne Umleitung kommen und darf keinen Fehler melden
$checkoutPage = $page; # Beitrag mit Auschecken
$audit = file_get_contents(__DIR__ .'/pageaudit.js');
$defects = []; # Mängel aus pageaudit.js mit den Seiten, auf denen sie vorkommen
$wide = [];    # Seiten, die auf dem Handy seitlich überlaufen
$medium = [];  # Seiten, die in einem Fenster mit 1024 Pixeln seitlich überlaufen
$page = function(string $path, ?callable $then = null) use ( $tab, $url, $audit, &$defects, &$wide, &$medium ): void
{
    $short = preg_replace('/\b[0-9a-f]{20,}\b/', '…', $path);

    try {
        $tab->open("{$url}admin/$path");
        if( $then ) {
            $then();
        }
        $errors = $tab->errors();
        $same = $tab->url() === "{$url}admin/$path";
        tCheck("Seite $short", $tab->status === 200 && $same && !$errors && !$tab->dialogs, [$tab->status, $same ? '' : $tab->url(), $errors, $tab->dialogs]);

        foreach( $tab->js($audit) as $defect ) {
            $defects[$defect][] = $short;
        }

        $measure = 'document.querySelector("link[rel=stylesheet]") ? document.documentElement.scrollWidth : 0'; # 0 = nur eine Zeile Text ohne Seite
        $tab->size(1024, 900);
        if( ( $width = $tab->js($measure) ) > 1024 ) {
            $medium[] = "$short ($width)";
        }

        // Handybreite: Die Seite selbst darf nicht breiter sein als das Fenster
        $tab->size(390, 844, true);
        $width = $tab->js($measure);
        foreach( $tab->js($audit) as $defect ) {
            $defects["$defect [Handy]"][] = $short;
        }
        $tab->size();
        // Erst weiter, wenn die Seite wieder breit ist, sonst gehen Klicks daneben
        $tab->js('new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done)))');
        if( $width > 390 ) {
            $wide[] = "$short ($width)";
        }
    } catch (RuntimeException $e) {
        tCheck("Seite $path", false, $e->getMessage());
    }
};
// Knopf "Speichern" der Maske
$save = fn() => $tab->follow(fn() => $tab->click('[data-submit="formSubmit"]'));

/* 1. Ohne Anmeldung */

$page('password/');
$page('password/?token='. $link('passwordReset'));
$pdo->exec("UPDATE `cube_user` SET `emailPending` = 'neu@example.test' WHERE `id` = $user");
$page('emailConfirm/?token='. $link('emailConfirm'));

/* 2. Verwaltung */

$enter($email);
foreach( ['dashboard/', 'settings/', 'profile/', 'profile/?action=edit', 'search/', 'search/?s=Alles', 'content/', 'media/', 'template/', 'rule/', 'user/'] as $path ) {
    $page($path);
}
// Bereiche mit demselben Aufbau: Übersicht, Suche, neu, lesen, bearbeiten
foreach( [
    'settingsContent' => $all, 'settingsMedia' => $media, 'settingsTemplate' => $templateFolder, 'settingsRule' => $ruleFolder, 'workflow' => $workflow, 'approval' => $process,
    'role' => $role, 'group' => $group,
] as $zone => $entry ) {
    foreach( ['', '?action=search', '?action=new', "?id=$entry", "?action=edit&id=$entry"] as $path ) {
        // Freigabe-Prozesse haben keine Suche
        if( $zone !== 'approval' || $path !== '?action=search' ) {
            $page("$zone/$path");
        }
    }
}
$api = tInsert($pdo, 'api', $own + ['name' => 'Zugang', 'issuer' => 'Issuer1234567890', 'kid' => 'kid', 'publicKey' => 'x', 'status' => 'active', 'valid' => 'permanent']);
foreach( ['apis/', 'apis/?action=new', 'apis/?action=search', "apis/?id=$api", "apis/?action=edit&id=$api", "user/?group=$group", "user/?action=search&group=$group", "user/?action=new&group=$group", "user/?id=$access", "user/?action=edit&id=$access"] as $path ) {
    $page($path);
}
foreach( ["template/?container=$templateFolder", "template/?action=search&container=$templateFolder", "template/?action=newTemplate&container=$templateFolder", "template/?action=newQuery&container=$templateFolder",
    "template/?id=$code", "template/?action=edit&id=$code", "template/?action=versions&id=$code", "template/?id=$query", "template/?action=edit&id=$query", "template/?action=searchGlobal",
    "rule/?container=$ruleFolder", "rule/?action=search&container=$ruleFolder", "rule/?action=new&container=$ruleFolder", "rule/?id=$rule", "rule/?action=edit&id=$rule", "rule/?action=searchGlobal"] as $path ) {
    $page($path);
}

// Ein neuer Zugang zeigt einmalig seinen geheimen Schlüssel
$tab->open("{$url}admin/apis/?action=new");
$tab->type('#_name', 'Neu');
$tab->click('.card-tabs [data-tab="2"]');
$tab->type('#_issuer', 'TestIssuer0000000001');
$tab->click('.card-tabs [data-tab="5"]');
$tab->click("label[for=_cb_$group]");
$save();
tCheck('Neuer API-Zugang zeigt seinen Schlüssel', $tab->visible('#cbDownloadPrivateKey') && !$tab->errors(), [$tab->url(), $tab->errors()]);

/* 3. Container einrichten: Felder, Struktur, Regeln */

foreach( ["fields/?container=$all", "structure/?container=$all", "structure/?action=edit&container=$all", "rules/?container=$all", "rebuild/?id={$fields['bild']}"] as $path ) {
    $page($path);
}
$page("rules/?action=edit&container=$all", function() use ( $tab ): void {
    $tab->click('[data-rule-add]');
    $tab->settle();
    tCheck('Regel-Zuweisung: neue Zeile', $tab->count('.card-table select') > 0);
});
$types = $pdo->query("SELECT `type`, MIN(`id`) FROM `cube_fields` WHERE `containerId` = $all GROUP BY `type`")->fetchAll(PDO::FETCH_KEY_PAIR);
$types['relation'] = $field[1]['absatz'];
foreach( $types as $type => $fieldId ) {
    foreach( ["fields/?action=new&container=$all&type=$type", "fields/?id=$fieldId", "fields/?action=edit&id=$fieldId"] as $path ) {
        $page($path);
    }
}

// Vorschaubilder neu erzeugen: Nach dem Speichern öffnet sich dafür ein Fenster
$tab->open("{$url}admin/fields/?action=edit&id={$fields['bild']}");
$tab->click('.card-tabs [data-tab="3"]');
$tab->click('#_rebuild');
$save();
tCheck('Vorschaubilder neu erzeugen: Fenster geht auf', $tab->visible('.featherlight iframe') && !$tab->errors(), $tab->errors());

/* 4. Beiträge und Medien */

foreach( ["content/?container=$all", "content/?action=search&container=$all", 'content/?action=searchGlobal', "content/?id=$post", "content/?action=relation&id=$article", "content/?id=$article", 'content/?action=new&container=1',
    "media/?container=$media", "media/?container=$media&view=list", "media/?action=search&container=$media", "media/?action=new&container=$media"] as $path ) {
    $page($path);
}
$page("content/?id=$checkoutPage");
$page("content/?action=edit&id=$article", function() use ( $tab ): void {
    $before = $tab->count('.card-embeds > *');
    $tab->click('.addRelation[data-target]');
    $tab->settle();
    tCheck('Neuer Absatz erscheint', $tab->count('.card-embeds > *') === $before + 1, [$before, $tab->count('.card-embeds > *')]);
});
foreach( ["content/?action=edit&id=$post", "content/?action=new&container=$all"] as $path ) {
    $page($path, function() use ( $tab, $path ): void {
        tCheck("$path: Editoren und Karten gestartet", $tab->count('.ck-editor') === 1 && $tab->count('.ace_editor') === 1 && $tab->count('[data-started]') >= 1, [$tab->count('.ck-editor'), $tab->count('.ace_editor'), $tab->count('[data-started]')]);
    });
}

// Das echte Leaflet samt Markerbild und die Schriften kommen vom eigenen Server
$map = $tab->js('(async () => {
    await new Promise((done, failed) => document.head.append(Object.assign(document.createElement("script"), { src: document.querySelector("script[src*=leaflet]").src.replace("leaflet.js", "original.js"), onload: done, onerror: failed })));
    const place = document.body.appendChild(document.createElement("div"));
    place.style.height = "200px";
    window.L.marker([48, 11]).addTo(window.L.map(place).setView([48, 11], 5));
    const icon = place.querySelector(".leaflet-marker-icon");
    await icon.decode();
    return [window.L.version, new URL(icon.src).pathname.split("/").slice(-3).join("/"), icon.naturalWidth, getComputedStyle(place).overflow];
})()');
tCheck('Leaflet: läuft, Markerbild und Gestaltung geladen', $map[0] === '1.9.4' && str_starts_with($map[1], 'leaflet/images/marker-icon') && $map[2] > 0 && $map[3] === 'hidden', $map);
$fonts = $tab->js('Promise.all(["400 14px Roboto", "500 14px Roboto", "700 14px Roboto", "14px Roboto Mono"].map(font => document.fonts.load(font, "Aä"))).then(all => all.map(faces => faces.map(face => face.status).join()))');
tCheck('Schriften: alle vier Schnitte geladen', count($fonts) === 4 && !array_filter($fonts, fn($status) => !str_contains($status, 'loaded')), $fonts);

// Speichern legt eine Version an
$tab->open("{$url}admin/content/?action=edit&id=$post");
$shown = fn() => $tab->js('(button => [button.closest(".card-content-group").querySelector("input").type, button.ariaPressed])(document.querySelector("[data-cb=showPassword]"))');
$states = [$shown()];
$tab->click('[data-cb=showPassword]');
$states[] = $shown();
$tab->click('[data-cb=showPassword]');
$states[] = $shown();
tCheck('Passwort anzeigen und verbergen', $states === [['password', 'false'], ['text', 'true'], ['password', 'false']], $states);
$save();
tCheck('Beitrag speichern: danach Lesen-Ansicht ohne Fehler', $tab->url() === "{$url}admin/content/?id=$post" && !$tab->errors(), [$tab->url(), $tab->errors()]);
$page("content/?action=versions&id=$post");
$page("content/?action=version&version=1&id=$post");

// Dialog zum Verknüpfen, wie ihn der Beitrag öffnet
$page("content/?action=edit&id=$article", function() use ( $tab, &$dialog, $url ): void {
    $dialog = str_replace("{$url}admin/", '', $tab->js("document.querySelector('.addRelation.openLightbox').href"));
});
$page($dialog);
$page("$dialog&action=search");

/* 5. Zwei-Faktor-Anmeldung einrichten */

$page('profile/');
$tab->click('.card-tabs [data-tab="5"]');
$tab->type('form._tab-5 input[name=password]', $password);
$tab->follow(fn() => $tab->click('form._tab-5 [type=submit]'));
tCheck('Zwei-Faktor-Anmeldung: QR-Code wird gezeichnet', $tab->count('#twoFactorQr svg') === 1 && !$tab->errors(), [$tab->count('#twoFactorQr'), $tab->errors()]);

// Anmeldung mit zweitem Schritt
$tab->forget();
$tab->open("{$url}admin/");
$tab->type('input[name=email]', 'nutzer@example.test');
$tab->type('input[type=password]', $password);
$tab->follow(fn() => $tab->click('button[type=submit]'));
tCheck('Anmeldung fragt nach dem Code', $tab->visible('input[name=code]') && !$tab->errors(), [$tab->url(), $tab->errors()]);

/* 6. Superadmin */

$enter('super@example.test');
foreach( ['client' => $clientId, 'superadmin' => $superAccess] as $zone => $entry ) {
    foreach( ['', '?action=search', '?action=new', "?id=$entry", "?action=edit&id=$entry"] as $path ) {
        $page("$zone/$path");
    }
}
$page('security/');

// Link zu einer Gruppe aus einem anderen Mandanten
$second = tInsert($pdo, 'client', ['name' => 'Zweiter', 'status' => 'active', 'valid' => 'permanent', 'created' => '2026-01-01 00:00:00']);
$page('group/?id='. tInsert($pdo, 'group', ['clientId' => $second, 'name' => 'Gruppe', 'status' => 'active', 'valid' => 'permanent']));

// Ausstehendes Datenbank-Update, zum Schluss: Danach leiten alle anderen Seiten dorthin um
file_put_contents($site .'admin/migrations/900_test.sql', "-- Migration 900 (2026-01-01): Test\n");
$page('update/');

/* 7. Bedienbarkeit aller Seiten */

// Mängel, die es schon am Desktop gibt, nicht zweimal melden
$defects = array_filter($defects, fn($defect) => !str_ends_with($defect, ' [Handy]') || !isset($defects[substr($defect, 0, -8)]), ARRAY_FILTER_USE_KEY);
foreach( ['Ohne Namen' => 'Jedes Bedienelement hat einen Namen', 'Link ohne Ziel' => 'Jeder Link hat ein Ziel, alles andere ist ein Knopf', 'Zustand' => 'Zustände stehen nur an Knöpfen und Links',
    'ID doppelt' => 'Jede ID gibt es nur einmal', 'Kontrast' => 'Text hebt sich vom Hintergrund ab (außer in den festgelegten Farben)', 'Fokus' => 'Fokus ist sichtbar'] as $start => $title ) {
    $hits = array_filter($defects, fn($defect) => str_starts_with($defect, $start), ARRAY_FILTER_USE_KEY);
    tCheck($title, !$hits, count($hits) .' Mängel:');
    foreach( $hits as $defect => $pages ) {
        tCheck($defect, false, count($pages) .' Seiten, z. B. '. $pages[0]);
    }
}
tCheck('Keine Seite läuft in Handybreite seitlich über', !$wide, $wide);
tCheck('Keine Seite läuft bei 1024 Pixeln seitlich über', !$medium, $medium);

/* 8. Alle Blöcke gelaufen */

$ran = array_unique(array_map(fn($text) => substr($text, 6), preg_grep('/^Block /', $tab->console)));
$missing = array_values(array_diff($blocks, $ran));
tCheck(count($blocks) .' JavaScript-Blöcke und Bausteine, jeder ist gelaufen', count($blocks) > 20 && !$missing, implode(', ', $missing));
$used = array_unique(array_map(fn($file) => basename(str_replace('\\', '/', trim($file))), file(T_WORK .'used.log')));
$missing = array_diff(array_map('basename', glob($site .'admin/tpl/*.php')), $used);
tCheck('Jede Vorlage aus admin/tpl ist benutzt', !$missing, implode(', ', $missing));
$log = tLog();

// Von fremden Servern kommt nichts (Kartenbilder fehlen hier, weil der Ersatz keine lädt)
$foreign = array_values(array_unique(array_map(fn($address) => parse_url($address, PHP_URL_HOST), array_keys($tab->foreign))));
sort($foreign);
tCheck('Fremde Server: keine', !$foreign, $foreign);
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();