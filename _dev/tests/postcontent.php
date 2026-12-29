<?php

/* cbContentContainerContent(): gespeicherte Inhalte eines Beitrags, mit postcontent.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\postcontent.php neu
// schreibt postcontent.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.

include __DIR__ .'/contentsetup.php';
include_once C_BACKEND_PATH .'function/function.cbContentContainerContent.php';

$lang['nameFormat'] = ['structure' => ['firstname', 'lastname'], 'divider' => ' '];

/* Daten: Konten 1 bis 11, Beitrag 100 mit allen Feldern */

tInsert($pdo, 'group', $ids + ['id' => 4, 'name' => 'Gruppe']);
tInsert($pdo, 'group', $ids + ['id' => 5, 'name' => 'Gelöschte Gruppe', 'deleted' => 1]);
foreach( [
    1 => ['Anna', []], 2 => ['Bernd', ['status' => 'inactive']], 3 => ['Clara', ['deleted' => 1]], 4 => ['Dora', ['groupId' => 5]],
    5 => ['Emil', ['valid' => 'limited', 'validTill' => '2020-01-01 00:00:00']], 6 => ['Frida', ['valid' => 'limited', 'validFrom' => '2099-01-01 00:00:00']],
    7 => ['Gustav', ['valid' => 'limited', 'validFrom' => '2020-01-01 00:00:00']], 8 => ['Hans', ['status' => 'inactive', 'valid' => 'limited', 'validTill' => '2020-01-01 00:00:00']],
    9 => ['Super', ['clientId' => null, 'groupId' => null, 'type' => 'superadmin']], 10 => ['Fremd', ['clientId' => 2]], 11 => [null, []]
] as $id => [$name, $values] ) {
    if( $name ) {
        tInsert($pdo, 'user', ['id' => $id + 200, 'email' => "$id@example.test", 'password' => 'x', 'firstname' => $name, 'lastname' => $id === 2 ? null : 'Muster & <b>']);
    }
    tInsert($pdo, 'user_group_client', $values + $ids + ['id' => $id, 'userId' => $id + 200, 'groupId' => 4, 'type' => 'user']);
}

$pdo->exec('DELETE FROM `cube_content`');
$post = fn(int $id, array $values = []) => tInsert($pdo, 'posts', $values + $ids + ['id' => $id, 'containerId' => 1, 'title' => "Beitrag $id", 'workflow' => 'active', 'createdBy' => 1, 'created' => '2026-01-02 03:04:05', 'changedBy' => 2, 'changed' => '2026-02-03 04:05:06']);
$post(100);
$post(101, ['title' => 'Absatz', 'containerId' => 2]);
$post(102, ['title' => 'Absatz im Absatz', 'containerId' => 5, 'createdBy' => 3]);

/* Hilfen */

// Angaben je Feld sortieren: Die Reihenfolge der Felder und Beiträge zählt, die der Angaben nicht
$sorted = function(mixed $value) use ( &$sorted ): mixed
{
    if( !is_array($value) ) {
        return $value;
    }
    if( array_key_exists('fieldname', $value) ) {
        ksort($value);
    }
    return array_map($sorted, $value);
};

$cases = [];
$read = function(string $name, int $postId = 100, string $mode = 'view', array $clientId = []) use ( &$cases, &$messages, $pdo, $lang, $admin, $sorted ): void
{
    $messages = [];
    file_put_contents(T_WORK .'php.log', '');

    try {
        $text = json_encode($sorted(cbContentContainerContent($lang, $pdo, $clientId + $admin, $postId, $mode)), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
    } catch( Throwable $e ) {
        $text = get_class($e) .': '. str_replace(T_DB, 'DB', $e->getMessage());
    }
    $cases[$name] = tFieldHtml($text ."\n");
};

// Feld anlegen und Inhalt speichern, vorherige Felder von Beitrag 100 entfernen
$next = 200;
$field = function(string $type, array $contents, array $values = [], int $postId = 100) use ( &$next, $pdo, $ids ): int
{
    $id = $next++;
    $name = $values['fieldname'] ?? 'feld';
    tInsert($pdo, 'fields', $values + $ids + ['id' => $id, 'containerId' => 1, 'type' => $type, 'fieldname' => $name, 'label' => 'Feld', 'view' => 1, 'edit' => 1]);
    foreach( $contents as $content ) {
        tInsert($pdo, 'content', ( is_array($content) ? $content : ['content' => $content] ) + $ids + ['containerId' => 1, 'postId' => $postId, 'fieldId' => $id, 'fieldname' => $name, 'type' => $type]);
    }
    return $id;
};
$clear = fn() => $pdo->exec('DELETE FROM `cube_content` WHERE `postId` = 100');
$link = fn(int $fieldId, int $target, ?int $order = null, int $postId = 100) => tInsert($pdo, 'relation', ['fieldId' => $fieldId, 'postId' => $postId, 'targetId' => $target, 'order' => $order]);

/* 1. Einfache Felder */

$read('Ohne Inhalt');
$read('Beitrag gibt es nicht', 999);
$field('text', ['Text & <b>']);
$field('integer', ['12']);
$field('text', [null]);
$field('upload', [['content' => '1/a.jpg', 'hash' => 'abc', 'filesize' => 1234, 'width' => 40, 'height' => 30, 'focus' => '50% 50%']]);
$field('coordinates', [['lat' => 1.5, 'lng' => 2.5, 'zoom' => 7]]);
$field('text', ['nur lesen'], ['edit' => null]);
$field('text', ['nur bearbeiten'], ['view' => null]);
$field('text', [['content' => 'fremd', 'clientId' => 2]]);
$read('Einfache Felder, Lesen');
$read('Einfache Felder, Bearbeiten', 100, 'edit');
$read('Anderer Mandant', 100, 'view', ['clientId' => 2]);

$clear();
foreach( ['2026-05-06 07:08:09', '2026-05-06', '0000-00-00 00:00:00', '', null] as $content ) {
    $field('date', [$content]);
}
$read('Datum');

/* 2. Template */

$clear();
$pdo->exec('UPDATE `cube_template` SET `deleted` = 1 WHERE `id` = 4');
foreach( ['["1"]', '["4"]', '["99"]', '[]', '', 'kein JSON', null] as $content ) {
    $field('select', [$content], ['fieldname' => 'template']);
}
$field('select', ['["4"]'], ['fieldname' => 'anderes']);
$read('Template');

/* 3. Link und Relation */

$clear();
$id = $field('relation', [null], ['mode' => 'lookup']);
foreach( [[33, 2], [30, 1], [31, 1], [36, 3], [38, 4], [39, 5], [999, 6]] as [$target, $order] ) {
    $link($id, $target, $order);
}
$id = $field('link', ['wird ignoriert'], ['mode' => 'select']);
$link($id, 33);
$link($id, 30);
$field('relation', ['[]'], ['mode' => 'lookup']);
$read('Verknüpfte Beiträge');

/* 4. Zusatzfeld der verknüpften Beiträge */

$subfield = function(string $name, string $type, array $contents, array $targets = [30]) use ( $clear, $field, $link, $read, $pdo ): void
{
    $clear();
    $pdo->exec('DELETE FROM `cube_content` WHERE `postId` BETWEEN 30 AND 39 OR `postId` BETWEEN 110 AND 130');
    $sub = 0;
    foreach( $targets as $i => $target ) {
        $content = $contents[$i] ?? $contents[0];
        $sub = $sub ?: $field($type, [], ['fieldname' => $name, 'containerId' => 3]);
        tInsert($pdo, 'content', ['clientId' => 1, 'containerId' => 3, 'postId' => $target, 'fieldId' => $sub, 'fieldname' => $name, 'type' => $type, 'content' => $content]);
    }
    $id = $field('relation', [null], ['mode' => 'lookup', 'subfield' => $sub]);
    foreach( [...$targets, 33] as $order => $target ) {
        $link($id, $target, $order);
    }
    $read("Zusatzfeld: $name, $type");
};
foreach( range(1, 11) as $person ) {
    $post(110 + $person, ['containerId' => 3, 'createdBy' => $person, 'changedBy' => $person, 'title' => "Von $person"]);
}
$post(122, ['containerId' => 3, 'createdBy' => null, 'changedBy' => null, 'changed' => null, 'created' => null]);
$subfield('preis', 'float', ['12.5', null], [30, 31]);
$subfield('tag', 'date', ['2026-05-06 07:08:09']);
$subfield('created', 'date', [null], [111, 122]);
$subfield('changed', 'date', ['2000-01-01 00:00:00'], [111, 122]);
$subfield('createdBy', 'text', [null], [...range(111, 122)]);
$subfield('changedBy', 'text', ['5'], [...range(111, 122)]);

/* 5. Ersteller, Änderer und Zeitpunkte des Beitrags */

$clear();
foreach( ['created' => 'date', 'changed' => 'date', 'createdBy' => 'text', 'changedBy' => 'text'] as $name => $type ) {
    $field($type, [$type === 'text' ? '1' : '2000-01-01 00:00:00'], ['fieldname' => $name]);
}
foreach( [[1, 2], [3, 4], [5, 6], [7, 8], [9, 9], [10, 10], [11, 11], [99, null]] as [$created, $changed] ) {
    $pdo->exec("UPDATE `cube_posts` SET `createdBy` = $created, `changedBy` = ". ( $changed ?? 'NULL, `changed` = NULL' ) ." WHERE `id` = 100");
    $read("Ersteller $created, Änderer ". ( $changed ?? 'keiner' ));
}
$names = $lang['nameFormat'];
$lang['nameFormat'] = ['structure' => ['lastname', 'firstname'], 'divider' => ', '];
$pdo->exec('UPDATE `cube_posts` SET `createdBy` = 1, `changedBy` = 2 WHERE `id` = 100');
$text = cbContentContainerContent($lang, $pdo, $admin, 100, 'view');
$cases['Andere Reihenfolge des Namens'] = implode("\n", array_filter(array_map(fn(array $value) => $value['content']['name'] ?? null, $text)));
$lang['nameFormat'] = $names;

/* 6. Absätze */

$clear();
$embed = $field('relation', [null], ['mode' => 'embed', 'containers' => '["2"]']);
$link($embed, 101, 2);
$link($embed, 102, 1);
$link($embed, 999, 3);
foreach( [[20, 'text', 'titel', 'Titel'], [21, 'date', 'datum', '2026-05-06 07:08:09'], [22, 'relation', 'unter', null], [23, 'text', 'unsichtbar', 'nur lesen']] as [$id, $type, $name, $content] ) {
    tInsert($pdo, 'content', $ids + ['containerId' => 2, 'postId' => 101, 'fieldId' => $id, 'fieldname' => $name, 'type' => $type, 'content' => $content]);
}
tInsert($pdo, 'content', $ids + ['containerId' => 5, 'postId' => 102, 'fieldId' => 25, 'fieldname' => 'zahl', 'type' => 'integer', 'content' => '7']);
$link(22, 102, 1, 101);
$field('createdBy', ['1'], ['fieldname' => 'createdBy', 'containerId' => 5], 102);
$read('Absätze, Lesen');
$read('Absätze, Bearbeiten', 100, 'edit');

/* 7. Datenbankfehler: Tabelle fehlt */

$field('select', ['["1"]'], ['fieldname' => 'template']);
$field('text', ['danach']);
foreach( ['content', 'fields', 'relation', 'template', 'posts', 'user_group_client'] as $table ) {
    tBroken($table, fn() => $read("Tabelle $table fehlt"));
}

tCompareCases($cases);
