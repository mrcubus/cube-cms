<?php

namespace Cube\Website\Template;

use Closure;

/* Listen-Template: an den Markierungen zerlegen und als eine Funktion ausführbar machen */

final class LoopTemplate
{
    private const START     = '<!-- CUBECMS: loop start -->';
    private const END       = '<!-- CUBECMS: loop end -->';
    private const ALT_START = '<!-- CUBECMS: loop_alt start -->';  # Teil für jeden x-ten Eintrag (Angabe "alternate")
    private const ALT_END   = '<!-- CUBECMS: loop_alt end -->';

    // Alle Teile laufen in derselben Funktion: Variablen von vor der Schleife gelten auch in ihr und danach. Das Template sieht die
    // Parameter und den Stand der Ausgabe unter den gewohnten Namen, $__cb und $__cbAlt sind reserviert.
    // Rückgabe: function($__cb, $array, $ids, $template, $hits, $total), $__cb liefert die Einträge. null = die Markierungen fehlen.
    public static function compile(
        string $code
    ): ?Closure
    {
        $loop = self::cut($code, self::START, self::END);
        if( $loop === null ) {
            return null;
        }

        [$before, $entry, $after] = $loop;
        [$between, $entryAlt, $after] = self::cut($after, self::ALT_START, self::ALT_END) ?? ['', '', $after];

        return eval('return static function($__cb, $array, $ids, $template, $hits, $total) {'
            .' $__cbState = cbState(); $postId_TEMP = &$__cbState->postId; $listval = &$__cbState->list; $tempvar = &$__cbState->tempvar; unset($__cbState);'
            .' ?>'. $before .'<?php '
            .' foreach( $__cb() as $__cbAlt ) {'
            .'     if( $__cbAlt ) { ?>'. $entryAlt .'<?php }'
            .'     else { ?>'. $entry .'<?php }'
            .' }'
            .' ?>'. $between . $after .'<?php'
            .' };');
    }

    // Rückgabe: [davor, dazwischen, danach] oder null
    private static function cut(
        string $code,
        string $startMark,
        string $endMark
    ): ?array
    {
        $start = strpos($code, $startMark);
        $end = $start === false ? false : strpos($code, $endMark, $start);

        if( $end === false ) {
            return null;
        }

        $inner = $start + strlen($startMark);

        return [substr($code, 0, $start), substr($code, $inner, $end - $inner), substr($code, $end + strlen($endMark))];
    }
}
