<?php

namespace Cube\Container;

/* Felder, die jeder neue Container von Anfang an hat */

final class DefaultFields
{
    // Spalten je Feld, in der Reihenfolge, in der sie entstehen: [Name => [Spalte => Wert]]
    // Was hier fehlt, füllt die Datenbank mit ihrem Standard, bei fast allen Spalten also mit nichts. Felder ohne Größe
    // sollen auch keine Einheit dafür haben (NO_UNITS).
    private const NO_UNITS = ['widthUnit' => null, 'heightUnit' => null];
    private const TEXT = ['type' => 'text', 'view' => 1, 'edit' => 1, 'width' => 100, 'widthUnit' => 'percent', 'height' => 1, 'heightUnit' => 'line'];
    private const DATE = ['type' => 'date', 'view' => 1, 'edit' => 1, 'time' => 1] + self::NO_UNITS;
    private const SELECT = ['type' => 'select', 'view' => 1, 'edit' => 1, 'time' => 1, 'mode' => 'select'] + self::NO_UNITS;

    private const FIELDS = [
        'title'       => self::TEXT,
        'parent'      => ['type' => 'link', 'view' => 1, 'edit' => 1, 'widthUnit' => 'px', 'heightUnit' => 'line', 'mode' => 'select', 'emptyOption' => 1],
        'cachedrop'   => ['type' => 'checkbox', 'view' => 1, 'edit' => 1] + self::NO_UNITS,
        'changed'     => self::DATE + ['readonly' => 1],
        'changedBy'   => self::TEXT + ['readonly' => 1],
        'created'     => self::DATE + ['readonly' => 1],
        'createdBy'   => self::TEXT + ['readonly' => 1],
        'onlinedate'  => self::DATE,
        'offlinedate' => self::DATE,
        'template'    => self::SELECT + ['emptyOption' => 1],
        'workflow'    => self::SELECT,
        'url'         => self::TEXT + ['notEmpty' => 1, 'unique' => 1]
    ];

    // Dazu bei Medien-Ordnern: die Datei und ihr Vorschaubild
    private const MEDIA_FIELDS = [
        'file'    => ['type' => 'upload', 'view' => 1, 'edit' => 1, 'notEmpty' => 1],
        'preview' => ['type' => 'thumbnail', 'view' => 1, 'width' => 900, 'height' => 900, 'notEmpty' => 1, 'filetypeAllowed' => 'jpg, jpeg, gif, png, webp', 'filetype' => 'jpg',
            'mode' => 'scale', 'keepRatio' => 1, 'quality' => 80, 'background' => '#000000']
    ];

    public static function of(
        ContainerType $type
    ): array
    {
        return self::FIELDS + ( $type === ContainerType::Media ? self::MEDIA_FIELDS : [] );
    }
}
