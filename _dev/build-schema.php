<?php

// Erzeugt install/sql/schema.sql aus der Entwicklungs-Datenbank (nur Struktur, keine Daten).
//
// Aufruf (nur per Kommandozeile):
//   C:\xampp\php\php.exe _dev\build-schema.php
//
// - Tabellenpräfix (C_TABLEPREFIX) wird durch {PREFIX} ersetzt, auch in Index- und Constraint-Namen
// - AUTO_INCREMENT-Zählerstände werden entfernt
// - Tabellen werden alphabetisch ausgegeben; der Installer schaltet die Fremdschlüssel-Prüfung beim
//   Einspielen ab, die Reihenfolge spielt daher keine Rolle
//
// Nach jeder Schemaänderung: Migration in admin/migrations/ anlegen, lokal einspielen und
// dieses Skript erneut ausführen, damit Neuinstallationen denselben Stand bekommen.

if( PHP_SAPI !== 'cli' ) {
    http_response_code(403);
    exit;
}

$root = dirname(__DIR__);
include $root . '/admin/include/config.php';

try {
    $pdo = new PDO(
        'mysql:host=' . C_DBHOST . ';dbname=' . C_DBNAME . ';charset=utf8mb4',
        C_DBUSER,
        C_DBPASSWORD,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_NUM]
    );

    // Alle Tabellen mit dem Präfix (Unterstrich im LIKE maskieren)
    $stmt = $pdo->prepare("SELECT `TABLE_NAME` FROM information_schema.`TABLES`
        WHERE `TABLE_SCHEMA` = :db AND `TABLE_TYPE` = 'BASE TABLE' AND `TABLE_NAME` LIKE :prefix
        ORDER BY `TABLE_NAME`");
    $stmt->execute([':db' => C_DBNAME, ':prefix' => str_replace('_', '\_', C_TABLEPREFIX) . '%']);
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    fwrite(STDERR, 'Datenbankfehler: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

if( empty($tables) ) {
    fwrite(STDERR, 'Keine Tabellen mit Präfix ' . C_TABLEPREFIX . ' gefunden.' . PHP_EOL);
    exit(1);
}

// Sicherheitsprüfung: Die Entwicklungs-DB muss alle Migrationen enthalten, sonst bekämen Neuinstallationen
// ein anderes Schema als aktualisierte Installationen
$migrationVersion = 0;
foreach( glob($root . '/admin/migrations/*.sql') ?: [] as $file ) {
    if( preg_match('/^(\d+)_/', basename($file), $m) ) {
        $migrationVersion = max($migrationVersion, (int)$m[1]);
    }
}

try {
    $dbVersion = (int)$pdo->query("SELECT `value` FROM `" . C_TABLEPREFIX . "system` WHERE `name` = 'schemaVersion'")->fetchColumn();
} catch (PDOException $e) {
    $dbVersion = 0;
}

if( $dbVersion !== $migrationVersion ) {
    fwrite(STDERR, 'Schema-Version der DB (' . $dbVersion . ') passt nicht zur höchsten Migration (' . $migrationVersion . ').' . PHP_EOL);
    fwrite(STDERR, 'Fehlende Migrationen lokal einspielen und ' . C_TABLEPREFIX . 'system.schemaVersion setzen.' . PHP_EOL);
    exit(1);
}

$out  = "-- CUBE CMS – Datenbankschema für Neuinstallationen\r\n";
$out .= "-- Erzeugt mit _dev/build-schema.php am " . date('Y-m-d H:i') . " – nicht von Hand bearbeiten.\r\n";
$out .= "-- {PREFIX} wird vom Installer durch das gewählte Tabellenpräfix ersetzt.\r\n";
$out .= "-- Jede Anweisung endet mit ';' am Zeilenende (der Installer trennt danach).\r\n\r\n";

foreach( $tables as $table )
{
    $row = $pdo->query('SHOW CREATE TABLE `' . str_replace('`', '``', $table) . '`')->fetch();
    $sql = $row[1];

    // Zählerstand entfernen
    $sql = preg_replace('/ AUTO_INCREMENT=\d+/', '', $sql);

    // Präfix in allen Bezeichnern (Tabellen, Indizes, Constraints) ersetzen
    $sql = str_replace('`' . C_TABLEPREFIX, '`{PREFIX}', $sql);

    // Einheitliche Zeilenenden
    $sql = str_replace(["\r\n", "\n"], "\r\n", $sql);

    $out .= $sql . ";\r\n\r\n";
}

// Sicherheitsprüfung: Kein Präfix darf als Bezeichner übrig sein
if( strpos($out, '`' . C_TABLEPREFIX) !== false ) {
    fwrite(STDERR, 'Präfix wurde nicht vollständig ersetzt – Abbruch.' . PHP_EOL);
    exit(1);
}

$target = $root . '/install/sql/schema.sql';
if( file_put_contents($target, $out) === false ) {
    fwrite(STDERR, 'Datei konnte nicht geschrieben werden: ' . $target . PHP_EOL);
    exit(1);
}

echo count($tables) . ' Tabellen nach ' . $target . ' geschrieben.' . PHP_EOL;
