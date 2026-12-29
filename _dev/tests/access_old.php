<?php

/* Rechteprüfung, wie sie vor den Klassen in admin/src war: unveränderte Kopien als Maßstab für access.php */

// Darf der Benutzer im Bereich <area> die Aktion <action> ausführen?
// Admins dürfen alles, Benutzer nur mit $permission['admin'][<area>][<action>] == 1
function tOldHasAdminPermission(
    array $permission,
    string $area,
    string $action
): bool
{
    if( ( $permission['type'] ?? null ) === 'admin' ) {
        return true;
    }

    return ( $permission['type'] ?? null ) === 'user'
        && isset($permission['admin'][$area][$action])
        && $permission['admin'][$area][$action] == 1;
}

// Wird beim Löschen, endgültigen Löschen, Papierkorb leeren und Wiederherstellen von Rollen
// verwendet: Ein Benutzer darf nur Rollen anfassen, die nicht mehr können als er selbst.
// Admins dürfen immer.
//
// $role ist der Rohdatensatz aus der Tabelle `role` (SELECT *), $permission das Ergebnis von
// cbPermission().
function tOldRoleCovered(
    array $role,       # Datensatz der Rolle (Rohwerte aus der DB)
    array $permission  # Zugriffsrechte des Benutzers
): bool
{
    // Admins dürfen alles
    if( ( $permission['type'] ?? null ) === 'admin' ) {
        return true;
    }

    // Container-Rechte
    foreach( ['content', 'media', 'template', 'rule', 'group'] as $area )
    {
        // Globale Suche
        if( !empty($role[$area .'SearchGlobal']) && empty($permission[$area]['searchGlobal']) ) {
            return false;
        }

        // Rechte pro Container: Jede ID der Rolle muss auch beim Benutzer vorhanden sein
        foreach( ['view', 'edit', 'delete', 'deleteOwn', 'new', 'searchLocal'] as $right )
        {
            $json = $role[$area . ucfirst($right)] ?? null;

            if( is_null($json) || $json === '' ) {
                continue;
            }

            $roleIds = json_decode($json, true);

            if( !is_array($roleIds) || empty($roleIds) ) {
                continue;
            }

            $ownIds = $permission[$area][$right] ?? null;
            $ownIds = is_array($ownIds) ? array_map('strval', array_filter($ownIds, 'is_scalar')) : [];

            foreach( $roleIds as $id )
            {
                if( !is_scalar($id) || !in_array( (string)$id, $ownIds, true ) ) {
                    return false;
                }
            }
        }
    }

    // Verwaltungsrechte
    foreach( ['content', 'media', 'template', 'rule', 'group', 'role', 'workflow', 'approval'] as $adminArea )
    {
        foreach( ['new', 'edit', 'delete'] as $adminAction )
        {
            $column = 'admin'. ucfirst($adminArea) . ucfirst($adminAction);

            if( !empty($role[$column]) && empty($permission['admin'][$adminArea][$adminAction]) ) {
                return false;
            }
        }
    }

    return true;
}
