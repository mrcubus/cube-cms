<?php

/* Sprachdatei des Backends laden, mit Englisch als Rückfall */

// Englisch wird immer zuerst geladen, die gewünschte Sprache danach darübergelegt:
// - gibt es die gewünschte Sprache nicht (mehr) oder ist der Code ungültig, bleibt es bei Englisch;
// - fehlen einzelne Texte in der gewünschten Sprache, erscheinen diese auf Englisch.
// Die Sprachdateien setzen die Locale (setlocale); die zuletzt geladene gilt.
// Gibt das Sprach-Array $lang zurück.
function cbLanguageLoad(
    ?string $langCode    # Gewünschte Sprache im Format "de-DE" (null = nur Englisch)
): array
{
    $fallbackCode = 'en-GB';

    // Datei einbinden und $lang daraus zurückgeben (include statt include_once, damit die
    // Datei auch bei mehrfachem Aufruf wieder gelesen wird)
    $loadFile = static function( string $code ): ?array
    {
        $file = C_BACKEND_PATH . 'lang/' . $code . '/language.php';
        if( !is_file($file) ) {
            return null;
        }

        $lang = [];
        include $file;

        return is_array($lang) ? $lang : null;
    };

    // Rekursiv zusammenführen; Listen (z. B. addressFormat, nameFormat.structure) werden als Ganzes
    // ersetzt, damit keine überzähligen Einträge aus der englischen Datei übrig bleiben
    $merge = static function( array $base, array $override ) use ( &$merge ): array
    {
        foreach( $override as $key => $value )
        {
            if( is_array($value) && !array_is_list($value) && isset($base[$key]) && is_array($base[$key]) && !array_is_list($base[$key]) ) {
                $base[$key] = $merge($base[$key], $value);
            } else {
                $base[$key] = $value;
            }
        }

        return $base;
    };

    $lang = $loadFile($fallbackCode) ?? [];

    // Nur Codes im Format "de-DE" zulassen, damit keine anderen Pfade eingebunden werden können
    if( !is_null($langCode) && $langCode !== $fallbackCode && preg_match('/^[a-z]{2}-[A-Z]{2}$/', $langCode) )
    {
        $langArray = $loadFile($langCode);
        if( !is_null($langArray) ) {
            $lang = $merge($lang, $langArray);
        }
    }

    if( $lang === [] ) {
        error_log('cbLanguageLoad: Keine Sprachdatei gefunden (' . ( $langCode ?? '-' ) . ', ' . $fallbackCode . ').');
    }

    return $lang;
}

?>
