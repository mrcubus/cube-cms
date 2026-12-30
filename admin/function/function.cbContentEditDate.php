<?php

/* Bearbeiten-Maske: Datum */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentEdit()
function cbContentEditDate(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt und Meldungen des Feldes
): string
{
    ['timeFormat' => $timeFormat, 'hash' => $hash, 'inputName' => $inputName] = $context;
    $data = '';

    // Nur Lesezugriff
    if( !is_null($field['readonly']) )
    {
        if( isset($value['content']) && !empty($value['content']) )
        {
            $data .= '                                                <div class="card-plaintext">
                                                    <p>';

            if( $field['time'] == 1 ) {
                $data .= date( $_SESSION['dateFormat'] .', '. $timeFormat, strtotime($value['content']['date'] .' '. $value['content']['time']) );
            } else {
                $data .= date( $_SESSION['dateFormat'], strtotime($value['content']['date']) );
            }

            $data .= "</p>
                                                </div>\n";
        }
    }

    // Feld bearbeitbar
    else
    {
        $data .= '                                                <div class="row row-short">
                                                    <div><input class="form-input" id="_'. $hash .'" name="'. $inputName .'[date]" type="date" value="';

        if( isset($value['content']['date']) && !empty($value['content']['date']) ) {
            $data .= date( 'Y-m-d', strtotime($value['content']['date']) );
        }

        $data .= '"></div>'."\n";

        if( $field['time'] == 1 )
        {
            $data .= '                                                    <div><input class="form-input" name="'. $inputName .'[time]" type="time" aria-label="'. cbHtml($field['label'] .': '. $context['lang']['aria']['time']) .'" value="';

            if( isset($value['content']['time']) && !empty($value['content']['time']) ) {
                $data .= date( 'H:i', strtotime($value['content']['time']) );
            }

            $data .= '"></div>'."\n";
        }

        $data .= "                                                </div>\n";
    }

    return $data;
}

?>
