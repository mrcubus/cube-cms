<?php

/* Zwei Texte wortweise vergleichen */

// Gibt den neuen Text zurück, in dem hinzugefügte und entfernte Wörter mit Steuerzeichen markiert sind:
//   \x01 ... \x02 = hinzugefügt, \x03 ... \x04 = entfernt
// Die Steuerzeichen werden erst nach der Ausgabe-Maskierung durch HTML-Tags ersetzt (cbTextDiffHtml()).
//
// Rückgabe null: Ein Vergleich im Text ist nicht sinnvoll (zu kurz, zu verschieden, zu lang oder nur
// Formatierungen bzw. Links geändert). Dann werden beide Fassungen untereinander angezeigt.
function cbTextDiff(
    string $old,
    string $new,
    bool $html  # Text enthält HTML (RTE-Feld)
): ?string
{
    $old = preg_replace('/[\x01-\x04]/', '', $old);
    $new = preg_replace('/[\x01-\x04]/', '', $new);

    // Unvollständige Tags lassen sich nicht sicher zerlegen
    if( $html && ( preg_match('/<(?![^<>]*>)/', $old) || preg_match('/<(?![^<>]*>)/', $new) ) ) {
        return null;
    }

    // In Wörter (und Tags) zerlegen, Leerraum bleibt am Ende des vorherigen Elements
    $pattern = $html ? '/<[^<>]*>\s*|[^\s<]+\s*|\s+/u' : '/\S+\s*|\s+/u';

    if( !preg_match_all($pattern, $old, $matchOld) || !preg_match_all($pattern, $new, $matchNew) ) {
        return null;
    }

    $tokensOld = $matchOld[0];
    $tokensNew = $matchNew[0];
    $keysOld = array_map('trim', $tokensOld);
    $keysNew = array_map('trim', $tokensNew);

    $isTag = function( string $key ) use ( $html ): bool {
        return $html && $key !== '' && $key[0] === '<';
    };

    // Gleichen Anfang und gleiches Ende abtrennen
    $countOld = count($keysOld);
    $countNew = count($keysNew);
    $start = 0;

    while( $start < $countOld && $start < $countNew && $keysOld[$start] === $keysNew[$start] ) {
        $start++;
    }

    $end = 0;
    while( $end < $countOld - $start && $end < $countNew - $start && $keysOld[$countOld - 1 - $end] === $keysNew[$countNew - 1 - $end] ) {
        $end++;
    }

    $n = $countOld - $start - $end;
    $m = $countNew - $start - $end;

    // Speicherbedarf begrenzen
    if( $n * $m > 1000000 ) {
        return null;
    }

    // Längste gemeinsame Folge
    $length = [ array_fill(0, $m + 1, 0) ];
    for( $i = 1; $i <= $n; $i++ )
    {
        $length[$i] = [0];
        for( $j = 1; $j <= $m; $j++ ) {
            $length[$i][$j] = ( $keysOld[$start + $i - 1] === $keysNew[$start + $j - 1] )
                ? $length[$i - 1][$j - 1] + 1
                : max( $length[$i - 1][$j], $length[$i][$j - 1] );
        }
    }

    // Schritte rückwärts ermitteln: '=' gleich, '+' hinzugefügt, '-' entfernt
    $steps = [];
    $i = $n;
    $j = $m;
    while( $i > 0 || $j > 0 )
    {
        if( $i > 0 && $j > 0 && $keysOld[$start + $i - 1] === $keysNew[$start + $j - 1] ) {
            $steps[] = ['=', $tokensNew[$start + $j - 1]];
            $i--;
            $j--;
        } elseif( $j > 0 && ( $i == 0 || $length[$i][$j - 1] >= $length[$i - 1][$j] ) ) {
            $steps[] = ['+', $tokensNew[$start + $j - 1]];
            $j--;
        } else {
            $steps[] = ['-', $tokensOld[$start + $i - 1]];
            $i--;
        }
    }

    unset($length);

    $steps = array_merge(
        array_map( fn( $token ) => ['=', $token], array_slice($tokensNew, 0, $start) ),
        array_reverse($steps),
        array_map( fn( $token ) => ['=', $token], ( $end > 0 ? array_slice($tokensNew, -$end) : [] ) )
    );

    // Sind sich die Texte ähnlich genug?
    $same = 0;
    $changed = 0;
    $words = ['+' => 0, '-' => 0];

    foreach( $steps as [$type, $token] )
    {
        $key = trim($token);

        if( $key === '' ) {
            continue;
        }

        if( $isTag($key) )
        {
            // Geänderte Links oder Formatierungen wären im Text nicht erkennbar
            if( $type != '=' && !preg_match('/^<\/?(p|br|ul|ol|li|h[1-6])\s*\/?>$/i', $key) ) {
                return null;
            }
            continue;
        }

        if( $type == '=' ) {
            $same++;
        } else {
            $changed++;
            $words[$type]++;
        }
    }

    $total = $same + max($words['+'], $words['-']);

    if( $changed == 0 || $total < 4 || $same / $total < 0.4 ) {
        return null;
    }

    // Text mit Markierungen zusammensetzen (entfernte Tags entfallen, damit das HTML gültig bleibt)
    $result = '';
    $added = '';
    $removed = '';

    $flush = function() use ( &$result, &$added, &$removed ): void {
        if( trim($removed) !== '' ) {
            $result .= "\x03". rtrim($removed) ."\x04 ";
        }
        if( trim($added) !== '' ) {
            $text = rtrim($added);
            $result .= "\x01". $text ."\x02". substr($added, strlen($text));
        }
        $added = '';
        $removed = '';
    };

    foreach( $steps as [$type, $token] )
    {
        if( $type == '-' ) {
            if( !$isTag($token) ) {
                $removed .= $token;
            } elseif( $removed !== '' && rtrim($removed) === $removed ) {
                $removed .= ' ';
            }
        } elseif( $type == '+' && !$isTag($token) ) {
            $added .= $token;
        } else {
            $flush();
            $result .= $token;
        }
    }

    $flush();

    return $result;
}

/* Markierungen von cbTextDiff() in HTML umwandeln (nach der Maskierung aufrufen) */

function cbTextDiffHtml( string $html ): string
{
    return str_replace( ["\x01", "\x02", "\x03", "\x04"], ['<ins>', '</ins>', '<del>', '</del>'], $html );
}

?>