<?php

namespace Cube\Website;

/* Was an der Adresse der Website angegeben ist: Mandant, Beitrag und Template */

final class PageRequest
{
    private function __construct(
        public readonly int $clientId,
        public readonly ?int $postId,
        public readonly ?string $url,       # Adresse eines Beitrags statt seiner ID
        public readonly ?string $template,  # Dateiname eines Templates
        public readonly mixed $skip         # Ungeprüft, nur für Templates
    ) {}

    // Nur positive Ganzzahlen sind gültige IDs. Leere Angaben gelten als nicht vorhanden.
    public static function read(
        array $get  # $_GET
    ): self
    {
        $id = fn(mixed $value) => filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $text = fn(string $name) => is_string($get[$name] ?? null) && $get[$name] !== '' ? $get[$name] : null;

        $clientId = $id($get['client'] ?? null);
        if( $clientId === false ) {
            throw PageError::notFound('Client ID missing or invalid');
        }

        $postId = in_array($get['id'] ?? null, [null, ''], true) ? null : $id($get['id']);
        if( $postId === false ) {
            throw PageError::notFound('Invalid ID');
        }

        return new self($clientId, $postId, $text('url'), $text('template'), $get['skip'] ?? null);
    }

    // Inhalt von $cbParam, darauf können sich Templates verlassen
    public function toArray(): array
    {
        return [
            'clientId' => $this->clientId,
            'postId'   => $this->postId,
            'skip'     => $this->skip,
            'template' => $this->template,
            'url'      => $this->url
        ];
    }
}
