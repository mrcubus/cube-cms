<?php

/* Einzelnen Post endgültig löschen */

include_once(__DIR__ .'/function.cbPostsDelete.php');

// Löscht einen Post inkl. Feldinhalten, Verknüpfungen, vererbten Absätzen und Dateien.
// Der Post muss zum Mandanten und zum angegebenen Container gehören.
//
// Rückgabe: true bei Erfolg, false wenn der Post nicht passt oder ein Datenbankfehler auftrat.
// (Die Signatur ist unverändert; bisherige Aufrufer, die den Rückgabewert ignorieren, laufen weiter.)
function cbPostDelete(
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    int $postId,        # Post-ID
    int $containerId    # Container-ID
): bool
{
    $clientId = (int)$permission['clientId'];

    // Gehört der Post zu Mandant und Container?
    try {
        $stmt = $pdo->prepare("SELECT 1 FROM `". C_TABLEPREFIX ."posts` WHERE `id` = :postId AND `containerId` = :containerId AND `clientId` = :clientId LIMIT 1");
        $stmt->execute([
            ':postId' => $postId,
            ':containerId' => $containerId,
            ':clientId' => $clientId
        ]);

        if( $stmt->fetchColumn() === false ) {
            return false;
        }

    } catch (PDOException $e) {
        // Teil eines größeren Speichervorgangs: Der Fehler nimmt alles zurück
        if( cbTransactionState()['depth'] > 0 ) {
            throw $e;
        }

        error_log('PDO error cbPostDelete #01: ' . $e->getMessage());
        return false;
    }

    return cbPostsDeleteFinal($pdo, $clientId, [$postId]);
}

?>