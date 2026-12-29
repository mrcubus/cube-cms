<?php

/* Berechtigung im Verwaltungsbereich prüfen */

// Darf der Benutzer im Bereich <area> die Aktion <action> ausführen?
// Admins dürfen alles, Benutzer nur mit $permission['admin'][<area>][<action>] == 1 (siehe src/Access/Access.php)
function cbHasAdminPermission(
    array $permission,
    string $area,
    string $action
): bool
{
    return ( new Cube\Access\Access($permission) )->admin($area, $action);
}

?>