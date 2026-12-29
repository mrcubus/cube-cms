<?php

include_once C_BACKEND_PATH .'function/function.cbApprovalProcessRead.php';
include_once C_BACKEND_PATH .'function/function.cbApprovalCandidates.php';
include_once C_BACKEND_PATH .'function/function.cbApprovalExcluded.php';

/* Stand einer Freigabe-Anfrage ermitteln */

// Liest Prozess, aktuelle Stufe, mögliche Prüfer und bisherige Entscheidungen und prüft, ob die
// angemeldete Person in der aktuellen Stufe entscheiden darf.
//
// Für die aktuelle Stufe zählen nur Entscheidungen nach der letzten Rückgabe („Zur Überarbeitung“) bzw. dem
// letzten Neustart (Stufen des Prozesses geändert, ApprovalRepository::restartRequests),
// damit Zustimmungen aus einer früheren Runde nicht erneut mitgezählt werden.
//
// Rückgabe: [
//   'process'    => Prozess (cbApprovalProcessRead) oder null,
//   'stepCount'  => Anzahl Stufen,
//   'step'       => aktuelle Stufe oder null,
//   'candidates' => [userId => [...]] (cbApprovalCandidates),
//   'history'    => alle Entscheidungen der Anfrage (mit 'name'),
//   'approvals'  => [userId => true] (Zustimmungen der aktuellen Stufe),
//   'excluded'   => [Feld-ID => ['label', 'name']] (von Prüfern abgewählte Felder, cbApprovalExcluded),
//   'complete'   => Stufe erfüllt?,
//   'canDecide'  => darf die angemeldete Person entscheiden?
//   'selfBlocked' => Prüfer der Stufe, darf die eigene Anfrage aber nicht selbst freigeben?
// ]
function cbApprovalState(
    PDO $pdo,
    array $lang,
    array $permission,
    array $request,
    bool $fresh = false  # Prozess und Prüfer neu lesen statt aus dem Zwischenspeicher
): array
{
    static $processCache = [];
    static $candidateCache = [];

    if( $fresh ) {
        $processCache = [];
        $candidateCache = [];
    }

    $state = [
        'process' => null,
        'stepCount' => 0,
        'step' => null,
        'candidates' => [],
        'history' => [],
        'approvals' => [],
        'decided' => [],
        'excluded' => [],
        'complete' => false,
        'canDecide' => false,
        'selfBlocked' => false
    ];

    if( !empty($request['processId']) )
    {
        // Prozesse und Prüfer werden pro Seitenaufruf nur einmal gelesen (z. B. Freigabe-Eingang mit vielen Anfragen)
        if( !array_key_exists( (int)$request['processId'], $processCache ) ) {
            $processCache[(int)$request['processId']] = cbApprovalProcessRead($lang, $pdo, $permission, (int)$request['processId']);
        }

        $process = $processCache[(int)$request['processId']];

        if( $process )
        {
            $state['process'] = $process;
            $state['stepCount'] = count($process['steps']);
            $state['step'] = $process['steps'][ (int)$request['stepNumber'] - 1 ] ?? null;
        }
    }

    // Entscheidungen
    try {
        $stmt = $pdo->prepare("SELECT ad.*, u.`firstname`, u.`lastname` FROM `". C_TABLEPREFIX ."approval_decision` AS ad LEFT JOIN `". C_TABLEPREFIX ."user` AS u ON u.`id` = ad.`userId` WHERE ad.`requestId` = :requestId ORDER BY ad.`id`");
        $stmt->execute([':requestId' => $request['id']]);

        $lastReturn = 0;
        while( $row = $stmt->fetch(PDO::FETCH_ASSOC) )
        {
            $row['name'] = trim( ( $row['firstname'] ?? '' ) .' '. ( $row['lastname'] ?? '' ) );
            $state['history'][] = $row;

            if( in_array( $row['decision'], ['return', 'restart'], true ) ) {
                $lastReturn = (int)$row['id'];
            }
        }

        foreach( $state['history'] as $row )
        {
            if( (int)$row['id'] > $lastReturn && (int)$row['stepNumber'] == (int)$request['stepNumber'] ) {
                $state['decided'][(int)$row['userId']] = true;

                if( $row['decision'] == 'approve' ) {
                    $state['approvals'][(int)$row['userId']] = true;
                }
            }
        }

        $state['excluded'] = cbApprovalExcluded($state['history']);

    } catch (PDOException $e) {
        error_log('PDO error cbApprovalState #01: ' . $e->getMessage());
        return $state;
    }

    if( is_null($state['step']) ) {
        return $state;
    }

    $candidateKey = $request['processId'] .'#'. $request['stepNumber'];

    if( !array_key_exists( $candidateKey, $candidateCache ) ) {
        $candidateCache[$candidateKey] = cbApprovalCandidates($pdo, $lang, (int)$permission['clientId'], $state['step']['approvers']);
    }

    $candidates = $candidateCache[$candidateKey];
    $state['candidates'] = is_array($candidates) ? $candidates : [];

    // Ist die Stufe erfüllt? (nur Zustimmungen von Personen, die aktuell Prüfer sind)
    $approvedBy = array_intersect_key( $state['candidates'], $state['approvals'] );

    if( $state['step']['mode'] == 'all' )
    {
        // Jeder Prüfer-Eintrag (Gruppe bzw. Benutzer) braucht mindestens eine Zustimmung
        $covered = [];
        foreach( $approvedBy as $candidate ) {
            foreach( $candidate['entries'] as $entry ) {
                $covered[$entry] = true;
            }
        }

        $state['complete'] = ( count($covered) >= count($state['step']['approvers']) );
    }
    elseif( $state['step']['mode'] == 'min' ) {
        $state['complete'] = ( count($approvedBy) >= max( 1, (int)$state['step']['minApprovals'] ) );
    }
    else {
        $state['complete'] = ( count($approvedBy) >= 1 );
    }

    // Darf die angemeldete Person entscheiden?
    $userId = (int)( $permission['userId'] ?? 0 );

    $mayDecide = (
        $request['status'] == 'open' &&
        isset($state['candidates'][$userId]) &&
        !isset($state['decided'][$userId])
    );
    $ownBlocked = ( empty($state['step']['selfApproval']) && $userId === (int)$request['requestedByUserId'] );

    $state['canDecide'] = ( $mayDecide && !$ownBlocked );
    $state['selfBlocked'] = ( $mayDecide && $ownBlocked );

    return $state;
}

?>
