<?php

/* Lesen-Ansicht: Name von Ersteller oder Änderer, mit Link, wenn der Benutzer ihn ansehen darf */

function cbContentViewUser(
    array $permission,  # Zugriffsrechte
    array $person,      # Person, siehe cbPostAuthorPersons()
    bool $deleted       # Konto gelöscht?
): string
{
    $name = cbHtml($person['name']);

    if( $deleted ) {
        return '<strike>'. $name .'</strike>';
    }

    // Superadmins sieht nur ein Superadmin
    if( ( $person['type'] ?? null ) == 'superadmin' ) {
        return $permission['type'] == 'superadmin' ? '<a href="'. C_BACKEND_URL .'superadmin/?'. cbBuildQuery(['id' => $person['ugcId']]) .'">'. $name .'</a>' : $name;
    }

    if(
        $permission['type'] == 'admin' ||
        ( $permission['type'] == 'user' && in_array( $person['groupId'], (array)( $permission['group']['view'] ?? [] ) ) )
    ) {
        return '<a href="'. C_BACKEND_URL .'user/?'. cbBuildQuery(['id' => $person['ugcId']]) .'">'. $name .'</a>';
    }

    return $name;
}

?>
