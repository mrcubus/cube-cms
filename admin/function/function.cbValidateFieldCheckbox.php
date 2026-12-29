<?php

/* Inhalt vor dem Speichern validieren: Checkbox */

// Aufruf und Aufbau von $context und Rückgabe: siehe cbValidateField()
function cbValidateFieldCheckbox(
    array $context,  # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    array $field,    # Einstellungen des Feldes
    mixed $value     # Wert(e)
): array
{
    $data = [];

    // Wert des Feldes
    $data['content'] = ( isset($value) && $value == 1 ) ? 1 : null;

    return $data;
}

?>
