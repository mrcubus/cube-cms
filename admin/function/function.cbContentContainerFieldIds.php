<?php

/* IDs der Felder in der Reihenfolge der Struktur */

// $structure: eine der Strukturen aus cbContentContainerStructure(), z. B. ['edit']. Ihre Blöcke enthalten neben den IDs
// unter „comment“ die Anzahl der langen Kommentare. Sie ist keine ID.
function cbContentContainerFieldIds( array $structure ): array
{
    $fieldIds = [];

    foreach( $structure['fieldsets'] ?? [] as $fieldset ) {
        foreach( $fieldset['rows'] as $row ) {
            foreach( $row['blocks'] as $block ) {
                unset($block['comment']);
                $fieldIds = array_merge($fieldIds, array_values($block));
            }
        }
    }

    return $fieldIds;
}

?>