<?php

/* Lesen-Ansicht: Auswahl */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentView()
function cbContentViewSelect(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt des Feldes
): string
{
    // Das Auswahlfeld für Templates zeigt auch die Vorgabe des Containers
    if( $field['fieldname'] == 'template' && $field['mode'] == 'select' ) {
        include_once(__DIR__ .'/function.cbContentViewTemplate.php');
        return cbContentViewTemplate($context, $value);
    }

    $options = cbContentViewSelectOptions($context, $field, $value);
    $selected = isset($value['content']) && cbIsJsonArray($value['content']) ? json_decode($value['content']) : [];

    // Checkbox/Radio-Buttons
    if( in_array( $field['mode'], ['checkbox', 'radio'] ) )
    {
        $data = '                                                <div class="card-content-checkbox">'."\n";

        foreach( $options as $key => $label ) {
            $data .= '                                                    <span class="label">
                                                        <span class="'. $field['mode'] .'-read'. ( in_array( $key, $selected ) ? ' checked' : '' ) .'"></span>
                                                        <span class="outer"><span class="form-check-label">'. cbHtml($label) .'</span></span>
                                                    </span>'."\n";
        }

        return $data ."                                                </div>\n";
    }

    // Auswahlfeld: erster ausgewählter Wert, den es noch gibt
    $keys = array_values(array_filter($selected, fn($key) => array_key_exists( $key, $options )));

    if( $field['mode'] != 'select' || empty($keys) ) {
        return '';
    }

    $label = $options[$keys[0]];

    // Der Workflow ist farbig gekennzeichnet
    if( $field['fieldname'] == 'workflow' )
    {
        $color = match( $selected[0] ) {
            'active' => 'green',
            'inactive' => 'lightgrey',
            'planned' => 'yellow',
            'private' => 'black',
            default => 'lightbrown'
        };

        return '                                                <div class="card-content-badge '. $color .'">'. cbHtml($label) ."</div>\n";
    }

    return '                                                <div class="card-plaintext">'. ( trim($label) != '' ? '<p>'. cbHtml($label) .'</p>' : '' ) ."</div>\n";
}

// Auswählbare Werte: [Wert => Beschriftung]
function cbContentViewSelectOptions(
    array $context,
    array $field,
    array $value
): array
{
    if( $field['fieldname'] == 'template' ) {
        include_once(__DIR__ .'/function.cbContentViewTemplate.php');
        return cbContentViewTemplateOption($context, $value);
    }

    if( $field['fieldname'] == 'workflow' ) {
        $status = $context['lang']['status'];
        return array_combine($keys = ['active', 'inactive', 'private', 'draft', 'planned'], array_map(fn($key) => $status[$key], $keys));
    }

    $options = [];

    foreach( explode("\n", $field['selectItems']) as $line ) {
        list($key, $label) = explode('=', $line);
        $options[trim($key)] = trim($label);
    }

    return $options;
}

?>
