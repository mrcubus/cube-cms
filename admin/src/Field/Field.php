<?php

namespace Cube\Field;

use Cube\Container\ContainerType;

/* Ein gespeichertes Feld eines Containers */

final class Field
{
    // Systemfelder: Ihr Name steht fest und sie lassen sich nicht löschen. Medien haben noch die Datei und ihr Vorschaubild.
    public const SYSTEM = ['cachedrop', 'changed', 'changedBy', 'created', 'createdBy', 'id', 'offlinedate', 'onlinedate', 'parent', 'template', 'title', 'url', 'workflow'];
    public const SYSTEM_MEDIA = ['file', 'preview'];

    // Spalten für Schalter: 1 = an
    private const FLAGS = [
        'autolink', 'cascade', 'code', 'counter', 'edit', 'emptyOption', 'hideEmpty', 'inherit', 'keepRatio', 'notEmpty', 'readonly',
        'richSnippet', 'rte', 'selectAllOption', 'showMap', 'sortable', 'time', 'unique', 'upscale', 'view', 'watermark'
    ];

    // Spalten mit festen Werten, alles andere gilt als leer
    private const OPTIONS = [
        'filesizeMaxUnit' => ['byte', 'kb', 'mb'],
        'filesizeMinUnit' => ['byte', 'kb', 'mb'],
        'heightUnit' => ['line', 'px'],
        'mapType' => ['map', 'satellite'],
        'watermarkDimensionMaxUnit' => ['percent', 'px'],
        'widthUnit' => ['percent', 'px']
    ];

    private const MODES = [
        'float' => ['percent'],
        'integer' => ['percent'],
        'relation' => ['checkbox', 'embed', 'lookup', 'radio', 'select'],
        'thumbnail' => ['crop', 'fill', 'scale']
    ];

    private function __construct(
        public readonly int $id,
        public readonly int $containerId,
        public readonly string $type,
        public readonly string $fieldname,
        public readonly string $label,
        public readonly bool $isSystem,

        // Gegenstück einer Relation oder Upload-Feld eines Thumbnails
        public readonly ?int $targetField,

        // Relation: der andere Container
        public readonly ?int $targetContainer,
        public readonly ?string $watermarkFile,

        // Alle Einstellungen für Maske und Ansicht: [Spalte => Wert], Schalter als true/false, Listen als Array
        public readonly array $values
    ) {}

    // $row ist ein Datensatz der Tabelle `fields` mit dem Typ des Containers als `containerType`,
    // $values ergänzt oder ersetzt einzelne Werte
    public static function fromRow(
        array $row,
        array $values = []
    ): self
    {
        $isSystem = self::isSystemName($row['fieldname'], ContainerType::from($row['containerType']));

        $values += [
            'action' => $row['type'] === 'action' && $row['action'] !== null ? json_decode($row['action'], true) : null,
            'background' => $row['background'] ?? '#000000',
            'containers' => self::targets($row),
            'default' => $row['type'] === 'checkbox' ? $row['default'] == 1 : $row['default'],
            'displayLabel' => $row['displayLabel'] === 'col' ? 'col' : 'row',
            'index' => $row['index'] !== null ? json_decode($row['index']) : null,
            'mode' => in_array($row['mode'], self::MODES[$row['type']] ?? [$row['mode']], true) ? $row['mode'] : null,
            'rebuild' => false,
            'reference' => $row['targetField'],
            'reserved' => $isSystem
        ];

        foreach( self::FLAGS as $column ) {
            $values[$column] = $row[$column] == 1;
        }

        foreach( self::OPTIONS as $column => $options ) {
            $values[$column] = in_array($row[$column], $options, true) ? $row[$column] : null;
        }

        return new self(
            (int)$row['id'],
            (int)$row['containerId'],
            $row['type'],
            (string)$row['fieldname'],
            (string)$row['label'],
            $isSystem,
            $row['targetField'] !== null ? (int)$row['targetField'] : null,
            $row['type'] === 'relation' && isset($values['containers'][0]) ? (int)$values['containers'][0] : null,
            $row['watermarkFile'],
            $values + $row
        );
    }

    public static function isSystemName(
        ?string $fieldname,
        ContainerType $type
    ): bool
    {
        return in_array($fieldname, self::SYSTEM, true) || ( $type === ContainerType::Media && in_array($fieldname, self::SYSTEM_MEDIA, true) );
    }

    // Container, auf die ein Link oder eine Relation zeigt, null = keine Angabe
    public static function targets(
        array $row
    ): ?array
    {
        return $row['containers'] !== null ? json_decode($row['containers'], true) : null;
    }
}
