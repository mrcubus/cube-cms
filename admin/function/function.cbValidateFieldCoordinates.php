<?php

/* Inhalt vor dem Speichern validieren: Koordinaten */

// Aufruf und Aufbau von $context und Rückgabe: siehe cbValidateField()
function cbValidateFieldCoordinates(
    array $context,  # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    array $field,    # Einstellungen des Feldes
    mixed $value     # Wert(e)
): array
{
    ['lang' => $lang, 'pdo' => $pdo, 'permission' => $permission, 'container' => $container, 'postId' => $postId, 'uniqueArray' => $uniqueArray] = $context;
    $data = [];

    // Einzigartige Werte prüfen
    include_once C_BACKEND_PATH .'function/function.cbValueExists.php';

    // Werte des Feldes
    $lat = $value['lat'] ?? null;
    $lng = $value['lng'] ?? null;
    $zoom = $value['zoom'] ?? null;

    $data['content']['lat'] = $lat;
    $data['content']['lng'] = $lng;
    $data['content']['zoom'] = $zoom;

    // Feld darf nicht leer sein
    if( $field['notEmpty'] == 1 && ( is_null($lat) || is_null($lng) ) )
    {
        $data['error'] = true;
        $data['errorCode'] = 1;
        $data['errorMsg'] = sprintf( $lang['content']['error'][7], $field['label'] );
    }

    // Wert vorhanden
    else
    {
        // Latitude: Prüfe, ob genau ein bzw. zwei Zeichen enthalten sind, das keine Ziffer sind
        if( !is_null($lat) && ( ( preg_match_all('/[^0-9]/', $lat) == 1 && strlen($lat) > 1 ) || ( preg_match_all('/[^0-9]/', $lat) == 2 && strlen($lat) > 2 ) ) )
        {
            // Konvertiere den String in eine Float-Zahl
            $lat = filter_var(preg_replace( '/^-(\D)/', '-0$1', str_replace(',', '.', $lat) ), FILTER_VALIDATE_FLOAT);

            // Wert des Feldes neu schreiben
            $data['content']['lat'] = $lat;
        }

        // Longitude: Prüfe, ob genau ein bzw. zwei Zeichen enthalten sind, das keine Ziffer sind
        if( !is_null($lng) && ( ( preg_match_all('/[^0-9]/', $lng) == 1 && strlen($lng) > 1 ) || ( preg_match_all('/[^0-9]/', $lng) == 2 && strlen($lng) > 2 ) ) )
        {
            // Konvertiere den String in eine Float-Zahl
            $lng = filter_var(preg_replace( '/^-(\D)/', '-0$1', str_replace(',', '.', $lng) ), FILTER_VALIDATE_FLOAT);

            // Wert des Feldes neu schreiben
            $data['content']['lng'] = $lng;
        }

        // Latitude UND Longitude müssen immer beide gefüllt sein
        if( ( is_null($lat) && !is_null($lng) ) || ( !is_null($lat) && is_null($lng) ) )
        {
            $data['error'] = true;
            $data['errorCode'] = 2;
            $data['errorMsg'] = sprintf( $lang['content']['error'][29], $field['label'] );
        }

        // Muss eine Fließkommazahl sein
        elseif( ( !empty($lat) && filter_var( str_replace(',', '.', $lat), FILTER_VALIDATE_FLOAT ) === FALSE ) || ( !empty($lng) && filter_var( str_replace(',', '.', $lng), FILTER_VALIDATE_FLOAT ) === FALSE ) )
        {
            $data['error'] = true;
            $data['errorCode'] = 3;
            $data['errorMsg'] = sprintf( $lang['content']['error'][30], $field['label'] );
        }

        // Latitude muss zwischen -90/+90 sein
        elseif( !empty($lat) && ( $lat < -90 || $lat > 90 ) )
        {
            $data['error'] = true;
            $data['errorCode'] = 4;
            $data['errorMsg'] = sprintf( $lang['content']['error'][31], $field['label'] );
        }

        // Longitude muss zwischen -180/+180 sein
        elseif( !empty($lng) && ( $lng < -180 || $lng > 180 ) )
        {
            $data['error'] = true;
            $data['errorCode'] = 5;
            $data['errorMsg'] = sprintf( $lang['content']['error'][32], $field['label'] );
        }

        // Feld muss einzigartig sein
        elseif( $field['unique'] == 1 && cbValueExists($pdo, $permission, $container, $field, $postId, $data['content'], $uniqueArray[$field['id']] ?? null) )
        {
            $data['error'] = true;
            $data['errorCode'] = 6;
            $data['errorMsg'] = sprintf( $lang['content']['error'][6], $field['label'] );
        }
    }

    // Wenn das Feld eine Karte hat, wird auch der Zoom-Level (zwischen 1 und 22) geprüft
    if( !is_null($field['showMap']) ) {
        $data['content']['zoom'] = ( ( is_numeric($zoom) && $zoom >= 1 && $zoom <= 22 ) ? $zoom : 7 );
    } else {
        $data['content']['zoom'] = null;
    }

    return $data;
}

?>
