<?php

use Cube\Client\ClientUrl;

/* Adresse der Website des Mandanten mit / am Ende, ohne Domain am Mandanten C_FRONTEND_URL */

// Für vollständige Adressen, z.B. canonical, og:url oder eine Sitemap. Wird nicht ausgegeben, sondern zurückgegeben.
function cbClientUrl(): string
{
    static $url = null;
    $state = cbState();

    return $url ??= $state->attempt(
        'cbClientUrl',
        fn() => ( new ClientUrl($state->pdo, C_TABLEPREFIX) )->find($state->clientId, C_FRONTEND_URL),
        C_FRONTEND_URL
    );
}
