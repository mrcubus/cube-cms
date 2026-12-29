<?php

namespace Cube\Rule;

use ParseError;

/* Datei einer Regel */

// Regeldateien laden berechtigte Personen direkt auf den Server, das Backend zeigt sie nur an:
// rules/<Mandant>/<Funktion>.cube
final class RuleCode
{
    // Inhalt der Datei. null = Datei fehlt, ist kein gültiges PHP oder enthält die Funktion nicht.
    public static function read(
        string $path,
        string $function
    ): ?string
    {
        $code = is_file($path) ? file_get_contents($path) : false;

        return $code !== false && self::declares($code, $function) ? $code : null;
    }

    public static function path(
        int $clientId,
        string $function
    ): string
    {
        return C_RULE_PATH . $clientId .'/'. $function .'.cube';
    }

    // Ohne das Verzeichnis lassen sich keine Regeln anlegen
    public static function directoryUsable(): bool
    {
        return is_dir(C_RULE_PATH) && is_writable(C_RULE_PATH);
    }

    // Fehlerfreies PHP, in dem die Funktion deklariert wird? Der Code wird dafür nicht ausgeführt.
    private static function declares(
        string $code,
        string $function
    ): bool
    {
        try {
            $tokens = @token_get_all($code, TOKEN_PARSE);
        } catch( ParseError ) {
            return false;
        }

        $afterKeyword = false;

        foreach( $tokens as $token )
        {
            $type = is_array($token) ? $token[0] : null;

            if( $afterKeyword && $type === T_STRING && $token[1] === $function ) {
                return true;
            }

            $afterKeyword = $type === T_FUNCTION || ( $afterKeyword && $type === T_WHITESPACE );
        }

        return false;
    }
}
