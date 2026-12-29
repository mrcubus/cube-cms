<?php

use Cube\Website\Output;

/* Die Klassen hinter cbData(), cbList(), cbRaw() und cbTemplate(), eine Ausgabe je Seitenaufruf */

function cbOutput(): Output
{
    static $output = null;

    return $output ??= new Output(
        cbState(),
        C_TABLEPREFIX,
        C_TEMPLATE_PATH,
        C_CACHE_PATH,
        C_MEDIA_PATH,
        C_MEDIA_URL,
        C_PREVIEW,
        defined('C_CACHE_MAX_VARIANTS') ? (int)C_CACHE_MAX_VARIANTS : 200
    );
}
