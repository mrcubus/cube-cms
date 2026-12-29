<?php

/* Inhalt vor dem Speichern validieren: Datum */

// Aufruf und Aufbau von $context und Rückgabe: siehe cbValidateField()
function cbValidateFieldDate(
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
    $date = $value['date'] ?? null;
    $time = $value['time'] ?? null;

    $contentTmp = ( ( trim( $date . ( !is_null($field['time']) ? ' '. $time : '' ) ) != '' ) ? trim( $date . ( !is_null($field['time']) ? ' '. $time : '' ) ) : NULL );
    $data['content']['date'] = $date;
    $data['content']['time'] = $time;

    // Feld darf nicht leer sein
    if( $field['notEmpty'] == 1 && is_null($contentTmp) )
    {
        $data['error'] = true;
        $data['errorCode'] = 7;
        $data['errorMsg'] = sprintf( $lang['content']['error'][7], $field['label'] );
    }

    // Wert vorhanden
    else
    {
        // Handelt es sich um ein ungültiges Datum?
        if(
            (  is_null($field['time']) && !is_null($contentTmp) && cbValidateDate($contentTmp) === FALSE ) ||
            ( !is_null($field['time']) && !is_null($contentTmp) && cbValidateDate($contentTmp, 'datetime') === FALSE )
        )
        {
            $data['error'] = true;
            $data['errorCode'] = 8;
            $data['errorMsg'] = sprintf( $lang['content']['error'][8], $field['label'] );
        }

        // Feld muss einzigartig sein
        elseif( $field['unique'] == 1 && cbValueExists($pdo, $permission, $container, $field, $postId, $data['content'], $uniqueArray[$field['id']] ?? null) )
        {
            $data['error'] = true;
            $data['errorCode'] = 10;
            $data['errorMsg'] = sprintf( $lang['content']['error'][6], $field['label'] );
        }
    }

    return $data;
}

?>
