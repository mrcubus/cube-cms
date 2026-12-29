<?php

/* Mögliche Prüfer einer Freigabe-Stufe ermitteln */

// Löst die Prüfer-Einträge einer Stufe (Gruppen und/oder einzelne Benutzer) zu den Personen auf, die
// im Mandanten gerade eine gültige Mitgliedschaft haben:
//   - user_group_client: nicht gelöscht, aktiv, Typ admin/user, Gültigkeitszeitraum
//   - Gruppe: nicht gelöscht, aktiv, Gültigkeitszeitraum
//   - Gruppen-Einträge mit includeSubgroups schließen alle Untergruppen (parentId) ein
//
// $approvers: Liste von ['type' => 'group'|'user', 'groupId' => ?int, 'userId' => ?int, 'includeSubgroups' => ?int]
//
// Rückgabe: [userId => ['ugcIds' => [...], 'name' => 'Vorname Nachname', 'entries' => [Index der Einträge]]]
//           oder false bei einem Datenbankfehler
function cbApprovalCandidates(
    PDO $pdo,
    array $lang,
    int $clientId,
    array $approvers
): array|false
{
    if( empty($approvers) ) {
        return [];
    }

    // Untergruppen nur auflösen, wenn sie gebraucht werden
    $children = [];
    foreach( $approvers as $approver )
    {
        if( $approver['type'] == 'group' && !empty($approver['includeSubgroups']) )
        {
            try {
                $stmt = $pdo->prepare("SELECT `id`, `parentId` FROM `". C_TABLEPREFIX ."group` WHERE `clientId` = :clientId AND `deleted` IS NULL");
                $stmt->execute([':clientId' => $clientId]);

                while( $row = $stmt->fetch(PDO::FETCH_ASSOC) ) {
                    if( !is_null($row['parentId']) ) {
                        $children[(int)$row['parentId']][] = (int)$row['id'];
                    }
                }
            } catch (PDOException $e) {
                error_log('PDO error cbApprovalCandidates #01: ' . $e->getMessage());
                return false;
            }

            break;
        }
    }

    // Gruppe inkl. aller Untergruppen
    $expand = function( int $groupId ) use ( $children ): array
    {
        $ids = [$groupId];
        $queue = [$groupId];

        while( $queue )
        {
            $current = array_shift($queue);

            foreach( $children[$current] ?? [] as $childId )
            {
                if( !in_array( $childId, $ids, true ) ) {
                    $ids[] = $childId;
                    $queue[] = $childId;
                }
            }
        }

        return $ids;
    };

    // Gruppen- und Benutzer-IDs je Eintrag sammeln
    $groupEntries = [];  # groupId => [Eintrags-Index, ...]
    $userEntries = [];   # userId => [Eintrags-Index, ...]

    foreach( array_values($approvers) as $index => $approver )
    {
        if( $approver['type'] == 'group' && !empty($approver['groupId']) )
        {
            $ids = !empty($approver['includeSubgroups']) ? $expand((int)$approver['groupId']) : [(int)$approver['groupId']];

            foreach( $ids as $groupId ) {
                $groupEntries[$groupId][] = $index;
            }
        }
        elseif( $approver['type'] == 'user' && !empty($approver['userId']) ) {
            $userEntries[(int)$approver['userId']][] = $index;
        }
    }

    if( empty($groupEntries) && empty($userEntries) ) {
        return [];
    }

    // Bedingungen (benannte Platzhalter dürfen nur einmal vorkommen)
    $params = [':clientId' => $clientId];
    $or = [];

    if( !empty($groupEntries) )
    {
        $placeholders = [];
        foreach( array_keys($groupEntries) as $i => $groupId ) {
            $placeholders[] = ':g'. $i;
            $params[':g'. $i] = $groupId;
        }
        $or[] = "ugc.`groupId` IN (". implode(', ', $placeholders) .")";
    }

    if( !empty($userEntries) )
    {
        $placeholders = [];
        foreach( array_keys($userEntries) as $i => $userId ) {
            $placeholders[] = ':u'. $i;
            $params[':u'. $i] = $userId;
        }
        $or[] = "ugc.`userId` IN (". implode(', ', $placeholders) .")";
    }

    $sql = "SELECT ugc.`id` AS `ugcId`, ugc.`userId`, ugc.`groupId`, u.`firstname`, u.`lastname`
FROM `". C_TABLEPREFIX ."user_group_client` AS ugc
INNER JOIN `". C_TABLEPREFIX ."user` AS u ON u.`id` = ugc.`userId`
INNER JOIN `". C_TABLEPREFIX ."group` AS g ON g.`id` = ugc.`groupId` AND g.`clientId` = ugc.`clientId`
WHERE ugc.`clientId` = :clientId
  AND ugc.`deleted` IS NULL
  AND ugc.`status` = 'active'
  AND ugc.`type` IN ('admin', 'user')
  AND ( ugc.`valid` = 'permanent' OR ( ( ugc.`validFrom` IS NULL OR ugc.`validFrom` <= NOW() ) AND ( ugc.`validTill` IS NULL OR ugc.`validTill` >= NOW() ) ) )
  AND g.`deleted` IS NULL
  AND ( g.`status` IS NULL OR g.`status` = 'active' )
  AND ( g.`valid` IS NULL OR g.`valid` = 'permanent' OR ( ( g.`validFrom` IS NULL OR g.`validFrom` <= NOW() ) AND ( g.`validTill` IS NULL OR g.`validTill` >= NOW() ) ) )
  AND ( ". implode(' OR ', $or) ." )";

    $candidates = [];

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        while( $row = $stmt->fetch(PDO::FETCH_ASSOC) )
        {
            $userId = (int)$row['userId'];

            // Über welche Einträge ist die Person Prüfer?
            $entries = array_merge( $groupEntries[(int)$row['groupId']] ?? [], $userEntries[$userId] ?? [] );

            if( empty($entries) ) {
                continue;
            }

            if( !isset($candidates[$userId]) )
            {
                $name = [];
                foreach( $lang['nameFormat']['structure'] as $part ) {
                    if( !empty($row[$part]) ) {
                        $name[] = $row[$part];
                    }
                }

                $candidates[$userId] = ['ugcIds' => [], 'name' => implode($lang['nameFormat']['divider'], $name), 'entries' => []];
            }

            $candidates[$userId]['ugcIds'][] = (int)$row['ugcId'];
            $candidates[$userId]['entries'] = array_values(array_unique(array_merge($candidates[$userId]['entries'], $entries)));
        }

    } catch (PDOException $e) {
        error_log('PDO error cbApprovalCandidates #02: ' . $e->getMessage());
        return false;
    }

    return $candidates;
}

?>
