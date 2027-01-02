<?php

declare(strict_types=1);

/**
 * auth.php
 * --------
 * Stellt authenticate() bereit.
 * Voraussetzung: api_bootstrap.php wurde bereits geladen.
 *
 * Ablauf:
 * 1. Bearer Token aus Authorization-Header lesen
 * 2. issuer + kid aus Token vor-dekodieren
 * 3. API-Datensatz + Gruppen-Zugehörigkeit des Users in einem Query prüfen
 *    (bei mehreren passenden Gruppen muss data.groupId im Token stehen)
 * 4. JWT kryptographisch verifizieren
 * 5. Audience prüfen
 * 6. Authentifizierte Daten zurückgeben
 *
 * @return array{userId: int, clientId: int, groupId: int, role: string, ugcId: int}
 */

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

function authenticate(PDO $pdo): array
{
    // ---------------------------------------------------------------------------------------------
    // 1. Authorization-Header auslesen
    // ---------------------------------------------------------------------------------------------
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

    if( empty($authHeader) && function_exists('getallheaders') ) {
        $headers    = getallheaders();
        $authHeader = $headers['Authorization'] ?? '';
    }

    if( !preg_match('/Bearer\s+(\S+)/', $authHeader, $matches) ) {
        respondError(401, 'Missing or invalid Authorization header (Bearer token)');
    }

    $jwt = $matches[1];

    try {
        // -----------------------------------------------------------------------------------------
        // 2. Token-Struktur prüfen und Header/Payload vor-dekodieren
        //    Nur um issuer + kid + userId zu ermitteln – noch keine Verifikation!
        //    Die kryptographische Prüfung folgt erst via JWT::decode().
        // -----------------------------------------------------------------------------------------
        $tokenParts = explode('.', $jwt);
        if( count($tokenParts) !== 3 ) {
            respondError(401, 'Invalid token format');
        }

        $headerJson  = base64_decode(strtr($tokenParts[0], '-_', '+/'), true);
        $payloadJson = base64_decode(strtr($tokenParts[1], '-_', '+/'), true);

        if( $headerJson === false || $payloadJson === false ) {
            respondError(401, 'Invalid token encoding');
        }

        $decodedHeader  = json_decode($headerJson, true);
        $decodedPayload = json_decode($payloadJson, true);

        if( !is_array($decodedHeader) || !is_array($decodedPayload) ) {
            respondError(401, 'Invalid token content');
        }

        if( !isset($decodedHeader['kid']) ) {
            respondError(401, 'Token has no "kid" header');
        }

        if( !isset($decodedPayload['iss']) ) {
            respondError(401, 'Token has no "iss" claim');
        }

        // userId aus dem Token – wird weiter unten gegen die erlaubten
        // Gruppen des API-Zugangs geprüft
        $userIdFromToken = isset($decodedPayload['data']['userId'])
            ? (int) $decodedPayload['data']['userId']
            : null;

        if (!$userIdFromToken) {
            respondError(401, 'Token has no valid data.userId');
        }

        // Optional: groupId aus dem Token, falls der User in mehreren Gruppen dieser API ist.
        // Wird unten gegen die DB geprüft – eine fremde Gruppe ergibt keinen Treffer.
        $groupIdFromToken = null;
        if( isset($decodedPayload['data']['groupId']) ) {
            $groupIdFromToken = (int) $decodedPayload['data']['groupId'];
            if( $groupIdFromToken <= 0 ) {
                respondError(401, 'Token has no valid data.groupId');
            }
        }

        // -----------------------------------------------------------------------------------------
        // 3. Ein Query der alles auf einmal prüft:
        //    - Existiert die API? (issuer + kid)
        //    - Ist die API aktiv und gültig?
        //    - Ist die userId in einer Gruppe die dieser API zugewiesen ist?
        //    - Ist der User aktiv, verifiziert und kein Superadmin?
        //
        //    clientId und groupId kommen aus der DB – nicht aus dem Token!
        //    So kann niemand eine fremde clientId oder groupId einschleusen.
        // -----------------------------------------------------------------------------------------
        $sql = "SELECT
                    a.`publicKey`,
                    a.`clientId`,
                    ag.`groupId`,
                    ugc.`type`  AS `role`,
                    ugc.`id`    AS `ugcId`,
                    l.`htmlLang`
                FROM
                    `" . C_TABLEPREFIX . "api` AS a

                -- Welche Gruppen darf diese API nutzen?
                INNER JOIN `". C_TABLEPREFIX ."api_group` AS ag ON
                    ag.`apiId` = a.`id`

                -- Gruppe muss aktiv und gültig sein
                INNER JOIN `". C_TABLEPREFIX ."group` AS g ON
                    g.`id`      = ag.`groupId` AND
                    g.`deleted` IS NULL AND
                    (
                        (g.`status` = 'active' AND (g.`valid` != 'limited' OR ((g.`validFrom` IS NULL OR g.`validFrom` <= NOW()) AND (g.`validTill` IS NULL OR g.`validTill` >= NOW())))) OR
                        (g.`status` = 'inactive' AND g.`valid` = 'limited' AND (g.`validFrom` > NOW() OR g.`validTill` < NOW()))
                    )

                -- Ist der User aus dem Token Mitglied einer dieser Gruppen?
                INNER JOIN `". C_TABLEPREFIX ."user_group_client` AS ugc ON
                    ugc.`groupId`  = ag.`groupId` AND
                    ugc.`clientId` = a.`clientId` AND
                    ugc.`userId`   = :userId

                -- User muss aktiv und verifiziert sein
                INNER JOIN `". C_TABLEPREFIX ."user` AS u ON
                    u.`id`       = ugc.`userId` AND
                    u.`verified` = 1

                -- Sprache des Users (fehlt sie oder ist sie deaktiviert: Englisch)
                LEFT JOIN `". C_TABLEPREFIX ."languages` AS l ON
                    u.`language` = l.`id` AND
                    l.`status`   = 1

                WHERE
                    a.`issuer`  = :issuer AND
                    a.`kid`     = :kid AND
                    a.`deleted` IS NULL AND

                    -- API muss aktiv und gültig sein
                    (
                        (a.`status` = 'active' AND (a.`valid` != 'limited' OR ((a.`validFrom` IS NULL OR a.`validFrom` <= NOW()) AND (a.`validTill` IS NULL OR a.`validTill` >= NOW())))) OR
                        (a.`status` = 'inactive' AND a.`valid` = 'limited' AND (a.`validFrom` > NOW() OR a.`validTill` < NOW()))
                    ) AND

                    -- User darf kein Superadmin sein
                    ugc.`type` != 'superadmin' AND
                    ugc.`deleted` IS NULL AND

                    -- User-Zugang muss aktiv und gültig sein
                    (
                        (ugc.`status` = 'active' AND (ugc.`valid` != 'limited' OR ((ugc.`validFrom` IS NULL OR ugc.`validFrom` <= NOW()) AND (ugc.`validTill` IS NULL OR ugc.`validTill` >= NOW())))) OR
                        (ugc.`status` = 'inactive' AND ugc.`valid` = 'limited' AND (ugc.`validFrom` > NOW() OR ugc.`validTill` < NOW()))
                    )" .

                    // Gewünschte Gruppe aus dem Token (optional)
                    ( $groupIdFromToken !== null ? " AND ag.`groupId` = :groupId" : "" ) . "

                ORDER BY ugc.`id`
                LIMIT 2";

        $params = [
            'issuer' => $decodedPayload['iss'],
            'kid'    => $decodedHeader['kid'],
            'userId' => $userIdFromToken,
        ];
        if( $groupIdFromToken !== null ) {
            $params['groupId'] = $groupIdFromToken;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        // __pre($rows, 'dark', 'API-Zugriff prüfen: issuer + kid + userId');

        if( !$rows || empty($rows[0]['publicKey']) ) {
            respondError(401, 'Access denied: unknown API access or user not allowed');
        }

        // Mehrere Gruppen ohne Angabe im Token: nicht raten, sondern abweisen –
        // sonst wären die Rechte zufällig.
        if( count($rows) > 1 ) {
            respondError(401, 'User belongs to several groups of this API access: add data.groupId to the token');
        }

        $result = $rows[0];

        // Sprache laden
        include_once(C_BACKEND_PATH .'function/function.cbLanguageLoad.php');
        $lang = cbLanguageLoad($result['htmlLang']);
        Cube\Field\FieldLabel::useLanguage($lang);

        // -----------------------------------------------------------------------------------------
        // 4. JWT kryptographisch verifizieren
        //    Prüft Signatur, exp, iat, nbf automatisch.
        //    Algorithmus ist hart auf RS256 gesetzt.
        // -----------------------------------------------------------------------------------------
        $decoded = JWT::decode($jwt, new Key($result['publicKey'], 'RS256'));
        $payload = (array) $decoded;

        // -----------------------------------------------------------------------------------------
        // 5. Audience prüfen
        // -----------------------------------------------------------------------------------------
        if( !isset($payload['aud']) || $payload['aud'] !== C_API_AUD ) {
            respondError(401, 'Invalid token audience');
        }

        // CMS-Funktionen laden die cbPostSave() intern braucht
        include_once C_BACKEND_PATH . 'function/function.cbPermission.php';

        // Vollständige Benutzer-Berechtigungen aus der DB lesen
        // (dieselbe Struktur die SessionGuard normalerweise erzeugt)
        $permission = cbPermission(
            $pdo,
            $result['role'],
            'api',
            $result['ugcId'],
            $userIdFromToken,
            $result['groupId'],
            $result['clientId'],
        );
        // __pre($permission, 'red', '#02 - Rechte für eingeloggten Benutzer auslesen');

        // -----------------------------------------------------------------------------------------
        // 6. Authentifizierung erfolgreich – authentifizierte Daten zurückgeben
        //    Alle sicherheitsrelevanten Werte (clientId, groupId, role)
        //    kommen aus der DB, nicht aus dem Token.
        // -----------------------------------------------------------------------------------------
        return [
            'userId'     => $userIdFromToken,            # aus Token, nicht aus DB
            'clientId'   => (int) $result['clientId'],   # aus DB, nicht aus Token
            'groupId'    => (int) $result['groupId'],    # aus DB, nicht aus Token
            'role'       => $result['role'],             # aus DB, nicht aus Token
            'ugcId'      => (int) $result['ugcId'],      # aus DB, nicht aus Token
            'permission' => $permission,                 # alle Rechte des Users in dieser Gruppe
            'lang'       => (array)$lang,                # Sprach-Array
        ];

    } catch (PDOException $e) {
        respondError(500, 'Database error while checking the token', $e->getMessage());
    } catch (\Throwable $e) {
        respondError(401, 'Token verification failed', $e->getMessage());
    }
}

?>