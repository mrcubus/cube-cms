<?php

/* Dateiname eines Uploads prüfen und für das Speichern bereinigen */

// Rückgabe:
// - allowed   = false, wenn die Datei nie gespeichert werden darf (unabhängig von der Feldkonfiguration)
// - filename  = bereinigter Dateiname ohne Endung
// - extension = bereinigte Endung in Kleinbuchstaben (nur a-z, 0-9)
// - basename  = bereinigter Dateiname inkl. Endung zum Speichern

function cbUploadFilename(
    string $originalName
): array
{
    // Funktion zum Säubern von Strings
    include_once C_BACKEND_PATH .'function/function.cbCleanString.php';

    // Endungen, die nie hochgeladen werden dürfen
    $forbidden = [
        // Auf dem Server ausführbar
        'php', 'php2', 'php3', 'php4', 'php5', 'php6', 'php7', 'php8', 'phtml', 'pht', 'phar', 'phps', 'pgif', 'inc',
        'cgi', 'pl', 'py', 'rb', 'sh', 'bash',
        'asp', 'aspx', 'asa', 'ashx', 'asmx', 'cer', 'jsp', 'jspx', 'cfm', 'cfc',
        'shtml', 'shtm', 'stm',

        // Konfiguration des Servers (.htaccess, .user.ini, php.ini, web.config)
        'htaccess', 'htpasswd', 'ini', 'config',

        // Im Browser aktiv (Skripte auf der eigenen Domain)
        'html', 'htm', 'xhtml', 'xht', 'xml', 'xsl', 'xslt', 'js', 'mjs', 'swf', 'mht', 'mhtml', 'hta',

        // Auf dem Rechner der Besucher ausführbar
        'exe', 'msi', 'bat', 'cmd', 'com', 'scr', 'pif', 'ps1', 'psm1', 'vbs', 'vbe', 'wsf', 'wsh',
        'jar', 'lnk', 'reg', 'dll', 'cpl', 'msc', 'application', 'gadget',
    ];

    $allowed = true;

    // Nur den Dateinamen ohne Pfad verwenden (auch Windows-Pfade)
    $name = basename(str_replace('\\', '/', $originalName));

    // Punkte und Leerzeichen am Ende entfernen – Windows entfernt sie beim Speichern,
    // aus "shell.php." würde sonst "shell.php"
    $name = rtrim($name, ". \t\r\n\0");

    // Leerer Name, versteckte Dateien (.htaccess, .user.ini) und NTFS-Datenströme (shell.php::$DATA)
    if( $name === '' || $name[0] === '.' || strpbrk($name, ":\0") !== false ) {
        $allowed = false;
    }

    // Endung und Dateiname trennen
    $extensionRaw = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $extension = preg_replace('/[^a-z0-9]/', '', $extensionRaw);

    // Endung darf nur aus Buchstaben und Zahlen bestehen
    if( $extension !== $extensionRaw || strlen($extension) > 10 ) {
        $allowed = false;
    }

    // Endung steht auf der Sperrliste
    if( in_array($extension, $forbidden, true) ) {
        $allowed = false;
    }

    // Doppelte Endungen wie "bild.php.jpg" sind unkritisch: cbCleanString entfernt die Punkte im Namen
    $filename = cbCleanString(pathinfo($name, PATHINFO_FILENAME));
    if( $filename === '' ) {
        $filename = 'datei';
    }

    return [
        'allowed' => $allowed,
        'filename' => $filename,
        'extension' => $extension,
        'basename' => $filename . ( $extension !== '' ? '.'. $extension : '' ),
    ];
}

?>
