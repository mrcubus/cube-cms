<?php

namespace Cube\TemplateFolder;

use Closure;

/* Inhalt der Maske eines Ordners für Templates, dazu die Meldungen nach einer Prüfung */

final class TemplateFolderForm
{
    // Erlaubte Vorgaben für die Übersicht der Templates
    public const ITEMS_PER_PAGE = [10, 25, 50, 100];
    public const SORT_FIELDS = ['changed', 'changedBy', 'created', 'createdBy', 'filename', 'id', 'label'];

    // Tage bis zum endgültigen Löschen aus dem Papierkorb
    public const RECOVERABLE = [1, 7, 15, 30, 365];

    public const VERSION_CONTROL = ['disabled', 'forced', 'optional'];
    public const MAX_VERSIONS = [10, 25, 50, 100];

    // Längste Cache-Dauer in Minuten (= 1 Jahr)
    public const MAX_CACHETIME = 525600;
    public const CACHEDROP = ['disabled', 'forced', 'optional'];

    private function __construct(
        public readonly array $parents,  # Mögliche Eltern-Ordner wie im Baum: [ID => ['title' => ..., 'depth' => ...]]
        public readonly ?string $name,
        public readonly ?string $comment,
        public readonly ?int $itemsPerPage,
        public readonly ?string $sort,
        public readonly ?string $order,
        public readonly ?string $visibility,
        public readonly ?int $parentId,
        public readonly string $versionControl,
        public readonly string $versionControlDefault,
        public readonly int $maxVersions,
        public readonly string $caching,
        public readonly ?int $cachetime,
        public readonly bool $cacheChange,
        public readonly string $cachedrop,
        public readonly string $cachedropDefault,
        public readonly ?string $trash,
        public readonly ?int $recoverable,
        public readonly array $errors = []
    ) {}

    // Neuer Ordner mit den Vorgaben
    public static function blank(
        array $parents
    ): self
    {
        return new self($parents, null, null, 25, 'filename', 'asc', 'hidden', null, 'disabled', 'keep', 10, 'disabled', null, true, 'forced', 'drop', 'disabled', 30);
    }

    public static function fromFolder(
        TemplateFolder $folder,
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
            $folder->versionControl,
            $folder->versionControlDefault,
            $folder->maxVersions,
            $folder->caching,
            $folder->cachetime,
            $folder->cacheChange,
            $folder->cachedrop,
            $folder->cachedropDefault,
            $folder->trash,
            $folder->recoverable
        );
    }

    // Abgeschickte Angaben übernehmen und prüfen. Unerlaubte Werte einer Auswahl werden durch den Standard ersetzt.
    public static function fromPost(
        array $post,        # Angaben aus dem Formular (templateContainer[...])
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

        // Alles andere als eine Zahl größer 0 heißt: keine Cache-Dauer
        $cachetime = ctype_digit($text('cachetime') ?? '') ? (int)$text('cachetime') : 0;

        return new self(
            $parents,
            $name,
            $comment,
            (int)$choice('itemsPerPage', self::ITEMS_PER_PAGE, 25),
            $choice('sort', self::SORT_FIELDS, 'id'),
            $choice('order', ['desc'], 'asc'),
            $choice('visibility', ['hidden'], 'visible'),
            (int)$choice('parent', array_keys($parents), null) ?: null,
            $choice('versionControl', self::VERSION_CONTROL, 'disabled'),
            $choice('versionControlDefault', ['new'], 'keep'),
            (int)$choice('maxVersions', self::MAX_VERSIONS, 10),
            $choice('caching', ['enabled'], 'disabled'),
            $cachetime ?: null,
            $text('cacheChange') === '1',
            $choice('cachedrop', self::CACHEDROP, 'disabled'),
            $choice('cachedropDefault', ['keep'], 'drop'),
            $trash,
            $recoverable === null ? null : (int)$recoverable,
            self::check($name, $comment, $cachetime, $lang, $nameTaken)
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
            'versionControl' => $this->versionControl,
            'versionControlDefault' => $this->versionControlDefault,
            'maxVersions' => $this->maxVersions,
            'caching' => $this->caching,
            'cachetime' => $this->cachetime,
            'cacheChange' => $this->cacheChange ? 1 : null,
            'cachedrop' => $this->cachedrop,
            'cachedropDefault' => $this->cachedropDefault,
            'trash' => $this->trash,
            'recoverable' => $this->recoverable
        ];
    }

    private static function check(
        ?string $name,
        ?string $comment,
        int $cachetime,
        array $lang,
        Closure $nameTaken
    ): array
    {
        $errors = [];
        $text = $lang['templateContainer']['error'];

        if( $name === null || trim($name) === '' ) {
            $errors[] = $text[1];
        } elseif( mb_strlen($name) > 200 ) {
            $errors[] = sprintf($text[2], $lang['label']['name'], 200);
        } elseif( $nameTaken($name) ) {
            $errors[] = $text[4];
        }

        if( $comment !== null && mb_strlen($comment) > 1000 ) {
            $errors[] = sprintf($text[2], $lang['label']['comment'], 1000);
        }

        if( $cachetime > self::MAX_CACHETIME ) {
            $errors[] = sprintf($text[3], number_format(self::MAX_CACHETIME, 0, $lang['decPoint'], $lang['thousandsSep']));
        }

        return $errors;
    }
}
