<?php

/* Bearbeiten-Maske: Ganzzahl */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentEdit()
function cbContentEditInteger(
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
        if( isset($value['content']) && trim($value['content']) != '' )
        {
            $data .= '                                                <div class="card-plaintext">
                                                    <p>'. trim( $field['prefix'] .' '. number_format( $value['content'], 0, $lang['decPoint'], $lang['thousandsSep'] ) .' '. $field['suffix'] ) ."</p>
                                                </div>\n";
        }
    }

    // Feld bearbeitbar
    else
    {
        if( !is_null($field['prefix']) || !is_null($field['suffix']) )
        {
            $data .= '                                                <div class="card-content-group"';

            if( $field['width'] != 100 && $field['widthUnit'] != 'px' ) {
                $data .= ' style="width: '. cbHtml($field['width']) .'%"';
            }

            $data .= ">\n    ";
        }

        if( !is_null($field['prefix']) ) {
            $data .= '                                                <label for="_'. $hash .'" class="card-content-group-prefix">'. $field['prefix'] .'</label>'."\n    ";
        }

        $data .= '                                                <input class="';

        if( is_null($field['prefix']) && is_null($field['suffix']) || $field['height'] > 1 ) {
            $data .= 'form-input';
        }

        if( isset($value['error']) && $value['error'] == 1 ) {
            $data .= ' error';
        }

        if( !is_null($field['mask']) ) {
            $part = cbPart('mask', ['pattern' => $field['mask']]);
        }

        $data .= '"'. ( $part ?? '' ) .' id="_'. $hash .'" name="'. $inputName .'"';

        if( !is_null($field['placeholder']) ) {
            $data .= ' placeholder="'. cbHtml($field['placeholder']) .'"';
        }

        $data .= ' type="text" value="'. ( ( isset($value['content']) && $value['content'] != '') ? cbHtml($value['content']) : '' ) .'">'."\n";

        if( !is_null($field['suffix']) ) {
            $data .= '                                                    <label for="_'. $hash .'" class="card-content-group-suffix">'. cbHtml($field['suffix']) .'</label>'."\n";
        }

        if( !is_null($field['prefix']) || !is_null($field['suffix']) ) {
            $data .= "                                                </div>\n";
        }
    }

    return $data;
}

?>
