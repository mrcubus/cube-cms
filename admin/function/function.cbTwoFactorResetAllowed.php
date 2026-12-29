<?php

/* Darf der angemeldete Benutzer die Zwei-Faktor-Anmeldung eines anderen Kontos zurücksetzen? */

// Nur Administratoren, nicht für sich selbst (dafür gibt es das Profil) und nicht bei Konten, die auch zu einem
// anderen Mandanten oder einem Superadmin gehören (siehe cbUserAccountLocked). false auch, wenn sie ausgeschaltet ist.
function cbTwoFactorResetAllowed(
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    int $userId         # user.id
): bool
{
    if( !in_array($permission['type'], ['superadmin', 'admin'], true) || $userId == $permission['userId'] ) {
        return false;
    }

    include_once C_BACKEND_PATH .'function/function.cbUserAccountLocked.php';
    include_once C_BACKEND_PATH .'function/function.cbTwoFactorRead.php';

    return !cbUserAccountLocked($pdo, $permission, $userId) && is_array(cbTwoFactorRead($pdo, $userId));
}

?>