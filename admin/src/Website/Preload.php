<?php

namespace Cube\Website;

/* Vorladen in Listen: Daten für mehrere Beiträge mit einer Abfrage holen */

// Eine Liste legt ihre IDs in RenderState::$preload ab. Braucht das Template etwas zu einem dieser Beiträge, laden FieldRepository
// und PostVisibility es gleich für die folgenden mit. Eine Liste, die nur die ID ausgibt, lädt nichts.
//
// Die Abfragen dafür sortieren nicht selbst, das übernimmt PHP. Mit ORDER BY oder GROUP BY legt die Datenbank bei
// mehreren Beiträgen eine Zwischentabelle an, das kostet bei kurzen Listen mehr als das Vorladen einspart.
final class Preload
{
    private const BLOCK = 50;   # So viele Beiträge werden höchstens auf einmal geladen
    private const LIMIT = 200;  # So viele werden höchstens gemerkt, damit lange Listen nicht den Speicher füllen

    // IDs, die zusammen mit diesem Beitrag geladen werden, er selbst immer zuerst
    public static function ids(
        ?array $list,  # RenderState::$preload
        int $postId
    ): array
    {
        $position = $list === null ? false : array_search($postId, $list, true);

        // Beitrag außerhalb der laufenden Liste
        if( $position === false ) {
            return [$postId];
        }

        return array_values(array_unique(array_slice($list, $position, self::BLOCK)));
    }

    // Geladene Beiträge dazunehmen und dafür die ältesten verwerfen
    public static function keep(
        array $known,  # Bisher gemerkt: [Post-ID => Daten]
        array $loaded  # Neu geladen: [Post-ID => Daten]
    ): array
    {
        return array_slice(array_diff_key($known, $loaded) + $loaded, -self::LIMIT, null, true);
    }
}
