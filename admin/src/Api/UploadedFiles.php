<?php

namespace Cube\Api;

/* Dateien, die mit einem Aufruf der API kommen: files[Feld-ID], in Absätzen files[Feld-ID][Absatz][Feld-ID] */

// PHP nimmt Dateien nur bei POST mit "multipart/form-data" an. Geprüft und gespeichert werden sie wie im Backend, dafür
// bringt forPost() sie in dieselbe Form wie das Formular.
final class UploadedFiles
{
    private const KEYS = ['name', 'full_path', 'type', 'tmp_name', 'error', 'size'];

    private readonly array $files;

    public function __construct(
        array $files  # $_FILES
    )
    {
        if( array_diff_key($files, ['files' => 1]) || ( $files && !is_array($files['files']['tmp_name']) ) ) {
            throw new RequestError('Files must be sent as files[<field ID>]');
        }

        $this->files = $files['files'] ?? [];
    }

    // Aufbau wie bei der Bearbeiten-Maske: [Angabe => [Post-ID => [Feld-ID => ['file' => Wert]]]]
    public function forPost(
        int|string $postId
    ): array
    {
        $result = [];

        foreach( $this->files ? self::KEYS : [] as $key ) {
            $result[$key] = [$postId => self::wrap($this->files[$key])];
        }

        return $result;
    }

    // IDs der Felder des Beitrags, zu denen Dateien kamen
    public function fieldIds(): array
    {
        return array_keys($this->files['tmp_name'] ?? []);
    }

    // Jede Datei muss zu einem Upload-Feld gehören, das bearbeitet werden darf. Sonst ginge sie ohne Meldung verloren.
    public function assertUsed(
        array $data  # Geprüfte Felder des Beitrags: [Feld-ID => ['type', 'content', ...]]
    ): void
    {
        self::check($this->files['tmp_name'] ?? [], $data, 'files');
    }

    private static function check(
        array $files,
        array $data,
        string $path
    ): void
    {
        foreach( $files as $fieldId => $file )
        {
            $field = $data[$fieldId] ?? null;
            $fieldPath = "{$path}[$fieldId]";

            if( !is_array($file) )
            {
                if( ( $field['type'] ?? null ) !== 'upload' ) {
                    throw new RequestError("$fieldPath is not an editable upload field");
                }
                continue;
            }

            foreach( $file as $paragraphId => $fields )
            {
                $paragraph = is_array($field['content'] ?? null) && ( $field['mode'] ?? null ) === 'embed' ? $field['content'][$paragraphId] ?? null : null;

                if( !is_array($fields) || !is_array($paragraph) ) {
                    throw new RequestError("{$fieldPath}[$paragraphId] does not belong to a paragraph in \"data\"");
                }
                self::check($fields, $paragraph, "{$fieldPath}[$paragraphId]");
            }
        }
    }

    private static function wrap(
        array $values
    ): array
    {
        return array_map(fn(mixed $value) => is_array($value) ? self::wrap($value) : ['file' => $value], $values);
    }
}
