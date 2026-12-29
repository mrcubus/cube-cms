<?php

namespace Cube\Post;

use cbSaveException;

/* Datei eines Upload-Felds speichern: neu hochladen, bearbeiten oder löschen */

// Läuft innerhalb der Transaktion von cbPostSave(). Neue Dateien werden sofort angelegt und bei einem Fehler wieder
// entfernt, alte erst gelöscht, wenn alles gespeichert ist (siehe function.cbTransaction.php).
//
// Geänderte Zeilen der Content-Tabelle schreibt cbPostSave(), sie stehen danach in $rows.
final class PostFile
{
    // Spalten, die zu einer Datei gehören
    private const EMPTY = ['content' => null, 'hash' => null, 'focus' => null, 'filesize' => null, 'width' => null, 'height' => null];

    public array $rows = ['insert' => [], 'update' => []];

    private readonly int $fieldId;
    private readonly ?array $old;       # Bisherige Zeile des Felds, null = gibt es noch nicht
    private readonly ?string $oldPath;  # Bisherige Datei laut Datenbank

    public function __construct(
        private readonly array $post,               # ['clientId', 'containerId', 'postId']
        private readonly array $field,              # Einstellungen des Felds
        private readonly array $existing,           # Bisherige Zeilen des Beitrags, auch die der Vorschaubilder: [Feld-ID => Zeile]
        private readonly PostThumbnails $thumbnails
    )
    {
        $this->fieldId = (int)$field['id'];
        $this->old = $existing[$this->fieldId] ?? null;
        $this->oldPath = $this->old['content'] ?? null;
    }

    // $input: ['content' => Eintrag aus $_FILES, 'rename', 'rebuild', 'newPath', 'focus', 'delete'], siehe UploadValidator
    //
    // Rückgabe: ['filesize', 'width', 'height'], wenn es eine andere oder keine Datei mehr gibt, sonst null
    public function save(
        array $input
    ): ?array
    {
        $upload = $input['content'] ?? null;

        // Gesperrte Dateien nie speichern, auch wenn die Validierung umgangen wurde
        if( isset($upload['tmp_name']) && is_uploaded_file($upload['tmp_name']) && cbUploadFilename($upload['name'])['allowed'] ) {
            return $this->create($upload);
        }

        if( $this->old === null ) {
            $this->write($this->field, []);
            return null;
        }

        if( $this->oldPath === null ) {
            return null;
        }

        // Geht auch, wenn die Datei auf dem Server fehlt
        if( !empty($input['delete']) ) {
            return $this->delete();
        }

        if( is_file(C_MEDIA_PATH . $this->oldPath) ) {
            $this->edit($input);
        }

        return null;
    }

    private function create(
        array $upload  # Eintrag aus $_FILES, bei einer PDF zusätzlich 'pdfPreview'
    ): array
    {
        // Bereinigter Name (keine Punkte, keine Windows-Sonderfälle)
        $name = cbUploadFilename($upload['name']);
        $path = $this->directory() . $name['basename'];

        include_once C_BACKEND_PATH .'function/function.cbImageSize.php';

        // false = keine Grafikdatei. Bei sehr kleinen Dateien meldet PHP zusätzlich einen Lesefehler.
        $dimensions = @cbImageSize($upload['tmp_name']);

        $size = [
            'filesize' => filesize($upload['tmp_name']),
            'width' => $dimensions[0] ?? null,
            'height' => $dimensions[1] ?? null
        ];

        // Am Hashwert erkennt die Prüfung auf Einzigartigkeit gleiche Dateien
        $hash = hash_file('sha256', $upload['tmp_name']);

        cbFileBeforeWrite($path);

        if( !move_uploaded_file($upload['tmp_name'], C_MEDIA_PATH . $path) ) {
            throw new cbSaveException('PostFile: Datei konnte nicht gespeichert werden: '. $path);
        }

        cbFileDeleteLater($this->oldPath);

        // Der bisherige Fokuspunkt gehört zum alten Bild
        $this->write($this->field, ['content' => $path, 'hash' => $hash] + $size + self::EMPTY);

        $preview = $dimensions === false && $name['extension'] === 'pdf' ? $this->pdfPreview($upload, $name['filename']) : null;

        try {
            $this->replaceThumbnails($dimensions === false ? $preview : C_MEDIA_PATH . $path, $preview !== null);
        } finally {
            // Temporäres Vorschaubild samt Verzeichnis entfernen
            if( $preview !== null ) {
                @unlink($preview);
                @rmdir(dirname($preview));
            }
        }

        return $size;
    }

    // Vorschaubild der ersten Seite einer PDF, das der Browser mitschickt. Rückgabe: Pfad oder null
    private function pdfPreview(
        array $upload,
        string $filename
    ): ?string
    {
        if( !isset($upload['pdfPreview']) ) {
            return null;
        }

        include_once C_BACKEND_PATH .'function/function.cbPdfPreviewSource.php';

        return cbPdfPreviewSource($upload['pdfPreview'], $filename);
    }

    // Vorschaubilder der bisherigen Datei entfernen und neue erzeugen
    private function replaceThumbnails(
        ?string $source,  # Vollständiger Pfad des Ausgangsbilds, null = keine neuen
        bool $isPdf       # Von einer PDF gibt es nur das Bild für die Übersicht
    ): void
    {
        $fields = $this->thumbnails->fields($this->post, $this->fieldId);
        $wanted = $source === null ? [] : array_filter($fields, fn(array $field) => !$isPdf || $field['fieldname'] === 'preview');
        $created = $this->thumbnails->create($this->post, array_map(fn(array $field) => ['currentPath' => null] + $field, $wanted), $source);

        foreach( $fields as $id => $field )
        {
            cbFileDeleteLater($field['currentPath']);

            if( isset($created[$id]) || isset($this->existing[$id]) ) {
                $this->write($field, ( $created[$id] ?? [] ) + self::EMPTY);
            }
        }
    }

    private function edit(
        array $input
    ): void
    {
        include_once C_BACKEND_PATH .'function/function.cbImageSize.php';

        $path = $this->rename($input['rename'] ?? null);
        $focus = ( $input['focus'] ?? null ) ?: null;
        $newPath = !empty($input['newPath']);

        if( !empty($input['rebuild']) && @cbImageSize(C_MEDIA_PATH . $path) !== false ) {
            $this->rebuildThumbnails(C_MEDIA_PATH . $path, $focus, $newPath);
        }

        // Neues Verzeichnis, damit die bisherige Adresse nicht mehr gilt
        if( $newPath ) {
            $moved = $this->directory() . basename($path);
            cbFileMove($path, $moved);
            $path = $moved;
        }

        $this->writeChanges($this->field, ['content' => $path, 'focus' => $focus]);
    }

    // Rückgabe: neuer Pfad. Das Original wird erst nach dem Speichern gelöscht.
    private function rename(
        ?string $name
    ): string
    {
        $file = pathinfo($this->oldPath);

        if( $name === null || $name === $file['filename'] ) {
            return $this->oldPath;
        }

        $path = $file['dirname'] .'/'. cbCleanString($name) . ( isset($file['extension']) ? '.'. $file['extension'] : '' );
        cbFileMove($this->oldPath, $path);

        return $path;
    }

    private function rebuildThumbnails(
        string $source,
        ?string $focus,
        bool $newPath
    ): void
    {
        $fields = $this->thumbnails->fields($this->post, $this->fieldId);

        foreach( $this->thumbnails->create($this->post, $fields, $source, $focus, $newPath) as $id => $values ) {
            $this->writeChanges($fields[$id], $values);
        }
    }

    private function delete(): array
    {
        cbFileDeleteLater($this->oldPath);
        $this->write($this->field, self::EMPTY);
        $this->replaceThumbnails(null, false);

        return ['filesize' => null, 'width' => null, 'height' => null];
    }

    // Zeile nur schreiben, wenn sich etwas ändert
    private function writeChanges(
        array $field,
        array $values
    ): void
    {
        $old = $this->existing[$field['id']] ?? null;
        $changed = $old === null ? $values : array_diff_assoc($values, $old);

        if( $changed ) {
            $this->write($field, $changed);
        }
    }

    private function write(
        array $field,  # Upload-Feld oder Feld eines Vorschaubilds
        array $values
    ): void
    {
        cbPostSaveField($this->rows['insert'], $this->rows['update'], isset($this->existing[$field['id']]), $this->post, $field['id'], $field['fieldname'], $field['type'], $values);
    }

    // Verzeichnis anlegen. Rückgabe: Pfad mit / am Ende. Durch den zufälligen Namen lassen sich Adressen nicht erraten.
    private function directory(): string
    {
        $directory = $this->post['clientId'] .'/'. $this->post['postId'] .'/'. $this->fieldId .'/'. bin2hex(random_bytes(5)) .'/';

        if( !mkdir(C_MEDIA_PATH . $directory, 0755, true) ) {
            throw new cbSaveException('PostFile: Verzeichnis konnte nicht angelegt werden: '. $directory);
        }

        return $directory;
    }
}