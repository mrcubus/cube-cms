<?php

/* Inhalt vor dem Speichern validieren: Ganzzahl */

// Aufruf und Aufbau von $context und Rückgabe: siehe cbValidateField()
function cbValidateFieldInteger(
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
        $data['errorCode'] = 17;
        $data['errorMsg'] = sprintf( $lang['content']['error'][7], $field['label'] );
    }

    // Wert vorhanden
    else
    {
        // Muss eine Ganzzahl sein
        if( !is_null($data['content']) && intval($data['content']) != $data['content'] )
        {
            $data['error'] = true;
            $data['errorCode'] = 18;
            $data['errorMsg'] = sprintf( $lang['content']['error'][2], $field['label'] );
        }

        // Mindestwert nicht erreicht
        elseif( !is_null($field['valueMin']) && ( is_null($data['content']) || $data['content'] < $field['valueMin'] ) )
        {
            $data['error'] = true;
            $data['errorCode'] = 19;
            $data['errorMsg'] = sprintf( $lang['content']['error'][3], $field['label'], $field['valueMin'] );
        }

        // Maximalwert überschritten
        elseif( !is_null($field['valueMax']) && !is_null($data['content']) && $data['content'] > $field['valueMax'] )
        {
            $data['error'] = true;
            $data['errorCode'] = 20;
            $data['errorMsg'] = sprintf( $lang['content']['error'][4], $field['label'], $field['valueMax'] );
        }

        // Entspricht nicht der REGEX
        elseif( !is_null($field['regex']) && !preg_match( $field['regex'], $data['content'] ) )
        {
            $data['error'] = true;
            $data['errorCode'] = 21;
            $data['errorMsg'] = sprintf( $lang['content']['error'][5], $field['label'] );
        }

        // Feld muss einzigartig sein
        elseif( $field['unique'] == 1 && cbValueExists($pdo, $permission, $container, $field, $postId, $data['content'], $uniqueArray[$field['id']] ?? null) )
        {
            $data['error'] = true;
            $data['errorCode'] = 22;
            $data['errorMsg'] = sprintf( $lang['content']['error'][6], $field['label'] );
        }
    }

    return $data;
}

?>
