<?php

include_once C_BACKEND_PATH .'function/function.cbWorkflowForContainer.php';
include_once C_BACKEND_PATH .'function/function.cbWorkflowTransitionName.php';
include_once C_BACKEND_PATH .'function/function.cbContentWorkflowField.php';
include_once C_BACKEND_PATH .'function/function.cbApprovalRequestRead.php';

/* Braucht der gewählte Statuswechsel eine Freigabe? */

// Wird vor dem Speichern eines Beitrags (ohne Auschecken) aufgerufen. Ist für den Übergang „mit Freigabe“
// eingestellt, wird der Inhalt mit dem bisherigen Status gespeichert (neue Beiträge: Entwurf) und der
// gewünschte Status erst nach der Freigabe gesetzt.
//
// $currentStatus: Status des gespeicherten Beitrags (null bei neuen Beiträgen)
//
// Rückgabe:
//   null       – keine Freigabe nötig, normal speichern
//   array      – ['content' => Daten mit Haltestatus, 'processId', 'transition', 'from', 'to']
//   'pending'  – für den Beitrag läuft bereits eine Freigabe (Statuswechsel jetzt nicht möglich)
function cbContentStatusApproval(
    PDO $pdo,
    array $permission,
    array $container,
    array $content,
    mixed $postId,
    array $fields,
    ?string $currentStatus
): array|string|null
{
    $workflowField = cbContentWorkflowField($content, $postId, $fields);

    if( is_null($workflowField) || is_null($workflowField['status']) || $workflowField['status'] === $currentStatus ) {
        return null;
    }

    $transition = cbWorkflowTransitionName($currentStatus, $workflowField['status']);
    $workflow = cbWorkflowForContainer($pdo, $permission, (int)$container['id']);

    if( is_null($transition) || ( $workflow['transitions'][$transition] ?? 0 ) != 2 ) {
        return null;
    }

    // Bestehender Beitrag mit laufender Freigabe
    if( is_numeric($postId) && cbApprovalRequestRead($pdo, (int)$permission['clientId'], (int)$postId) ) {
        return 'pending';
    }

    $holdStatus = $currentStatus ?? 'draft';
    $content[$postId][$workflowField['fieldId']]['content'] = json_encode([$holdStatus]);

    return [
        'content' => $content,
        'processId' => (int)$workflow['approvals'][$transition],
        'transition' => $transition,
        'from' => $currentStatus,
        'to' => $workflowField['status']
    ];
}

?>
