<?php

namespace Cube\Website\Template;

use Cube\Cache\CacheEntry;
use Cube\Cache\OutputCache;
use Cube\Website\RenderState;

/* Teile einer Seite mit eigener Cachezeit */

final class PartCache
{
    public function __construct(
        private readonly RenderState $state,
        private readonly OutputCache $cache
    ) {}

    // Aus dem Cache ausgeben oder mit $render erzeugen und speichern
    public function render(
        array $param,       # Angaben aus dem Aufruf, unterscheiden die Cachedateien
        ?int $postId,
        int $templateId,
        int $minutes,
        int $type,          # OutputCache::TEMPLATE oder OutputCache::DATA
        callable $render
    ): void
    {
        // Eingebettete Templates sehen ihre eigene Cachezeit, danach gilt wieder die des übergeordneten
        $this->state->with(['cachetime' => $minutes], function() use ( $param, $postId, $templateId, $type, $render )
        {
            // Templates geben über $tempvar Werte weiter: Andere Werte ergeben eine andere Ausgabe, ebenso der Platz in einer Liste
            $param += ['_tempvar' => $this->state->tempvar, '_list' => $this->state->list];

            // Objekte lassen sich nicht speichern
            if( !CacheEntry::isPlain($param) ) {
                $render();
                return;
            }

            $entry = $this->cache->find($param, $postId);

            if( $entry !== null ) {
                $this->state->tempvar = $entry->tempvar;
                $this->cache->send($entry);
                return;
            }

            $this->cache->start();
            try {
                $render();
            } finally {
                $entry = $this->cache->end($this->state->tempvar);
            }

            if( !$this->state->incomplete ) {
                $this->cache->save($entry, $param, $postId, $templateId, (int)$this->state->cachetime, $type);
            }

            $this->cache->output($entry);
        });
    }

    // Teil, der nie gecacht wird: Er läuft erst nach dem Rest einer gecachten Seite, Werte in $tempvar kann er deshalb nicht an
    // spätere Teile weitergeben. Ohne laufende Aufzeichnung wird er sofort ausgeführt.
    public function dynamic(
        array $call  # Siehe TemplateOutput
    ): void
    {
        // Stand an dieser Stelle merken, später gilt ein anderer. Sofort ausgeführt behalten Änderungen an $tempvar ihre Wirkung.
        $this->cache->dynamic($call + ['state' => $this->cache->isRecording() ? [
            'postId'  => $this->state->postId,
            'list'    => $this->state->list,
            'tempvar' => $this->state->tempvar
        ] : []]);
    }
}
