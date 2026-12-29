<?php

/* Bearbeiten-Maske: Checkbox */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentEdit()
function cbContentEditCheckbox(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt und Meldungen des Feldes
): string
{
    ['param' => $param, 'hash' => $hash, 'inputName' => $inputName] = $context;
    $data = '';

    // Nur Lesezugriff
    if( !is_null($field['readonly']) ) {
        $data .= '                                                <div class="card-content-toggle">
                                                    <span class="label">
                                                        <span class="toggle-read'. ( ( isset($value['content']) && $value['content'] == 1 ) ? ' checked' : '' ) .'"></span>
                                                    </span>
                                                </div>'."\n";
    }

    // Feld bearbeitbar
    else
    {
        $data .= '                                                <div class="card-content-toggle">
                                                    <label for="_'. $hash .'">
                                                        <input class="form-toggle" type="checkbox" name="'. $inputName .'" id="_'. $hash .'"';

        // Das Cachedrop-Feld wird anders behandelt und deshalb hier
        // mit einer eigenen Logik verarbeitet
        if( $field['fieldname'] == 'cachedrop' ) {
            $checked = ( empty($_POST) && $field['default'] == 1 ) || ( !empty($_POST) && isset($value['content']) && $value['content'] == 1 );
        } else {
            $checked = ( empty($_POST) && ( ( isset($value['content']) && $value['content'] == 1 ) || ( !isset($value['content']) && $field['default'] == 1 && $param['action'] == 'new' ) ) ) || ( !empty($_POST) && isset($value['content']) && $value['content'] == 1 );
        }

        if( $checked ) {
            $data .= ' checked';
        }

        $data .= ' value="1">
                                                    </label>
                                                </div>'."\n";
    }

    return $data;
}

?>
