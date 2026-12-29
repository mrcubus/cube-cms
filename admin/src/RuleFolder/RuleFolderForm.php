<?php

namespace Cube\RuleFolder;

use Closure;

/* Inhalt der Maske eines Ordners für Regeln, dazu die Meldungen nach einer Prüfung */

final class RuleFolderForm
{
    // Erlaubte Vorgaben für die Übersicht der Regeln
    public const ITEMS_PER_PAGE = [10, 25, 50, 100];
    public const SORT_FIELDS = ['changed', 'changedBy', 'created', 'createdBy', 'id', 'name'];

    // Tage bis zum endgültigen Löschen aus dem Papierkorb
    public const RECOVERABLE = [1, 7, 15, 30, 365];

    private function __construct(
        public readonly array $parents,  # Mögliche Eltern-Ordner wie im Baum: [ID => ['title' => ..., 'depth' => ...]]
        public readonly ?string $name,
        public readonly ?string $comment,
        public readonly ?int $itemsPerPage,
        public readonly ?string $sort,
        public readonly ?string $order,
        public readonly ?string $visibility,
        public readonly ?int $parentId,
        public readonly ?string $trash,
        public readonly ?int $recoverable,
        public readonly array $errors = []
    ) {}

    // Neuer Ordner mit den Vorgaben
    public static function blank(
        array $parents
    ): self
    {
        return new self($parents, null, null, 25, 'name', 'asc', 'hidden', null, 'disabled', 30);
    }

    public static function fromFolder(
        RuleFolder $folder,
        array $parents
    ): self
    {
        return new self(
            $parents,
            $folder->name,
            $folder->comment,
            $folder->itemsPerPage,
            $folder->sort,
            $folder->order,
            $folder->visibility,
            $folder->parentId,
            $folder->trash,
            $folder->recoverable
        );
    }

    // Abgeschickte Angaben übernehmen und prüfen. Unerlaubte Werte einer Auswahl werden durch den Standard ersetzt.
    public static function fromPost(
        array $post,        # Angaben aus dem Formular (ruleContainer[...])
        array $parents,
        array $lang,
        Closure $nameTaken  # Prüft, ob es den Namen (string) schon gibt
    ): self
    {
        $text = fn(string $key) => is_string($post[$key] ?? null) ? $post[$key] : null;
        $choice = fn(string $key, array $allowed, mixed $default) => in_array($text($key), array_map('strval', $allowed), true) ? $text($key) : $default;

        $name = $text('name');
        $comment = trim($text('comment') ?? '') === '' ? null : $text('comment');
        $trash = $choice('trash', ['enabled'], 'disabled');
        $recoverable = $trash === 'enabled' ? $choice('recoverable', self::RECOVERABLE, null) : null;

        return new self(
            $parents,
            $name,
            $comment,
            (int)$choice('itemsPerPage', self::ITEMS_PER_PAGE, 25),
            $choice('sort', self::SORT_FIELDS, 'id'),
            $choice('order', ['desc'], 'asc'),
            $choice('visibility', ['hidden'], 'visible'),
            (int)$choice('parent', array_keys($parents), null) ?: null,
            $trash,
            $recoverable === null ? null : (int)$recoverable,
            self::check($name, $comment, $lang, $nameTaken)
        );
    }

    public function withError(
        string $message
    ): self
    {
        return new self(...[...get_object_vars($this), 'errors' => [...$this->errors, $message]]);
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
            'trash' => $this->trash,
            'recoverable' => $this->recoverable
        ];
    }

    private static function check(
        ?string $name,
        ?string $comment,
        array $lang,
        Closure $nameTaken
    ): array
    {
        $errors = [];
        $text = $lang['ruleContainer']['error'];

        if( $name === null || trim($name) === '' ) {
            $errors[] = $text[1];
        } elseif( strlen($name) > 200 ) {
            $errors[] = sprintf($text[2], $lang['label']['name'], 200);
        } elseif( $nameTaken($name) ) {
            $errors[] = $text[3];
        }

        if( $comment !== null && strlen($comment) > 1000 ) {
            $errors[] = sprintf($text[2], $lang['label']['comment'], 1000);
        }

        return $errors;
    }
}
