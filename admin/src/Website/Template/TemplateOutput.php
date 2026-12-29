<?php

namespace Cube\Website\Template;

use Cube\Cache\OutputCache;
use Cube\Website\ListRepository;
use Cube\Website\RenderState;

/* Templates in Templates ausgeben: cbTemplate() und verknüpfte Beiträge in cbData() */

// Was auszugeben ist, steht in einem Aufruf: ['name' => 'detail', 'list' oder 'loop', 'args' => [...]]. Bei 'cachetime' => 'never'
// kommt er statt des Ergebnisses in den Cache, er darf deshalb nur Text, Zahlen und Arrays enthalten. Wer Namen oder Argumente
// ändert, ändert auch CacheEntry::FORMAT.
final class TemplateOutput
{
    public function __construct(
        private readonly RenderState $state,
        private readonly TemplateRepository $templates,
        private readonly ListRepository $lists,
        private readonly LoopOutput $loop,
        private readonly PartCache $cache
    ) {}

    // Rückgabe: false = Template oder Abfrage gibt es nicht, sonst null
    public function output(
        array $options
    ): ?bool
    {
        return $this->state->attempt('cbTemplate', function() use ( $options )
        {
            $name = $options['template'] ?? '';
            if( trim($name) === '' ) {
                return false;
            }

            // Mit Abfrage eine Liste, sonst ein einzelnes Template für den aktuellen Beitrag
            if( ( $options['query'] ?? '' ) === '' ) {
                $template = $this->templates->template($name);
                $query = null;
            }
            else {
                [$template, $query] = $this->templates->templateAndQuery($name, $options['query']);
                if( $query === null ) {
                    return false;
                }
            }

            if( $template === null ) {
                return false;
            }

            $options['cachetime'] = $this->cachetime($options, $template);
            $call = $query === null
                ? ['name' => 'detail', 'args' => [$options, $template]]
                : ['name' => 'list', 'args' => [$options, $template, $query]];

            $this->run($call, $options, $this->state->postId, $template, OutputCache::TEMPLATE);

            return null;
        }, false);
    }

    // Verknüpfte Beiträge als Liste
    public function relation(
        array $options,
        int|string $postId,  # Beitrag mit der Verknüpfung
        array $ids,
        int $total           # Anzahl ohne "skip" und "max"
    ): void
    {
        $this->state->attempt('cbData', function() use ( $options, $postId, $ids, $total )
        {
            $template = $this->templates->template($options['template']);

            if( $template !== null ) {
                $options['cachetime'] = $this->cachetime($options, $template);
                $this->run($ids ? ['name' => 'loop', 'args' => [$options, $ids, $template, $total]] : null, $options, $postId, $template, OutputCache::DATA);
            }
        });
    }

    // Aufruf aus dem Cache mit dem Stand ausführen, der an seiner Stelle galt
    public function replay(
        array $call
    ): void
    {
        $this->state->with($call['state'], fn() => $this->call($call));
    }

    // Angabe im Aufruf, sonst die des Templates. Rückgabe: Minuten, 'never' oder null = nicht cachen
    private function cachetime(
        array $options,
        array $template
    ): int|string|null
    {
        $value = $options['cachetime'] ?? $template['cachetime'];

        return match( true ) {
            $value === 'never' => 'never',
            is_numeric($value) && (int)$value > 0 => (int)$value,
            default => null
        };
    }

    private function run(
        ?array $call,          # null = nichts auszugeben
        array $options,
        int|string|null $postId,
        array $template,
        int $type
    ): void
    {
        $render = fn() => $call === null ? null : $this->call($call);

        // Bei einem Treffer im Cache läuft auch die Abfrage der Liste nicht
        if( is_int($options['cachetime']) ) {
            $this->cache->render($options, $postId === null ? null : (int)$postId, (int)$template['id'], $options['cachetime'], $type, $render);
        }
        elseif( $options['cachetime'] === 'never' && $call !== null ) {
            $this->cache->dynamic($call);
        }
        else {
            $render();
        }
    }

    private function call(
        array $call
    ): void
    {
        match( $call['name'] ) {
            'detail' => self::detail($this->state, ...$call['args']),
            'list' => $this->list(...$call['args']),
            'loop' => $this->loop->output(...$call['args'])
        };
    }

    private function list(
        array $options,
        array $template,
        array $query
    ): void
    {
        // Eine Abfrage ohne Container findet nichts
        if( empty($query['containers']) ) {
            return;
        }

        $list = $this->state->attempt('cbTemplate', fn() => $this->lists->find($query, $options), null);

        if( $list !== null && $list['total'] > 0 ) {
            $this->loop->output($options, $list['ids'], $template, $list['total']);
        }
    }

    // Das Template sieht $array, $template und den Stand der Ausgabe unter den gewohnten Namen wie in index.php. Statisch, damit
    // es kein $this gibt.
    private static function detail(
        RenderState $state,
        array $array,
        array $template
    ): void
    {
        $query         = null;
        $pdo           = $state->pdo;
        $postId_TEMP   = &$state->postId;
        $tempvar       = &$state->tempvar;
        $cachetime     = &$state->cachetime;
        $cbRenderError = &$state->incomplete;
        unset($state);

        include $template['path'];
    }
}
