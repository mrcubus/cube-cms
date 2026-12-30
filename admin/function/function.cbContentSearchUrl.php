<?php

use Cube\Client\ClientUrl;

/* Adresse der Website in der Suchmaschinen-Vorschau (Bearbeiten-Maske und Lesen-Ansicht) */

function cbContentSearchUrl(
    PDO $pdo,  # DB-Verbindung
    int $clientId
): string
{
    try {
        return ( new ClientUrl($pdo, C_TABLEPREFIX) )->find($clientId, C_FRONTEND_URL);
    } catch( PDOException $e ) {
        error_log('PDO error cbContentSearchUrl: '. $e->getMessage());
        return C_FRONTEND_URL;
    }
}
