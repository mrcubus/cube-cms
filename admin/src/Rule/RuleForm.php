<?php

namespace Cube\Rule;

use Closure;

/* Inhalt der Maske einer Regel, dazu die Meldungen nach einer Prüfung */

final class RuleForm
{
    private function __construct(
        public readonly array $containers,  # Beitragsarten und Medienordner wie im Baum: [ID => ['title', 'depth', 'type']]
        public readonly array $folders,     # Ordner, in die die Regel verschoben werden kann: [ID => ['title', 'depth']]
        public readonly ?string $name,
        public readonly ?string $function,
        public readonly ?string $comment,
        public readonly string $status,
        public readonly array $available,   # IDs aus $containers
        public readonly ?int $folderId,     # null = neue Regel, ihr Ordner steht in der Adresse
        public readonly array $errors = []
    ) {}

    // Neue Regel mit den Vorgaben
    public static function blank(
        array $containers
    ): self
    {
        return new self($containers, [], null, null, null, 'inactive', [], null);
    }

    public static function fromRule(
        Rule $rule,
        array $containers,
        array $folders
    ): self
    {
        return new self($containers, $folders, $rule->name, $rule->function, $rule->comment, $rule->status, $rule->available, $rule->folderId);
    }

    // Abgeschickte Angaben übernehmen und prüfen
    public static function fromPost(
        array $post,        # Angaben aus dem Formular (rule[...])
        ?Rule $rule,        # Bisherige Regel, null = neue Regel
        array $containers,
        array $folders,
        array $lang,
        Closure $nameTaken  # Prüft, ob es den Namen (string) schon gibt
    ): self
    {
        $text = fn(string $key) => is_string($post[$key] ?? null) ? $post[$key] : '';

        $name = trim($text('name'));
        $function = $text('function');
        $comment = trim($text('comment'));
        $available = is_array($post['available'] ?? null) ? array_map('intval', array_filter($post['available'], 'is_scalar')) : [];

        // Verschieben nur in einen angebotenen Ordner, sonst bleibt die Regel, wo sie ist
        $folderId = (int)$text('container');

        return new self(
            $containers,
            $folders,
            $name,
            $function,
            $comment === '' ? null : $comment,
            $text('status') === 'active' ? 'active' : 'inactive',
            array_values(array_intersect(array_keys($containers), $available)),
            $rule && isset($folders[$folderId]) ? $folderId : $rule?->folderId,
            self::check($name, $function, $comment, $lang, $nameTaken)
        );
    }

    public function withError(
        string $message
    ): self
    {
        return new self(...[...get_object_vars($this), 'errors' => [...$this->errors, $message]]);
    }

    // Zu speichernde Spalten ohne den Ordner. IDs stehen als Zahlen in der Datenbank, so sucht die Zuweisung danach.
    public function columns(): array
    {
        return [
            'name' => $this->name,
            'function' => $this->function,
            'comment' => $this->comment,
            'status' => $this->status,
            'available' => $this->available ? json_encode($this->available) : null
        ];
    }

    private static function check(
        string $name,
        string $function,
        string $comment,
        array $lang,
        Closure $nameTaken
    ): array
    {
        $errors = [];
        $text = $lang['rule']['error'];

        if( $name === '' ) {
            $errors[] = $text[1];
        } elseif( strlen($name) > 200 ) {
            $errors[] = sprintf($text[2], $lang['label']['name'], 200);
        } elseif( $nameTaken($name) ) {
            $errors[] = $text[3];
        }

        // Der Name der Funktion ist auch der Name der Datei. Mit "cb" beginnen die Funktionen des CMS.
        if( $function === '' ) {
            $errors[] = $text[4];
        } elseif( strlen($function) > 200 ) {
            $errors[] = sprintf($text[2], $lang['label']['function'], 200);
        } elseif( !preg_match('/^\w+$/D', $function) ) {
            $errors[] = $text[6];
        } elseif( strtolower(substr($function, 0, 2)) === 'cb' ) {
            $errors[] = $text[7];
        }

        if( strlen($comment) > 1000 ) {
            $errors[] = sprintf($text[2], $lang['label']['comment'], 1000);
        }

        return $errors;
    }
}
