<?php

namespace Cube\Field;

use Closure;
use PDOException;

/* Eingaben für ein Feld: geprüfte Werte und Meldungen */

// FieldService prüft damit, was alle Felder haben, danach ergänzt der Feldtyp seine Angaben (siehe Type\FieldType).
// Die Prüfungen speichern den Wert in $data unter seinem Namen und geben ihn zurück.
final class FieldForm
{
    // Werte für die Maske, vor dem Prüfen die gespeicherten bzw. die Vorgaben des Feldtyps
    public array $data;
    public array $errors = [];

    // Eine Abfrage ist gescheitert, die Eingaben lassen sich nicht prüfen
    public bool $failed = false;

    public function __construct(
        public readonly string $type,
        public readonly int $containerId,
        public readonly ?Field $field,      # null = neues Feld
        private readonly array $post,       # Alle field[...]
        public readonly ?array $watermark,  # Hochgeladenes Wasserzeichen, siehe Request::file()
        public readonly FieldChoices $choices,
        public readonly array $lang
    )
    {
        $this->data = $field ? $field->values : Type\FieldType::of($type)->values();
        $this->failed = $choices->failed;
    }

    public function isSystem(): bool
    {
        return $this->field?->isSystem ?? false;
    }

    public function isNew(): bool
    {
        return $this->field === null;
    }

    // Meldung aus $lang['field']['error'], $args füllen deren Platzhalter
    public function error(
        int $number,
        string|int ...$args
    ): void
    {
        $text = $this->lang['field']['error'][$number];
        $this->errors[] = $args ? sprintf($text, ...$args) : $text;
    }

    // Datenbankabfrage beim Prüfen, bei einem Fehler wird später nicht gespeichert
    public function query(
        string $what,
        Closure $query,
        mixed $default = null
    ): mixed
    {
        try {
            return $query();
        } catch( PDOException $e ) {
            error_log('PDO error '. self::class ." $what: ". $e->getMessage());
            $this->failed = true;

            return $default;
        }
    }



    // Einzelne Eingaben ---------------------------------------------------------------------------

    public function raw(
        string $name
    ): mixed
    {
        return $this->post[$name] ?? null;
    }

    public function flag(
        string $name
    ): bool
    {
        return $this->data[$name] = is_scalar($this->raw($name)) && $this->raw($name) == 1;
    }

    // Text ohne Leerzeichen am Rand, leer = null
    public function text(
        string $name
    ): ?string
    {
        $value = is_string($this->raw($name)) ? trim($this->raw($name)) : '';

        return $this->data[$name] = $value === '' ? null : $value;
    }

    public function option(
        string $name,
        array $options,
        ?string $default
    ): ?string
    {
        return $this->data[$name] = in_array($this->raw($name), $options, true) ? $this->raw($name) : $default;
    }

    // Text mit höchstens so vielen Zeichen
    public function shortText(
        string $name,
        int $maxLength = 200
    ): void
    {
        if( mb_strlen($this->text($name) ?? '') > $maxLength ) {
            $this->error(2, $this->lang['label'][$name], $maxLength);
        }
    }

    // Ganze Zahl ab 0. Eine 0 bedeutet "keine Angabe".
    public function count(
        string $name,
        int $error
    ): void
    {
        if( !ctype_digit(( $this->data[$name] = $this->text($name) ?: null ) ?? '0') ) {
            $this->error($error);
        }
    }



    // Angaben mehrerer Feldtypen ------------------------------------------------------------------

    // Der zweite Wert muss höher sein als der erste. Nur wenn beide angegeben und ganze Zahlen sind.
    public function ascending(
        string $min,
        string $max,
        int $error
    ): void
    {
        [$from, $to] = [$this->data[$min] ?? '', $this->data[$max] ?? ''];

        if( ctype_digit($from) && ctype_digit($to) && (int)$from >= (int)$to ) {
            $this->error($error);
        }
    }

    // Breite in Pixel oder Prozent
    public function width(): void
    {
        $unit = $this->option('widthUnit', ['px'], 'percent');
        $width = $this->text('width');

        if( $width === null ) {
            $this->error(17);
        } elseif( !ctype_digit($width) ) {
            $this->error(52);
        } elseif( $unit === 'percent' && !self::isPercent($width) ) {
            $this->error(51);
        }
    }

    // Platzhalter, Prefix, Suffix
    public function affixes(): void
    {
        foreach( ['placeholder', 'prefix', 'suffix'] as $name ) {
            $this->shortText($name);
        }
    }

    // Mindest- und Maximallänge
    public function length(): void
    {
        $this->count('lengthMin', 24);
        $this->count('lengthMax', 25);
        $this->ascending('lengthMin', 'lengthMax', 26);
    }

    // Mindest- und Maximalanzahl der Einträge
    public function items(
        array $errors  # Nummern der Meldungen: Mindestwert, Maximalwert, Reihenfolge
    ): void
    {
        $this->count('itemsMin', $errors[0]);
        $this->count('itemsMax', $errors[1]);
        $this->ascending('itemsMin', 'itemsMax', $errors[2]);
    }

    // Kleinster und größter erlaubter Wert, $isValid prüft eine Zahl
    public function range(
        Closure $isValid
    ): void
    {
        foreach( ['valueMin' => 15, 'valueMax' => 16] as $name => $error ) {
            if( !$isValid($this->text($name) ?? '0') ) {
                $this->error($error);
            }
        }

        [$min, $max] = [$this->data['valueMin'], $this->data['valueMax']];

        if( is_numeric($min) && is_numeric($max) && $min >= $max ) {
            $this->error(20);
        }
    }

    public function regex(): void
    {
        $regex = $this->raw('regex');
        $this->data['regex'] = is_string($regex) && !empty($regex) ? $regex : null;

        if( $this->data['regex'] === null ) {
            return;
        }

        if( @preg_match($regex, '') === false ) {
            $this->error(23);
        } elseif( strlen($regex) > 1000 ) {
            $this->error(2, $this->lang['label']['regex'], 1000);
        }
    }

    public static function isPercent(
        string $value
    ): bool
    {
        return ctype_digit($value) && $value >= 1 && $value <= 100;
    }
}
