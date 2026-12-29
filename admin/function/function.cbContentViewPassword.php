<?php

/* Lesen-Ansicht: Passwort */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentView()
function cbContentViewPassword(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt des Feldes
): string
{
    if( trim($value['content'] ?? '') == '' ) {
        return '';
    }

    return '                                                <div class="card-plaintext">
                                                    <p>**********</p>
                                                </div>'."\n";
}

?>
