<?php

namespace Cube\Website\Template;

use Cube\Website\RenderState;
use Generator;

/* Liste von Beiträgen mit einem Listen-Template ausgeben */

final class LoopOutput
{
    public function __construct(
        private readonly RenderState $state
    ) {}

    public function output(
        array $options,   # Angaben aus dem Aufruf: repeat, alternate, skip und eigene, die das Template liest
        array $ids,
        array $template,
        int $total        # Anzahl ohne "skip" und "max"
    ): void
    {
        $code = file_get_contents($template['path']);
        $run = $code === false ? null : LoopTemplate::compile($code);

        if( $run === null ) {
            return;
        }

        $hits = count($ids);
        $repeat = (int)( $options['repeat'] ?? 0 );
        $entries = $repeat > 0 ? array_slice($ids, 0, $repeat) : $ids;

        $list = [
            'hits'     => $hits,
            'total'    => $total,
            'skip'     => (int)( $options['skip'] ?? 0 ),
            'ids'      => $ids,
            'template' => $template
        ];

        // Danach gelten wieder die Werte von außerhalb, Listen können verschachtelt sein
        $this->state->with(
            ['postId' => $this->state->postId, 'list' => $this->state->list, 'preload' => array_map('intval', array_values($entries))],
            fn() => $run(fn() => $this->entries($entries, (int)( $options['alternate'] ?? 0 ), $list), $options, $ids, $template, $hits, $total)
        );
    }

    // Stellt für jeden Eintrag den Stand der Ausgabe ein und liefert, ob er mit dem anderen Teil des Templates ausgegeben wird
    private function entries(
        array $ids,
        int $alternate,
        array $list
    ): Generator
    {
        $outer = $this->state->postId;
        $this->state->list = $list;

        try {
            foreach( array_values($ids) as $i => $id )
            {
                $this->state->postId = $id;

                // Verschachtelte Listen im Template überschreiben die Angaben
                $list = $this->state->list;

                yield $alternate > 0 && ( $i + 1 ) % $alternate === 0;

                $this->state->list = $list;
            }
        } finally {
            $this->state->postId = $outer;
        }
    }
}
