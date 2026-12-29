<?php

include_once(__DIR__ .'/function.cbPostsDelete.php');

/* Speichern ganz oder gar nicht: Datenbank und Dateien gemeinsam */

// Aufbau:
//   cbTransaction()             Führt eine Funktion in einer Transaktion aus. Verschachtelte Aufrufe laufen in
//                               der äußeren mit. Jeder Fehler nimmt alles zurück und wird weitergereicht.
//   cbTransactionAfterCommit()  Aufgabe erst nach dem Commit ausführen (z. B. Cache leeren)
//   cbFileBeforeWrite()         Vor dem Schreiben einer Datei aufrufen: neue Datei bzw. alter Stand wird gemerkt
//   cbFileMove()                Datei verschieben oder umbenennen (Original bleibt bis zum Commit erhalten)
//   cbFileDeleteLater()         Datei nach dem Commit löschen
//
// Eine Datenbank kann Änderungen zurücknehmen, das Dateisystem nicht. Deshalb wird innerhalb der Transaktion
// keine vorhandene Datei gelöscht. Bei einem Fehler werden neue Dateien wieder entfernt.
//
// Alle Dateipfade sind relativ zu C_MEDIA_PATH.

// Speichern abgebrochen. Kein PDOException, damit ein inneres catch( PDOException ) den Fehler nicht schluckt.
class cbSaveException extends RuntimeException {}



// Zustand der laufenden Transaktion (gilt für den ganzen Request)
function &cbTransactionState(): array
{
    static $state = [
        'depth'  => 0,      # Verschachtelung, 0 = keine Transaktion
        'failed' => false,  # Ein Teilschritt ist gescheitert: Commit nicht mehr möglich
        'pdo'    => null,
        'undo'   => [],     # Schritte zum Zurücknehmen der Datei-Änderungen
        'delete' => [],     # Dateien, die nach dem Commit gelöscht werden
        'after'  => []      # Aufgaben nach dem Commit
    ];

    return $state;
}



// Funktion in einer Transaktion ausführen. Rückgabe: Rückgabewert der Funktion.
// Wirft den aufgetretenen Fehler, nachdem alles zurückgenommen wurde.
function cbTransaction( PDO $pdo, callable $callback ): mixed
{
    static $shutdown = false;

    $state = &cbTransactionState();

    // Läuft bereits eine: mitlaufen. Nach einem Fehler darf auch die äußere nicht mehr speichern,
    // selbst wenn der Aufrufer ihn abfängt.
    if( $state['depth'] > 0 )
    {
        $state['depth']++;

        try {
            return $callback();
        } catch (Throwable $e) {
            $state['failed'] = true;
            throw $e;
        } finally {
            $state['depth']--;
        }
    }

    // Bricht das Skript mittendrin ab (z. B. Zeitlimit), auch die Dateien zurücknehmen
    if( !$shutdown )
    {
        $shutdown = true;

        register_shutdown_function(function(): void {
            if( cbTransactionState()['depth'] > 0 ) {
                cbTransactionUndo();
            }
        });
    }

    $pdo->beginTransaction();

    $state['depth'] = 1;
    $state['pdo'] = $pdo;

    try {
        $result = $callback();

        if( $state['failed'] ) {
            throw new cbSaveException('cbTransaction: Ein Teilschritt ist gescheitert');
        }

        // Wirft auch dann, wenn die Datenbank die Transaktion bereits selbst beendet hat (z. B. Deadlock)
        $pdo->commit();

    } catch (Throwable $e) {
        cbTransactionUndo();
        throw $e;
    }

    $done = $state;
    cbTransactionReset();

    // Ab hier ist gespeichert, Fehler werden nur noch protokolliert
    foreach( $done['undo'] as $step ) {
        if( $step['type'] == 'restore' ) {
            @unlink($step['backup']);
        }
    }

    cbMediaDeleteFiles(array_keys($done['delete']));

    foreach( $done['after'] as $task )
    {
        try {
            $task();
        } catch (Throwable $e) {
            error_log('cbTransaction, nach dem Speichern: ' . $e->getMessage());
        }
    }

    return $result;
}



// Datenbank und Dateien auf den Stand vor der Transaktion zurücksetzen
function cbTransactionUndo(): void
{
    $done = cbTransactionState();
    cbTransactionReset();

    try {
        if( $done['pdo']->inTransaction() ) {
            $done['pdo']->rollBack();
        }
    } catch (PDOException $e) {
        // Verbindung verloren: Die Datenbank nimmt die Transaktion selbst zurück
        error_log('PDO error cbTransactionUndo #01: ' . $e->getMessage());
    }

    foreach( array_reverse($done['undo']) as $step )
    {
        $path = C_MEDIA_PATH . $step['path'];

        // Neue Datei entfernen
        if( $step['type'] == 'created' )
        {
            if( is_file($path) && !unlink($path) ) {
                error_log('cbTransactionUndo: Datei konnte nicht gelöscht werden: '. $path);
            }

            cbMediaDeleteEmptyDirectories(dirname($path));
        }

        // Überschriebene Datei wiederherstellen
        elseif( $step['type'] == 'restore' )
        {
            if( !is_dir(dirname($path)) ) {
                mkdir(dirname($path), 0755, true);
            }

            // Sicherung behalten, wenn das Zurückkopieren scheitert
            if( copy($step['backup'], $path) ) {
                unlink($step['backup']);
            } else {
                error_log('cbTransactionUndo: Datei konnte nicht wiederhergestellt werden: '. $path .', Sicherung: '. $step['backup']);
            }
        }

        // Umbenennung rückgängig machen
        elseif( !rename(C_MEDIA_PATH . $step['to'], $path) ) {
            error_log('cbTransactionUndo: Datei konnte nicht zurückbenannt werden: '. $path);
        }
    }
}

function cbTransactionReset(): void
{
    $state = &cbTransactionState();
    $state = [ 'depth' => 0, 'failed' => false, 'pdo' => null, 'undo' => [], 'delete' => [], 'after' => [] ];
}



// Aufgabe nach dem Commit ausführen, ohne Transaktion sofort. Bei einem Fehler entfällt sie.
function cbTransactionAfterCommit( callable $task ): void
{
    $state = &cbTransactionState();

    if( $state['depth'] > 0 ) {
        $state['after'][] = $task;
    } else {
        $task();
    }
}



// Vor dem Schreiben einer Datei aufrufen, damit sie sich zurücknehmen lässt
function cbFileBeforeWrite( string $path ): void
{
    $state = &cbTransactionState();

    if( $state['depth'] === 0 ) {
        return;
    }

    // Die Datei wird neu geschrieben und darf nach dem Commit nicht gelöscht werden
    unset($state['delete'][$path]);

    if( !is_file(C_MEDIA_PATH . $path) ) {
        $state['undo'][] = [ 'type' => 'created', 'path' => $path ];
        return;
    }

    $backup = tempnam(sys_get_temp_dir(), 'cbundo');

    if( $backup === false || !copy(C_MEDIA_PATH . $path, $backup) ) {
        throw new cbSaveException('cbFileBeforeWrite: Sicherung fehlgeschlagen: '. $path);
    }

    $state['undo'][] = [ 'type' => 'restore', 'path' => $path, 'backup' => $backup ];
}



// Datei verschieben oder umbenennen. Wirft cbSaveException, wenn das nicht möglich ist.
function cbFileMove( string $from, string $to ): void
{
    if( $from === $to ) {
        return;
    }

    $state = &cbTransactionState();

    // Nur andere Groß-/Kleinschreibung: Unter Windows ist das dieselbe Datei, Kopieren und Löschen des
    // Originals würde sie entfernen
    if( strcasecmp($from, $to) === 0 && is_file(C_MEDIA_PATH . $to) )
    {
        if( !rename(C_MEDIA_PATH . $from, C_MEDIA_PATH . $to) ) {
            throw new cbSaveException('cbFileMove: Umbenennen fehlgeschlagen: '. $from);
        }

        if( $state['depth'] > 0 ) {
            $state['undo'][] = [ 'type' => 'renamed', 'path' => $from, 'to' => $to ];
        }

        return;
    }

    cbFileBeforeWrite($to);

    if( !copy(C_MEDIA_PATH . $from, C_MEDIA_PATH . $to) ) {
        throw new cbSaveException('cbFileMove: Kopieren fehlgeschlagen: '. $from .' nach '. $to);
    }

    cbFileDeleteLater($from);
}



// Datei (und leer gewordene Verzeichnisse) nach dem Commit löschen, ohne Transaktion sofort
function cbFileDeleteLater( ?string $path ): void
{
    if( is_null($path) || $path === '' ) {
        return;
    }

    $state = &cbTransactionState();

    if( $state['depth'] > 0 ) {
        $state['delete'][$path] = true;
    } else {
        cbMediaDeleteFiles([$path]);
    }
}

?>
