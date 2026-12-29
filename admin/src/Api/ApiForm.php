<?php

namespace Cube\Api;

use Closure;
use Cube\Form\Period;

/* Inhalt der Maske eines API-Zugangs, dazu die Meldungen nach einer Prüfung */

final class ApiForm
{
    private const NAME_LENGTH = 200;
    private const COMMENT_LENGTH = 2000;
    private const ISSUER_MIN = 20;
    private const ISSUER_MAX = 100;

    // Meldungen in $lang['api']['error'] zu den Fehlern einer Frist
    private const PERIOD_ERRORS = [
        Period::MISSING     => 5,
        Period::WRONG_START => 6,
        Period::WRONG_END   => 7,
        Period::WRONG_ORDER => 8
    ];

    private function __construct(
        public readonly array $tree,      # Auswählbare Gruppen, siehe ApiRepository::groupTree()
        public readonly string $name,
        public readonly string $comment,
        public readonly string $issuer,
        public readonly array $groupIds,  # Ausgewählte Gruppen
        public readonly string $status,   # active|inactive
        public readonly bool $limited,
        public readonly Period $period,
        public readonly array $errors = []
    ) {}

    public static function blank(
        array $tree
    ): self
    {
        return new self($tree, '', '', '', [], 'inactive', false, Period::none());
    }

    public static function fromApi(
        Api $api,
        array $tree,
        array $groupIds
    ): self
    {
        return new self(
            $tree,
            $api->name,
            (string)$api->comment,
            $api->issuer,
            $groupIds,
            $api->status,
            $api->limited,
            $api->limited ? Period::fromDatabase($api->validFrom, $api->validTill) : Period::none()
        );
    }

    // Abgeschickte Angaben übernehmen und prüfen
    public static function fromPost(
        array $post,    # Angaben aus dem Formular (api[...])
        array $tree,
        array $lang,
        Closure $taken  # Prüft, ob ein anderer Zugang den Wert hat: fn(string $column, string $value): bool
    ): self
    {
        $text = fn(string $field) => is_string($post[$field] ?? null) ? $post[$field] : '';
        $limited = $text('valid') === 'limited';
        $posted = is_array($post['groups'] ?? null) ? array_filter($post['groups'], is_string(...)) : [];

        $form = new self(
            $tree,
            trim($text('name')),
            $text('comment'),
            trim($text('issuer')),
            array_values(array_filter(array_keys($tree), fn(int $id) => in_array((string)$id, $posted, true))),
            $text('status') === 'active' ? 'active' : 'inactive',
            $limited,
            $limited ? Period::fromPost($post['validFrom'] ?? null, $post['validTill'] ?? null) : Period::none()
        );

        return $form->withErrors($form->check($lang, $taken));
    }

    public function withErrors(
        array $errors
    ): self
    {
        return new self($this->tree, $this->name, $this->comment, $this->issuer, $this->groupIds, $this->status, $this->limited, $this->period, [...$this->errors, ...$errors]);
    }

    // Wäre der Zugang mit diesen Angaben gerade aktiv?
    public function isActive(): bool
    {
        return Period::activeNow($this->status, $this->limited, $this->period->start(), $this->period->end());
    }

    // Werte für die Tabelle `api`: [Spalte => Wert]
    public function columns(): array
    {
        return [
            'name' => $this->name,
            'comment' => $this->comment,
            'issuer' => $this->issuer,
            'status' => $this->status,
            'valid' => $this->limited ? 'limited' : 'permanent',
            'validFrom' => $this->period->start(),
            'validTill' => $this->period->end()
        ];
    }

    private function check(
        array $lang,
        Closure $taken
    ): array
    {
        $text = $lang['api']['error'];
        $period = $this->limited ? $this->period->error() : null;

        // Zeichen, nicht Bytes: Umlaute zählen einfach
        return array_values(array_filter([
            match( true ) {
                $this->name === '' => $text[1],
                mb_strlen($this->name) > self::NAME_LENGTH => sprintf($text[2], $lang['label']['name'], self::NAME_LENGTH),
                $taken('name', $this->name) => $text[3],
                default => null
            },
            mb_strlen($this->comment) > self::COMMENT_LENGTH ? sprintf($text[2], $lang['label']['comment'], self::COMMENT_LENGTH) : null,
            match( true ) {
                $this->issuer === '' => $text[9],
                mb_strlen($this->issuer) < self::ISSUER_MIN => sprintf($text[10], $lang['label']['apiIssuer'], self::ISSUER_MIN),
                mb_strlen($this->issuer) > self::ISSUER_MAX => sprintf($text[2], $lang['label']['apiIssuer'], self::ISSUER_MAX),
                !preg_match('/[a-z]/', $this->issuer) || !preg_match('/[A-Z]/', $this->issuer) || !preg_match('/[0-9]/', $this->issuer) => $text[11],
                !preg_match('/^[a-zA-Z0-9]+$/', $this->issuer) => $text[12],
                $taken('issuer', $this->issuer) => $text[4],
                default => null
            },
            $period === null ? null : $text[self::PERIOD_ERRORS[$period]]
        ]));
    }
}
