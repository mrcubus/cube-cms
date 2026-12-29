<?php

namespace Cube\Website\Field;

use Cube\Website\PostVisibility;
use Cube\Website\RenderState;
use Cube\Website\Template\TemplateOutput;

/* Feld eines Beitrags ausgeben: cbData() */

final class FieldOutput
{
    public function __construct(
        private readonly RenderState $state,
        private readonly FieldRepository $fields,
        private readonly FieldReader $reader,
        private readonly PostVisibility $visibility,
        private readonly TemplateOutput $templates,
        private readonly string $mediaPath,
        private readonly string $mediaUrl
    ) {}

    // Rückgabe wie bei RenderState::deliver()
    public function output(
        array $options
    ): mixed
    {
        // "id" gilt nur für diesen Aufruf, danach ist wieder der bisherige Beitrag dran
        return $this->state->with(['postId' => $this->state->postId], fn() => $this->state->deliver($options, $this->value($options)));
    }

    private function value(
        array $options
    ): mixed
    {
        // Eine ungültige ID oder ein Beitrag, der nicht sichtbar ist, gibt nichts aus, auch kein "ifempty"
        if( array_key_exists('id', $options) )
        {
            $id = filter_var($options['id'], FILTER_VALIDATE_INT);

            if( $id === false || !$this->visibility->isVisible($id) ) {
                return null;
            }

            $this->state->postId = $id;
        }

        $postId = $this->state->postId;

        // Container des Beitrags
        $value = ( $options['area'] ?? null ) === true
            ? $this->state->attempt('cbData', fn() => $this->fields->containerId($postId), null)
            : '';

        if( $postId === null || !isset($options['field']) || !FieldReader::isValid($options['field']) ) {
            return $value;
        }

        $field = $this->reader->read($postId, $options);

        // Verknüpfte Beiträge mit einem Template ausgeben
        if( $field->relation && ( $options['template'] ?? '' ) != '' ) {
            $this->templates->relation($options, $postId, $field->content ?? [], $field->total);
            return $value;
        }

        return ( new FieldFormat($options, $this->mediaPath, $this->mediaUrl) )->format($field, $field->found ? $value : false);
    }
}
