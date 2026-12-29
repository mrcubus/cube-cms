<?php

namespace Cube\Website\Field;

use Cube\Website\Preload;
use Cube\Website\RenderState;

/* Wert eines Feldes lesen: wertet die Angabe "field" von cbData() aus */

//   titel               Feld des Beitrags
//   id                  seine ID
//   autor, autor.verlag IDs der verknüpften Beiträge, auch über mehrere Stufen
//   autor.verlag:name   Feld der verknüpften Beiträge
final class FieldReader
{
    // Feldtypen, die einen Inhalt haben. Andere (z.B. Überschriften und Aktionen) werden nicht ausgegeben.
    private const TYPES = ['checkbox', 'coordinates', 'date', 'float', 'index', 'integer', 'link', 'password', 'relation', 'select', 'text', 'thumbnail', 'upload'];

    public function __construct(
        private readonly RenderState $state,
        private readonly FieldRepository $fields
    ) {}

    // Vor und nach einem Punkt oder Doppelpunkt muss etwas stehen, nach dem Doppelpunkt kommt kein weiterer Punkt
    public static function isValid(
        string $field
    ): bool
    {
        return preg_match('/^[a-zA-Z0-9_]+(?:\.[a-zA-Z0-9_]+)*(?::[a-zA-Z0-9_]+)?$/', $field) === 1;
    }

    // Nach einem Datenbankfehler ist der Inhalt leer
    public function read(
        int|string $postId,
        array $options       # Angaben aus cbData()
    ): FieldValue
    {
        $field = (string)$options['field'];

        if( $field === 'id' ) {
            return new FieldValue($postId);
        }

        if( str_contains($field, ':') ) {
            return $this->state->attempt('cbData', fn() => $this->related($postId, $options), new FieldValue());
        }

        if( str_contains($field, '.') ) {
            return $this->relation($postId, $options, null);
        }

        $row = $this->state->attempt('cbData', fn() => $this->fields->fields((int)$postId, $this->preload($postId))[strtolower($field)] ?? false, null);

        if( $row === null ) {
            return new FieldValue();
        }

        if( $row === false || !in_array($row['type'], self::TYPES, true) ) {
            return new FieldValue(found: false);
        }

        return in_array($row['type'], ['link', 'relation'], true)
            ? $this->relation($postId, $options, $row['type'])
            : FieldValue::ofRow($row);
    }

    private function related(
        int|string $postId,
        array $options
    ): FieldValue
    {
        [$path, $field] = explode(':', $options['field']);
        $relations = explode('.', $path);

        // Der häufigste Fall lässt sich vorladen
        $simple = count($relations) === 1 && $field !== 'id' && !array_intersect_key($options, ['max' => 1, 'order' => 1, 'random' => 1, 'skip' => 1, 'sort' => 1]);

        return FieldValue::ofRelated($simple
            ? $this->fields->relatedPreloaded((int)$postId, $path, $field, $this->preload($postId))
            : $this->fields->relatedField($postId, $relations, $field, $options)
        );
    }

    private function relation(
        int|string $postId,
        array $options,
        ?string $type
    ): FieldValue
    {
        $posts = $this->state->attempt('cbData', fn() => $this->fields->relatedPosts($postId, explode('.', $options['field']), $options), ['ids' => [], 'total' => 0]);

        return new FieldValue($posts['ids'] ?: null, $type, true, $posts['total']);
    }

    private function preload(
        int|string $postId
    ): array
    {
        return Preload::ids($this->state->preload, (int)$postId);
    }
}
