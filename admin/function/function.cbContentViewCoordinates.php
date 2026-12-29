<?php

/* Lesen-Ansicht: Koordinaten */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentView()
function cbContentViewCoordinates(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt des Feldes
): string
{
    $lang = $context['lang'];
    $lat = $value['lat'] ?? '';
    $lng = $value['lng'] ?? '';

    if( trim($lat) == '' || trim($lng) == '' ) {
        return '';
    }

    $data = '                                                <div class="card-plaintext">
                                                    <p>'. cbHtml($lang['label']['latitude']) .' = '. str_replace( '.', $lang['decPoint'], $lat ) .'°<br>'. cbHtml($lang['label']['longitude']) .' = '. str_replace( '.', $lang['decPoint'], $lng ) ."°</p>
                                                </div>\n";

    if( $field['showMap'] == 1 )
    {
        $id = substr(md5(serialize($context['path'] . $fieldId)), 0, 8);

        $data .= '                                                <div class="map" id="map_'. $id .'"'. cbPart('map', ['lat' => (float)$lat, 'lng' => (float)$lng, 'zoom' => (int)( $value['zoom'] ?? $field['zoom'] )]) .' style="width: '. $field['width'] . ( $field['widthUnit'] == 'px' ? 'px' : '%' ) .'; height: '. $field['height'] .'px"></div>'."\n";
    }

    return $data;
}

?>
