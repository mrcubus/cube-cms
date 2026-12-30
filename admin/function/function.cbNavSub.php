<?php

/* Subnavigation */

function cbNavSub(
    $area,           # Bereich
    $headline,       # Überschrift
    $itemArray,      # Navigationspunkte
    $parentId=null,  # ID des Parent-Elements
    $lightbox=null   # Lightbox (1=ja)
)
{
    if( !empty($itemArray) )
    {
        if( !is_null($headline) )
        {
            echo "\n".'    <div class="nav-sub">
        <div class="sticky">
            <h4>'. cbHtml($headline) ."</h4>\n";
        }

        echo "            <ul";

        if( !is_null($parentId) ) {
            echo ' data-parent="'. cbHtml($parentId) .'"';
        }

        if( !is_null($parentId) )
        {
            if( !isset($_SESSION[$area]['subnav'][$parentId]) || $_SESSION[$area]['subnav'][$parentId] !== true ) {
                echo ' class="x"';
            }
        }

        echo ">\n";

        foreach( $itemArray as $itemId => $item )
        {
            echo '                <li>
                    <div';

                if( isset($item['active']) && $item['active'] === true )  {
                    echo ' class="active"';
                }

                echo '>'."\n";

                if( isset($item['children']) && !empty($item['children']) )
                {
                    echo '                        <button type="button" data-item="'. $itemId .'" data-area="'. cbHtml($area) .'" data-state="';

                    if( isset($_SESSION[$area]['subnav'][$itemId]) && $_SESSION[$area]['subnav'][$itemId] === true ) {
                        echo 'open';
                    }

                    echo '" class="icon toggle';

                    if( isset($_SESSION[$area]['subnav'][$itemId]) && $_SESSION[$area]['subnav'][$itemId] === true ) {
                        echo ' open';
                    }

                    echo '" aria-expanded="'. ( isset($_SESSION[$area]['subnav'][$itemId]) && $_SESSION[$area]['subnav'][$itemId] === true ? 'true' : 'false' ) .'" aria-label="'. cbHtml($item['title']) .'">
                                        '. cbRenderSvg(C_BACKEND_PATH . 'img/icon/chevron-right.svg') .'
                      </button>'."\n";
                }
                else
                {
                    echo '                        <span class="icon">'."\n";

                    if( isset($item['icon']) )  {
                        echo '                            '. $item['icon'] ."\n";
                    }

                    echo "                        </span>\n";
                }

                echo '                        <a href="'. $item['url'] .'" class="text">'. cbHtml($item['title']) ."</a>
                    </div>\n";

                if( isset($item['children']) && !empty($item['children']) )
                {
                    cbNavSub(
                        $area,              # Bereich
                        null,               # Überschrift
                        $item['children'],  # Navigationspunkte
                        $itemId,            # ID des Parent-Elements
                        $lightbox           # Lightbox (1=ja)
                    );
                }

                echo "                </li>\n";
        }

        echo "            </ul>\n";

        if( !is_null($headline) )
        {
            echo "        </div>
    </div>\n\n";
        }
    }

    return;
}

?>