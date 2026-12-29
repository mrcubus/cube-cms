<?php

/* Webserver-Regeln für site.php: bildet die .htaccess der Verwaltung nach (admin/<bereich>/ -> admin/<bereich>.php) */

if( PHP_SAPI !== 'cli-server' ) {
    http_response_code(403);
    exit;
}

$root = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if( str_ends_with($path, '.php') ) {
    $script = $path;
}
elseif( $path === '/admin/' ) {
    $script = '/admin/index.php';
}
elseif( is_file($root . $path) ) {
    return false;
}
else {
    $script = rtrim($path, '/') .'.php';
}

if( str_contains($script, '..') || !is_file($root . $script) ) {
    http_response_code(404);
    exit;
}

$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = $script;
$_SERVER['SCRIPT_FILENAME'] = $root . $script;
chdir(dirname($root . $script));

// Eigene Variablen entfernen: Die Seite läuft im selben Bereich, Vorlagen geben z. B. ein gesetztes $script aus
unset($root, $path, $script);
require $_SERVER['SCRIPT_FILENAME'];
