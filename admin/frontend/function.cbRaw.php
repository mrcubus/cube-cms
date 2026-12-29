<?php

/* Inhalte eines Posts oder einzelne Felder unverändert zurückgeben */

// Optionen:
//   id       Post-ID, ohne Angabe gilt der aktuelle Post
//   fields   Feldnamen, ohne Angabe alle Felder außer Passwörtern
//   format   'json' = Rückgabe als JSON, sonst als Array
//   details  true = Koordinaten als ['lat', 'lng'] und Dateien als ['filesize', 'height', 'path', 'width'],
//            leere Felder null. Ohne Angabe: Koordinaten null, Dateien nur der Pfad.
//
// Die Werte sind nicht für HTML maskiert, das muss das Template selbst tun (cbHtml).
// Rückgabe: false, wenn der Post nicht sichtbar ist oder es nichts auszugeben gibt.

function cbRaw(
    array $array = []
): array|string|false
{
    return cbOutput()->raw->get($array);
}
