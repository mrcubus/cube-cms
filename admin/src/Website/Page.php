<?php

namespace Cube\Website;

/* Gefundene Seite: Beitrag, Template und Cachezeit */

final class Page
{
    public function __construct(
        public readonly ?array $post,    # Zeile aus PageRepository::post(), null = Aufruf nur mit Template
        public readonly array $template, # Mindestens id und path
        public readonly int $cachetime   # In Minuten, 0 = nicht cachen
    ) {}

    public function postId(): ?int
    {
        return $this->post === null ? null : (int)$this->post['id'];
    }
}
