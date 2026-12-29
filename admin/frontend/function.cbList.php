<?php

/* Angaben zur laufenden Liste ausgeben: first, last, hits, total, counter, counterAll oder ids */

function cbList(
    array $array  # z.B. ['counter' => true], dazu prefix, suffix und tempvar wie bei cbData()
): mixed
{
    return cbOutput()->list->output($array);
}
