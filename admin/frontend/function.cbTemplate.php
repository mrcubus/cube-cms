<?php

/* Template ausgeben, mit "query" als Liste. Die Arbeit machen die Klassen in src/Website/Template. */

// Rückgabe: false = Template oder Abfrage gibt es nicht, sonst null
function cbTemplate(
    array $array  # template, query und weitere Angaben
): ?bool
{
    return cbOutput()->templates->output($array);
}
