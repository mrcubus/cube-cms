<?php

namespace Cube\Group;

use Closure;
use Cube\Form\Period;

/* Inhalt der Maske einer Gruppe, dazu die Meldungen nach einer Prüfung */

final class GroupForm
{
    // Erlaubte Vorgaben für die Benutzer-Übersicht
    public const ITEMS_PER_PAGE = [10, 25, 50, 100];
    public const SORT_FIELDS = ['changed', 'changedBy', 'created', 'createdBy', 'id', 'name'];

    // Tage bis zum endgültigen Löschen aus dem Papierkorb
    public const RECOVERABLE = [1, 7, 15, 30, 365];

    private function __construct(
        public readonly GroupOptions $options,
        public readonly ?string $name,
        public readonly ?string $comment,
        public readonly ?int $itemsPerPage,
        public readonly ?string $sort,
        public readonly ?string $order,
        public readonly ?string $visibility,
        public readonly ?int $parentId,
        public readonly string $status,
        public readonly string $valid,
        public readonly Period $period,
        public readonly ?int $roleId,
        public readonly ?string $trash,
        public readonly ?int $recoverable,
        public readonly array $errors = []
    ) {}

    // Neue Gruppe mit den Vorgaben
    public static function blank(
        GroupOptions $options
    ): self
    {
        return new self($options, null, null, 25, 'name', 'asc', 'hidden', null, 'inactive', 'permanent', Period::none(), null, 'disabled', 30);
    }

    public static function fromGroup(
        Group $group,
        GroupOptions $options
    ): self
    {
        return new self(
            $options,
            $group->name,
            $group->comment,
            $group->itemsPerPage,
            $group->sort,
            $group->order,
            $group->visibility,
            $group->parentId,
            $group->status,
            $group->valid,
            Period::fromDatabase($group->validFrom, $group->validTill),
            $group->roleId,
            $group->trash,
            $group->recoverable
        );
    }

    // Abgeschickte Angaben übernehmen und prüfen. Unerlaubte Werte einer Auswahl werden durch den Standard ersetzt.
    public static function fromPost(
        array $post,         # Angaben aus dem Formular (group[...])
        ?Group $group,       # Bisherige Gruppe, null = neue Gruppe
        GroupOptions $options,
        array $lang,
        Closure $nameTaken  # Prüft, ob es den Namen (string) schon gibt
    ): self
    {
        $text = fn(string $key) => is_string($post[$key] ?? null) ? $post[$key] : null;
        $choice = fn(string $key, array $allowed, mixed $default) => in_array($text($key), array_map('strval', $allowed), true) ? $text($key) : $default;

        $name = $text('name');
        $comment = trim($text('comment') ?? '') === '' ? null : $text('comment');
        $parentId = $choice('parent', array_keys($options->parents), null);
        $trash = $choice('trash', ['enabled'], 'disabled');
        $recoverable = $trash === 'enabled' ? $choice('recoverable', self::RECOVERABLE, null) : null;

        $valid = $choice('valid', ['limited'], 'permanent');
        $period = $valid === 'limited' ? Period::fromPost($post['validFrom'] ?? null, $post['validTill'] ?? null) : Period::none();

        $errors = self::check($name, $comment, $lang, $nameTaken);

        if( $valid === 'limited' && ( $error = $period->error() ) !== null ) {
            $errors[] = $lang['group']['error'][[
                Period::MISSING => 3,
                Period::WRONG_START => 4,
                Period::WRONG_END => 5,
                Period::WRONG_ORDER => 6
            ][$error]];
        }

        // Rolle: Eine stärkere als die eigene bleibt unverändert, sonst muss sie zur Auswahl stehen
        $roleId = $options->withRole && $options->roleLocked ? $group?->roleId : null;

        if( $options->withRole && !$options->roleLocked && !empty($post['role']) )
        {
            $roleId = $choice('role', array_keys($options->roles), null);

            if( $roleId === null ) {
                $errors[] = $lang['group']['error'][7];
            }
        }

        return new self(
            $options,
            $name,
            $comment,
            (int)$choice('itemsPerPage', self::ITEMS_PER_PAGE, 25),
            $choice('sort', self::SORT_FIELDS, 'id'),
            $choice('order', ['desc'], 'asc'),
            $choice('visibility', ['hidden'], 'visible'),
            (int)$parentId ?: null,
            $choice('status', ['active'], 'inactive'),
            $valid,
            $period,
            (int)$roleId ?: null,
            $trash,
            $recoverable === null ? null : (int)$recoverable,
            $errors
        );
    }

    public function withError(
        string $message
    ): self
    {
        return new self(...[...get_object_vars($this), 'errors' => [...$this->errors, $message]]);
    }

    // Würde die Gruppe mit diesen Angaben gerade als aktiv gelten?
    public function isActive(): bool
    {
        return Period::activeNow($this->status, $this->valid === 'limited', $this->period->start(), $this->period->end());
    }

    // Zu speichernde Spalten, ohne die Tiefe im Baum
    public function columns(): array
    {
        return [
            'parentId' => $this->parentId,
            'name' => $this->name,
            'comment' => $this->comment,
            'itemsPerPage' => $this->itemsPerPage,
            'sort' => $this->sort,
            'order' => $this->order,
            'visibility' => $this->visibility,
            'status' => $this->status,
            'valid' => $this->valid,
            'validFrom' => $this->period->start(),
            'validTill' => $this->period->end(),
            'trash' => $this->trash,
            'recoverable' => $this->recoverable
        ] + ( $this->options->withRole ? ['roleId' => $this->roleId] : [] );
    }

    private static function check(
        ?string $name,
        ?string $comment,
        array $lang,
        Closure $nameTaken
    ): array
    {
        $errors = [];
        $text = $lang['group']['error'];

        if( $name === null || trim($name) === '' ) {
            $errors[] = $text[1];
        } elseif( strlen($name) > 200 ) {
            $errors[] = sprintf($text[2], $lang['label']['name'], 200);
        } elseif( $nameTaken($name) ) {
            $errors[] = $text[8];
        }

        if( $comment !== null && strlen($comment) > 1000 ) {
            $errors[] = sprintf($text[2], $lang['label']['comment'], 1000);
        }

        return $errors;
    }
}
