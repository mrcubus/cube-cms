<?php

/* Bearbeiten-Maske: Koordinaten */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentEdit()
function cbContentEditCoordinates(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt und Meldungen des Feldes
): string
{
    ['lang' => $lang, 'hash' => $hash, 'inputName' => $inputName] = $context;
    $data = '';

    // Nur Lesezugriff
    if( !is_null($field['readonly']) )
    {
        if( isset($value['lat']) && isset($value['lng']) && trim($value['lat']) != '' && trim($value['lng']) != '' )
        {
            $data .= '                                                <div class="card-plaintext">
                                                    <p>'. cbHtml($lang['label']['latitude']) .' = '. str_replace( '.', $lang['decPoint'], $value['lat'] ) .'°<br>'. cbHtml($lang['label']['longitude']) .' = '. str_replace( '.', $lang['decPoint'], $value['lng'] ) ."°</p>
                                                </div>\n";

            if( $field['showMap'] == 1 )
            {
                $data .= '                                                <div class="map" id="map_'. $hash .'"'. cbPart('map', ['lat' => (float)$value['lat'], 'lng' => (float)$value['lng'], 'zoom' => (int)( $value['zoom'] ?? $field['zoom'] )]) .' style="width: '. $field['width'] . ( ( $field['widthUnit'] == 'px' ) ? 'px' : '%' ) .'; height: '. $field['height'] .'px"></div>'."\n";
            }
        }
    }

    // Feld bearbeitbar
    else
    {
        $data .= '                                                <div class="row card-map-coordinates">
                                                    <div class="col">
                                                        <div class="card-content-group">
                                                            <label for="_'. $hash .'-lat" class="card-content-group-prefix">'. cbHtml($lang['label']['latitude']) .'</label>
                                                            <input class="form-input" id="_'. $hash .'-lat" name="'. $inputName .'[lat]" type="text" value="'. ( ( isset($value['lat']) && $value['lat'] != '' ) ? cbHtml( $value['lat'] ) : '' ) .'">
                                                        </div>
                                                    </div>
                                                    <div class="col">
                                                        <div class="card-content-group">
                                                            <label for="_'. $hash .'-lng" class="card-content-group-prefix">'. cbHtml($lang['label']['longitude']) .'</label>
                                                            <input class="form-input" id="_'. $hash .'-lng" name="'. $inputName .'[lng]" type="text" value="'. ( ( isset($value['lng']) && $value['lng'] != '' ) ? cbHtml( $value['lng'] ) : '' ) .'">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="x"><input type="text" name="'. $inputName .'[zoom]" id="_'. $hash .'-zoom" value="'. ( ( isset($value['zoom']) && $value['zoom'] != '' ) ? cbHtml( $value['zoom'] ) : 7 ) .'"></div>'."\n";

        // Karte anzeigen
        if( $field['showMap'] == 1 )
        {
            // Ohne Ort zeigt die Karte Stuttgart
            $map = [
                'lat' => is_numeric($value['lat'] ?? null) ? (float)$value['lat'] : 48.78,
                'lng' => is_numeric($value['lng'] ?? null) ? (float)$value['lng'] : 9.18,
                'zoom' => (int)( $value['zoom'] ?? $field['zoom'] ),
                'inputs' => '_'. $hash
            ];

            $data .= '                                                <div class="card-map" id="_'. $hash .'-map"'. cbPart('map', $map) .' style="width: '. $field['width'] . ( ( $field['widthUnit'] == 'px' ) ? 'px' : '%' ) .'; height: '. $field['height'] .'px"></div>'."\n";
        }
    }

    return $data;
}

?>
