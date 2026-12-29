<?php

/* Sperre für Aktionen rund um Auschecken und Freigabe eines Beitrags */

// Auschecken, Einchecken, Zurückziehen, Sperre aufheben und Entscheiden laufen je Beitrag nacheinander. Eine
// Transaktion reicht dafür nicht: Der Stand (Arbeitskopie, Anfrage) wird schon davor gelesen und geprüft. Bis die
// Aktion gespeichert ist, darf niemand sonst eingreifen.
//
// Die Sperre gehört zur DB-Verbindung und endet spätestens mit dem Seitenaufruf (auch nach exit oder Abbruch).
// Den Stand (Arbeitskopie, Anfrage) erst nach dem Sperren lesen.

// Sperren (wartet höchstens $timeout Sekunden). Rückgabe: true = gesperrt, false = belegt oder Datenbankfehler
function cbApprovalLock(
    PDO $pdo,
    int $postId,
    int $timeout = 15
): bool
{
    try {
        $stmt = $pdo->prepare('SELECT GET_LOCK(:name, :timeout)');
        $stmt->bindValue(':name', cbApprovalLockName($postId));
        $stmt->bindValue(':timeout', $timeout, PDO::PARAM_INT);
        $stmt->execute();
        return ( (int)$stmt->fetchColumn() === 1 );
    } catch (PDOException $e) {
        error_log('PDO error cbApprovalLock #01: ' . $e->getMessage());
        return false;
    }
}

// Sperre freigeben
function cbApprovalUnlock(
    PDO $pdo,
    int $postId
): void
{
    try {
        $stmt = $pdo->prepare('SELECT RELEASE_LOCK(:name)');
        $stmt->execute([':name' => cbApprovalLockName($postId)]);
        $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('PDO error cbApprovalLock #02: ' . $e->getMessage());
    }
}

// Name der Sperre: gilt serverweit, deshalb mit Datenbank und Präfix (höchstens 64 Zeichen)
function cbApprovalLockName( int $postId ): string
{
    return 'cube_approval_'. md5(C_DBNAME .'_'. C_TABLEPREFIX) .'_'. $postId;
}

?>
