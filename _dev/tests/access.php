<?php

/* Klassen Rights, Access und RolePolicy: entscheiden sie genauso wie die früheren Funktionen (access_old.php)? */

include __DIR__ .'/lib.php';

define('C_TABLEPREFIX', 'cube_');
ini_set('log_errors', '1');
ini_set('error_log', T_WORK .'php.log');

require T_ROOT .'admin/src/autoload.php';
include __DIR__ .'/access_old.php';
include T_ROOT .'admin/function/function.cbHasAdminPermission.php';
include T_ROOT .'admin/function/function.cbPermission.php';

use Cube\Access\Access;
use Cube\Access\Rights;
use Cube\Role\Role;
use Cube\Role\RolePolicy;
use Cube\Role\RoleRights;

/* 1. Rights kennt genau die Spalten der Tabelle `role` */

$pdo = tDatabase();
$known = [];
foreach( Rights::AREAS as $area ) {
    $known[] = Rights::searchGlobalColumn($area);
    foreach( Rights::RIGHTS as $right ) {
        $known[] = Rights::column($area, $right);
    }
}
foreach( Rights::ADMIN_AREAS as $area ) {
    foreach( Rights::ADMIN_ACTIONS as $action ) {
        $known[] = Rights::adminColumn($area, $action);
    }
}
// mediaWorkflow ist eine unbenutzte Altlast, die Zuordnung steht in `role_workflow`
$other = ['id', 'deleted', 'clientId', 'name', 'comment', 'status', 'mediaWorkflow', 'version', 'created', 'createdBy', 'changed', 'changedBy'];
$columns = array_diff($pdo->query('SHOW COLUMNS FROM `cube_role`')->fetchAll(PDO::FETCH_COLUMN), $other);
tCheck('Rights: jede Rechte-Spalte, keine zu viel', !array_diff($columns, $known) && !array_diff($known, $columns) && count($known) === count(array_unique($known)), [array_diff($columns, $known), array_diff($known, $columns)]);

/* 2. Verwaltung: jede Kombination wie früher, direkt und über cbHasAdminPermission() */

$types = ['admin', 'user', 'superadmin', 'unbekannt', null];
$wrong = [];
$allowed = $denied = 0;
foreach( $types as $type ) {
    foreach( Rights::ADMIN_AREAS as $area ) {
        foreach( ['view', ...Rights::ADMIN_ACTIONS] as $action ) {
            foreach( ['fehlt', null, 0, '0', '', 1, '1', true, 2] as $value ) {
                $permission = ['type' => $type] + ( $value === 'fehlt' ? [] : ['admin' => [$area => [$action => $value]]] );
                $old = tOldHasAdminPermission($permission, $area, $action);
                $old ? $allowed++ : $denied++;
                if( ( new Access($permission) )->admin($area, $action) !== $old || cbHasAdminPermission($permission, $area, $action) !== $old ) {
                    $wrong[] = [$type, $area, $action, $value];
                }
            }
        }
    }
}
$access = new Access([]);
tCheck("Verwaltung: wie früher ($allowed erlaubt, $denied verboten)", !$wrong && $allowed > 0 && $denied > 0, array_slice($wrong, 0, 3));
tCheck('Ohne Rechte-Array: nichts erlaubt', !$access->isAdmin() && !$access->admin('role', 'view') && !$access->container('content', 'view', 1) && !$access->searchGlobal('content'));

/* 3. Container: wie die Bedingung, die bisher in den Bereichen steht */

$wrong = [];
$allowed = $denied = 0;
foreach( $types as $type ) {
    foreach( [null, [], ['1', '12'], [1, 12], ['2'], 'kaputt', '12'] as $ids ) {
        foreach( [1, '1', 2, '12', 120] as $id )
        {
            $permission = ['type' => $type, 'content' => ['delete' => $ids]];
            $old = $type === 'admin' || ( $type === 'user' && isset($permission['content']['delete']) && is_array($permission['content']['delete']) && in_array($id, $permission['content']['delete']) );
            $old ? $allowed++ : $denied++;
            if( ( new Access($permission) )->container('content', 'delete', $id) !== $old ) {
                $wrong[] = [$type, $ids, $id];
            }
        }
    }
}
tCheck("Container: wie bisher ($allowed erlaubt, $denied verboten)", !$wrong && $allowed > 0 && $denied > 0, array_slice($wrong, 0, 3));

$access = new Access(['type' => 'user', 'content' => ['view' => ['1', ['5'], null]], 'media' => ['view' => ['7']]]);
tCheck('Container ansehen ohne Angabe des Bereichs', $access->containerView(1) && $access->containerView('7') && !$access->containerView(2) && ( new Access(['type' => 'admin']) )->containerView(2) && !( new Access(['type' => 'superadmin']) )->containerView(1));
tCheck('Container: anderes Recht, anderer Bereich, ungültige Einträge', $access->container('content', 'view', 1) && !$access->container('content', 'edit', 1) && !$access->container('media', 'view', 1)
    && !$access->container('content', 'view', 5) && !$access->container('content', 'view', '') && !$access->container('content', 'view', '1x') && !$access->container('content', 'view', '01'));

/* 4. Echte Rollen aus der Datenbank, gelesen mit cbPermission() */

tInsert($pdo, 'client', ['id' => 1, 'name' => 'Mandant', 'status' => 'active', 'valid' => 'permanent']);
tInsert($pdo, 'role', ['id' => 1, 'clientId' => 1, 'name' => 'Rolle']);
tInsert($pdo, 'group', ['id' => 1, 'clientId' => 1, 'name' => 'Gruppe', 'roleId' => 1]);
tInsert($pdo, 'user', ['id' => 1, 'email' => 'user@example.test', 'password' => '', 'verified' => 1]);
tInsert($pdo, 'user_group_client', ['id' => 1, 'userId' => 1, 'groupId' => 1, 'clientId' => 1, 'type' => 'user', 'status' => 'active', 'valid' => 'permanent']);

// Zufällige, aber bei jedem Lauf gleiche Rechte. $share: Anteil der gesetzten Rechte in Prozent
mt_srand(1);
$random = function(int $share): array {
    $row = [];
    foreach( Rights::AREAS as $area ) {
        $row[Rights::searchGlobalColumn($area)] = mt_rand(1, 100) <= $share ? 1 : null;
        foreach( Rights::RIGHTS as $right ) {
            $ids = array_values(array_filter([1, 2, 3], fn() => mt_rand(1, 100) <= $share));
            $row[Rights::column($area, $right)] = $ids ? json_encode(mt_rand(0, 1) ? array_map('strval', $ids) : $ids) : [null, '', '[]'][mt_rand(0, 2)];
        }
    }
    foreach( Rights::ADMIN_AREAS as $area ) {
        foreach( Rights::ADMIN_ACTIONS as $action ) {
            $row[Rights::adminColumn($area, $action)] = mt_rand(1, 100) <= $share ? 1 : null;
        }
    }
    return $row;
};
$columnsWrong = $coversWrong = $rightsWrong = [];
$yes = $no = 0;
$update = $pdo->prepare('UPDATE `cube_role` SET '. implode(', ', array_map(fn($column) => "`$column` = :$column", $known)) .' WHERE `id` = 1');
for( $i = 0; $i < 300; $i++ )
{
    // Abwechselnd wenige, viele und fast alle Rechte
    $own = $random([20, 70, 98][$i % 3]);
    $update->execute($own);
    $permission = cbPermission($pdo, 'user', 'api', 1, 1, 1, 1);
    $access = new Access($permission);

    // Jede Antwort passt zum Wert in der Spalte
    foreach( Rights::AREAS as $area ) {
        if( $access->searchGlobal($area) !== !empty($own[Rights::searchGlobalColumn($area)]) ) {
            $columnsWrong[] = Rights::searchGlobalColumn($area);
        }
        foreach( Rights::RIGHTS as $right ) {
            foreach( [1, '2', 3, 4] as $id ) {
                if( $access->container($area, $right, $id) !== in_array($id, json_decode($own[Rights::column($area, $right)] ?? '', true) ?: []) ) {
                    $columnsWrong[] = Rights::column($area, $right) ." $id";
                }
            }
        }
    }
    foreach( Rights::ADMIN_AREAS as $area ) {
        $any = false;
        foreach( Rights::ADMIN_ACTIONS as $action ) {
            $set = !empty($own[Rights::adminColumn($area, $action)]);
            $any = $any || $set;
            if( $access->admin($area, $action) !== $set ) {
                $columnsWrong[] = Rights::adminColumn($area, $action);
            }
        }
        if( $access->admin($area, 'view') !== $any ) {
            $columnsWrong[] = "$area view";
        }
    }

    // Vergleich mit der früheren Prüfung: fremde Rollen, die eigene und die eigene mit einem Recht mehr
    $more = $own;
    $more[Rights::adminColumn(Rights::ADMIN_AREAS[$i % 8], Rights::ADMIN_ACTIONS[$i % 3])] = 1;
    foreach( [$random(1), $random(30), $own, $more, ['mediaView' => '[["1"]]'] + $own, ['mediaView' => 'kaputt'] + $own] as $role ) {
        // Lesen und wieder als Spalten ausgeben ändert nur die Schreibweise der Listen
        $read = RoleRights::fromRow($role);
        if( RoleRights::fromRow($read->columns()) != $read ) {
            $rightsWrong[] = $i;
        }
        // Ohne Superadmin: Für ihn ist der Bereich Rollen schon vorher gesperrt
        foreach( ['user', 'admin'] as $type )
        {
            $person = ['type' => $type] + $permission;
            $old = tOldRoleCovered($role, $person);
            $old ? $yes++ : $no++;
            if( ( new RolePolicy(new Access($person)) )->covers(Role::fromRow($role + ['id' => 2, 'name' => 'Rolle'])) !== $old ) {
                $coversWrong[] = [$i, $type];
            }
        }
    }
}
tCheck('300 Rollen: jede Antwort passt zur Spalte', !$columnsWrong, array_slice($columnsWrong, 0, 5));
tCheck('Rechte einer Rolle: lesen und wieder als Spalten ausgeben', !$rightsWrong, $rightsWrong);
tCheck("Rollen vergleichen: wie früher ($yes ja, $no nein)", !$coversWrong && $yes > 100 && $no > 100, array_slice($coversWrong, 0, 5));

/* 5. Regeln für Rollen, die eigene ist immer gesperrt */

$rules = function(array $person, array $row): string {
    $policy = new RolePolicy(new Access($person));
    $role = Role::fromRow($row + ['id' => 5, 'name' => 'Rolle']);
    return implode(' ', array_keys(array_filter(['neu' => $policy->canCreate(), 'bearbeiten' => $policy->canEdit($role), 'löschen' => $policy->canDelete($role), 'wiederherstellen' => $policy->canRestore($role)])));
};
$user = fn(string ...$actions) => ['type' => 'user', 'roleId' => 9, 'admin' => ['role' => array_fill_keys($actions, 1)]];
foreach( [
    'Admin'                              => [['type' => 'admin', 'roleId' => 5], ['adminGroupNew' => 1], 'neu bearbeiten löschen'],
    'Admin, Papierkorb'                  => [['type' => 'admin', 'roleId' => null], ['deleted' => 1], 'neu löschen wiederherstellen'],
    'alle Rechte an Rollen'              => [$user('new', 'edit', 'delete'), ['adminRoleNew' => 1], 'neu bearbeiten löschen'],
    'alle Rechte, Papierkorb'            => [$user('new', 'edit', 'delete'), ['deleted' => 1], 'neu löschen wiederherstellen'],
    'alle Rechte, stärkere Rolle'        => [$user('new', 'edit', 'delete'), ['adminGroupNew' => 1], 'neu bearbeiten'],
    'alle Rechte, stärkere im Papierkorb' => [$user('new', 'edit', 'delete'), ['adminGroupNew' => 1, 'deleted' => 1], 'neu'],
    'alle Rechte, eigene Rolle'          => [['roleId' => '5'] + $user('new', 'edit', 'delete'), [], 'neu'],
    'alle Rechte, eigene im Papierkorb'  => [['roleId' => '5'] + $user('new', 'edit', 'delete'), ['deleted' => 1], 'neu'],
    'nur neu, Papierkorb'                => [$user('new'), ['deleted' => 1], 'neu wiederherstellen'],
    'nur löschen, Papierkorb'            => [$user('delete'), ['deleted' => 1], 'löschen'],
    'nur bearbeiten'                     => [$user('edit'), [], 'bearbeiten'],
    'Superadmin'                         => [['type' => 'superadmin'] + $user('new', 'edit', 'delete'), [], ''],
] as $label => [$person, $row, $expected] ) {
    tCheck("Regeln, $label: ". ( $expected ?: 'nichts' ), $rules($person, $row) === $expected, $rules($person, $row));
}

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
