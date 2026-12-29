<?php

/* Lesen-Ansicht: Datum */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentView()
function cbContentViewDate(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt des Feldes
): string
{
    if( empty($value['content']) ) {
        return '';
    }

    ['date' => $date, 'time' => $time] = $value['content'];

    $html = ( $field['time'] == 1 )
        ? date( $_SESSION['dateFormat'] .', '. $context['timeFormat'], strtotime("$date $time") )
        : date( $_SESSION['dateFormat'], strtotime($date) );

    return '                                                <div class="card-plaintext">
                                                    <p>'. $html ."</p>
                                                </div>\n";
}

?>
