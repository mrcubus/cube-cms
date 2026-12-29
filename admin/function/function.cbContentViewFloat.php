<?php

/* Lesen-Ansicht: Kommazahl */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentView()
function cbContentViewFloat(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt des Feldes
): string
{
    $lang = $context['lang'];
    $number = $value['content'] ?? '';

    if( trim($number) == '' ) {
        return '';
    }

    // Auf die eingestellten Dezimalstellen abschneiden, sonst alle vorhandenen zeigen
    if( !empty($field['decimalsView']) ) {
        $decimals = $field['decimalsView'];
        $number = floor($number * pow(10, $decimals)) / pow(10, $decimals);
    } else {
        $decimals = strlen(substr(strrchr($number, '.'), 1));
    }

    return '                                                <div class="card-plaintext">
                                                    <p>'. trim( cbHtml( $field['prefix'] .' '. number_format( $number, $decimals, $lang['decPoint'], $lang['thousandsSep'] ) .' '. $field['suffix'] ) ) .'</p>
                                                </div>'."\n";
}

?>
