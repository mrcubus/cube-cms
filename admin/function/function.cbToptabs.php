<?php

/* Toptabs ausgeben */

function cbToptabs( array $array )
{
    // Nur ausgeben, wenn Array vorhanden
    if( !empty($array) )
    {
        echo '        <div class="subnav">
            <ul>'."\n";

        foreach( $array as $tab )
        {
            echo '                <li';

            if( isset($tab['active']) && $tab['active'] === true ) {
                echo ' class="active"';
            }

            echo '><a href="'. $tab['url'] .'">';

            if( isset($tab['icon']) ) {
                echo '<span class="icon">'. $tab['icon'] .'</span>';
            }

            echo '<span class="text">'. cbHtml($tab['name']) .'</span></a></li>'."\n";
        }

        echo "            </ul>
        </div>\n";

        return;
    }

    return;
}

?>