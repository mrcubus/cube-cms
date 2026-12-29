<?php

namespace Cube\Template;

use Closure;
use Cube\TemplateFolder\TemplateFolder;
use Cube\TemplateFolder\TemplateFolderForm;

/* Inhalt der Maske eines Templates oder einer Abfrage, dazu die Meldungen nach einer Prüfung */

final class TemplateForm
{
    // Felder der Beiträge, nach denen eine Abfrage sortieren kann
    public const SORT_FIELDS = ['title', 'id', 'onlinedate', 'offlinedate', 'created', 'changed'];

    private const MAX_CODE = 500000;

    private function __construct(
        public readonly bool $isQuery,
        public readonly array $containers,   # Beitragsarten und Medienordner wie im Baum: [ID => ['title', 'depth', 'type']]
        public readonly array $folders,      # Ordner, in die sich der Eintrag verschieben lässt: [ID => ['title', 'depth']]
        public readonly ?int $folderId,      # null = neuer Eintrag, sein Ordner steht in der Adresse
        public readonly ?string $filename,
        public readonly ?string $label,
        public readonly ?string $comment,

        // Template
        public readonly string $code = '',
        public readonly ?string $cachetime = null,
        public readonly array $available = [],   # IDs aus $containers
        public readonly array $selectable = [],
        public readonly array $default = [],
        public readonly bool $dropCache = false,

        // Abfrage
        public readonly array $selected = [],    # IDs aus $containers
        public readonly string $sort = 'onlinedate',
        public readonly string $order = 'desc',

        public readonly bool $newVersion = false,
        public readonly array $errors = []       # Text oder ['html' => ...] mit einem Link
    ) {}

    // Neuer Eintrag mit den Vorgaben des Ordners
    public static function blank(
        bool $isQuery,
        TemplateFolder $folder,
        array $containers
    ): self
    {
        return new self($isQuery, $containers, [], null, null, null, null,
            cachetime: $folder->caching === 'enabled' && $folder->cachetime ? (string)$folder->cachetime : null
        );
    }

    public static function fromTemplate(
        Template $template,
        string $code,
        TemplateFolder $folder,
        array $containers,
        array $folders
    ): self
    {
        return new self(
            $template->isQuery,
            $containers,
            $folders,
            $template->folderId,
            $template->filename,
            $template->label,
            $template->comment,
            $code,
            $template->cachetime === null ? null : (string)$template->cachetime,
            $template->available,
            $template->selectable,
            $template->default,
            $folder->cachedropDefault === 'drop',
            $template->containers,
            $template->sort,
            $template->order,
            $folder->versionControlDefault === 'new'
        );
    }

    // Abgeschickte Angaben übernehmen und prüfen
    public static function fromPost(
        array $post,          # Angaben aus dem Formular (template[...])
        bool $isQuery,
        ?Template $template,  # Bisheriger Stand, null = neu
        TemplateFolder $folder,
        array $containers,
        array $folders,
        array $lang,
        Closure $taken        # Gibt zu einem Dateinamen (string) die Meldung zurück, wenn es ihn schon gibt, sonst null
    ): self
    {
        $text = fn(string $key) => is_string($post[$key] ?? null) ? $post[$key] : '';
        $ids = function(string $key) use ( $post, $containers ): array {
            $given = is_array($post[$key] ?? null) ? array_map('intval', array_filter($post[$key], 'is_scalar')) : [];
            return array_values(array_intersect(array_keys($containers), $given));
        };

        $filename = $text('filename');
        $label = trim($text('label'));
        $comment = trim($text('comment')) === '' ? null : $text('comment');
        $code = $isQuery ? '' : $text('code');
        $cachetime = !$isQuery && $folder->hasOwnCachetime() ? ltrim($text('cachetime'), '0') : '';

        // Verschieben nur in einen angebotenen Ordner, sonst bleibt der Eintrag, wo er ist
        $folderId = (int)$text('container');

        return new self(
            $isQuery,
            $containers,
            $folders,
            $template && isset($folders[$folderId]) ? $folderId : $template?->folderId,
            $filename,
            $label,
            $comment,
            $code,
            $cachetime === '' ? null : $cachetime,
            $isQuery ? [] : $ids('available'),
            $isQuery ? [] : $ids('selectable'),
            $isQuery ? [] : $ids('default'),
            $text('cachedrop') === '1',
            $isQuery ? $ids('containers') : [],
            in_array($text('sort'), self::SORT_FIELDS, true) ? $text('sort') : 'title',
            $text('order') === 'desc' ? 'desc' : 'asc',
            $text('newVersion') === '1',
            self::check($filename, $label, $comment ?? '', $code, $cachetime, $lang, $taken)
        );
    }

    public function withError(
        string $message
    ): self
    {
        return new self(...[...get_object_vars($this), 'errors' => [...$this->errors, $message]]);
    }

    // Zu speichernde Spalten ohne den Ordner. IDs stehen als Zahlen in der Datenbank, so suchen die Container danach.
    public function columns(): array
    {
        $json = fn(array $ids) => $ids ? json_encode($ids) : null;

        return [
            'filename' => $this->filename,
            'label' => $this->label,
            'comment' => $this->comment
        ] + ( $this->isQuery ? [
            'containers' => $json($this->selected),
            'sort' => $this->sort,
            'order' => $this->order
        ] : [
            'cachetime' => $this->cachetime === null ? null : (int)$this->cachetime,
            'available' => $json($this->available),
            'selectable' => $json($this->selectable),
            'default' => $json($this->default)
        ] );
    }

    private static function check(
        string $filename,
        string $label,
        string $comment,
        string $code,
        string $cachetime,
        array $lang,
        Closure $taken
    ): array
    {
        $errors = [];
        $text = $lang['template']['error'];
        $number = fn(int $value) => number_format($value, 0, $lang['decPoint'], $lang['thousandsSep']);

        if( $label === '' ) {
            $errors[] = $text[1];
        } elseif( strlen($label) > 200 ) {
            $errors[] = sprintf($text[2], $lang['label']['label'], 200);
        }

        if( $filename === '' ) {
            $errors[] = $text[3];
        } elseif( strlen($filename) > 200 ) {
            $errors[] = sprintf($text[2], $lang['label']['filename'], 200);
        } elseif( !preg_match('/^[a-z0-9_]+$/D', $filename) ) {
            $errors[] = $text[4];
        } elseif( ( $message = $taken($filename) ) !== null ) {
            $errors[] = $message;
        }

        if( strlen($comment) > 1000 ) {
            $errors[] = sprintf($text[2], $lang['label']['comment'], 1000);
        }

        if( $cachetime !== '' && !ctype_digit($cachetime) ) {
            $errors[] = $text[6];
        } elseif( (int)$cachetime > TemplateFolderForm::MAX_CACHETIME ) {
            $errors[] = sprintf($text[7], $number(TemplateFolderForm::MAX_CACHETIME));
        }

        if( strlen($code) > self::MAX_CODE ) {
            $errors[] = sprintf($text[8], $lang['label']['code'], $number(self::MAX_CODE));
        }

        return $errors;
    }
}
