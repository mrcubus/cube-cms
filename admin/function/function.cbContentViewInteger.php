<?php

/* Lesen-Ansicht: Ganzzahl */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentView()
function cbContentViewInteger(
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

    return '                                                <div class="card-plaintext">
                                                    <p>'. trim( cbHtml( $field['prefix'] .' '. number_format( $number, 0, $lang['decPoint'], $lang['thousandsSep'] ) .' '. $field['suffix'] ) ) ."</p>
                                                </div>\n";
}

?>
