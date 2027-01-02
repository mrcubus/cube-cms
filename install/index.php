<?php

// Installer des CUBE CMS
//
// Führt in mehreren Schritten durch die Einrichtung: Systemprüfung, Datenbank, Superadmin und erster
// Mandant, Einstellungen, Zusammenfassung und Installation. Danach ist der Installer gesperrt
// (admin/include/config.php bzw. install/install.lock existiert) und der Ordner install/ sollte gelöscht werden.
//
// Bewusst eigenständig: bindet weder admin/include/ini.php noch config.php ein.

// Vor allem anderen die PHP-Version prüfen (nur Syntax, die auch alte PHP-Versionen verstehen)
if( version_compare(PHP_VERSION, '8.1.0', '<') ) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><meta charset="utf-8"><title>CUBE CMS</title><p style="font-family:sans-serif">CUBE CMS requires PHP 8.1 or later. This server runs PHP ' . htmlspecialchars(PHP_VERSION) . '.</p><p style="font-family:sans-serif" lang="de">CUBE CMS benötigt mindestens PHP 8.1. Auf diesem Server läuft PHP ' . htmlspecialchars(PHP_VERSION) . '.</p>';
    exit;
}

// Fehler nie im Browser anzeigen (könnten Zugangsdaten enthalten), nur protokollieren
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

require __DIR__ . '/inc/functions.php';

// Eigene Session, getrennt von der des CMS
session_name('cube_install');
session_set_cookie_params([
    'path'     => rtrim(str_replace('\\', '/', dirname((string)( $_SERVER['SCRIPT_NAME'] ?? '/install/index.php' ))), '/') . '/',
    'secure'   => ciIsHttps(),
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

// Sprache des Assistenten. Getrennt von 'install', weil sie auch nach dem Abschluss gilt.
$_SESSION['installLang'] = ciLanguage(ciChooseLanguage($_GET['lang'] ?? null, $_SESSION['installLang'] ?? null, (string)( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '' )));

// Schritte in fester Reihenfolge
$steps = [
    'check'    => ciText('Systemprüfung'),
    'database' => ciText('Datenbank'),
    'account'  => ciText('Zugang & Mandant'),
    'settings' => ciText('Einstellungen'),
    'summary'  => 'Installation',
];
$stepKeys = array_keys($steps);

// Zustand der Installation in der Session
if( !isset($_SESSION['install']) || !is_array($_SESSION['install']) ) {
    $_SESSION['install'] = ['reached' => 0];
}
$state = &$_SESSION['install'];

// Abgeschlossene Installation, deren config.php und Sperrdatei inzwischen entfernt wurden (Neuinstallation):
// von vorn beginnen. Nicht, wenn config.php nur zum Herunterladen bereitsteht – deren Inhalt wird noch gebraucht.
if( !empty($state['finished']) && !empty($state['configWritten']) && !ciIsLocked() ) {
    $state = ['reached' => 0];
}

$errors = [];
$view = null;

// Installation in dieser Session abgeschlossen -> nur noch Abschlussseite (und ggf. config.php-Download)
if( !empty($state['finished']) )
{
    if( ( $_POST['action'] ?? null ) === 'download' && ciTokenValid() && empty($state['configWritten']) && !empty($state['config']) && !is_file(ciConfigFile()) )
    {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="config.php"');
        header('Content-Length: ' . strlen($state['config']));
        echo $state['config'];
        exit;
    }

    // Sobald config.php auf dem Server liegt, wird ihr Inhalt nicht mehr in der Session gebraucht
    if( is_file(ciConfigFile()) ) {
        $state['config'] = '';
        $state['configWritten'] = true;
    }

    $view = 'done';
}

// Bereits installiert -> nichts mehr zulassen
elseif( ciIsLocked() )
{
    $view = 'locked';
}

else
{
    // Aktueller Schritt: nur bis zum am weitesten erreichten Schritt
    $requested = is_string($_GET['step'] ?? null) ? $_GET['step'] : $stepKeys[$state['reached']];
    $index = array_search($requested, $stepKeys, true);
    if( $index === false || $index > $state['reached'] ) {
        $index = $state['reached'];
    }
    $view = $stepKeys[$index];

    // Formular abgeschickt
    if( $_SERVER['REQUEST_METHOD'] === 'POST' )
    {
        if( !ciTokenValid() ) {
            $errors[] = ciText('Die Sitzung ist abgelaufen. Bitte das Formular erneut absenden.');
        } else {
            require __DIR__ . '/inc/steps.php';
            $errors = ciHandleStep($view, $state);
        }

        // Erfolgreich -> zum nächsten Schritt (Post/Redirect/Get, kein erneutes Absenden per F5)
        if( empty($errors) )
        {
            if( !empty($state['finished']) ) {
                header('Location: ./', true, 303);
                exit;
            }

            $next = $index + 1;
            $state['reached'] = max($state['reached'], $next);
            header('Location: ./?step=' . $stepKeys[$next], true, 303);
            exit;
        }
    }
}

// Ausgabe
require __DIR__ . '/inc/views.php';
ciRenderPage($view, $steps, $state, $errors);
