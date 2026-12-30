<?php

namespace Cube\Client;

use Closure;
use Cube\Form\Period;

/* Inhalt der Maske eines Mandanten, dazu die Meldungen nach einer Prüfung */

final class ClientForm
{
    // Höchstlängen in Zeichen
    private const LENGTHS = ['name' => 200, 'protocol' => 50, 'domain' => 200, 'port' => 50];

    // Meldungen in $lang['client']['error'] zu den Fehlern einer Frist
    private const PERIOD_ERRORS = [
        Period::MISSING     => 5,
        Period::WRONG_START => 6,
        Period::WRONG_END   => 7,
        Period::WRONG_ORDER => 8
    ];

    private function __construct(
        public readonly string $name,
        public readonly string $comment,
        public readonly string $protocol,
        public readonly string $domain,
        public readonly string $port,
        public readonly string $status,  # active|inactive
        public readonly bool $limited,
        public readonly Period $period,
        public readonly array $errors = []
    ) {}

    public static function blank(): self
    {
        return new self('', '', '', '', '', 'inactive', false, Period::none());
    }

    public static function fromClient(
        Client $client
    ): self
    {
        return new self(
            $client->name,
            (string)$client->comment,
            (string)$client->protocol,
            (string)$client->domain,
            (string)$client->port,
            $client->status,
            $client->limited,
            $client->limited ? Period::fromDatabase($client->validFrom, $client->validTill) : Period::none()
        );
    }

    // Abgeschickte Angaben übernehmen und prüfen
    public static function fromPost(
        array $post,          # Angaben aus dem Formular (client[...])
        array $lang,
        Closure $domainTaken  # Prüft, ob ein anderer Mandant die Domain (string) hat
    ): self
    {
        $text = fn(string $field) => is_string($post[$field] ?? null) ? $post[$field] : '';
        $limited = $text('valid') === 'limited';

        $form = new self(
            $text('name'),
            $text('comment'),
            mb_strtolower(trim($text('protocol'))),
            mb_strtolower(trim($text('domain'))),
            trim($text('port')),
            $text('status') === 'active' ? 'active' : 'inactive',
            $limited,
            $limited ? Period::fromPost($post['validFrom'] ?? null, $post['validTill'] ?? null) : Period::none()
        );

        return $form->withErrors($form->check($lang, $domainTaken));
    }

    public function withErrors(
        array $errors
    ): self
    {
        return new self($this->name, $this->comment, $this->protocol, $this->domain, $this->port, $this->status, $this->limited, $this->period, [...$this->errors, ...$errors]);
    }

    // Wäre der Mandant mit diesen Angaben gerade aktiv?
    public function isActive(): bool
    {
        return Period::activeNow($this->status, $this->limited, $this->period->start(), $this->period->end());
    }

    // Werte für die Tabelle `client`: [Spalte => Wert]
    public function columns(): array
    {
        return [
            'name' => $this->name,
            'comment' => $this->comment,
            'protocol' => $this->protocol,
            'domain' => $this->domain,
            'port' => $this->port,
            'status' => $this->status,
            'valid' => $this->limited ? 'limited' : 'permanent',
            'validFrom' => $this->period->start(),
            'validTill' => $this->period->end()
        ];
    }

    private function check(
        array $lang,
        Closure $domainTaken
    ): array
    {
        $errors = [];
        $text = $lang['client']['error'];

        foreach( self::LENGTHS as $field => $length )
        {
            $empty = trim($this->$field) === '';

            // Zeichen, nicht Bytes: Umlaute zählen einfach
            if( $empty && $field === 'name' ) {
                $errors[] = $text[1];
            } elseif( mb_strlen($this->$field) > $length ) {
                $errors[] = sprintf($text[3], $lang['label'][$field], $length);
            } elseif( $empty ) {
                continue;
            } elseif( $field === 'protocol' && !ClientUrl::isProtocol($this->protocol) ) {
                $errors[] = $text[11];
            } elseif( $field === 'domain' && ClientUrl::host($this->domain) === null ) {
                $errors[] = $text[2];
            } elseif( $field === 'domain' && $domainTaken($this->domain) ) {
                $errors[] = $text[4];
            } elseif( $field === 'port' && !ClientUrl::isPort($this->port) ) {
                $errors[] = $text[12];
            }
        }

        $period = $this->limited ? $this->period->error() : null;

        return $period === null ? $errors : [...$errors, $text[self::PERIOD_ERRORS[$period]]];
    }
}
