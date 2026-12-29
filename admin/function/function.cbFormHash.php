<?php

/* Formular-Hash (Schutz gegen CSRF) */

// Hash erzeugen: bindet Bereich, Aktion, ID und Benutzer an die aktuelle Session
function cbFormHash(
    string $zone,
    string $action,
    ?string $id,
    int|string $ugcId
): string
{
    return hash_hmac(
        'sha256',
        $zone .'|'. $action .'|'. ( $id ?? '' ) .'|'. $ugcId,
        (string)( $_SESSION['sessionId'] ?? '' )
    );
}

// Hash prüfen
function cbFormHashValid(
    mixed $hash,
    string $zone,
    string $action,
    ?string $id,
    int|string $ugcId
): bool
{
    // Ohne Session-Schlüssel ist jeder Hash ungültig
    if( empty($_SESSION['sessionId']) || !is_string($hash) ) {
        return false;
    }

    return hash_equals( cbFormHash($zone, $action, $id, $ugcId), $hash );
}

?>