<?php

/* Suche in Benutzern, Rollen, Regeln, Templates usw. (SearchCriteria): Operator „Enthalten in“ und eingeschleustes SQL */

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';

$super = $browser($url);
tCheck('Superadmin meldet sich an', $signIn($super, 'super@example.test')['code'] === 302);

// Zwei Datensätze je Bereich, gesucht wird nur der erste
$name = "Treffer O'Neil \\ Eins";
$ruleContainer = tInsert($pdo, 'rule_container', ['clientId' => $clientId, 'name' => 'Regeln', 'visibility' => 'visible', 'itemsPerPage' => 25, 'sort' => 'name', 'order' => 'asc']);
$pdo->exec("UPDATE `cube_template_container` SET `itemsPerPage` = 25, `sort` = 'label', `order` = 'asc' WHERE `id` = $templates");
foreach( [$name, 'Anderer'] as $i => $value ) {
    tInsert($pdo, 'role', ['clientId' => $clientId, 'name' => $value]);
    tInsert($pdo, 'workflow', ['clientId' => $clientId, 'name' => $value]);
    tInsert($pdo, 'rule', ['clientId' => $clientId, 'containerId' => $ruleContainer, 'name' => $value, 'function' => "regel$i"]);
    tInsert($pdo, 'template', ['clientId' => $clientId, 'containerId' => $templates, 'type' => 'code', 'random' => 'r', 'filename' => "vorlage$i", 'label' => $value]);
    tInsert($pdo, 'api', ['clientId' => $clientId, 'name' => $value, 'status' => 'active', 'valid' => 'permanent']);
    tInsert($pdo, 'client', ['name' => $value, 'status' => 'active', 'valid' => 'permanent']);
    foreach( ['user' => $admin['groupId'], 'superadmin' => null] as $type => $groupId ) {
        $id = tInsert($pdo, 'user', ['email' => "$type$i@example.test", 'password' => '', 'verified' => 1, 'firstname' => 'Test', 'lastname' => $value, 'language' => 1]);
        tInsert($pdo, 'user_group_client', ['userId' => $id, 'groupId' => $groupId, 'clientId' => $groupId ? $clientId : null, 'type' => $type, 'status' => 'active', 'valid' => 'permanent']);
    }
}

// Bereich => [Browser, Zusatz in der URL, Suchfeld]
$areas = [
    'role'       => [$request, '', 'name'],
    'workflow'   => [$request, '', 'name'],
    'apis'       => [$request, '', 'name'],
    'user'       => [$request, "&group={$admin['groupId']}", 'lastname'],
    'rule'       => [$request, "&container=$ruleContainer", 'name'],
    'template'   => [$request, "&container=$templates", 'label'],
    'client'     => [$super, '', 'name'],
    'superadmin' => [$super, '', 'lastname'],
];

foreach( $areas as $area => [$browse, $extra, $fieldname] )
{
    // Suche abschicken. Rückgabe: Stehen „Treffer …“ und „Anderer“ in der Ergebnistabelle?
    $find = function(string $value, string $operator = 'in', string $set = 'abc') use ( $browse, $area, $extra, $fieldname, $form ): array|string {
        $values = $form($browse("$area/?action=search$extra")['html'], 'search') ?? [];
        $values['search'] = [$set => ['def' => ['condition' => 'include', 'field' => $fieldname, 'operator' => $operator, 'value' => $value]]];
        $response = $browse("$area/?action=search$extra", $values);
        $result = $browse("$area/?action=searchResult$extra");
        if( $response['code'] !== 302 || $result['code'] !== 200 ) {
            return "{$response['code']} {$result['code']} {$result['location']}";
        }
        preg_match('~<table.*</table>~s', $result['html'], $m);
        $table = html_entity_decode($m[0] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return [str_contains($table, 'Treffer'), str_contains($table, 'Anderer')];
    };

    tCheck("$area: ein Wert, mit Hochkomma und Backslash", ( $found = $find($name) ) === [true, false], $found);
    tCheck("$area: mehrere Werte", ( $found = $find("Gibt es nicht,  $name , anderer, 5") ) === [true, true], $found);
    tCheck("$area: kein Treffer", ( $found = $find('Gibt es nicht, 5') ) === [false, false], $found);

    // Mit und ohne LOWER(...) um die Werte
    foreach( ["x\\') OR 1=1 ) -- ", "x\\')) OR 1=1 ) -- ", "x') OR 1=1 ) -- ", "x')) OR 1=1 ) -- "] as $attack ) {
        tCheck("$area: SQL im Wert wirkt nicht: $attack", ( $found = $find($attack .'x') ) === [false, false], $found);
    }

    // Der Name des Suchblocks kommt ebenfalls aus dem Formular
    $log = count(tLog());
    $find('', 'booleanFalse', 'x.`y` IS NULL OR SQLTEST');
    tCheck("$area: SQL im Namen des Suchblocks wirkt nicht", count(tLog()) === $log && !str_contains((string)@file_get_contents(T_WORK .'php.log'), 'SQLTEST'), tLog());
}

/* Ja/Nein-Felder: „Gesetzt“ und „Nicht gesetzt“ */

// „Treffer …“ hat eine bestätigte und eine neue, noch unbestätigte E-Mail-Adresse, „Anderer“ nichts davon
$pdo->exec("UPDATE `cube_user` SET `emailPending` = 'neu@example.test' WHERE `lastname` LIKE 'Treffer%'");

foreach( ['leer' => 'NULL', '0' => '0'] as $label => $verified )
{
    $pdo->exec("UPDATE `cube_user` SET `verified` = $verified WHERE `lastname` = 'Anderer'");

    foreach( ['user', 'superadmin'] as $area ) {
        [$browse, $extra] = $areas[$area];
        foreach( ['verified', 'emailPending'] as $fieldname ) {
            foreach( ['include booleanTrue' => [true, false], 'include booleanFalse' => [false, true], 'exclude booleanTrue' => [false, true], 'exclude booleanFalse' => [true, false]] as $case => $expected )
            {
                [$condition, $operator] = explode(' ', $case);
                $values = $form($browse("$area/?action=search$extra")['html'], 'search') ?? [];
                $values['search'] = ['abc' => ['def' => ['condition' => $condition, 'field' => $fieldname, 'operator' => $operator]]];
                $response = $browse("$area/?action=search$extra", $values);
                $result = $browse("$area/?action=searchResult$extra");
                preg_match('~<table.*</table>~s', $result['html'], $m);
                $found = [str_contains($m[0] ?? '', 'Treffer'), str_contains($m[0] ?? '', 'Anderer')];
                tCheck("$area: $fieldname $case (nicht bestätigt = $label)", $response['code'] === 302 && $result['code'] === 200 && $found === $expected, $found);
            }
        }
    }
}

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
