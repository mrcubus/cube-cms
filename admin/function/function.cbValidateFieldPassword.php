<?php

/* Inhalt vor dem Speichern validieren: Passwort */

// Aufruf und Aufbau von $context und Rückgabe: siehe cbValidateField()
function cbValidateFieldPassword(
    array $context,  # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    array $field,    # Einstellungen des Feldes
    mixed $value     # Wert(e)
): array
{
    ['lang' => $lang] = $context;
    $data = [];

    // Wert des Feldes
    $data['content'] = $value ?? null;

    // Feld darf nicht leer sein
    if( $field['notEmpty'] == 1 && is_null($data['content']) )
    {
        $data['error'] = true;
        $data['errorCode'] = 27;
        $data['errorMsg'] = sprintf( $lang['content']['error'][7], $field['label'] );
    }

    // Wert vorhanden
    else
    {
        // Mindestlänge nicht erreicht
        if( !is_null($field['lengthMin']) && ( is_null($data['content']) || strlen($data['content']) < $field['lengthMin'] ) )
        {
            $data['error'] = true;
            $data['errorCode'] = 28;
            $data['errorMsg'] = sprintf( $lang['content']['error'][15], $field['label'], $field['lengthMin'] );
        }

        // Maximallänge überschritten
        elseif( !is_null($field['lengthMax']) && !is_null($data['content']) && strlen($data['content']) > $field['lengthMax'] )
        {
            $data['error'] = true;
            $data['errorCode'] = 29;
            $data['errorMsg'] = sprintf( $lang['content']['error'][16], $field['label'], $field['lengthMax'] );
        }

        // Entspricht nicht der REGEX
        elseif( !is_null($field['regex']) && !preg_match( $field['regex'], (string)$data['content'] ) )
        {
            $data['error'] = true;
            $data['errorCode'] = 30;
            $data['errorMsg'] = sprintf( $lang['content']['error'][5], $field['label'] );
        }
    }

    return $data;
}

?>
