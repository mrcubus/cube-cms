<?php

/* cbContentContainerRead(): Einstellungen eines Containers, wie Beiträge und API sie bekommen, mit containerread.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\containerread.php neu
// schreibt containerread.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.

include __DIR__ .'/contentsetup.php';

/* Daten */

tInsert($pdo, 'user', ['id' => 1, 'email' => '1@example.org', 'password' => '', 'firstname' => 'Erika', 'lastname' => 'Muster']);
tInsert($pdo, 'user', ['id' => 2, 'email' => '2@example.org', 'password' => '', 'firstname' => 'Max', 'lastname' => 'Beispiel']);
tInsert($pdo, 'user_group_client', ['id' => 1, 'clientId' => 1, 'userId' => 1, 'status' => 'active', 'valid' => 'permanent']);
tInsert($pdo, 'user_group_client', ['id' => 2, 'clientId' => 1, 'userId' => 2, 'status' => 'inactive', 'valid' => 'limited', 'validFrom' => '2026-01-01 00:00:00', 'validTill' => '2026-01-02 00:00:00', 'deleted' => 1]);
tInsert($pdo, 'workflow', $ids + ['id' => 3, 'name' => 'Gelöscht', 'deleted' => 1]);
tInsert($pdo, 'template', ['clientId' => 2, 'id' => 9, 'type' => 'code', 'label' => 'Fremd', 'filename' => 'v9', 'random' => 'r']);
tInsert($pdo, 'template', $ids + ['id' => 5, 'type' => 'code', 'label' => 'Gelöscht', 'filename' => 'v5', 'random' => 'r', 'deleted' => 1]);
$pdo->exec("UPDATE `cube_template` SET `default` = '[10]' WHERE `id` IN (1, 5)");

$add = fn(int $id, array $values) => tInsert($pdo, 'content_container', $values + $ids + ['id' => $id, 'type' => 'content', 'name' => "Container $id"]);
$add(10, ['type' => 'content', 'name' => 'Alles <b> & "mehr"', 'parentId' => 3, 'comment' => "Zeile 1\nZeile 2", 'icon' => 'photo.svg', 'itemsPerPage' => 50, 'sort' => 'title', 'order' => 'asc', 'visibility' => 'hidden',
    'cachedrop' => 'forced', 'checkout' => 1, 'defaultTemplate' => 1, 'defaultWorkflow' => 1, 'export' => 'json,csv', 'trash' => 'enabled', 'recoverable' => 30,
    'version' => 7, 'versionControl' => 'optional', 'versionControlDefault' => 'new', 'maxVersions' => 50, 'created' => '2026-01-02 03:04:05', 'createdBy' => 1, 'changed' => '2026-02-03 04:05:06', 'changedBy' => 2]);
$add(11, []);
$add(12, ['type' => 'media', 'name' => 'Ordner', 'checkout' => 0, 'trash' => 'disabled', 'export' => 'csv']);
$add(13, ['name' => 'Gelöschte Vorgaben', 'defaultTemplate' => 5, 'defaultWorkflow' => 3]);
$add(14, ['name' => 'Fremdes Template', 'defaultTemplate' => 9]);
$add(15, ['name' => 'Im Papierkorb', 'deleted' => 1]);
$add(16, ['name' => 'Anderer Mandant', 'clientId' => 2]);
$add(17, ['name' => 'Kind', 'parentId' => 11]);

/* Fälle */

$cases = [];
$read = function(string $name, int $id, array $permission) use ( &$cases, &$messages, $pdo ): void
{
    file_put_contents(T_WORK .'php.log', '');
    $messages = [];
    $result = cbContentContainerRead($pdo, $permission, $id);

    if( !$result ) {
        $cases[$name] = tFieldHtml("nicht gefunden\n");
        return;
    }
    ksort($result);
    $lines = '';
    foreach( $result as $key => $value ) {
        $lines .= "$key: ". json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ."\n";
    }
    $cases[$name] = tFieldHtml($lines);
};

foreach( [10 => 'alle Angaben', 11 => 'nur Vorgaben', 12 => 'Medien-Ordner', 13 => 'gelöschtes Template und gelöschter Workflow', 14 => 'Template eines anderen Mandanten', 15 => 'im Papierkorb', 16 => 'anderer Mandant', 99 => 'gibt es nicht', 0 => 'ID 0'] as $id => $name ) {
    $read($name, $id, $admin);
}
$read('Rechte spielen keine Rolle', 11, $user);
$read('anderer Mandant liest eigenen', 16, ['clientId' => 2] + $admin);
tBroken('content_container', fn() => $read('Tabelle content_container fehlt', 10, $admin));
tBroken('workflow', fn() => $read('Tabelle workflow fehlt', 10, $admin));
tBroken('template', fn() => $read('Tabelle template fehlt', 10, $admin));

tCompareCases($cases);