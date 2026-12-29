<?php

namespace Cube\Container;

/* Inhalt der Maske eines Containers, dazu die Meldungen nach einer Prüfung */

final class ContainerForm
{
    // Erlaubte Vorgaben für die Übersicht der Beiträge
    public const ITEMS_PER_PAGE = [10, 25, 50, 100];
    public const SORT_FIELDS = ['changed', 'changedBy', 'created', 'createdBy', 'id', 'title'];

    public const CACHEDROP = ['forced', 'optional'];
    public const VERSION_CONTROL = ['disabled', 'forced', 'optional'];
    public const MAX_VERSIONS = [10, 25, 50, 100];

    // Tage bis zum endgültigen Löschen aus dem Papierkorb
    public const RECOVERABLE = [1, 7, 15, 30, 365];

    private function __construct(
        public readonly ContainerChoices $choices,
        public readonly ?string $name,
        public readonly ?string $comment,
        public readonly ?string $icon,
        public readonly ?int $itemsPerPage,
        public readonly ?string $sort,
        public readonly ?string $order,
        public readonly ?string $visibility,
        public readonly ?int $parentId,
        public readonly ?int $defaultWorkflow,
        public readonly ?int $defaultTemplate,
        public readonly bool $checkout,
        public readonly ?string $cachedrop,
        public readonly array $export,
        public readonly string $versionControl,
        public readonly string $versionControlDefault,
        public readonly int $maxVersions,
        public readonly ?string $trash,
        public readonly ?int $recoverable,
        public readonly array $errors = []
    ) {}

    // Neuer Container mit den Vorgaben
    public static function blank(
        ContainerChoices $choices
    ): self
    {
        return new self($choices, null, null, null, 25, 'changed', 'desc', 'hidden', null, null, null, false, null, [], 'disabled', 'keep', 10, 'disabled', 30);
    }

    public static function fromContainer(
        Container $container,
        ContainerChoices $choices
    ): self
    {
        return new self(
            $choices,
            $container->name,
            $container->comment,
            $container->icon,
            $container->itemsPerPage,
            $container->sort,
            $container->order,
            $container->visibility,
            $container->parentId,
            $container->defaultWorkflow,
            $container->defaultTemplate,
            $container->checkout,
            $container->cachedrop,
            $container->export,
            $container->versionControl,
            $container->versionControlDefault,
            $container->maxVersions,
            $container->trash,
            $container->recoverable
        );
    }

    // Abgeschickte Angaben übernehmen und prüfen. Unerlaubte Werte einer Auswahl werden durch den Standard ersetzt.
    public static function fromPost(
        array $post,  # Angaben aus dem Formular (contentContainer[...] oder mediaContainer[...])
        ContainerChoices $choices,
        ContainerType $type,
        array $lang
    ): self
    {
        require_once __DIR__ .'/../../function/function.cbExportFormats.php';

        $text = fn(string $key) => is_string($post[$key] ?? null) ? $post[$key] : null;
        $choice = fn(string $key, array $allowed, mixed $default) => in_array($text($key), array_map('strval', $allowed), true) ? $text($key) : $default;
        $id = fn(string $key, array $allowed) => (int)$choice($key, array_keys($allowed), null) ?: null;

        $name = $text('name');
        $comment = trim($text('comment') ?? '') === '' ? null : $text('comment');
        $trash = $choice('trash', ['enabled'], 'disabled');
        $recoverable = $trash === 'enabled' ? $choice('recoverable', self::RECOVERABLE, null) : null;
        $export = array_filter(is_array($post['export'] ?? null) ? $post['export'] : [], 'is_string');

        return new self(
            $choices,
            $name,
            $comment,
            $choice('icon', array_keys($choices->icons), null),
            (int)$choice('itemsPerPage', self::ITEMS_PER_PAGE, 25),
            $choice('sort', self::SORT_FIELDS, 'id'),
            $choice('order', ['desc'], 'asc'),
            $choice('visibility', ['hidden'], 'visible'),
            $id('parent', $choices->parents),
            $id('defaultWorkflow', $choices->workflows),
            $id('defaultTemplate', $choices->templates),
            // Medien-Ordner haben Datei-Uploads, die eine Arbeitskopie noch nicht zwischenspeichern kann
            $type === ContainerType::Content && $text('checkout') === '1',
            $choice('cachedrop', self::CACHEDROP, null),
            array_values(array_intersect(array_keys(cbExportFormats()), $export)),
            $choice('versionControl', self::VERSION_CONTROL, 'disabled'),
            $choice('versionControlDefault', ['new'], 'keep'),
            (int)$choice('maxVersions', self::MAX_VERSIONS, 10),
            $trash,
            $recoverable === null ? null : (int)$recoverable,
            self::check($name, $comment, $type, $lang)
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
            'icon' => $this->icon,
            'itemsPerPage' => $this->itemsPerPage,
            'sort' => $this->sort,
            'order' => $this->order,
            'visibility' => $this->visibility,
            'defaultWorkflow' => $this->defaultWorkflow,
            'defaultTemplate' => $this->defaultTemplate,
            'checkout' => $this->checkout ? 1 : null,
            'cachedrop' => $this->cachedrop,
            'export' => $this->export ? implode(',', $this->export) : null,
            'versionControl' => $this->versionControl,
            'versionControlDefault' => $this->versionControlDefault,
            'maxVersions' => $this->maxVersions,
            'trash' => $this->trash,
            'recoverable' => $this->recoverable
        ];
    }

    // Mehrere Container dürfen gleich heißen, z.B. in verschiedenen Ordnern
    private static function check(
        ?string $name,
        ?string $comment,
        ContainerType $type,
        array $lang
    ): array
    {
        $errors = [];
        $text = $lang[$type->key()]['error'];

        if( $name === null || trim($name) === '' ) {
            $errors[] = $text[1];
        } elseif( mb_strlen($name) > 200 ) {
            $errors[] = sprintf($text[2], $lang['label']['name'], 200);
        }

        if( $comment !== null && mb_strlen($comment) > 1000 ) {
            $errors[] = sprintf($text[2], $lang['label']['comment'], 1000);
        }

        return $errors;
    }
}
