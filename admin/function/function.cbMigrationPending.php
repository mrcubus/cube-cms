<?php

/* Ausstehende Datenbank-Migrationen ermitteln */

// Vergleicht die höchste Migration in admin/migrations/ (Stand des Codes) mit {PREFIX}system.schemaVersion
// (Stand der Datenbank). Wird bei jedem Aufruf aus ini.php und Website\Website geprüft.
// Rückgabe: ['db' => int, 'code' => int, 'pending' => [Nummer => Dateipfad, ...]] (aufsteigend sortiert)
function cbMigrationPending(
    PDO $pdo    # DB-Verbindung
): array
{
    // Migrationen im Code: NNN_beschreibung.sql
    $files = [];
    foreach( glob(C_BACKEND_PATH . 'migrations/*.sql') ?: [] as $file ) {
        if( preg_match('/^(\d+)_[a-z0-9_\-]+\.sql$/i', basename($file), $m) ) {
            $files[(int)$m[1]] = $file;
        }
    }
    ksort($files);
    $code = empty($files) ? 0 : max(array_keys($files));

    // Stand der Datenbank
    try {
        $stmt = $pdo->query("SELECT `value` FROM `". C_TABLEPREFIX ."system` WHERE `name` = 'schemaVersion' LIMIT 1");
        $db = (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        // Tabelle fehlt (Installation von vor Migration 002): alle Migrationen ausstehend
        if( $e->getCode() === '42S02' ) {
            $db = 0;
        }
        // Anderer Fehler: nicht fälschlich in den Wartungsmodus schalten
        else {
            error_log('PDO error cbMigrationPending #01: ' . $e->getMessage());
            $db = $code;
        }
    }

    $pending = array_filter($files, fn($version) => $version > $db, ARRAY_FILTER_USE_KEY);

    return ['db' => $db, 'code' => $code, 'pending' => $pending];
}

?>
