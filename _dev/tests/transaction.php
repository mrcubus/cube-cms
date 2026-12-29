<?php

/* cbTransaction() und die zugehörigen Datei-Funktionen */

include __DIR__ .'/lib.php';

define('C_TABLEPREFIX', 'cube_');
define('C_BACKEND_PATH', T_ROOT .'admin/');

$child = getenv('T_CHILD');
define('C_MEDIA_PATH', ( $child ?: T_WORK ) .'media/');
ini_set('log_errors', '1');
ini_set('display_errors', $child ? '0' : '1');
ini_set('error_log', T_WORK .'php.log');
include C_BACKEND_PATH .'function/function.cbTransaction.php';

$media = C_MEDIA_PATH;

// Unterprozess: Abbruch mitten im Speichern
if( $child )
{
    $pdo = tConnect(getenv('T_CHILD_DB'));
    cbTransaction($pdo, function() use ( $pdo, $media ) {
        $pdo->exec('INSERT INTO test VALUES (9)');
        cbFileBeforeWrite('a/alt.txt');
        file_put_contents($media .'a/alt.txt', 'überschrieben');
        cbFileBeforeWrite('a/x/neu.txt');
        mkdir($media .'a/x');
        file_put_contents($media .'a/x/neu.txt', 'neu');
        cbFileMove('a/b/zwei.txt', 'a/b/Zwei.txt');
        file_put_contents($media .'abbruch.txt', '');
        exit;
    });
}

$pdo = tDatabase(false);
$pdo->exec('CREATE TABLE test (i INT) ENGINE=InnoDB');
$rows = fn() => (int)$pdo->query('SELECT COUNT(*) FROM test')->fetchColumn();
$attempt = function(callable $callback) {
    try {
        $callback();
        return null;
    } catch (Throwable $e) {
        return $e;
    }
};

mkdir($media .'a/b', 0777, true);
file_put_contents($media .'a/alt.txt', 'alt');
file_put_contents($media .'a/b/zwei.txt', '2');

putenv('T_CHILD='. T_WORK);
putenv('T_CHILD_DB='. T_DB);
exec(escapeshellarg(PHP_BINARY) .' '. escapeshellarg(__FILE__));
putenv('T_CHILD');

tCheck('Abbruch: Unterprozess kam bis zur letzten Änderung', is_file($media .'abbruch.txt'));
tCheck('Abbruch: nichts in der Datenbank', $rows() === 0);
tCheck('Abbruch: überschriebene Datei wiederhergestellt', file_get_contents($media .'a/alt.txt') === 'alt');
tCheck('Abbruch: neue Datei samt Ordner entfernt', !is_dir($media .'a/x'));
tCheck('Abbruch: Umbenennung zurückgenommen', in_array('zwei.txt', scandir($media .'a/b'), true), scandir($media .'a/b'));
tCheck('Abbruch: keine Sicherungsdateien übrig', !glob(T_WORK .'tmp/cbu*'));

$after = 0;
$error = $attempt(fn() => cbTransaction($pdo, function() use ( $pdo, $attempt, &$after ) {
    $pdo->exec('INSERT INTO test VALUES (1)');
    cbTransactionAfterCommit(function() use ( &$after ) { $after++; });
    // Fehler einer inneren Transaktion wird vom Aufrufer verschluckt
    $attempt(fn() => cbTransaction($pdo, fn() => throw new cbSaveException('innen')));
}));
tCheck('Verschluckter innerer Fehler: auch außen nichts gespeichert', $error !== null && $rows() === 0 && !$pdo->inTransaction());
tCheck('Verschluckter innerer Fehler: Folgeschritte laufen nicht', $after === 0);

$result = cbTransaction($pdo, function() use ( $pdo, &$after ) {
    $pdo->exec('INSERT INTO test VALUES (1)');
    cbTransactionAfterCommit(function() use ( &$after ) { $after++; });
    cbFileDeleteLater('a/alt.txt');
    return is_file(C_MEDIA_PATH .'a/alt.txt') ? 'noch da' : 'zu früh gelöscht';
});
tCheck('Erfolg: gespeichert, Folgeschritt ausgeführt', $rows() === 1 && $after === 1);
tCheck('Erfolg: Datei erst nach dem Speichern gelöscht', $result === 'noch da' && !is_file($media .'a/alt.txt'), $result);

$error = $attempt(fn() => cbTransaction($pdo, function() use ( $pdo ) {
    $pdo->exec('INSERT INTO test VALUES (2)');
    $pdo->exec('ROLLBACK');
}));
tCheck('Datenbank hat die Transaktion selbst beendet: gilt als Fehler', $error !== null && $rows() === 1);

cbFileDeleteLater('a/b/zwei.txt');
tCheck('Ohne Transaktion: Datei und leere Ordner sofort gelöscht', !is_dir($media .'a'));

tDone();
