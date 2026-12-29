<?php

/* Farbe des Badges zu einem Feldtyp (CSS-Klasse "badge-<Farbe>") */

function cbFieldBadgeColor(
    ?string $type  # Feldtyp
): string
{
    return match( $type ) {
        'action', 'integer' => 'yellow',
        'checkbox' => 'lightgreen',
        'coordinates' => 'brown',
        'date' => 'grey',
        'float' => 'lightbrown',
        'headline' => 'fuchsia',
        'index' => 'pink',
        'link' => 'black',
        'note' => 'aqua',
        'password' => 'violet',
        'relation' => 'green',
        'search' => 'orange',
        'select' => 'red',
        'text' => 'blue',
        'thumbnail' => 'lightblue',
        'upload' => 'darkblue',
        default => ''
    };
}

?>