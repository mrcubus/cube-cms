<?php

declare(strict_types=1);

/**
 * api_bootstrap.php
 * -----------------
 * Muss als erstes in jedem API-Endpoint eingebunden werden.
 *
 * Lädt ini.php (Konfiguration + $pdo) und stellt die
 * Response-Helper respondError() und respondSuccess() bereit.
 */

require_once __DIR__ . '/vendor/autoload.php';

// Kennzeichnet Änderungen als API-Änderungen (z.B. für den Modus von Regeln, siehe cbRuleApplies())
define('C_API_REQUEST', true);

header('Content-Type: application/json');

// Lädt Konfiguration, baut $pdo auf, lädt CMS-Hilfsfunktionen. Startet keine Session (wegen C_API_REQUEST).
// $pdo ist danach direkt verfügbar.
include_once __DIR__ . '/../../include/ini.php';

/**
 * Fehler in der Antwort ("code"), daran unterscheidet sie ein Programm. Die Meldung dazu ist immer englisch und kann sich
 * ändern, nur die Texte zu einzelnen Feldern ("errors") stehen in der Sprache des Benutzers.
 */
const API_ERROR_CODES = [
    400 => 'invalid_request',
    401 => 'unauthorized',
    403 => 'forbidden',
    404 => 'not_found',
    405 => 'method_not_allowed',
    409 => 'conflict',
    413 => 'too_large',
    415 => 'unsupported_media_type',
];

/**
 * Gibt eine JSON-Fehlerantwort aus und beendet das Skript.
 * $internalDetail landet NUR im Server-Log, niemals beim Client.
 * $errors: Meldungen je Feld. $code: genauerer Fehler als der zum HTTP-Status.
 */
function respondError(int $httpCode, string $publicMessage, ?string $internalDetail = null, ?array $errors = null, ?string $code = null): never
{
    if( $internalDetail !== null ) {
        error_log("[API ERROR] {$publicMessage} | Detail: {$internalDetail}");
    }
    http_response_code($httpCode);
    $response = ['status' => 'error', 'code' => $code ?? API_ERROR_CODES[$httpCode] ?? 'server_error', 'message' => $publicMessage];
    if( $errors !== null ) {
        $response['errors'] = $errors;
    }
    echo json_encode($response);
    exit;
}

/**
 * Gibt eine JSON-Erfolgsantwort aus und beendet das Skript.
 */
function respondSuccess(
    array $payload,
    int $httpCode = 200
): never
{
    http_response_code($httpCode);
    echo json_encode(array_merge(['status' => 'success'], $payload));
    exit;
}
