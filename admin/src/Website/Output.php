<?php

namespace Cube\Website;

use Cube\Cache\CacheFiles;
use Cube\Cache\CacheRepository;
use Cube\Cache\OutputCache;
use Cube\Website\Field\FieldOutput;
use Cube\Website\Field\FieldReader;
use Cube\Website\Field\FieldRepository;
use Cube\Website\Field\RawOutput;
use Cube\Website\Template\ListInfo;
use Cube\Website\Template\LoopOutput;
use Cube\Website\Template\PartCache;
use Cube\Website\Template\TemplateOutput;
use Cube\Website\Template\TemplateRepository;

/* Alles, was die Funktionen der Templates brauchen: cbData(), cbList(), cbRaw() und cbTemplate() */

// Es gibt nur eine je Seitenaufruf (siehe cbOutput()), denn die Teile merken sich etwas: der Cache die laufenden
// Aufzeichnungen, Felder und Sichtbarkeit die schon gelesenen Beiträge.
final class Output
{
    public readonly OutputCache $cache;
    public readonly FieldOutput $fields;        # cbData()
    public readonly RawOutput $raw;             # cbRaw()
    public readonly TemplateOutput $templates;  # cbTemplate()
    public readonly LoopOutput $loop;
    public readonly ListInfo $list;             # cbList()

    public function __construct(
        RenderState $state,
        string $prefix,        # C_TABLEPREFIX
        string $templatePath,
        string $cachePath,
        string $mediaPath,
        string $mediaUrl,
        bool $preview,         # In der Vorschau wird nirgends gecacht
        int $maxVariants       # Höchstens so viele Cachedateien je Beitrag und Template
    )
    {
        $this->cache = new OutputCache(
            new CacheFiles($cachePath),
            new CacheRepository($state->pdo, $prefix, $state->clientId),
            !$preview,
            $maxVariants,
            fn(array $call) => $this->templates->replay($call)
        );

        $repository = new FieldRepository($state->pdo, $prefix);
        $visibility = new PostVisibility($state, $prefix);

        $this->loop = new LoopOutput($state);
        $this->list = new ListInfo($state);
        $this->templates = new TemplateOutput(
            $state,
            new TemplateRepository($state->pdo, $prefix, $state->clientId, $templatePath),
            new ListRepository($state->pdo, $prefix, $state->clientId),
            $this->loop,
            new PartCache($state, $this->cache)
        );
        $this->fields = new FieldOutput($state, $repository, new FieldReader($state, $repository), $visibility, $this->templates, $mediaPath, $mediaUrl);
        $this->raw = new RawOutput($state, $repository, $visibility);
    }
}
