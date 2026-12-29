<?php

/* Lesen-Ansicht: Checkbox */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentView()
function cbContentViewCheckbox(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt des Feldes
): string
{
    return '                                                <div class="card-content-toggle">
                                                    <span class="label">
                                                        <span class="toggle-read'. ( ( $value['content'] ?? null ) == 1 ? ' checked' : '' ) .'"></span>
                                                    </span>
                                                </div>'."\n";
}

?>
