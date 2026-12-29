<?php

/* Inhalt vor dem Speichern validieren: Kommazahl */

// Aufruf und Aufbau von $context und Rückgabe: siehe cbValidateField()
function cbValidateFieldFloat(
    array $context,  # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    array $field,    # Einstellungen des Feldes
    mixed $value     # Wert(e)
): array
{
    ['lang' => $lang, 'pdo' => $pdo, 'permission' => $permission, 'container' => $container, 'postId' => $postId, 'uniqueArray' => $uniqueArray] = $context;
    $data = [];

    // Einzigartige Werte prüfen
    include_once C_BACKEND_PATH .'function/function.cbValueExists.php';

    // Wert des Feldes
    $data['content'] = trim((string)$value) == '' ? null : $value;

    // Feld darf nicht leer sein
    if( $field['notEmpty'] == 1 && is_null($data['content']) )
    {
        $data['error'] = true;
        $data['errorCode'] = 11;
        $data['errorMsg'] = sprintf( $lang['content']['error'][7], $field['label'] );
    }

    // Wert vorhanden
    else
    {
        // Prüfe, ob genau ein bzw. zwei Zeichen enthalten sind, das keine Ziffer sind
        if(
            !is_null($data['content']) &&
            (
                ( preg_match_all('/[^0-9]/', $data['content']) == 1 && strlen($data['content']) > 1 ) ||
                ( preg_match_all('/[^0-9]/', $data['content']) == 2 && strlen($data['content']) > 2 )
            )
        )
        {
            // Konvertiere den String in eine Float-Zahl
            if( filter_var(preg_replace( '/^-(\D)/', '-0$1', str_replace(',', '.', $data['content']) ), FILTER_VALIDATE_FLOAT) !== FALSE ) {
                $data['content'] = filter_var(preg_replace( '/^-(\D)/', '-0$1', str_replace(',', '.', $data['content']) ), FILTER_VALIDATE_FLOAT);
            }
        }

        // Muss eine Fließkommazahl sein
        if( !is_null($data['content']) && filter_var( str_replace(',', '.', $data['content']), FILTER_VALIDATE_FLOAT ) === FALSE )
        {
            $data['error'] = true;
            $data['errorCode'] = 12;
            $data['errorMsg'] = sprintf( $lang['content']['error'][14], $field['label'] );
        }

        // Mindestwert nicht erreicht
        elseif( !is_null($field['valueMin']) && ( is_null($data['content']) || $data['content'] < $field['valueMin'] ) )
        {
            $data['error'] = true;
            $data['errorCode'] = 13;
            $data['errorMsg'] = sprintf( $lang['content']['error'][3], $field['label'], $field['valueMin'] );
        }

        // Maximalwert überschritten
        elseif( !is_null($field['valueMax']) && !is_null($data['content']) && $data['content'] > $field['valueMax'] )
        {
            $data['error'] = true;
            $data['errorCode'] = 14;
            $data['errorMsg'] = sprintf( $lang['content']['error'][4], $field['label'], $field['valueMax'] );
        }

        // Entspricht nicht der REGEX
        elseif( !is_null($field['regex']) && !preg_match( $field['regex'], $data['content'] ) )
        {
            $data['error'] = true;
            $data['errorCode'] = 15;
            $data['errorMsg'] = sprintf( $lang['content']['error'][5], $field['label'] );
        }

        // Feld muss einzigartig sein
        elseif( $field['unique'] == 1 && cbValueExists($pdo, $permission, $container, $field, $postId, $data['content'], $uniqueArray[$field['id']] ?? null) )
        {
            $data['error'] = true;
            $data['errorCode'] = 16;
            $data['errorMsg'] = sprintf( $lang['content']['error'][6], $field['label'] );
        }
    }

    return $data;
}

?>
