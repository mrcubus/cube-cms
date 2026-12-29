<?php

// CUBE CMS, Copyright (C) Daniel Smolcic. Lizenz: AGPL-3.0-only (LICENSE) mit Zusatzerlaubnis für Templates, Regeln und Inhalte
// (LICENSE-EXCEPTION.md). Ohne jede Gewährleistung.

/* Startdatei der Website: gibt einen Beitrag mit seinem Template aus. Die Arbeit machen die Klassen in admin/src/Website. */

// Ohne config.php ist das CMS noch nicht installiert: zum Installer weiterleiten
if( !is_file(__DIR__ . '/admin/include/config.php') ) {
    if( is_file(__DIR__ . '/install/index.php') ) {
        $installUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/install/';
        header('Location: ' . $installUrl, true, 302);
        exit;
    }
    http_response_code(503);
    echo 'CUBE CMS is not installed yet.';
    exit;
}

require_once __DIR__ . '/admin/src/autoload.php';

try {
    $cbRequest = Cube\Website\PageRequest::read($_GET);

    include_once __DIR__ . '/admin/include/config.php';

    // Session wird nur für die Vorschau benötigt (dieselbe wie im Backend)
    if( isset($_GET['hash']) ) {
        include_once C_BACKEND_PATH . 'function/function.cbSessionStart.php';
    }

    // In der Vorschau wird nirgends gecacht (siehe Website\Output)
    define('C_PREVIEW', Cube\Website\Preview::isValid($cbRequest, $_GET['hash'] ?? null, $_SESSION ?? []));

    $cbWebsite = new Cube\Website\Website($cbRequest);
    $cbPage = $cbWebsite->page(C_PREVIEW);
} catch( Cube\Website\PageError $e ) {
    $e->response->send();
    exit;
}

// cbData(), cbTemplate() und alles andere, was Templates aufrufen
include_once C_BACKEND_PATH . 'frontend/functions.php';

$cbState = cbState(new Cube\Website\RenderState($cbWebsite->pdo, $cbRequest->clientId, C_PREVIEW ? (int) $cbRequest->postId : 0));
$cbState->postId    = $cbPage->post['id'] ?? null;
$cbState->cachetime = $cbPage->cachetime;

// Das Template läuft hier, nicht in einer Klasse: Es sieht diese Variablen, und was es selbst anlegt, ist für eigene Funktionen
// mit "global" erreichbar. Umbenennen oder Entfernen macht bestehende Templates kaputt.
$pdo           = $cbWebsite->pdo;
$cbParam       = $cbRequest->toArray();
$clientId      = $cbRequest->clientId;
$postId        = $cbRequest->postId;
$contentArray  = $cbPage->post;
$templateArray = $cbPage->template;

// Diese gehören zum Stand der Ausgabe (siehe RenderState): Ändert ein Template sie, gilt das auch für cbData() und die anderen
$postId_TEMP   = &$cbState->postId;
$tempvar       = &$cbState->tempvar;
$listval       = &$cbState->list;
$cachetime     = &$cbState->cachetime;
$cbRenderError = &$cbState->incomplete;

$cbOutput = new Cube\Website\PageOutput(cbOutput()->cache, $cbPage, C_PREVIEW);

if( !$cbOutput->fromCache() ) {
    $cbOutput->start();
    try {
        include $templateArray['path'];
    } catch( Throwable $e ) {
        $cbOutput->failed($e);
    }
    $cbOutput->finish(!$cbState->incomplete);
}
