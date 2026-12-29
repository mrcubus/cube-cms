<?php

/* Rechte für eingeloggten Benutzer auslesen */

function cbPermission(
    PDO $pdo,              # DB-Verbindung
    string $type,          # Benutzertyp
    string $area,          # Bereich (api|backend)
    mixed $ugcId=null,     # UGC-ID
    mixed $userId=null,    # Benutzer-ID
    mixed $groupId=null,   # Gruppen-ID (optional, nur für API-Bereich relevant)
    mixed $clientId=null,  # Client-ID
    mixed $sessionId=null  # Session-ID
)
{
    // Rechte pro Container: Die Spalte (z. B. `contentView`) enthält eine JSON-Liste mit Container-IDs.
    // Dazu kommt pro Bereich die globale Suche (z. B. `contentSearchGlobal`, 1 oder NULL).
    $areas = ['content', 'media', 'template', 'rule', 'group'];
    $rights = ['view', 'edit', 'delete', 'deleteOwn', 'new', 'searchLocal'];

    // Rechte im Verwaltungsbereich (z. B. `adminContentNew`, 1 oder NULL)
    // content = Beitragsarten, media/template/rule = Ordner, role = Berechtigungen, approval = Freigabe-Prozesse
    $adminAreas = ['content', 'media', 'template', 'rule', 'group', 'role', 'workflow', 'approval'];
    $adminActions = ['new', 'edit', 'delete'];

    // Spalten der Rolle (Namen sind fest definiert, keine Benutzereingabe)
    $columns = [];

    foreach( $areas as $name )
    {
        foreach( [...$rights, 'searchGlobal'] as $right ) {
            $columns[] = 'r.`'. $name . ucfirst($right) .'`';
        }
    }

    foreach( $adminAreas as $name )
    {
        foreach( $adminActions as $action ) {
            $columns[] = 'r.`admin'. ucfirst($name) . ucfirst($action) .'`';
        }
    }

    // Rechte für eingeloggten Benutzer auslesen
    $sql = "SELECT
    ugc.`id` as `ugcId`,
    ugc.`userId`,
    ugc.`groupId`,
    g.`roleId`,
    ugc.`clientId`,
    u.`previewKey`,

    ". implode(",\n    ", $columns) ."

FROM
    `". C_TABLEPREFIX ."user_group_client` AS ugc

LEFT JOIN
    `". C_TABLEPREFIX ."group` AS g ON
    g.`id` = ugc.`groupId` AND
    g.`clientId` = ugc.`clientId`

LEFT JOIN
    `". C_TABLEPREFIX ."role` AS r ON
    r.`id` = g.`roleId` AND
    ( r.`clientId` IS NULL OR r.`clientId` = ugc.`clientId` ) AND
    r.`deleted` IS NULL

LEFT JOIN
    `". C_TABLEPREFIX ."user` AS u ON
    u.`id` = ugc.`userId`

WHERE\n";

    // Hinweis: Eine Rolle im Papierkorb (deleted = 1) wird nicht verknüpft. Alle Rechte-Spalten sind
    // dann NULL, d.h. Benutzer einer Gruppe mit gelöschter Rolle haben keine Rechte mehr. Wird die
    // Rolle wiederhergestellt, gelten die Rechte wieder.
    // Dasselbe gilt für Gruppen und Rollen eines fremden Mandanten. Standardrollen haben keinen Mandant.

    if( $area == 'api' )
    {
        $sql .= "    ugc.`id` = :ugcId AND
    ugc.`userId` = :userId AND
    ugc.`groupId` = :groupId AND
    ugc.`clientId` = :clientId AND
    ugc.`type` != 'superadmin' AND\n";
    }
    else
    {
        $sql .= "    ugc.`ip` = :ip AND
    ugc.`session` = :session AND\n";
    }

    $sql .= "    CASE WHEN ( ugc.`valid` = 'limited' AND ( ugc.`validFrom` > NOW() OR ugc.`validTill` < NOW() ) ) THEN ugc.`status` = 'inactive'
         ELSE ugc.`status` = 'active'
         END

LIMIT 1";
    // __pre($sql, 'select', '#01 - Rechte für eingeloggten Benutzer auslesen');

    $permission = [];

    // Ergebnis (Default, falls die Abfrage fehlschlägt)
    $result = false;

    try {

        if( $area == 'api' )
        {
            $params = [
                ':ugcId'    => $ugcId,
                ':userId'   => $userId,
                ':groupId'  => $groupId,
                ':clientId' => $clientId,
            ];
        }
        else
        {
            $params = [
                ':ip' => $_SERVER['REMOTE_ADDR'],
                ':session' => $_SESSION['sessionId'],
            ];
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        // __pre($result, 'dark', '#02 - Rechte für eingeloggten Benutzer als flacher Array');

    } catch (PDOException $e) {
        error_log('PDO error: ' . $e->getMessage());
    }

    if( $result )
    {
        // Basisdaten
        $permission['clientId']   = $result['clientId'];
        $permission['groupId']    = $result['groupId'];
        $permission['roleId']     = $result['roleId'];
        $permission['previewKey'] = $result['previewKey'];
        $permission['type']       = $type;
        $permission['ugcId']      = $result['ugcId'];
        $permission['userId']     = $result['userId'];

        // Rechte pro Container, z. B. $permission['content']['view'] = ['12', '17'] (NULL = kein Recht)
        foreach( $areas as $name )
        {
            $permission[$name]['searchGlobal'] = !empty($result[$name .'SearchGlobal']) ? 1 : NULL;

            foreach( $rights as $right )
            {
                // Immer eine fortlaufende Liste, damit in_array() auch bei Lücken in der Nummerierung funktioniert.
                // Ungültige Werte zählen als "kein Recht".
                $ids = json_decode( $result[$name . ucfirst($right)] ?? '', true );
                $permission[$name][$right] = is_array($ids) ? array_values($ids) : NULL;
            }
        }

        // Verwaltung, z. B. $permission['admin']['content']['new'] = 1 (NULL = kein Recht)
        // "view" gilt, sobald mindestens eine Aktion erlaubt ist
        foreach( $adminAreas as $name )
        {
            $permission['admin'][$name]['view'] = NULL;

            foreach( $adminActions as $action )
            {
                $allowed = !empty($result['admin'. ucfirst($name) . ucfirst($action)]);
                $permission['admin'][$name][$action] = $allowed ? 1 : NULL;

                if( $allowed ) {
                    $permission['admin'][$name]['view'] = 1;
                }
            }
        }
    }

    // __pre($permission, 'data', '#05 - Rechte für eingeloggten Benutzer als verschachtelter Array');

    return $permission;
}

?>