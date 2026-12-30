<?php

/* Übersichts als Kacheln erzeugen */

function formatSizeUnits(
    array $lang,
    int $bytes
)
{
    if( $bytes >= 1073741824 ) {
        $data = number_format($bytes / 1073741824, 2, $lang['decPoint'], $lang['thousandsSep']) .' '. $lang['gb'];
    } elseif( $bytes >= 1048576 ) {
        $data = number_format($bytes / 1048576, 2, $lang['decPoint'], $lang['thousandsSep']) .' '. $lang['mb'];
    } elseif( $bytes >= 1024 ) {
        $data = number_format($bytes / 1024, 2, $lang['decPoint'], $lang['thousandsSep']) .' '. $lang['kb'];
    } elseif( $bytes > 1 ) {
        $data = $bytes .' '. $lang['bytes'];
    } elseif( $bytes == 1 ) {
        $data = $bytes .' '. $lang['byte'];
    } else {
        $data = null;
    }

    return $data;
}

function cbBuildGrid(
    array $lang,
    array $permission,   # Zugriffsrechte
    string $timeFormat,  # Zeitformat
    array $structure,    # Struktur (Spalten, Namen, Eigenschaften)
    array $items,        # Einträge
    string $sort,        # Sortierfeld
    string $order,       # Reihenfolge
    string $baseUrl,     # Basis-URL
    array $param,        # URL-Parameter
    string $zone,        # Bereich
    $dataParent          # ID des Eltern-Elements (relevant für Lightbox von Links/Relationen)
)
{
    // Keine Einträge vorhanden
    if( empty($items) )
    {
        include_once C_BACKEND_PATH .'function/function.cbBuildEmpty.php';
        $data = cbBuildEmpty($lang, $param['action'] == 'searchResult');
    }

    else
    {
        include_once C_BACKEND_PATH .'function/function.cbFileTypeIcon.php';

        $data = '                                <div class="card-gallery"'. ( !is_null($dataParent) ? ' data-parent="'. cbHtml($dataParent) .'"' : '' ) .'>'."\n";

        // Einträge der Tabelle
        foreach( $items as $key => $value )
        {
            // Im Dialog zum Verknüpfen wählt der Eintrag aus, sonst öffnet er die Seite
            $tag = $param['lightbox'] == 1 ? 'button' : 'a';
            $data .= "                                    <$tag ";

            if( $param['lightbox'] != 1 ) {
                $data .= 'href="'. $baseUrl .'?'. cbBuildQuery(['id' => $value['id']]) .'" class="item">';
            } else {
                $data .= 'type="button" class="selectPost item" data-attr="'. cbHtml($value['id']) .'">';
            }

            $data .= '
                                        <div class="inner">
                                            <div class="image">
                                                <div class="img">';

            // Dateiart und Symbol der hochgeladenen Datei
            $fileType = null;

            if( !is_null($value['upload']) ) {
                $fileType = cbFileTypeIcon(
                    pathinfo($value['upload'], PATHINFO_EXTENSION),
                    !is_null($value['width']) && !is_null($value['height'])
                );
            }

            if( !is_null($value['preview']) )
            {
                $data .= '<img src="'. C_MEDIA_URL . $value['preview'] .'" alt="'. cbHtml( !is_null($value['title']) ? $value['title'] : $lang['untitled'] ) .'">';
            }

            // Ohne Vorschaubild: großes Symbol der Dateiart
            elseif( !is_null($fileType) )
            {
                $data .= '<span class="filetype filetype-'. cbHtml($fileType['type']) .'">'. cbRenderSvg(C_BACKEND_PATH .'img/icon/'. $fileType['icon']) .'</span>';
            }

            $data .= '</div>
                                            </div>
                                            <div class="name"><span>'. cbHtml( !is_null($value['title']) ? $value['title'] : $lang['untitled'] ) .'</span></div>
                                            <div class="info">'."\n";

            if( !is_null($value['upload']) )
            {
                $data .= '                                                <span class="left">';

                // Kleines Symbol der Dateiart und Endung
                $data .= cbRenderSvg(C_BACKEND_PATH .'img/icon/'. $fileType['icon']);
                $data .= '<span>'. cbHtml(strtoupper(pathinfo($value['upload'], PATHINFO_EXTENSION))) .'</span>';

                $data .= "</span>\n";

                if( !is_null($value['width']) && !is_null($value['height']) ) {
                    $data .= '                                                <span class="center">'. cbHtml(number_format($value['width'], 0, $lang['decPoint'], $lang['thousandsSep'])) .' x '. cbHtml(number_format($value['height'], 0, $lang['decPoint'], $lang['thousandsSep'])) ."</span>\n";
                }

                if( is_int($value['filesize']) ) {
                    $data .= '                                                <span class="right">'. cbHtml(formatSizeUnits($lang, $value['filesize'])) ."</span>\n";
                }
            }

            // Aktiv
            if( $value['workflow'] == 'active' ) {
                $data .= '<span class="badge badge-green badge-online">'. cbHtml($lang['status']['active']) ."</span>\n";
            }

            // Inaktiv
            elseif( $value['workflow'] == 'inactive' ) {
                $data .= '<span class="badge badge-lightgrey badge-inactive">'. cbHtml($lang['status']['inactive']) ."</span>\n";
            }

            // Entwurf
            elseif( $value['workflow'] == 'draft' ) {
                $data .= '<span class="badge badge-lightbrown badge-draft">'. cbHtml($lang['status']['draft']) ."</span>\n";
            }

            // Geplant
            elseif( $value['workflow'] == 'planned' ) {
                $data .= '<span class="badge badge-azure badge-planned">'. cbHtml($lang['status']['planned']) ."</span>\n";
            }

            // Abgelaufen
            elseif( $value['workflow'] == 'expired' ) {
                $data .= '<span class="badge badge-azure badge-expired">'. cbHtml($lang['status']['expired']) ."</span>\n";
            }

            // Ungeplant (Aktiv, aber Onlinedatum fehlt)
            elseif( $value['workflow'] == 'unplanned' ) {
                $data .= '<span class="badge badge-fuchsia badge-offline">'. cbHtml($lang['status']['unplanned']) ."</span>\n";
            }

            // Privat
            elseif( $value['workflow'] == 'private' ) {
                $data .= '<span class="badge badge-black badge-private">'. cbHtml($lang['status']['private']) ."</span>\n";
            }

            $data .= '                                            </div>
                                        </div>
                                    </a>'."\n";
        }

        $data .= "                                </div>\n";
    }

    return $data;
}

?>