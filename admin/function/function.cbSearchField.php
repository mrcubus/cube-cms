<?php

/**
 * Suche: Erzeugt ein Suchfeld eines bestimmten Typs.
 *
 * @param string $area      Bereich (z.B. 'content', 'user')
 * @param string $setId     Set-ID
 * @param string $lineId    Reihen-ID
 * @param string $fieldname Feldname
 * @param string $operator  Suchoperator
 * @param mixed  $value     Aktueller Suchwert
 * @param array  $fields    Array mit Definitionen der durchsuchbaren Felder
 *
 * @return string Generiertes HTML für das Suchfeld.
 */

function cbSearchField(
    string $area,        # Bereich
    string $setId,       # Set-ID
    string $lineId,      # Reihen-ID
    string $fieldname,   # Feldname
    string $operator,    # Operator
    mixed $value,        # Wert
    array $fields        # Array mit allen durchsuchbaren Feldern
)
{
    // Erforderliche Parameter prüfen
    if(
        !in_array( $area, ['content', 'media', 'rule', 'settingsApi', 'settingsClient', 'settingsContent', 'settingsGroup', 'settingsMedia', 'settingsRole', 'settingsRule', 'settingsSuperadmin', 'settingsTemplate', 'settingsWorkflow', 'template', 'user'] ) ||
        empty($setId) ||
        empty($lineId) ||
        !array_key_exists( $fieldname, $fields )
    ) {
        header('Location: '. C_BACKEND_URL .'dashboard/');
        exit;
    }

    // Ausgabe
    $data = '';

    // Datum / Datum und Uhrzeit
    if( in_array( $fields[$fieldname]['type'], ['date', 'datetime'] ) )
    {
        $random = cbRandomString(5);

        $data .= '                                                <input class="form-input'. ( $operator == 'empty' ? ' x' : '' ) .'" id="_'. $random .'_date" name="search['. $setId .']['. $lineId .'][value][date]" type="date" aria-label="'. cbHtml($fields[$fieldname]['name']) .'" value="'. ( !empty($value['date']) ? date( 'Y-m-d', strtotime($value['date']) ) : '' ) .'">'."\n";

        // Uhrzeit
        if( $fields[$fieldname]['type'] == 'datetime' ) {
            $data .= '                                                <input class="form-input'. ( $operator == 'empty' ? ' x' : '' ) .'" id="_'. $random .'_time" name="search['. $setId .']['. $lineId .'][value][time]" type="time" aria-label="'. cbHtml($fields[$fieldname]['name']) .'" value="'. ( !empty($value['time']) ? date( 'H:i', strtotime( $value['date'] .' '. $value['time'] ) ) : '' ) .'">'."\n";
        }
    }

    // Auswahlfeld
    elseif( $fields[$fieldname]['type'] == 'select' )
    {
        $data .= '                                                <select class="form-select';

        // Ausblenden, falls der Operator LEER ist
        if( $operator == 'empty' ) {
            $data .= ' x';
        }

        $data .= '" name="search['. $setId .']['. $lineId .'][value]" aria-label="'. cbHtml($fields[$fieldname]['name']) .'">'."\n";

        // __pre($fields[$fieldname]);

        foreach( $fields[$fieldname]['options'] as $containerId => $_item )
        {
            // __pre($_item);

            $data .= '                                                    <option value="'. cbHtml($containerId) .'"';

            if( is_scalar($value) && (string)$value === (string)$containerId ) {
                $data .= ' selected';
            }

            if( is_array($_item) ) {
                $data .= '>'. cbHtml($_item['title']) .'</option>'."\n";
            } else {
                $data .= '>'. cbHtml($_item) .'</option>'."\n";
            }
        }

        $data .= "                                                </select>\n";
    }

    // Eingabefeld (Standard)
    elseif( $fields[$fieldname]['type'] != 'boolean' )
    {
        $data .= '                                                <input class="form-input';

        // Ausblenden, falls der Operator LEER ist
        if( $operator == 'empty' ) {
            $data .= ' x';
        }

        $data .= '" name="search['. $setId .']['. $lineId .'][value]" type="text" aria-label="'. cbHtml($fields[$fieldname]['name']) .'" value="'. cbHtml($value) .'">'."\n";
    }

    return $data;
}

?>