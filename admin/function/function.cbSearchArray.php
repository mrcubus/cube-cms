<?php

/* Suche: Prüft und erzeugt einen korrekten Such-Array */

function cbSearchArray(
    array $lang,        # Sprachdatei
    $postArray,        # Such-Array
    $containerId,      # Container-ID
    $searchableFields  # Durchsuchbare Felder
)
{
    // Daten-Array
    $data = [];

    // Fehler-Array
    $error = [];

    // POST-Array durchlaufen und in korrekte Form bringen
    foreach( $postArray AS $setId => $set )
    {
        // __pre($setId, 'aqua');
        // __pre($set, 'aqua');

        foreach( $set AS $lineId => $line )
        {
            // __pre($lineId, 'gold');
            // __pre($line, 'gold');

            // Nur zulässige Felder in Array schreiben
            if( isset($line['field']) && array_key_exists( $line['field'], $searchableFields ) && !empty($line['field']) )
            {
                // Bedingung
                $condition = 'include';
                if( isset($line['condition']) && $line['condition'] == 'exclude' ) {
                    $condition = 'exclude';
                }
                $data[$setId][$lineId]['condition'] = $condition;

                unset($condition);

                // Feld
                $data[$setId][$lineId]['field'] = $line['field'];

                // Operator
                $operator = 'equal';
                if( isset($line['operator']) && array_key_exists( $line['operator'], $lang['search']['operator'] ) ) {
                    $operator = $line['operator'];
                }
                $data[$setId][$lineId]['operator'] = $operator;

                // Suchwert
                $value = '';
                if( isset($line['value']) && $operator != 'empty' )
                {
                    // Datum
                    if( in_array( $searchableFields[$line['field']]['type'], ['date', 'datetime'] ) )
                    {
                        // Variable in Array umwandeln
                        $line['value'] = ( !is_array($line['value']) ? [] : $line['value'] );

                        // Uhrzeit setzen, falls erforderlich
                        // if( $searchableFields[$line['field']]['type'] == 'date' || empty($line['value']['time']) ) {
                            // $line['value']['time'] = '00:00';
                        // }

                        // Datum darf nicht leer sein
                        if( ( isset($line['value']['date']) && empty($line['value']['date']) && !in_array( $line['operator'], ['in'] ) ) || ( is_string($line['value']) && $line['value'] == '' && !in_array( $line['operator'], ['in'] ) ) ) {
                            $error[] = sprintf( $lang['search']['error'][3], $searchableFields[$line['field']]['name'] );
                        }

                        // REGEX muss ein String sein
                        elseif( $line['operator'] == 'regex' && !is_string($line['value']) ) {
                            $error[] = sprintf( $lang['search']['error'][4], $searchableFields[$line['field']]['name'] );
                        }

                        // IN(...) muss ein String sein
                        elseif( $line['operator'] == 'in' && !is_string($line['value']) ) {
                            $error[] = sprintf( $lang['search']['error'][5], $searchableFields[$line['field']]['name'] );
                        }
                    }

                    $value = $line['value'];
                }
                $data[$setId][$lineId]['value'] = $value;

                // Feldtyp
                $data[$setId][$lineId]['type'] = $searchableFields[$line['field']]['type'];

                // Der Wert muss immer gefüllt sein. Leere Werte müssen mit (LEER) abgefragt werden
                if( $value == '' && !in_array($operator, ['empty', 'booleanFalse', 'booleanTrue'] ) ) {
                    $error[] = sprintf( $lang['search']['error'][2], $searchableFields[$line['field']]['name'] );
                }

                // Integer Felder dürfen nur Zahlen enthalten
                if( $searchableFields[$line['field']]['type'] == 'integer' && !ctype_digit($data[$setId][$lineId]['value'])

                && $operator != 'empty'
                && $operator != 'in'
                ) {
                    $error[] = sprintf( $lang['search']['error'][6], $searchableFields[$line['field']]['name'] );
                }

                unset($operator);
                unset($value);
            }
        }

        unset($line);
    }

    unset($set);

    // Wenn der Such-Array leer ist, wurde kein Feld ausgefüllt
    if( empty($data) ) {
        $error[] = $lang['search']['error'][1];
    }

    // unset($searchableFields);

    // Eingegebene Daten und Fehler in Array schreiben
    $return['data'] = $data;
    $return['error'] = $error;

    return $return;
}

?>