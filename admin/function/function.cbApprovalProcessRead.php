<?php

/* Freigabe-Prozess mit Stufen und Prüfern auslesen */

// Rückgabe: Daten-Array oder false (nicht gefunden/Datenbankfehler)
//   steps: [ ['id', 'sort', 'name', 'mode', 'minApprovals', 'selfApproval', 'onReject',
//             'groups' => [groupId, ...], 'users' => [userId, ...], 'includeSubgroups' => 0|1,
//             'approvers' => [ ['type', 'groupId', 'userId', 'includeSubgroups'], ... ] ], ... ]
function cbApprovalProcessRead(
    array $lang,
    PDO $pdo,
    array $permission,
    int $id
): array|false
{
    $sql = "SELECT
    ap.*,
    ugc1.`userId` AS `createdById`, ugc1.`id` AS `createdByUgcId`, u1.`firstname` AS `createdByFirstname`, u1.`lastname` AS `createdByLastname`,
    ugc1.`deleted` AS `createdByDeleted`, ugc1.`groupId` AS `createdByGroupId`, g1.`deleted` AS `createdByGroupDeleted`,
    ugc2.`userId` AS `changedById`, ugc2.`id` AS `changedByUgcId`, u2.`firstname` AS `changedByFirstname`, u2.`lastname` AS `changedByLastname`,
    ugc2.`deleted` AS `changedByDeleted`, ugc2.`groupId` AS `changedByGroupId`, g2.`deleted` AS `changedByGroupDeleted`
FROM `". C_TABLEPREFIX ."approval_process` AS ap
LEFT JOIN `". C_TABLEPREFIX ."user_group_client` AS ugc1 ON ugc1.`id` = ap.`createdBy` AND ugc1.`clientId` = :clientId1
LEFT JOIN `". C_TABLEPREFIX ."user` AS u1 ON u1.`id` = ugc1.`userId`
LEFT JOIN `". C_TABLEPREFIX ."group` AS g1 ON g1.`id` = ugc1.`groupId`
LEFT JOIN `". C_TABLEPREFIX ."user_group_client` AS ugc2 ON ugc2.`id` = ap.`changedBy` AND ugc2.`clientId` = :clientId2
LEFT JOIN `". C_TABLEPREFIX ."user` AS u2 ON u2.`id` = ugc2.`userId`
LEFT JOIN `". C_TABLEPREFIX ."group` AS g2 ON g2.`id` = ugc2.`groupId`
WHERE ap.`id` = :processId AND ap.`clientId` = :clientId3
LIMIT 1";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':clientId1' => $permission['clientId'],
            ':clientId2' => $permission['clientId'],
            ':processId' => $id,
            ':clientId3' => $permission['clientId']
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('PDO error cbApprovalProcessRead #01: ' . $e->getMessage());
        return false;
    }

    if( !$row ) {
        return false;
    }

    // Name einer Person nach Sprachformat
    $name = function( string $prefix ) use ( $lang, $row ): string {
        $parts = [];
        foreach( $lang['nameFormat']['structure'] as $part ) {
            if( !empty($row[$prefix . ucfirst($part)]) ) { $parts[] = $row[$prefix . ucfirst($part)]; }
        }
        return implode($lang['nameFormat']['divider'], $parts);
    };

    $data = [
        'id' => $row['id'],
        'name' => $row['name'],
        'h1' => $row['name'],
        'comment' => $row['comment'],
        'deleted' => $row['deleted'],
        'created' => $row['created'],
        'createdBy' => $name('createdBy'),
        'createdById' => $row['createdById'],
        'createdByUgcId' => $row['createdByUgcId'],
        'createdByGroupId' => $row['createdByGroupId'],
        'createdByDeleted' => ( $row['createdByDeleted'] == 1 || $row['createdByGroupDeleted'] == 1 ) ? 1 : 0,
        'changed' => $row['changed'],
        'changedBy' => $name('changedBy'),
        'changedById' => $row['changedById'],
        'changedByUgcId' => $row['changedByUgcId'],
        'changedByGroupId' => $row['changedByGroupId'],
        'changedByDeleted' => ( $row['changedByDeleted'] == 1 || $row['changedByGroupDeleted'] == 1 ) ? 1 : 0,
        'steps' => []
    ];

    // Stufen und Prüfer
    try {
        $stmt = $pdo->prepare("SELECT * FROM `". C_TABLEPREFIX ."approval_step` WHERE `processId` = :processId ORDER BY `sort`, `id`");
        $stmt->execute([':processId' => $id]);
        $steps = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare("SELECT a.* FROM `". C_TABLEPREFIX ."approval_step_approver` AS a INNER JOIN `". C_TABLEPREFIX ."approval_step` AS s ON s.`id` = a.`stepId` WHERE s.`processId` = :processId ORDER BY a.`id`");
        $stmt->execute([':processId' => $id]);
        $approvers = [];
        while( $a = $stmt->fetch(PDO::FETCH_ASSOC) ) {
            $approvers[(int)$a['stepId']][] = $a;
        }
    } catch (PDOException $e) {
        error_log('PDO error cbApprovalProcessRead #02: ' . $e->getMessage());
        return false;
    }

    foreach( $steps as $step )
    {
        $entry = [
            'id' => (int)$step['id'],
            'sort' => (int)$step['sort'],
            'name' => $step['name'],
            'mode' => $step['mode'],
            'minApprovals' => $step['minApprovals'],
            'selfApproval' => ( $step['selfApproval'] == 1 ) ? 1 : null,
            'onReject' => $step['onReject'],
            'groups' => [],
            'users' => [],
            'includeSubgroups' => null,
            'approvers' => []
        ];

        foreach( $approvers[(int)$step['id']] ?? [] as $a )
        {
            $entry['approvers'][] = [
                'type' => $a['type'],
                'groupId' => is_null($a['groupId']) ? null : (int)$a['groupId'],
                'userId' => is_null($a['userId']) ? null : (int)$a['userId'],
                'includeSubgroups' => ( $a['includeSubgroups'] == 1 ) ? 1 : null
            ];

            if( $a['type'] == 'group' ) {
                $entry['groups'][] = (int)$a['groupId'];
                if( $a['includeSubgroups'] == 1 ) { $entry['includeSubgroups'] = 1; }
            } else {
                $entry['users'][] = (int)$a['userId'];
            }
        }

        $data['steps'][] = $entry;
    }

    return $data;
}

?>
