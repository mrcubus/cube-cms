<?php

namespace Cube\Website\Field;

/* Gelesener Wert eines Feldes, noch nicht für die Ausgabe aufbereitet */

final class FieldValue
{
    public function __construct(
        public readonly mixed $content = null,   # Text oder null. Koordinaten und Dateien: Array wie in ofRow(). Verknüpfung: IDs der
                                                 # Beiträge. Feld hinter einer Verknüpfung mit mehreren Treffern: Liste der Werte
        public readonly ?string $type = null,    # Feldtyp, null = nicht eindeutig
        public readonly bool $relation = false,  # true = IDs, die sich mit einem Template ausgeben lassen
        public readonly int $total = 0,          # Anzahl der verknüpften Beiträge ohne "skip" und "max"
        public readonly bool $found = true       # false = der Beitrag hat dieses Feld nicht
    ) {}

    public static function ofRow(
        array $row  # Zeile der Tabelle "content"
    ): self
    {
        return new self(match( $row['type'] ) {
            'coordinates' => ['lat' => $row['lat'], 'lng' => $row['lng']],
            'thumbnail', 'upload' => [
                'filesize' => $row['filesize'],
                'height'   => $row['height'],
                'path'     => $row['content'],
                'width'    => $row['width']
            ],
            default => $row['content']
        }, $row['type']);
    }

    // Feld hinter einer Verknüpfung
    public static function ofRelated(
        array $rows  # Je verknüpftem Beitrag eine Zeile
    ): self
    {
        return match( count($rows) ) {
            0 => new self(),
            1 => self::ofRow($rows[0]),
            default => new self(array_column($rows, 'content'))
        };
    }

    // Rückgabe: true = gefüllt, false = leer, null = weder noch (dann gelten "instead" und "ifempty" nicht, z.B. bei mehreren
    // Werten hinter einer Verknüpfung oder unvollständigen Koordinaten)
    public function isFilled(): ?bool
    {
        if( !is_array($this->content) ) {
            return $this->content != '';
        }

        if( $this->type === 'coordinates' )
        {
            $lat = $this->content['lat'] != '';
            $lng = $this->content['lng'] != '';

            return $lat === $lng ? $lat : null;
        }

        return match( $this->type ) {
            'thumbnail', 'upload' => $this->content['path'] != '',
            'link', 'relation' => (bool)$this->content,
            default => null
        };
    }
}
