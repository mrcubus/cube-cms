<?php

use Cube\Website\RenderState;

/* Stand der laufenden Ausgabe, index.php legt ihn mit $new an */

function cbState(
    ?RenderState $new = null
): RenderState
{
    static $state = null;

    return $state = $new ?? $state;
}
