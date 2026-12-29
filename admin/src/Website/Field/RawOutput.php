<?php

namespace Cube\Website\Field;

use Cube\Website\PostVisibility;
use Cube\Website\Preload;
use Cube\Website\RenderState;

/* Inhalte eines Beitrags unverändert zurückgeben: cbRaw() */

final class RawOutput
{
    public function __construct(
        private readonly RenderState $state,
        private readonly FieldRepository $fields,
        private readonly PostVisibility $visibility
    ) {}

    // Rückgabe: false = der Beitrag ist nicht sichtbar oder es gibt nichts auszugeben
    public function get(
        array $options
    ): array|string|false
    {
        $postId = filter_var(array_key_exists('id', $options) ? $options['id'] : $this->state->postId, FILTER_VALIDATE_INT);

        if( $postId === false || !$this->visibility->isVisible($postId) ) {
            return false;
        }

        $values = $this->state->attempt('cbRaw', fn() => $this->values($postId, $options), []);

        if( !$values ) {
            return false;
        }

        return ( $options['format'] ?? null ) == 'json' ? json_encode($values) : $values;
    }

    private function values(
        int $postId,
        array $options
    ): array
    {
        $names = is_array($options['fields'] ?? null) ? $options['fields'] : [];
        $names = array_filter($names, fn($name) => is_string($name) && preg_match('/^[0-9a-z_$]+$/i', $name));

        // Interne Felder gibt es nie
        $rows = array_diff_key($this->fields->fields($postId, Preload::ids($this->state->preload, $postId)), array_flip(['fieldset', 'line', 'serp', 'tab']));

        // Passwörter nur, wenn das Feld ausdrücklich genannt ist
        $rows = $names
            ? array_intersect_key($rows, array_flip(array_map('strtolower', $names)))
            : array_filter($rows, fn($row) => $row['type'] !== 'password');

        $values = [];
        foreach( $rows as $row ) {
            $values[$row['fieldname']] = ( $options['details'] ?? null ) === true ? $this->details($row) : $row['content'];
        }

        if( !$names || in_array('id', $names, true) ) {
            $values['id'] = $postId;
        }
        if( in_array('parent', $names, true) ) {
            $values['parent'] = $this->fields->parentId($postId);
        }

        return $values;
    }

    // Koordinaten und Dateien mit allen Angaben, null = leer
    private function details(
        array $row
    ): mixed
    {
        $empty = match( $row['type'] ) {
            'coordinates' => !isset($row['lat'], $row['lng']),
            'thumbnail', 'upload' => empty($row['content']),
            default => false
        };

        return $empty ? null : FieldValue::ofRow($row)->content;
    }
}
