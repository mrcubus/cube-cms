<?php

/* Hauptnavigation */

function cbNavMain(
    array $lang,        # Sprachdatei
    array $permission,  # Zugriffsrechte
    $zone,              # Bereich
    $lightbox = null    # Lightbox (1=ja)
)
{
    $items = [];

    // Vorgeschriebene Zwei-Faktor-Anmeldung noch nicht eingerichtet (siehe SessionGuard): nur das Abmelden anzeigen
    $setupOnly = !empty($permission['twoFactorSetup']);

    // Nur anzeigen, wenn man nicht in der Lightbox ist
    if( is_null($lightbox) && !$setupOnly )
    {
        // Navigationspunkte
        $items['dashboard'] = [
            'icon' => cbRenderSvg(C_BACKEND_PATH . 'img/icon/home-2.svg'),
            'name' => $lang['navMain']['dashboard'],
            'url' => 'dashboard/'
        ];
    }

    // Nur anzeigen, wenn man in einem Mandant ist
    if( !empty($permission['clientId']) && !$setupOnly )
    {
        // Content -> Zugriff für Admin oder berechtigte Benutzer
        if( $permission['type'] == 'admin' || ( isset($permission['content']['view']) && !is_null($permission['content']['view']) ) )
        {
            $items['content'] = [
                'icon' => cbRenderSvg(C_BACKEND_PATH . 'img/icon/file.svg'),
                'name' => $lang['navMain']['content'],
                'url' => 'content/'. ( ( !is_null($lightbox) ) ? '?lightbox=1' : '' )
            ];
        }

        // Medien -> Zugriff für Admin oder berechtigte Benutzer
        if( $permission['type'] == 'admin' || ( isset($permission['media']['view']) && !is_null($permission['media']['view']) ) )
        {
            $items['media'] = [
                'icon' => cbRenderSvg(C_BACKEND_PATH . 'img/icon/photo.svg'),
                'name' => $lang['navMain']['media'],
                'url' => 'media/'. ( ( !is_null($lightbox) ) ? '?lightbox=1' : '' )
            ];
        }

        // Nur anzeigen, wenn man nicht in der Lightbox ist
        if( is_null($lightbox) )
        {
            // Templates -> Zugriff für Admin oder berechtigte Benutzer
            if( $permission['type'] == 'admin' || ( isset($permission['template']['view']) && !is_null($permission['template']['view']) ) )
            {
                $items['template'] = [
                    'icon' => cbRenderSvg(C_BACKEND_PATH . 'img/icon/code.svg'),
                    'name' => $lang['navMain']['template'],
                    'url' => 'template/'
                ];
            }

            // Regeln -> Zugriff nur für Admin oder berechtigte Benutzer
            if( $permission['type'] == 'admin' || ( isset($permission['rule']['view']) && !is_null($permission['rule']['view']) ) )
            {
                $items['rule'] = [
                    'icon' => cbRenderSvg(C_BACKEND_PATH . 'img/icon/status-change.svg'),
                    'name' => $lang['navMain']['rule'],
                    'url' => 'rule/'
                ];
            }

            // Benutzer -> Zugriff für Superadmin+Admin oder berechtigte Benutzer
            if( in_array( $permission['type'], ['superadmin', 'admin'] ) || ( isset($permission['group']['view']) && !is_null($permission['group']['view']) ) )
            {
                $items['user'] = [
                    'icon' => cbRenderSvg(C_BACKEND_PATH . 'img/icon/users.svg'),
                    'name' => $lang['navMain']['user'],
                    'url' => 'user/'
                ];
            }
        }
    }

    // Aktiven Navigationspunkt kennzeichnen
    if( isset($items[$zone]) ) {
        $items[$zone] += ['active' => true];
    }

    echo '    <div class="nav-main">
        <div class="sticky">
            <nav class="'. ( !is_null($lightbox) ? 'navigationLightbox' : 'top' ) .'">
                <ul>'."\n";

    foreach( $items as $item )
    {
        echo '                    <li class="nav-item';

        if( isset($item['active'] ) && $item['active'] === true ) {
            echo ' active';
        }

        echo '">
                        <a href="'. C_BACKEND_URL . $item['url'] .'" aria-label="'. cbHtml($item['name']) .'">
                            <span class="icon">
                                '. $item['icon'] .'
                            </span>
                            <span class="title">'. cbHtml($item['name'] ) ."</span>
                        </a>
                    </li>\n";
    }

    // Globale Suche -> nur solange eine Suche für diesen Mandanten gespeichert ist
    if(
        is_null($lightbox) &&
        !$setupOnly &&
        !empty($permission['clientId']) &&
        isset($_SESSION['globalSearch']['term'], $_SESSION['globalSearch']['clientId']) &&
        $_SESSION['globalSearch']['clientId'] == $permission['clientId']
    ) {
        echo '                    <li class="nav-item'. ( $zone == 'search' ? ' active' : '' ) .'">
                        <a href="'. C_BACKEND_URL .'search/" aria-label="'. cbHtml($lang['globalSearch']['headline']) .'">
                            <span class="icon">'. cbRenderSvg(C_BACKEND_PATH . 'img/icon/search.svg') .'</span>
                            <span class="title">'. cbHtml($lang['globalSearch']['headline']) .'</span>
                        </a>
                    </li>'."\n";
    }

    echo '                </ul>
            </nav>

            <nav class="bottom">
                <ul>'."\n";

    echo '                    <li class="nav-item';

    if( $zone == 'profile' ) {
        echo ' active';
    }

    echo '">
                        <a href="'. C_BACKEND_URL .'profile/" aria-label="'. cbHtml($lang['header']['profile']) .'">
                            <span class="icon">'. cbRenderSvg(C_BACKEND_PATH . 'img/icon/user.svg') .'</span>
                            <span class="title">'. cbHtml($lang['header']['profile']) .'</span>
                        </a>
                    </li>'."\n";

    // Nur anzeigen, wenn man nicht in der Lightbox ist
    if( is_null($lightbox) && !$setupOnly )
    {
        // Einstellungen -> Zugriff für Superadmin+Admin oder berechtigte Benutzer
        if( in_array( $permission['type'], ['superadmin', 'admin'] ) ||
            ( isset($permission['admin']['content']['view']) && !is_null($permission['admin']['content']['view']) ) ||
            ( isset($permission['admin']['media']['view']) && !is_null($permission['admin']['media']['view']) ) ||
            ( isset($permission['admin']['template']['view']) && !is_null($permission['admin']['template']['view']) ) ||
            ( isset($permission['admin']['rule']['view']) && !is_null($permission['admin']['rule']['view']) ) ||
            ( isset($permission['admin']['group']['view']) && !is_null($permission['admin']['group']['view']) ) ||
            ( isset($permission['admin']['role']['view']) && !is_null($permission['admin']['role']['view']) ) ||
            ( isset($permission['admin']['workflow']['view']) && !is_null($permission['admin']['workflow']['view']) ) ||
            ( isset($permission['admin']['approval']['view']) && !is_null($permission['admin']['approval']['view']) )
        ) {
            echo '                    <li class="nav-item';

            if( $zone == 'settings' ) {
                echo ' active';
            }

            echo '">
                        <a href="'. C_BACKEND_URL .'settings/" aria-label="'. cbHtml($lang['navMain']['settings']) .'">
                            <span class="icon">'. cbRenderSvg(C_BACKEND_PATH . 'img/icon/settings.svg') .'</span>
                            <span class="title">'. cbHtml($lang['navMain']['settings']) .'</span>
                        </a>
                    </li>'."\n";
        }
    }

    // Logout per POST mit Formular-Hash, damit fremde Seiten niemanden per Link/Bild ausloggen können.
    // Der Menüpunkt sieht aus wie die anderen, ist aber ein Knopf; ein Klick
    // schickt per JavaScript das versteckte Formular ab (siehe js/page/submit.js).
    echo '                    <li class="nav-item">
                        <button type="button" data-submit="formLogout" aria-label="'. cbHtml($lang['button']['logout']) .'">
                            <span class="icon">'. cbRenderSvg(C_BACKEND_PATH . 'img/icon/logout-2.svg') .'</span>
                            <span class="title">'. cbHtml($lang['button']['logout']) .'</span>
                        </button>
                        <form id="formLogout" action="'. C_BACKEND_URL .'" method="post" hidden>
                            <input type="hidden" name="action" value="logout">
                            <input type="hidden" name="hash" value="'. cbHtml(cbFormHash('index', 'logout', null, $permission['ugcId'] ?? '')) .'">
                        </form>
                    </li>
                </ul>
            </nav>
        </div>
    </div>'."\n";

    return;
}

?>