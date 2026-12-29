<?php

/* Ausstehende Datenbank-Migrationen einspielen */

// Spielt alle ausstehenden Migrationen der Reihe nach ein und setzt nach jeder erfolgreichen Migration
// {PREFIX}system.schemaVersion. Schlägt eine fehl, wird abgebrochen: schemaVersion steht dann auf der
// letzten erfolgreichen Migration, ein erneuter Aufruf macht mit der fehlgeschlagenen weiter.
//
// Achtung: Strukturänderungen (CREATE/ALTER/DROP) werden von MariaDB/MySQL sofort festgeschrieben und
// lassen sich nicht zurückrollen. Deshalb pro Migration möglichst nur eine Änderung und vorher ein Backup.
//
// Konvention der Dateien (wie install/sql/schema.sql): {PREFIX} statt Tabellenpräfix, Kommentare nur als
// ganze Zeilen mit --, jede Anweisung endet mit ; am Zeilenende.
//
// Rückgabe: ['applied' => [Nummern], 'failed' => ?Nummer, 'error' => ?Meldungsschlüssel]
function cbMigrationRun(
    PDO $pdo,       # DB-Verbindung
    ?int $ugcId     # Auslösender Superadmin (nur für das Protokoll)
): array
{
    include_once C_BACKEND_PATH . 'function/function.cbMigrationPending.php';

    $result = ['applied' => [], 'failed' => null, 'error' => null];

    // Nur ein Update gleichzeitig (Sperre gilt serverweit für diese Datenbank und dieses Präfix)
    $lockName = substr('cube_update_' . C_DBNAME . '_' . C_TABLEPREFIX, 0, 64);
    try {
        $stmt = $pdo->prepare('SELECT GET_LOCK(:name, 0)');
        $stmt->execute([':name' => $lockName]);
        if( (int)$stmt->fetchColumn() !== 1 ) {
            $result['error'] = 'locked';
            return $result;
        }
    } catch (PDOException $e) {
        error_log('PDO error cbMigrationRun #01: ' . $e->getMessage());
        $result['error'] = 'failed';
        return $result;
    }

    // Ein Update darf nicht durch Zeitlimit oder Verbindungsabbruch mittendrin enden
    @set_time_limit(0);
    ignore_user_abort(true);

    $version = null;

    try {
        // Erst innerhalb der Sperre ermitteln (ein paralleles Update könnte gerade fertig geworden sein)
        foreach( cbMigrationPending($pdo)['pending'] as $version => $file )
        {
            $sql = file_get_contents($file);
            if( $sql === false ) {
                throw new RuntimeException('Migration nicht lesbar: ' . basename($file));
            }

            $sql = preg_replace('/^\s*--.*$/m', '', $sql);
            $sql = str_replace('{PREFIX}', C_TABLEPREFIX, $sql);

            foreach( preg_split('/;\s*(?:\r?\n|$)/', $sql) as $statement ) {
                if( trim($statement) !== '' ) {
                    $pdo->exec($statement);
                }
            }

            // Stand festhalten. Vor Migration 002 gibt es die Systemtabelle noch nicht.
            try {
                $stmt = $pdo->prepare("INSERT INTO `". C_TABLEPREFIX ."system` (`name`, `value`, `changed`) VALUES ('schemaVersion', :version, NOW())
                    ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), `changed` = NOW()");
                $stmt->execute([':version' => (string)$version]);
            } catch (PDOException $e) {
                if( $e->getCode() !== '42S02' ) {
                    throw $e;
                }
            }

            error_log('CUBE Update: Migration ' . basename($file) . ' eingespielt (ugcId ' . ( $ugcId ?? '-' ) . ')');
            $result['applied'][] = $version;
        }
    } catch (Throwable $e) {
        error_log('CUBE Update: Migration ' . str_pad((string)$version, 3, '0', STR_PAD_LEFT) . ' fehlgeschlagen: ' . $e->getMessage());
        $result['failed'] = $version;
        $result['error'] = 'failed';
    } finally {
        try {
            $stmt = $pdo->prepare('SELECT RELEASE_LOCK(:name)');
            $stmt->execute([':name' => $lockName]);
        } catch (PDOException $e) {
            error_log('PDO error cbMigrationRun #02: ' . $e->getMessage());
        }
    }

    return $result;
}

?>
