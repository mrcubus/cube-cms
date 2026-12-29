<?php

/* Klassen automatisch laden */

// Cube\Role\RoleRepository liegt in src/Role/RoleRepository.php. Die Datei wird geladen, sobald die Klasse
// zum ersten Mal gebraucht wird. Groß- und Kleinschreibung müssen genau stimmen, Linux unterscheidet sie.
// Eingebunden wird diese Datei in include/ini.php und in der index.php der Website.
spl_autoload_register(static function( string $class ): void
{
    if( !str_starts_with($class, 'Cube\\') ) {
        return;
    }

    $file = __DIR__ .'/'. str_replace('\\', '/', substr($class, 5)) .'.php';

    // Fehlt die Datei, meldet PHP selbst die unbekannte Klasse
    if( is_file($file) ) {
        require_once $file;
    }
});
