<?php

/* Suchergebnisse je Bereich: Welche Einträge findet jedes Suchfeld mit jedem Vergleich? Mit searchresults.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\searchresults.php neu
// schreibt searchresults.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Aufbau: je Bereich ein Fall, je Feld und Vergleich eine Zeile "Vergleich "Wert": Treffer | ausgeschlossen: Treffer".
// Die Einträge heißen A (alles ausgefüllt), B (andere Werte), N (ohne Angaben) und L (leere Texte, 0 statt nichts).
// Beiträge und Medien: siehe selectsearch.php und content.php, Einstellungen mit Baum: siehe die Tests der Bereiche.

include __DIR__ .'/contentsetup.php';

use Cube\Overview\ListState;

foreach( ['cbLanguageLoad', 'cbSearchFields', 'cbSearchArray', 'cbValidateDate'] as $function ) {
    if( file_exists(C_BACKEND_PATH ."function/function.$function.php") ) {
        include_once C_BACKEND_PATH ."function/function.$function.php";
    }
}
include C_BACKEND_PATH .'lang/de-DE/language.php';

/* Daten */

$pdo->exec('DELETE FROM `cube_workflow`');
$pdo->exec('DELETE FROM `cube_template`');
$pdo->exec("DELETE FROM `cube_languages`");
foreach( [1 => 'de-DE', 2 => 'en-GB'] as $id => $code ) {
    tInsert($pdo, 'languages', ['id' => $id, 'htmlLang' => $code, 'name' => $code, 'status' => 1]);
}

$past = ['valid' => 'limited', 'validFrom' => '2020-01-01 00:00:00', 'validTill' => '2020-02-01 00:00:00'];
$always = ['valid' => 'permanent'];

// Was alle haben: Zeitpunkte, Personen und Kommentar, 11 bis 14 sind die IDs
$common = [
    'A' => ['id' => 11, 'created' => '2026-03-01 08:30:15', 'createdBy' => 101, 'changed' => '2026-04-01 12:00:00', 'changedBy' => 101],
    'B' => ['id' => 12, 'created' => '2026-03-02 00:00:00', 'createdBy' => 102, 'changed' => '2026-04-01 23:59:59', 'changedBy' => 102],
    'N' => ['id' => 13, 'created' => null, 'createdBy' => null, 'changed' => null, 'changedBy' => null],
    'L' => ['id' => 14, 'created' => '2026-03-01 08:30:40', 'createdBy' => 101, 'changed' => null, 'changedBy' => null]
];
$texts = fn(array $columns) => [
    'A' => array_map(fn(string $name) => "Alpha 100%_$name \\ Ärger", $columns),
    'B' => array_map(fn(string $name) => "beta 1000 $name", $columns),
    'N' => array_map(fn() => null, $columns),
    'L' => array_map(fn() => '', $columns)
];
$insert = function(string $table, array $columns, array $rows, array $data = []) use ( $pdo, $common, $texts ): void {
    $text = $texts(array_combine($columns, $columns));
    foreach( $common as $key => $values ) {
        tInsert($pdo, $table, ( $rows[$key] ?? [] ) + $data + $text[$key] + $values);
    }
};

$insert('role', ['name', 'comment'], [], ['clientId' => 1]);
$insert('workflow', ['name', 'comment'], [], ['clientId' => 1]);
$insert('api', ['name', 'comment', 'issuer'], [], ['clientId' => 1, 'status' => 'active'] + $always);
$insert('rule', ['name', 'comment', 'function'], [], ['clientId' => 1, 'containerId' => 1, 'status' => 'active']);
$insert('client', ['name', 'comment', 'domain', 'port', 'protocol'], ['A' => ['status' => 'active'] + $always, 'B' => ['status' => 'inactive'] + $always, 'N' => ['status' => 'active'] + $past, 'L' => ['status' => 'inactive'] + $past]);
$insert('template', ['label', 'comment', 'filename'], [
    'A' => ['type' => 'code', 'cachetime' => 60, 'containers' => null],
    'B' => ['type' => 'query', 'cachetime' => 600, 'containers' => '[1,4]'],
    'N' => ['type' => 'query', 'containers' => '[14]'],
    'L' => ['type' => 'code', 'cachetime' => 0, 'containers' => '[]']
], ['clientId' => 1, 'containerId' => 1, 'random' => 'r']);

// Benutzer 11-14 mit den Zugängen 21-24, Superadmins 31-34 mit den Zugängen 41-44
$account = ['organization', 'department', 'position', 'street', 'hnr', 'postalCode', 'city', 'phone', 'email', 'firstname', 'lastname'];
foreach( ['user' => 0, 'superadmin' => 20] as $type => $plus )
{
    $rows = [
        'A' => ['verified' => 1, 'emailPending' => 'neu@example.test', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'hnr' => '12a', 'postalCode' => '01234'],
        'B' => ['verified' => 1, 'emailPending' => null, 'language' => 2, 'dateFormat' => 'Y-m-d', 'timeFormat' => '12h', 'hnr' => '7', 'postalCode' => '70000'],
        'N' => ['verified' => null, 'emailPending' => null, 'email' => "nur$type@example.test"],
        'L' => ['verified' => 0, 'emailPending' => '', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h']
    ];
    $text = $texts(array_combine($account, $account));
    foreach( $text as $key => &$values ) {
        // Jede Adresse gibt es nur einmal: die der Superadmins endet mit "!"
        $values['email'] .= $values['email'] !== null && $type === 'superadmin' ? '!' : '';
    }
    unset($values);

    foreach( $common as $key => $values ) {
        tInsert($pdo, 'user', $rows[$key] + ['id' => $values['id'] + $plus, 'password' => ''] + $text[$key]);
        tInsert($pdo, 'user_group_client', ['id' => $values['id'] + 10 + $plus, 'userId' => $values['id'] + $plus, 'clientId' => $type === 'user' ? 1 : null, 'groupId' => $type === 'user' ? 1 : null,
            'type' => $type === 'user' && $key === 'B' ? 'admin' : $type, 'status' => ['A' => 'active', 'B' => 'inactive', 'N' => 'active', 'L' => 'active'][$key],
            'lastLogin' => $values['created'], 'lastAction' => $values['changed']] + ( $key === 'B' ? $past : $always ) + $values);
    }
}

/* Suchen: über die Prüfung der Maske und die Abfrage der Übersicht, wie die Seiten selbst */

$zones = [];
$accounts = new Cube\User\AccountRepository($pdo, C_TABLEPREFIX);
$found = function(string $area, array $search, array $fields) use ( $pdo, $lang, $accounts, &$zones ): string
{
    global $messages;

    $checked = cbSearchArray($lang, $search, null, $fields);
    if( $checked['error'] ) {
        return 'Maske: '. strip_tags(implode(' ', $checked['error']));
    }
    $search = $checked['data'];
    $list = new ListState($zones, $area, ['action' => 'searchResult'], ['id'], 'id');

    try {
        $items = match( $area ) {
            'settingsRole'       => ( new Cube\Role\RoleRepository($pdo, C_TABLEPREFIX, 1) )->page($list, $search),
            'settingsWorkflow'   => ( new Cube\Workflow\WorkflowRepository($pdo, C_TABLEPREFIX, 1) )->page($list, $search),
            'settingsApi'        => ( new Cube\Api\ApiRepository($pdo, C_TABLEPREFIX, 1) )->page($list, null, $search)['items'],
            'settingsClient'     => ( new Cube\Client\ClientRepository($pdo, C_TABLEPREFIX, $accounts) )->page($list, $search, $lang)['items'],
            'settingsSuperadmin' => ( new Cube\Superadmin\SuperadminRepository($pdo, C_TABLEPREFIX, $accounts) )->page($list, $search, $lang)['items'],
            'rule'               => ( new Cube\Rule\RuleOverview($pdo, C_TABLEPREFIX, 1) )->page(1, $list, null, $search, $lang)['items'],
            'template'           => ( new Cube\Template\TemplateOverview($pdo, C_TABLEPREFIX, 1) )->page(1, $list, null, $search, $lang)['items'],
            'user'               => ( new Cube\User\UserOverview($pdo, C_TABLEPREFIX, 1) )->page(1, $list, null, $search, $lang)['items']
        };
    } catch( PDOException $e ) {
        return 'Fehler '. $e->getCode() . ( preg_match("/Unknown column '.*?'/", $e->getMessage(), $m) ? " $m[0]" : '' );
    }

    $names = '';
    foreach( $items as $id => $item ) {
        $names .= [11 => 'A', 12 => 'B', 13 => 'N', 14 => 'L'][( (int)( $item['id'] ?? $id ) - 11 ) % 20 + 11];
    }
    $found = str_split($names);
    sort($found);
    return implode('', $found) ?: '-';
};

$line = fn(string $field, string $operator, mixed $value, string $condition = 'include') => ['condition' => $condition, 'field' => $field, 'operator' => $operator, 'value' => $value];

/* 1. Jedes Feld mit jedem Vergleich, den die Maske dafür anbietet */

$cases = [];
$messages = [];
$operators = ['equal', 'like', 'start', 'end', 'greater', 'greaterEqual', 'empty', 'regex', 'in'];

foreach( ['settingsRole', 'settingsWorkflow', 'settingsApi', 'settingsClient', 'rule', 'template', 'user', 'settingsSuperadmin'] as $area )
{
    file_put_contents(T_WORK .'php.log', '');
    $messages = [];
    $lines = '';
    $fields = cbSearchFields($lang, $pdo, ['type' => $area === 'settingsSuperadmin' ? 'superadmin' : 'admin'] + $admin, $area, null);
    ksort($fields);

    foreach( array_diff_key($fields, [0 => 0]) as $name => $field )
    {
        // Der Code steht in Dateien, siehe templates.php
        if( $name === 'code' ) {
            continue;
        }

        $tests = [];

        if( $field['type'] === 'boolean' ) {
            $tests = [['booleanTrue', ''], ['booleanFalse', '']];
        }
        elseif( $field['type'] === 'datetime' ) {
            $day = in_array($name, ['changed', 'lastAction']) ? '2026-04-01' : '2026-03-01';
            foreach( ['equal', 'like', 'start', 'end', 'greater', 'greaterEqual'] as $operator ) {
                foreach( ['', $day === '2026-04-01' ? '12:00' : '08:30'] as $time ) {
                    $tests[] = [$operator, ['date' => $day, 'time' => $time]];
                }
            }
            $tests[] = ['empty', ''];
        }
        elseif( $field['type'] === 'select' ) {
            foreach( str_ends_with($name, 'Containers') ? [1, 4] : ( in_array($name, ['createdBy', 'changedBy']) ? [101, 102] : array_slice(array_keys($field['options']), 0, 3) ) as $value ) {
                $tests[] = ['equal', (string)$value];
            }
            $tests[] = ['empty', ''];
        }
        else
        {
            $number = in_array($name, ['id', 'createdBy', 'changedBy', 'cachetime']);
            [$whole, $part] = match( true ) {
                $name === 'id'         => [$area === 'settingsSuperadmin' ? '32' : '12', '1'],
                $name === 'cachetime'  => ['60', '60'],
                $number                => ['101', '10'],
                $name === 'hnr'        => ['12A', '2'],
                $name === 'postalCode' => ['01234', '0'],
                default                => ["ALPHA 100%_$name \\ ärger", '0%_']
            };
            foreach( $operators as $operator ) {
                $tests[] = [$operator, match( $operator ) {
                    'empty' => '',
                    'in'    => "$whole, gibt es nicht",
                    'regex' => $number ? '^1' : '^Al.*r$',
                    'like'  => $part,
                    'start' => $number || $part !== '0%_' ? $part : 'alpha 100%',
                    'end'   => $number || $part !== '0%_' ? $part : '\\ ärger',
                    default => $whole
                }];
            }
        }

        $lines .= "$name ({$field['type']})\n";
        foreach( $tests as [$operator, $value] ) {
            $text = "$operator ". ( is_array($value) ? trim(implode(' ', $value)) : $value );
            $in = $found($area, ['s' => ['z' => $line($name, $operator, $value)]], $fields);
            $out = $found($area, ['s' => ['z' => $line($name, $operator, $value, 'exclude')]], $fields);
            $lines .= "    $text: $in | ausgeschlossen: $out\n";

            // Jeder Eintrag ist entweder Treffer oder ausgeschlossen
            if( !str_starts_with($in, 'Maske') ) {
                $all = str_split(str_replace('-', '', $in . $out));
                sort($all);
                tCheck("$area, $name $text: ausgeschlossen ist das Gegenteil", $all === ['A', 'B', 'L', 'N'], "$in | $out");
            }
        }
    }
    $cases[$area] = tFieldHtml($lines);
}

/* 2. Mehrere Zeilen und Blöcke */

$fields = cbSearchFields($lang, $pdo, $admin, 'settingsRole', null);
$lines = '';
foreach( [
    'oder'                              => ['a' => [$line('name', 'start', 'alpha'), $line('name', 'start', 'beta')]],
    'oder, zwei Felder'                 => ['a' => [$line('name', 'start', 'alpha'), $line('comment', 'start', 'beta')]],
    'und'                               => ['a' => [$line('name', 'like', 'a')], 'b' => [$line('comment', 'start', 'beta')]],
    'und, kein Treffer'                 => ['a' => [$line('name', 'start', 'alpha')], 'b' => [$line('comment', 'start', 'beta')]],
    'oder mit (LEER)'                   => ['a' => [$line('name', 'start', 'alpha'), $line('name', 'empty', '')]],
    'oder mit nicht (LEER)'             => ['a' => [$line('name', 'start', 'alpha'), $line('comment', 'empty', '', 'exclude')]],
    'nicht (LEER) oder leerer Name'     => ['a' => [$line('comment', 'empty', '', 'exclude'), $line('name', 'empty', '')]],
    'zweimal ausgeschlossen'            => ['a' => [$line('name', 'start', 'alpha', 'exclude')], 'b' => [$line('name', 'start', 'beta', 'exclude')]],
    'Name des Blocks mit Sonderzeichen' => ['a b' => [$line('name', 'start', 'alpha')]]
] as $name => $search ) {
    $lines .= "$name: ". $found('settingsRole', $search, $fields) ."\n";
}
$cases['Mehrere Zeilen und Blöcke'] = $lines;

tCompareCases($cases);
