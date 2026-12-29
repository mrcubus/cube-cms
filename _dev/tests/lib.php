<?php

/* Gemeinsame Hilfen der Tests (siehe LIESMICH.md) */

// Jeder Test arbeitet in einem eigenen temporären Ordner und einer eigenen Datenbank "cbtest_...".
// Beides wird am Ende gelöscht. admin/include/config.php und die echte Datenbank werden nie verwendet.

if( PHP_SAPI !== 'cli' ) {
    http_response_code(403);
    exit;
}

error_reporting(E_ALL);

define('T_ROOT', str_replace('\\', '/', dirname(__DIR__, 2)) .'/');
define('T_NAME', preg_replace('/\W/', '', basename($argv[0], '.php') . implode('', array_slice($argv, 1))));
define('T_DB', 'cbtest_'. T_NAME .'_'. getmypid());
define('T_WORK', str_replace('\\', '/', realpath(sys_get_temp_dir())) .'/'. T_DB .'/');
define('T_DBHOST', getenv('CUBE_TEST_DB_HOST') ?: '127.0.0.1');
define('T_DBUSER', getenv('CUBE_TEST_DB_USER') ?: 'root');
define('T_DBPASSWORD', getenv('CUBE_TEST_DB_PASSWORD') ?: '');

// Strenger SQL-Modus, wie er bei MySQL und MariaDB üblich ist. XAMPP schaltet ihn aus, Fehler fielen sonst erst auf dem Server auf.
// Er gilt für alle Verbindungen der Tests: hier in tConnect(), in den Kopien des CMS über tCopy()
const T_SQLMODE = "SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'";

$tErrors = 0;
$tServer = [];
$tCleanup = [];   # Aufrufe vor dem Aufräumen, z.B. den Browser beenden

mkdir(T_WORK .'tmp', 0777, true);

// Temporäre Dateien der gestarteten Prozesse ebenfalls in den eigenen Ordner legen
putenv('TMP='. str_replace('/', DIRECTORY_SEPARATOR, T_WORK .'tmp'));
putenv('TEMP='. str_replace('/', DIRECTORY_SEPARATOR, T_WORK .'tmp'));
putenv('TMPDIR='. T_WORK .'tmp');

// Aufräumen, auch nach einem Abbruch durch einen PHP-Fehler
register_shutdown_function(function()
{
    foreach( $GLOBALS['tCleanup'] as $cleanup ) {
        $cleanup();
    }
    foreach( $GLOBALS['tServer'] as $process ) {
        proc_terminate($process);
        proc_close($process);
    }
    try {
        tConnect()->exec('DROP DATABASE IF EXISTS `'. T_DB .'`');
    } catch (PDOException $e) {
        echo 'Testdatenbank '. T_DB .' konnte nicht gelöscht werden: '. $e->getMessage() ."\n";
    }
    ini_set('error_log', '');
    tRemove(rtrim(T_WORK, '/'));
});

// Prüfung ausgeben; $info erscheint nur bei einem Fehler
function tCheck(string $label, bool $success, mixed $info = ''): void
{
    if( !$success ) {
        $GLOBALS['tErrors']++;
    }
    $info = is_string($info) ? $info : json_encode($info, JSON_UNESCAPED_UNICODE);
    echo ( $success ? 'OK      ' : 'FEHLER  ' ) . $label . ( $success || $info === '' ? '' : "\n          ". mb_substr(str_replace(["\r", "\n"], ' ', $info), 0, 400) ) ."\n";
}

// Letzte Zeile eines Tests. run.php erkennt daran, dass er vollständig durchgelaufen ist.
function tDone(): never
{
    echo $GLOBALS['tErrors'] > 0 ? "== {$GLOBALS['tErrors']} Fehler\n" : "== bestanden\n";
    exit( $GLOBALS['tErrors'] > 0 ? 1 : 0 );
}

// Test auslassen, weil auf diesem Rechner etwas fehlt. run.php weist am Ende darauf hin.
function tSkip(string $reason): never
{
    echo "== übersprungen: $reason\n";
    exit(0);
}

function tConnect(?string $db = null): PDO
{
    $pdo = new PDO('mysql:host='. T_DBHOST .';charset=utf8mb4'. ( $db ? ';dbname='. $db : '' ), T_DBUSER, T_DBPASSWORD, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec(T_SQLMODE);
    return $pdo;
}

// Leere Testdatenbank anlegen, auf Wunsch mit allen Tabellen aus install/sql/schema.sql
function tDatabase(bool $schema = true): PDO
{
    tConnect()->exec('CREATE DATABASE `'. T_DB .'` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
    $pdo = tConnect(T_DB);

    if( $schema ) {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents(T_ROOT .'install/sql/schema.sql'));
        foreach( preg_split('/;\s*(?:\r?\n|$)/', str_replace('{PREFIX}', 'cube_', $sql)) as $statement ) {
            if( trim($statement) !== '' ) {
                $pdo->exec($statement);
            }
        }
    }
    return $pdo;
}

// Datensatz einfügen
function tInsert(PDO $pdo, string $table, array $data): int
{
    $columns = implode(', ', array_map(fn($column) => "`$column` = ?", array_keys($data)));
    $pdo->prepare("INSERT INTO `cube_$table` SET $columns")->execute(array_values($data));
    return (int)$pdo->lastInsertId();
}

// Datei oder Ordner kopieren; $skip = relative Pfade, die ausgelassen werden
function tCopy(string $from, string $to, array $skip = [], string $path = ''): void
{
    if( in_array($path, $skip, true) ) {
        return;
    }
    if( !is_dir($from) ) {
        copy($from, $to);
        if( str_ends_with($from, '.php') && str_contains($code = file_get_contents($from), 'new PDO(') ) {
            tStrict($to, $code);
        }
        return;
    }
    if( !is_dir($to) ) {
        mkdir($to, 0777, true);
    }
    foreach( array_diff(scandir($from), ['.', '..']) as $name ) {
        tCopy("$from/$name", "$to/$name", $skip, ltrim("$path/$name", '/'));
    }
}

// Verbindungen einer kopierten Datei ebenfalls in den strengen Modus schalten. 1002 = MYSQL_ATTR_INIT_COMMAND, der Name ist ab PHP 8.5 veraltet
function tStrict(string $file, string $code): void
{
    $code = preg_replace('/^(\s*)PDO::ATTR_ERRMODE\s*=>/m', '$1 1002 => '. addcslashes(var_export(T_SQLMODE, true), '\\$') .',$0', $code, -1, $count);
    if( $count !== 1 ) {
        throw new RuntimeException('Datenbankverbindung nicht gefunden: '. $file);
    }
    file_put_contents($file, $code);
}

// Ordner löschen – nur innerhalb des eigenen temporären Ordners
function tRemove(string $path): void
{
    if( !str_starts_with($path .'/', T_WORK) ) {
        throw new RuntimeException('Löschen außerhalb des Testordners: '. $path);
    }
    if( is_dir($path) && !is_link($path) ) {
        foreach( array_diff(scandir($path), ['.', '..']) as $name ) {
            tRemove("$path/$name");
        }
        @rmdir($path);
    }
    elseif( file_exists($path) ) {
        @unlink($path);
    }
}

// Kleine Kopie der Website mit eigener config.php, nur für das Frontend. Rückgabe: Pfad mit / am Ende
function tFrontend(): string
{
    $site = T_WORK .'site/';
    mkdir($site .'admin/include', 0777, true);
    mkdir($site .'cache');
    mkdir($site .'templates/1', 0777, true);
    copy(T_ROOT .'index.php', $site .'index.php');
    foreach( ['frontend', 'function', 'migrations', 'src'] as $directory ) {
        tCopy(T_ROOT .'admin/'. $directory, $site .'admin/'. $directory);
    }

    $values = [
        'DB_NAME' => T_DB, 'DB_USER' => T_DBUSER, 'DB_PASSWORD' => T_DBPASSWORD, 'DB_HOST' => T_DBHOST, 'TABLE_PREFIX' => 'cube_',
        'BACKEND_PATH' => $site .'admin/', 'BACKEND_URL' => 'http://127.0.0.1/admin/', 'CACHE_PATH' => $site .'cache/',
        'MEDIA_PATH' => $site .'media/', 'MEDIA_URL' => 'http://127.0.0.1/media/',
        'TEMPLATE_PATH' => $site .'templates/', 'TIMEZONE' => 'Europe/Berlin', 'SALT2' => 'x', 'MEDIA_SALT' => 'y',
    ];
    file_put_contents($site .'admin/include/config.php', preg_replace_callback("/'\{\{(\w+)\}\}'/", fn($m) => var_export($values[$m[1]] ?? '', true), file_get_contents(T_ROOT .'admin/include/config.sample.php')));

    return $site;
}

// Adresse abrufen. Rückgabe: Inhalt und Kopfzeilen, auch bei Fehlern wie 404
function tGet(string $url, array $options = []): array
{
    $stream = @fopen($url, 'r', false, stream_context_create(['http' => $options + ['ignore_errors' => true, 'timeout' => 30]]));
    if( !$stream ) {
        return ['', []];
    }
    $result = [(string)stream_get_contents($stream), stream_get_meta_data($stream)['wrapper_data'] ?? []];
    fclose($stream);
    return $result;
}

// PHP-Webserver starten; $arguments = Startdatei und weitere PHP-Optionen. Rückgabe: Adresse mit / am Ende
// Ohne OPcache: Die Tests ändern Dateien im laufenden Betrieb und rufen sie sofort wieder auf
function tServer(string $root, array $options = [], ?string $router = null): string
{
    // Freien Port vom Betriebssystem geben lassen
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $address = stream_socket_get_name($socket, false);
    fclose($socket);

    $command = [PHP_BINARY, ...( php_ini_loaded_file() ? ['-c', php_ini_loaded_file()] : [] ), '-d', 'opcache.enable=0', '-d', 'log_errors=1', '-d', 'error_log='. T_WORK .'php.log', '-d', 'session.save_path='. T_WORK .'tmp', ...$options, '-S', $address, '-t', $root];
    if( $router ) {
        $command[] = $router;
    }
    $process = proc_open($command, [['file', DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null', 'r'], ['file', T_WORK .'server.log', 'a'], ['file', T_WORK .'server.log', 'a']], $pipes);
    $GLOBALS['tServer'][] = $process;

    for( $i = 0; $i < 100; $i++ ) {
        if( $connection = @stream_socket_client("tcp://$address", $errno, $error, 1) ) {
            fclose($connection);
            return "http://$address/";
        }
        usleep(100000);
    }
    throw new RuntimeException('Webserver für den Test startet nicht: '. @file_get_contents(T_WORK .'server.log'));
}

// PHP-Meldungen aus dem Fehlerprotokoll; $ignore = Muster für absichtlich ausgelöste Fehler
function tLog(?string $ignore = null): array
{
    $lines = is_file(T_WORK .'php.log') ? file(T_WORK .'php.log', FILE_IGNORE_NEW_LINES) : [];
    $lines = preg_grep('/PHP (Warning|Notice|Deprecated|Fatal|Parse)|PDO error|Uncaught/', $lines);
    if( $ignore ) {
        $lines = preg_grep($ignore, $lines, PREG_GREP_INVERT);
    }
    return array_values(array_unique(array_map(fn($line) => preg_replace('/^\[.*?\] /', '', $line), $lines)));
}

// Alle Fälle mit <Name des Tests>.txt vergleichen oder die Datei neu schreiben (Aufruf mit "neu")
// $adjust(Text, erwarteter Text) gleicht vorher an, was sich je nach Server unterscheiden darf
function tCompareCases(array $cases, ?callable $adjust = null): never
{
    global $argv;

    restore_error_handler();
    $file = basename($argv[0], '.php') .'.txt';
    $path = __DIR__ ."/$file";

    if( ( $argv[1] ?? '' ) === 'neu' ) {
        $text = '';
        foreach( $cases as $name => $html ) {
            $text .= "=== $name\n$html\n\n";
        }
        file_put_contents($path, $text);
        echo count($cases) ." Fälle nach $file geschrieben\n";
        tDone();
    }

    $expected = [];
    foreach( array_slice(preg_split('/^=== /m', str_replace("\r\n", "\n", (string)@file_get_contents($path))), 1) as $part ) {
        [$name, $html] = explode("\n", $part, 2);
        $expected[$name] = rtrim($html);
    }
    foreach( $cases as $name => $html )
    {
        if( $adjust && isset($expected[$name]) ) {
            $html = $adjust(rtrim($html), $expected[$name]);
        }
        $info = "fehlt in $file";
        if( isset($expected[$name]) ) {
            // Erste abweichende Zeile zeigen
            $is = explode("\n", rtrim($html));
            $should = explode("\n", $expected[$name]);
            for( $i = 0; ( $is[$i] ?? null ) === ( $should[$i] ?? null ) && isset($is[$i]); $i++ );
            $info = 'Zeile '. ( $i + 1 ) .' ist: '. mb_substr(trim($is[$i] ?? '(fehlt)'), 0, 150) .' | soll: '. mb_substr(trim($should[$i] ?? '(fehlt)'), 0, 150);
        }
        tCheck($name, rtrim($html) === ( $expected[$name] ?? null ), $info);
    }
    tCheck("Alle Fälle aus $file geprüft", !array_diff_key($expected, $cases), array_keys(array_diff_key($expected, $cases)));

    tDone();
}
