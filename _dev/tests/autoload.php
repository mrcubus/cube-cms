<?php

/* Autoloader und Ordnung in admin/src */

include __DIR__ .'/lib.php';

/* 1. Laden, geprüft an einer Kopie mit eigenen Klassen */

$src = T_WORK .'src/';
mkdir($src .'Probe/Tief', 0777, true);
copy(T_ROOT .'admin/src/autoload.php', $src .'autoload.php');
file_put_contents($src .'Oben.php', '<?php namespace Cube; final class Oben {}');
file_put_contents($src .'Probe/Tief/Unten.php', '<?php namespace Cube\Probe\Tief; echo "geladen"; final class Unten { const WERT = 7; }');
file_put_contents($src .'Fremd.php', '<?php echo "falsch";');

$messages = [];
set_error_handler(function(int $level, string $message) use ( &$messages ): bool { $messages[] = $message; return true; });
ob_start();
require $src .'autoload.php';
$early = ob_get_contents();
$value = Cube\Probe\Tief\Unten::WERT;
new Cube\Probe\Tief\Unten;
$output = ob_get_clean();

tCheck('Klasse wird erst bei der Verwendung geladen, und nur einmal', $early === '' && $output === 'geladen' && $value === 7, [$early, $output]);
tCheck('Klasse direkt in src', class_exists('Cube\Oben'));
ob_start();
$found = array_filter(['Cube\GibtEsNicht', 'Fremd', 'Andere\Fremd', 'CubeFremd'], 'class_exists');
tCheck('Unbekannte und fremde Klassen: nichts geladen, keine Meldung', !$found && ob_get_clean() === '' && !$messages, $messages);
restore_error_handler();

/* 2. Jede Datei in admin/src enthält genau die Klasse, die ihr Pfad verspricht */

$wrong = [];
$root = T_ROOT .'admin/src/';
foreach( new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file )
{
    $path = substr(str_replace('\\', '/', $file->getPathname()), strlen($root));
    if( in_array($path, ['autoload.php', '.htaccess', 'web.config']) ) {
        continue;
    }
    $code = file_get_contents($file->getPathname());
    preg_match('/^namespace ([\w\\\\]+);/m', $code, $namespace);
    preg_match_all('/^(?:(?:final|abstract|readonly) )*(?:class|interface|trait|enum) (\w+)/m', $code, $names);
    if( str_replace('\\', '/', ( $namespace[1] ?? '' ) .'\\'. implode(',', $names[1])) .'.php' !== 'Cube/'. $path ) {
        $wrong[] = $path;
    }
}
tCheck('Namespace und Klassenname passen zum Pfad', !$wrong, $wrong);

/* 3. Eingebunden und gesperrt */

tCheck('ini.php bindet den Autoloader ein', str_contains(file_get_contents(T_ROOT .'admin/include/ini.php'), "/../src/autoload.php'"));
tCheck('Direkter Aufruf ist gesperrt (Apache und IIS)', preg_match('/^Require all denied/m', (string)@file_get_contents($root .'.htaccess')) === 1 && str_contains((string)@file_get_contents($root .'web.config'), 'allowUnlisted="false"'));

tDone();
