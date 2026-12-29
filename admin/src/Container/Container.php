<?php

namespace Cube\Container;

/* Eine gespeicherte Beitragsart oder ein gespeicherter Medien-Ordner */

final class Container
{
    private function __construct(
        public readonly int $id,
        public readonly ?int $parentId,
        public readonly int $depth,         # Oberste Ebene = 1
        public readonly string $name,
        public readonly ?string $comment,
        public readonly ?string $icon,      # Datei in img/icon
        public readonly bool $deleted,
        public readonly int $version,

        // Vorgaben für die Übersicht der Beiträge
        public readonly ?int $itemsPerPage,
        public readonly ?string $sort,
        public readonly ?string $order,
        public readonly ?string $visibility,

        // Vorgaben für neue Beiträge
        public readonly ?int $defaultWorkflow,
        public readonly ?int $defaultTemplate,

        // Müssen Beiträge zum Bearbeiten ausgecheckt werden? Nur bei Beitragsarten.
        public readonly bool $checkout,

        // Cache beim Speichern eines Beitrags leeren: forced|optional, null = nie
        public readonly ?string $cachedrop,

        // Erlaubte Formate, siehe cbExportFormats()
        public readonly array $export,

        // Versionen: disabled|forced|optional, Vorauswahl keep|new
        public readonly string $versionControl,
        public readonly string $versionControlDefault,
        public readonly int $maxVersions,

        // Papierkorb für Beiträge und Tage bis zum endgültigen Löschen
        public readonly ?string $trash,
        public readonly ?int $recoverable,
        private readonly array $row
    ) {}

    // $row ist ein Datensatz der Tabelle `content_container` (SELECT *)
    public static function fromRow(
        array $row
    ): self
    {
        $int = fn(string $column) => isset($row[$column]) ? (int)$row[$column] : null;

        return new self(
            (int)$row['id'],
            $int('parentId'),
            $int('depth') ?? 1,
            (string)$row['name'],
            $row['comment'],
            $row['icon'],
            $row['deleted'] == 1,
            (int)$row['version'],
            $int('itemsPerPage'),
            $row['sort'],
            $row['order'],
            $row['visibility'],
            $int('defaultWorkflow'),
            $int('defaultTemplate'),
            $row['checkout'] == 1,
            in_array($row['cachedrop'], ContainerForm::CACHEDROP, true) ? $row['cachedrop'] : null,
            empty($row['export']) ? [] : explode(',', $row['export']),
            $row['versionControl'] ?? 'disabled',
            $row['versionControlDefault'] ?? 'keep',
            $int('maxVersions') ?? 10,
            $row['trash'],
            $int('recoverable'),
            $row
        );
    }

    // Weichen neue Werte ([Spalte => Wert]) von den gespeicherten ab?
    public function differsFrom(
        array $columns
    ): bool
    {
        foreach( $columns as $column => $value ) {
            if( (string)( $this->row[$column] ?? '' ) !== (string)( $value ?? '' ) ) {
                return true;
            }
        }

        return false;
    }
}
