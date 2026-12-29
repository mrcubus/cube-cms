<?php

/* Status (Feld „workflow“) in validierten Beitragsdaten finden */

// $content: validierte Daten aus cbValidatePost() ([postId => [fieldId => ['content' => ...]]])
// $fields:  alle Felder des Containers (cbContentContainerFields)
//
// Rückgabe: ['fieldId' => ..., 'status' => 'private'|'draft'|'active'|'inactive'|null] oder null, wenn das
//           Feld nicht (bearbeitbar) im Formular vorkommt
function cbContentWorkflowField(
    array $content,
    mixed $postId,
    array $fields
): ?array
{
    if( !isset($content[$postId]) || !is_array($content[$postId]) ) {
        return null;
    }

    foreach( $content[$postId] as $fieldId => $field )
    {
        if( ( $fields['edit'][$fieldId]['fieldname'] ?? null ) === 'workflow' )
        {
            $decoded = isset($field['content']) ? json_decode( (string)$field['content'], true ) : null;

            return [
                'fieldId' => $fieldId,
                'status' => ( is_array($decoded) && isset($decoded[0]) && is_string($decoded[0]) ) ? $decoded[0] : null
            ];
        }
    }

    return null;
}

?>
