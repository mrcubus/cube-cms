<?php

namespace Cube\Http;

/* Aufruf einer Seite: Angaben aus der URL und aus einem Formular */

final class Request
{
    public readonly ?string $action;

    // ID aus der URL, null = keine
    public readonly ?int $id;

    public function __construct(
        public readonly array $param,  # Geprüfte URL-Parameter ($param aus ini.php)
        private readonly array $post,       # $_POST
        private readonly array $files = [],  # $_FILES
        private readonly array $query = [],  # $_GET, ungeprüft
        private readonly bool $isPost = false
    )
    {
        $this->action = ( $param['action'] ?? null ) ?: null;
        $this->id = isset($param['id']) ? (int)$param['id'] : null;
    }

    // Freier Text aus der URL, den ini.php nicht prüft (z.B. ein Suchbegriff), null = fehlt oder ist kein Text
    public function query(
        string $key
    ): ?string
    {
        $value = $this->query[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    // Wurde das Formular der Seite abgeschickt?
    public function isSubmitted(): bool
    {
        return isset($this->post['submitForm']);
    }

    // Ein Formular kam an, aber ohne sein letztes Feld "submitForm": Es war größer als post_max_size (dann ist $_POST leer) oder
    // hatte mehr Felder als max_input_vars. Meldung dazu: UploadLimit::lost()
    public function isIncomplete(): bool
    {
        return $this->isPost && !$this->isSubmitted();
    }

    public function post(
        string $key
    ): mixed
    {
        return $this->post[$key] ?? null;
    }

    // Eingabe als Text, leer = fehlt oder ist kein Text (z.B. email[]=...)
    public function text(
        string $key
    ): string
    {
        $value = $this->post($key);

        return is_string($value) ? $value : '';
    }

    // Felder eines Formulars, z.B. alle role[...]
    public function postArray(
        string $key
    ): array
    {
        return is_array($this->post($key)) ? $this->post($key) : [];
    }

    // Alle Dateien eines Formulars, z.B. content[...], aufgebaut wie $_FILES['content']
    public function files(
        string $key
    ): array
    {
        return is_array($this->files[$key] ?? null) ? $this->files[$key] : [];
    }

    // Hochgeladene Datei eines Formulars, z.B. field[watermarkFile], null = keine
    // Rückgabe: ['name' => ..., 'tmp_name' => ..., 'size' => ...]
    public function file(
        string $key,
        string $name
    ): ?array
    {
        $file = array_map(
            fn($part) => is_array($part) ? $part[$name] ?? null : null,
            $this->files($key)
        );

        return !empty($file['size']) && is_string($file['name'] ?? null) ? $file : null;
    }

    // ID aus dem Formular, null = fehlt oder besteht nicht nur aus Ziffern
    public function postId(
        string $key = 'id'
    ): ?int
    {
        $id = $this->post($key);

        return is_string($id) && ctype_digit($id) ? (int)$id : null;
    }
}
