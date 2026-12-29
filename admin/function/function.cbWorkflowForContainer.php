<?php

include_once C_BACKEND_PATH .'function/function.cbWorkflowTransitions.php';
include_once C_BACKEND_PATH .'function/function.cbWorkflowApprovalAllowed.php';

/* Gültigen Workflow eines Benutzers für einen Container ermitteln */

// Benutzer: Workflow ihrer Rolle für den Container (role_workflow), sonst der Standard-Workflow des
// Containers. Admins: immer der Standard-Workflow. Dieselbe Regel wie in der Bearbeiten-Maske, damit
// Auswahl und Prüfung beim Speichern übereinstimmen.
//
// Rückgabe: null (kein Workflow) oder
//   ['id' => int, 'transitions' => [Übergang => 0|1|2], 'approvals' => [Übergang => Prozess-ID]]
//   (0 = nicht erlaubt, 1 = direkt, 2 = mit Freigabe; ein Übergang „mit Freigabe“ ohne gültigen Prozess gilt als 0,
//   nach „Privat“ als 1)
function cbWorkflowForContainer(
    PDO $pdo,
    array $permission,
    int $containerId
): ?array
{
    $columns = 'wf.`id`, wf.`'. implode('`, wf.`', array_keys(cbWorkflowTransitions())) .'`';
    $row = false;

    try {
        if( ( $permission['type'] ?? null ) == 'user' && !empty($permission['roleId']) )
        {
            $stmt = $pdo->prepare("SELECT ". $columns ." FROM `". C_TABLEPREFIX ."workflow` AS wf INNER JOIN `". C_TABLEPREFIX ."role_workflow` AS rwf ON rwf.`workflowId` = wf.`id` WHERE rwf.`roleId` = :roleId AND rwf.`containerId` = :containerId AND wf.`clientId` = :clientId AND wf.`deleted` IS NULL LIMIT 1");
            $stmt->execute([':roleId' => $permission['roleId'], ':containerId' => $containerId, ':clientId' => $permission['clientId']]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if( !$row )
        {
            $stmt = $pdo->prepare("SELECT ". $columns ." FROM `". C_TABLEPREFIX ."workflow` AS wf INNER JOIN `". C_TABLEPREFIX ."content_container` AS cc ON cc.`defaultWorkflow` = wf.`id` WHERE cc.`id` = :containerId AND cc.`clientId` = :clientId AND wf.`deleted` IS NULL LIMIT 1");
            $stmt->execute([':containerId' => $containerId, ':clientId' => $permission['clientId']]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if( !$row ) {
            return null;
        }

        // Prozesse der Übergänge „mit Freigabe“ (nur nicht gelöschte Prozesse des Mandanten)
        $stmt = $pdo->prepare("SELECT wa.`transition`, wa.`processId` FROM `". C_TABLEPREFIX ."workflow_approval` AS wa INNER JOIN `". C_TABLEPREFIX ."approval_process` AS ap ON ap.`id` = wa.`processId` AND ap.`clientId` = :clientId AND ap.`deleted` IS NULL WHERE wa.`workflowId` = :workflowId");
        $stmt->execute([':clientId' => $permission['clientId'], ':workflowId' => $row['id']]);
        $approvals = [];
        while( $a = $stmt->fetch(PDO::FETCH_ASSOC) ) {
            $approvals[$a['transition']] = (int)$a['processId'];
        }

    } catch (PDOException $e) {
        error_log('PDO error cbWorkflowForContainer #01: ' . $e->getMessage());
        return null;
    }

    $data = ['id' => (int)$row['id'], 'transitions' => [], 'approvals' => []];

    foreach( cbWorkflowTransitions() as $transition => [$from, $to] )
    {
        $value = (int)( $row[$transition] ?? 0 );

        // Ältere Einstellung „mit Freigabe“ nach „Privat“ gilt als „direkt“: Sonst läge der Beitrag bis zur
        // Freigabe als Entwurf vor und wäre für andere sichtbar (siehe cbWorkflowApprovalAllowed)
        if( $value == 2 && !cbWorkflowApprovalAllowed($to) ) {
            $value = 1;
        }

        if( $value == 2 && !isset($approvals[$transition]) ) {
            $value = 0;
        }

        $data['transitions'][$transition] = in_array( $value, [1, 2], true ) ? $value : 0;

        if( $value == 2 ) {
            $data['approvals'][$transition] = $approvals[$transition];
        }
    }

    return $data;
}

?>
