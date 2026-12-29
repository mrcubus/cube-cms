<?php

include_once C_BACKEND_PATH .'function/function.cbApprovalState.php';
include_once C_BACKEND_PATH .'function/function.cbApprovalFinish.php';
include_once C_BACKEND_PATH .'function/function.cbTransaction.php';

/* Entscheidung in einer Freigabe-Anfrage speichern */

// $decision: approve|reject|return
// $excluded: beim Zustimmen abgewählte Felder [Feld-ID => Bezeichnung]
// $excludedAll: wird beim Zustimmen mit allen bisher abgewählten Feldern gefüllt (cbApprovalExcluded)
//
// $onApproved: übernimmt nach der letzten Zustimmung die Änderung und schließt die Anfrage ab (Rückgabe true bei
//              Erfolg). Läuft in derselben Transaktion: Gelingt das nicht, wird auch die Zustimmung nicht gespeichert.
//
// Der Aufrufer hält die Sperre des Beitrags (cbApprovalLock), bis eine freigegebene Änderung übernommen ist.
//
// Rückgabe:
//   'pending'  – Zustimmung gespeichert, Stufe noch nicht erfüllt
//   'next'     – Stufe erfüllt, weiter zur nächsten Stufe
//   'approved' – letzte Stufe erfüllt, Änderung mit $onApproved übernommen
//   'rejected' – abgelehnt, Arbeitskopie verworfen, Beitrag bleibt unverändert
//   'previous' – zurück an die vorige Stufe
//   'returned' – zurück an die einreichende Person (Arbeitskopie wieder in Bearbeitung)
//   false      – keine Berechtigung oder Fehler beim Speichern bzw. Übernehmen (nichts gespeichert)
function cbApprovalDecide(
    PDO $pdo,
    array $lang,
    array $permission,
    array $request,
    string $decision,
    ?string $comment,
    array $excluded = [],
    array &$excludedAll = [],
    ?callable $onApproved = null
): string|false
{
    if( !in_array( $decision, ['approve', 'reject', 'return'], true ) ) {
        return false;
    }

    $comment = ( is_null($comment) || trim($comment) === '' ) ? null : mb_substr( trim($comment), 0, 1000 );
    $checkoutId = empty($request['checkoutId']) ? null : (int)$request['checkoutId'];

    try {
        return cbTransaction($pdo, function() use ( $pdo, $lang, $permission, $request, $decision, $comment, $checkoutId, $excluded, &$excludedAll, $onApproved ): string|false
        {
            // Anfrage sperren: Gleichzeitige Entscheidungen und Neustarts (ApprovalRepository::restartRequests) laufen nacheinander,
            // sonst übersähen zwei Prüfer gegenseitig ihre Zustimmung und die Stufe bliebe hängen.
            // Muss die erste Abfrage der Transaktion sein, damit alle weiteren den Stand nach der Sperre lesen.
            $stmt = $pdo->prepare("SELECT `status`, `stepNumber` FROM `". C_TABLEPREFIX ."approval_request` WHERE `id` = :requestId AND `clientId` = :clientId FOR UPDATE");
            $stmt->execute([':requestId' => $request['id'], ':clientId' => $permission['clientId']]);
            $locked = $stmt->fetch(PDO::FETCH_ASSOC);

            // Inzwischen abgeschlossen oder in einer anderen Stufe
            if( !$locked || $locked['status'] != 'open' || (int)$locked['stepNumber'] !== (int)$request['stepNumber'] ) {
                return false;
            }

            // Berechtigung mit dem aktuellen Stand prüfen
            $state = cbApprovalState($pdo, $lang, $permission, $request, true);

            if( !$state['canDecide'] ) {
                return false;
            }

            $stmt = $pdo->prepare("INSERT INTO `". C_TABLEPREFIX ."approval_decision` SET `requestId` = :requestId, `stepNumber` = :stepNumber, `decision` = :decision, `comment` = :comment, `excluded` = :excluded, `ugcId` = :ugcId, `userId` = :userId, `created` = NOW()");
            $stmt->execute([
                ':requestId' => $request['id'],
                ':stepNumber' => $request['stepNumber'],
                ':decision' => $decision,
                ':comment' => $comment,
                ':excluded' => ( $decision == 'approve' && !empty($excluded) ) ? json_encode($excluded, JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT) : null,
                ':ugcId' => $permission['ugcId'],
                ':userId' => $permission['userId']
            ]);

            $outcome = 'pending';

            // Zustimmung: Ist die Stufe jetzt erfüllt?
            if( $decision == 'approve' )
            {
                $state = cbApprovalState($pdo, $lang, $permission, $request);
                $excludedAll = $state['excluded'];

                if( $state['complete'] )
                {
                    if( (int)$request['stepNumber'] < $state['stepCount'] )
                    {
                        $stmt = $pdo->prepare("UPDATE `". C_TABLEPREFIX ."approval_request` SET `stepNumber` = `stepNumber` + 1 WHERE `id` = :requestId AND `clientId` = :clientId");
                        $stmt->execute([':requestId' => $request['id'], ':clientId' => $permission['clientId']]);
                        $outcome = 'next';
                    }
                    else {
                        $outcome = 'approved';

                        if( !is_null($onApproved) && !$onApproved() ) {
                            throw new cbSaveException('Freigegebene Änderung konnte nicht übernommen werden');
                        }
                    }
                }
            }

            // Ablehnen: Anfrage beenden, Arbeitskopie verwerfen
            elseif( $decision == 'reject' )
            {
                if( !cbApprovalFinish($pdo, $permission, (int)$request['id'], 'rejected', $checkoutId, 'rejected') ) {
                    throw new cbSaveException('Anfrage konnte nicht abgeschlossen werden');
                }

                $outcome = 'rejected';
            }

            // Zur Überarbeitung: an die vorige Stufe oder an die einreichende Person
            else
            {
                if( ( $state['step']['onReject'] ?? 'author' ) == 'previousStep' && (int)$request['stepNumber'] > 1 )
                {
                    $stmt = $pdo->prepare("UPDATE `". C_TABLEPREFIX ."approval_request` SET `stepNumber` = `stepNumber` - 1 WHERE `id` = :requestId AND `clientId` = :clientId");
                    $stmt->execute([':requestId' => $request['id'], ':clientId' => $permission['clientId']]);
                    $outcome = 'previous';
                }
                else
                {
                    if( !cbApprovalFinish($pdo, $permission, (int)$request['id'], 'returned', $checkoutId, 'open') ) {
                        throw new cbSaveException('Anfrage konnte nicht abgeschlossen werden');
                    }

                    $outcome = 'returned';
                }
            }

            return $outcome;
        });

    } catch (cbSaveException | PDOException $e) {
        error_log('PDO error cbApprovalDecide #01: ' . $e->getMessage());
        return false;
    }
}

?>
