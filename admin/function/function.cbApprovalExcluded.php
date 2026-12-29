<?php

/* Abgewählte Felder einer Freigabe-Anfrage */

// Was ein Prüfer beim Zustimmen abwählt, bleibt für alle weiteren Prüfer und Stufen abgewählt. Nach einer
// Rückgabe („Zur Überarbeitung“) oder einem Neustart (Stufen geändert) beginnt die Prüfung neu, frühere Abwahlen zählen dann nicht mehr.
//
// $history: Entscheidungen der Anfrage in zeitlicher Reihenfolge (decision, excluded, name)
//
// Rückgabe: [Feld-ID => ['label' => Bezeichnung, 'name' => Prüfer]]
function cbApprovalExcluded( array $history ): array
{
    $excluded = [];

    foreach( $history as $row )
    {
        if( in_array( $row['decision'], ['return', 'restart'], true ) ) {
            $excluded = [];
        }
        elseif( $row['decision'] == 'approve' && !empty($row['excluded']) )
        {
            foreach( (array)json_decode($row['excluded'], true) as $fieldId => $label ) {
                $excluded[(int)$fieldId] ??= ['label' => (string)$label, 'name' => (string)( $row['name'] ?? '' )];
            }
        }
    }

    return $excluded;
}

?>