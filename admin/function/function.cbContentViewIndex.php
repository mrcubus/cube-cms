<?php

/* Lesen-Ansicht: Index */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentView()
function cbContentViewIndex(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt des Feldes
): string
{
    $text = $value['content'] ?? '';

    return trim($text) != '' ? '<p>'. cbHtml($text) .'</p>' : '';
}

?>
