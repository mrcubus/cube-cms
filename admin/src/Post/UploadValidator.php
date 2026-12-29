<?php

namespace Cube\Post;

use Cube\Http\UploadLimit;

/* Eingaben eines Upload-Felds prüfen: neue Datei oder Änderungen an der bisherigen */

// Aufgerufen von cbValidateFieldUpload(). Gespeichert wird mit PostFile.
final class UploadValidator
{
    private const MAX_NAME = 200;  # Längster Dateiname ohne Endung

    public function __construct(
        private readonly array $context,       # Siehe cbValidateField()
        private readonly array $field,         # Einstellungen des Felds
        private readonly ?string $currentFile  # Bisherige Datei laut Datenbank
    )
    {
    }

    // Rückgabe: siehe cbValidateField()
    public function validate(
        mixed $input,    # ['rename', 'rebuild', 'newPath', 'focus', 'delete']
        ?array $upload,  # Hochgeladene Datei
        int $status      # UPLOAD_ERR_... der ausgewählten Datei
    ): array
    {
        if( $upload ) {
            return ['content' => $upload] + ( $this->fileError($upload) ?? [] );
        }

        $input = is_array($input) ? $input : [];
        $flags = $this->flags($input);

        $error = $this->failed($status);
        if( !$error && $this->field['notEmpty'] == 1 && ( $this->currentFile === null || isset($flags['delete']) ) ) {
            $error = $this->error(44, 7);
        }

        // Das Formular zeigt weiterhin die bisherige Datei
        if( $error ) {
            return ['content' => $this->currentFile] + $error + ( $this->currentFile === null ? [] : $flags );
        }

        return ['content' => null] + $this->rename($input['rename'] ?? null) + $flags + ['focus' => $this->focus($input['focus'] ?? null)];
    }

    // Die Datei kam nicht an, z.B. weil sie größer ist, als der Server erlaubt
    private function failed(
        int $status
    ): ?array
    {
        if( $status === UPLOAD_ERR_OK || $status === UPLOAD_ERR_NO_FILE ) {
            return null;
        }

        if( $status === UPLOAD_ERR_INI_SIZE ) {
            return $this->error(61, 22, UploadLimit::text(UploadLimit::file(), $this->context['lang']));
        }

        error_log("UploadValidator: Upload fehlgeschlagen, Fehlercode $status (Feld ". $this->field['id'] .')');

        return $this->error(62, 51);
    }

    // Gemeldet wird nur ein Fehler, der wichtigste steht vorn
    private function fileError(
        array $upload
    ): ?array
    {
        include_once C_BACKEND_PATH .'function/function.cbUploadFilename.php';
        $name = cbUploadFilename($upload['name']);
        $extension = strtoupper($name['extension']);

        // Gesperrte Dateien, unabhängig von den Einstellungen des Felds
        if( !$name['allowed'] ) {
            return $this->error(59, 48, $extension === '' ? '–' : $extension);
        }

        return $this->dimensionError($upload['tmp_name'])
            ?? $this->sizeError($upload['size'])
            ?? $this->uniqueError($upload)
            ?? ( strlen($name['filename']) > self::MAX_NAME ? $this->error(48, 39, self::MAX_NAME) : null )
            ?? $this->typeError($name['extension']);
    }

    // Breite und Höhe, nur bei Grafikdateien
    private function dimensionError(
        string $path
    ): ?array
    {
        include_once C_BACKEND_PATH .'function/function.cbImageSize.php';

        // Bei sehr kleinen Dateien meldet PHP zusätzlich einen Lesefehler
        $dimensions = @cbImageSize($path);

        if( $dimensions === false ) {
            return null;
        }

        [$width, $height] = $dimensions;

        return $this->rangeError($width, 'widthMin', 'widthMax', [49, 23], [50, 24])
            ?? $this->rangeError($height, 'heightMin', 'heightMax', [51, 25], [52, 26]);
    }

    private function rangeError(
        int $pixels,
        string $min,       # Einstellung mit dem kleinsten Wert
        string $max,       # Einstellung mit dem größten Wert
        array $minError,   # [Fehlercode, Nummer der Meldung]
        array $maxError
    ): ?array
    {
        [$min, $max] = [$this->field[$min], $this->field[$max]];

        return match( true ) {
            $min !== null && $pixels < $min => $this->error(...[...$minError, $this->number($min, 'pixel')]),
            $max !== null && $pixels > $max => $this->error(...[...$maxError, $this->number($max, 'pixel')]),
            default => null
        };
    }

    private function sizeError(
        int $bytes
    ): ?array
    {
        ['filesizeMin' => $min, 'filesizeMinUnit' => $minUnit, 'filesizeMax' => $max, 'filesizeMaxUnit' => $maxUnit] = $this->field;

        return match( true ) {
            $min !== null && $bytes < $this->bytes($min, $minUnit) => $this->error(46, 21, $this->number($min, $minUnit)),
            $max !== null && $bytes > $this->bytes($max, $maxUnit) => $this->error(47, 22, $this->number($max, $maxUnit)),
            default => null
        };
    }

    private function uniqueError(
        array $upload
    ): ?array
    {
        if( $this->field['unique'] != 1 ) {
            return null;
        }

        include_once C_BACKEND_PATH .'function/function.cbValueExists.php';
        ['pdo' => $pdo, 'permission' => $permission, 'container' => $container, 'postId' => $postId, 'uniqueArray' => $others] = $this->context;

        return cbValueExists($pdo, $permission, $container, $this->field, $postId, $upload, $others[$this->field['id']] ?? null) ? $this->error(45, 6) : null;
    }

    private function typeError(
        string $extension
    ): ?array
    {
        $isIn = fn(string $types) => in_array($extension, array_map('trim', explode(',', $types)), true);
        ['filetypeAllowed' => $allowed, 'filetypeForbidden' => $forbidden] = $this->field;

        return match( true ) {
            $allowed !== null && !$isIn($allowed) => $this->error(53, 27, strtoupper($extension)),
            $forbidden !== null && $isIn($forbidden) => $this->error(54, 28, strtoupper($extension)),
            default => null
        };
    }

    // Neuer Name der bisherigen Datei, ohne Endung. Rückgabe: ['rename' => Name], eine Fehlermeldung oder [] = nichts zu ändern
    private function rename(
        mixed $name
    ): array
    {
        if( !is_scalar($name) ) {
            return [];
        }

        $name = (string)$name;

        if( $name === '' ) {
            return $this->error(55, 42);
        }

        if( strlen($name) > self::MAX_NAME ) {
            return $this->error(56, 40, self::MAX_NAME);
        }

        if( $this->currentFile === null ) {
            return [];
        }

        $file = pathinfo($this->currentFile);

        // Das Formular schickt den Namen immer mit, unverändert ist er kein Fehler
        if( $name !== $file['filename'] )
        {
            $clean = cbCleanString($name);

            // Der Name besteht nur aus Zeichen, die beim Speichern entfernt werden
            if( $clean === '' ) {
                return $this->error(55, 42);
            }

            // Neuer Pfad, gebildet wie in PostFile::rename(). Unter Windows ist auch eine andere Groß-/Kleinschreibung dieselbe Datei.
            $old = C_MEDIA_PATH . $this->currentFile;
            $new = C_MEDIA_PATH . $file['dirname'] ."/$clean". ( isset($file['extension']) ? '.'. $file['extension'] : '' );

            if( is_file($old) && file_exists($new) && realpath($new) !== realpath($old) ) {
                return $this->error(57, 41);
            }
        }

        return ['rename' => $name];
    }

    // Angekreuzte Aktionen: Vorschaubilder neu erzeugen, neues Verzeichnis, Datei löschen
    private function flags(
        array $input
    ): array
    {
        $flags = [];
        foreach( ['rebuild', 'newPath', 'delete'] as $name ) {
            if( in_array($input[$name] ?? null, [1, '1', 'on', true], true) ) {
                $flags[$name] = 1;
            }
        }

        return $flags;
    }

    // Fokuspunkt in Prozent, z.B. "50/20"
    private function focus(
        mixed $focus
    ): ?string
    {
        return is_string($focus) && preg_match('~^(100|[1-9]?\d)/(100|[1-9]?\d)$~D', $focus) ? $focus : null;
    }

    private function bytes(
        int $size,
        ?string $unit
    ): int
    {
        return $size * match( $unit ) {
            'mb' => 1024 * 1024,
            'kb' => 1024,
            default => 1
        };
    }

    private function number(
        int $number,
        string $unit  # Schlüssel in der Sprachdatei: byte, kb, mb, pixel
    ): string
    {
        $lang = $this->context['lang'];

        return number_format($number, 0, $lang['decPoint'], $lang['thousandsSep']) .' '. $lang[$unit];
    }

    private function error(
        int $code,
        int $text,           # Nummer der Meldung in $lang['content']['error']
        string|int ...$args  # Werte hinter dem Namen des Felds
    ): array
    {
        return ['error' => true, 'errorCode' => $code, 'errorMsg' => sprintf($this->context['lang']['content']['error'][$text], $this->field['label'], ...$args)];
    }
}