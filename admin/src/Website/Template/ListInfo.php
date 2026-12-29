<?php

namespace Cube\Website\Template;

use Cube\Website\RenderState;

/* Angaben zur laufenden Liste: cbList() */

final class ListInfo
{
    public function __construct(
        private readonly RenderState $state
    ) {}

    // Rückgabe wie bei RenderState::deliver()
    public function output(
        array $options  # Eine Angabe wie "counter" => true, dazu prefix, suffix, tempvar
    ): mixed
    {
        $value = $this->value($options);

        foreach( ['prefix', 'suffix'] as $name )
        {
            $text = $options[$name] ?? null;

            if( !is_array($value) && $text !== null && !is_array($text) ) {
                $value = $name === 'prefix' ? $text . $value : $value . $text;
            }
        }

        return $this->state->deliver($options, $value);
    }

    // Es gilt die erste Angabe, zu der es etwas gibt. Außerhalb einer Liste gibt es nichts.
    private function value(
        array $options
    ): mixed
    {
        $list = $this->state->list;
        $ids = is_array($list['ids'] ?? null) ? $list['ids'] : [];
        $number = fn(string $name) => is_numeric($list[$name] ?? null) ? $list[$name] : null;
        $is = fn(string $name) => ( $options[$name] ?? null ) === true;

        return match( true ) {
            $ids && $is('first') => reset($ids),
            $ids && $is('last') => end($ids),
            $is('hits') && $number('hits') !== null => $number('hits'),
            $is('total') && $number('total') !== null => $number('total'),
            $ids && $is('counter') => $this->position($ids, 1),
            $ids && $is('counterAll') => $this->position($ids, 1 + (int)$number('skip')),  # Auch über mehrere Seiten einer Liste
            $ids && $is('ids') => $ids,
            default => null
        };
    }

    private function position(
        array $ids,
        int $first
    ): ?int
    {
        $key = array_search($this->state->postId, $ids, true);

        return $key === false ? null : $key + $first;
    }
}
