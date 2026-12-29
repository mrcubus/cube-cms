<?php

/* Durchsuchbare Felder je Bereich: Reihenfolge, Namen, Typen und Auswahlwerte, mit searchfields.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\searchfields.php neu
// schreibt searchfields.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.

include __DIR__ .'/contentsetup.php';

foreach( ['cbLanguageLoad', 'cbBuildFlatParentArray', 'cbSortNestedParentArray', 'cbSearchFields'] as $function ) {
    if( file_exists(C_BACKEND_PATH ."function/function.$function.php") ) {
        include_once C_BACKEND_PATH ."function/function.$function.php";
    }
}
include C_BACKEND_PATH .'lang/de-DE/language.php';
$german = $lang;
$english = ( function() { include C_BACKEND_PATH .'lang/en-GB/language.php'; return $lang; } )();

/* Daten: Mandant 1 hat alles, Mandant 2 eigene Einträge, die nie erscheinen dürfen */

foreach( [[1, 'de-DE', 'Deutsch', 1], [2, 'en-GB', 'English', 1], [3, 'xx-XX', 'Ohne Datei', 1], [4, 'fr-FR', 'Aus', null]] as [$id, $code, $name, $status] ) {
    $pdo->exec("DELETE FROM `cube_languages` WHERE `id` = $id");
    tInsert($pdo, 'languages', ['id' => $id, 'htmlLang' => $code, 'name' => $name, 'status' => $status]);
}
$person = function(int $id, string $firstname, string $lastname, ?int $clientId, string $type, ?int $deleted = null) use ( $pdo ): void {
    tInsert($pdo, 'user', ['id' => $id, 'email' => "p$id@example.test", 'password' => '', 'firstname' => $firstname, 'lastname' => $lastname]);
    tInsert($pdo, 'user_group_client', ['id' => $id, 'userId' => $id, 'clientId' => $clientId, 'type' => $type, 'status' => 'active', 'deleted' => $deleted]);
};
$person(1, 'Ada', 'Admin', 1, 'admin');
$person(2, 'Uwe', 'Über', 1, 'user');
$person(3, 'Gerd', 'Gelöscht', 1, 'user', 1);
$person(4, 'Fremder', 'Benutzer', 2, 'user');
$person(5, 'Fremder', 'Admin', 2, 'admin');
$person(6, 'Sven', 'Super', null, 'superadmin');
$person(7, 'Sara', 'Super', null, 'superadmin', 1);

foreach( [[1, 'Rolle A', null], [1, 'Gelöschte Rolle', 1], [2, 'Fremde Rolle', null]] as [$clientId, $name, $deleted] ) {
    tInsert($pdo, 'role', ['clientId' => $clientId, 'name' => $name, 'deleted' => $deleted]);
    tInsert($pdo, 'workflow', ['clientId' => $clientId, 'name' => str_replace('Rolle', 'Workflow', $name), 'deleted' => $deleted]);
}
$pdo->exec('UPDATE `cube_template` SET `default` = \'["1"]\' WHERE `id` IN(1, 4)');
tInsert($pdo, 'template', ['clientId' => 2, 'type' => 'code', 'label' => 'Fremde Vorlage', 'filename' => 'fremd', 'random' => 'r', 'selectable' => '[1,3]', 'default' => '["1"]']);
tInsert($pdo, 'content_container', ['clientId' => 2, 'id' => 9, 'type' => 'content', 'name' => 'Fremder Container']);
tInsert($pdo, 'content_container', ['clientId' => 1, 'id' => 10, 'type' => 'content', 'name' => 'Ärzte', 'parentId' => 1]);
tInsert($pdo, 'content_container', ['clientId' => 1, 'id' => 11, 'type' => 'content', 'name' => 'Papierkorb', 'deleted' => 1]);

// Felder der Container 1 und 3, Container 4 (Medien) hat schon welche. "titel" gibt es in beiden, Feld 119 ist nicht in der Struktur.
$fields = [
    [101, 1, 'text', 'titel', 'Titel', []], [102, 1, 'checkbox', 'haken', 'Häkchen', []], [103, 1, 'date', 'tag', 'Tag', []], [104, 1, 'date', 'termin', 'Termin', ['time' => 1]],
    [105, 1, 'float', 'preis', 'Preis', []], [106, 1, 'integer', 'anzahl', 'Anzahl', []], [107, 1, 'index', 'wort', 'Wort', []], [108, 1, 'coordinates', 'ort', 'Ort', []],
    [109, 1, 'link', 'verweis', 'Verweis', []], [110, 1, 'relation', 'verwandt', 'Verwandt', []], [111, 1, 'thumbnail', 'vorschau', 'Vorschau', []], [112, 1, 'upload', 'datei', 'Datei', []],
    [113, 1, 'select', 'workflow', 'Workflow', []], [114, 1, 'select', 'template', 'Template', []], [115, 1, 'select', 'farbe', 'Farbe', ['mode' => 'select', 'selectItems' => "r=Rot & <b>\r\ng = Grün\nb"]],
    [116, 1, 'password', 'geheim', 'Geheim', []], [117, 1, 'headline', 'kopf', 'Kopf', []], [118, 1, 'text', 'id', 'Eigene ID', []], [119, 1, 'text', 'weg', 'Nicht verwendet', []],
    [131, 3, 'text', 'titel', 'Titel im anderen', []], [132, 3, 'select', 'template', 'Vorlage', []], [133, 3, 'text', 'zusatz', 'Zusatz', []]
];
foreach( $fields as [$id, $containerId, $type, $name, $label, $values] ) {
    tInsert($pdo, 'fields', $values + ['clientId' => 1, 'id' => $id, 'containerId' => $containerId, 'type' => $type, 'fieldname' => $name, 'label' => $label]);
}
$structure = fn(int $id, array ...$blocks) => $pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = ?')->execute([json_encode(['tabs' => ['a' => 'A'], 'fieldsets' => ['a' => ['rows' => [['blocks' => $blocks], ['blocks' => []]]], 'b' => []]]), $id]);
$structure(1, range(101, 112), [113, 114], [], range(115, 118));
$structure(3, [131, 132], [133]);

/* Ausgabe: je Feld eine Zeile "Schlüssel | Name | Angaben" */

$superadmin = ['type' => 'superadmin'] + $admin;
$cases = [];
$case = function(string $name, string $area, int|array|null $containerId = null, ?array $permission = null, ?array $texts = null) use ( &$cases, &$messages, $pdo, $admin, $german ): void
{
    $messages = [];
    file_put_contents(T_WORK .'php.log', '');
    $lines = '';

    try {
        foreach( cbSearchFields($texts ?? $german, $pdo, $permission ?? $admin, $area, $containerId) as $key => $field ) {
            $lines .= "$key | {$field['name']} | ". json_encode(array_diff_key($field, ['name' => 0]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ."\n";
        }
    } catch( Throwable $e ) {
        $lines .= get_class($e) .': '. $e->getMessage() ."\n";
    }
    $cases[$name] = tFieldHtml($lines);
};

/* 1. Alle Bereiche */

$settings = ['settingsApi', 'settingsClient', 'settingsContent', 'settingsGroup', 'settingsMedia', 'settingsRole', 'settingsRule', 'settingsTemplate', 'settingsWorkflow', 'rule', 'template', 'user'];
foreach( $settings as $area ) {
    $case($area, $area);
}
$case('settingsSuperadmin', 'settingsSuperadmin', null, $superadmin);
$case('settingsClient, Superadmin', 'settingsClient', null, $superadmin);
$case('user, Superadmin', 'user', null, $superadmin);
$case('settingsGroup, anderer Mandant', 'settingsGroup', null, ['clientId' => 2] + $admin);
$case('settingsContent, Mandant ohne Einträge', 'settingsContent', null, ['clientId' => 3] + $admin);
$case('user, Englisch', 'user', null, null, $english);
$case('settingsContent, Englisch', 'settingsContent', null, null, $english);
$case('unbekannter Bereich', 'settingsUnbekannt');

/* 2. Beiträge und Medien */

$case('content', 'content', 1);
$case('content, zwei Container', 'content', [1, 3]);
$case('content, anderer Container', 'content', 3);
$case('content, ohne Struktur', 'content', 10);
$case('content, Container gibt es nicht', 'content', 99);
$case('content, anderer Mandant', 'content', 1, ['clientId' => 2] + $admin);
$case('content, Benutzer', 'content', 1, $user);
$case('content, im Papierkorb', 'content', 11);
$case('media', 'media', 4);
$case('media, zwei Container', 'media', [4, 3]);
$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'hidden' WHERE `id` = 3");
$case('content, ausgeblendet', 'content', 3);
$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'visible' WHERE `id` = 3");

$structure(10, ['comment' => 'Hinweis', 0 => 101], [102]);
$case('content, Hinweistext in einem Block', 'content', 10);

/* 3. Datenbankfehler: Die Maske erscheint ohne die fehlenden Angaben */

foreach( ['template' => ['settingsContent' => null, 'content' => 1], 'workflow' => ['settingsContent' => null], 'role' => ['settingsGroup' => null], 'content_container' => ['content' => 1, 'template' => null], 'fields' => ['content' => 1], 'user' => ['user' => null, 'rule' => null], 'user_group_client' => ['template' => null], 'languages' => ['user' => null]] as $table => $areas ) {
    tBroken($table, function() use ( $case, $table, $areas ) {
        foreach( $areas as $area => $containerId ) {
            $case("Datenbankfehler $table, $area", $area, $containerId);
        }
    });
}

/* 4. Ab 101 Personen wird im Dialog ausgewählt statt in einer Liste */

for( $id = 1001; $id <= 1098; $id++ ) {
    $person($id, 'Person', "Nr. $id", 1, 'user');
}
$count = fn(string $name, string $area) => $case($name, $area);
$count('100 Personen', 'rule');
$cases['100 Personen'] = 'Personen zur Auswahl: '. substr_count($cases['100 Personen'], 'Nr. ') / 2;
$person(1099, 'Person', 'Nr. 1099', 1, 'user');
foreach( ['rule', 'template', 'user'] as $area ) {
    $case("101 Personen, $area", $area);
}
for( $id = 2001; $id <= 2100; $id++ ) {
    $person($id, 'Person', "Nr. $id", null, 'superadmin');
}
$case('101 Superadmins', 'settingsSuperadmin', null, $superadmin);

tCompareCases($cases);
