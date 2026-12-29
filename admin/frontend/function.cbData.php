<?php

/* Feld eines Beitrags ausgeben, die Arbeit machen die Klassen in src/Website/Field */

// Mit "tempvar" steht der Wert danach in $tempvar und wird zurückgegeben, ein Array wird immer zurückgegeben. Alles andere wird
// ausgegeben.
function cbData(
    array $array  # Feld und Angaben zur Ausgabe
): mixed
{
    return cbOutput()->fields->output($array);
}
