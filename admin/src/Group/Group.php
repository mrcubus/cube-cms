<?php

namespace Cube\Group;

use Cube\Form\Period;

/* Eine gespeicherte Gruppe */

final class Group
{
    private function __construct(
        public readonly int $id,
        public readonly ?int $parentId,
        public readonly int $depth,         # Oberste Ebene = 1
        public readonly string $name,
        public readonly ?string $comment,
        public readonly ?int $roleId,
        public readonly bool $deleted,
        public readonly int $version,

        // Vorgaben für die Benutzer-Übersicht der Gruppe
        public readonly ?int $itemsPerPage,
        public readonly ?string $sort,
        public readonly ?string $order,
        public readonly ?string $visibility,

        // Eingestellter Status und Zeitraum, was gerade gilt, sagt isActive()
        public readonly string $status,
        public readonly string $valid,
        public readonly ?string $validFrom,
        public readonly ?string $validTill,

        // Papierkorb für Beiträge und Tage bis zum endgültigen Löschen
        public readonly ?string $trash,
        public readonly ?int $recoverable,
        private readonly array $row
    ) {}

    // $row ist ein Datensatz der Tabelle `group` (SELECT *)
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
            $int('roleId'),
            $row['deleted'] == 1,
            (int)$row['version'],
            $int('itemsPerPage'),
            $row['sort'],
            $row['order'],
            $row['visibility'],
            $row['status'] === 'active' ? 'active' : 'inactive',
            $row['valid'] === 'limited' ? 'limited' : 'permanent',
            $row['validFrom'],
            $row['validTill'],
            $row['trash'],
            $int('recoverable'),
            $row
        );
    }

    // Gilt die Gruppe gerade als aktiv? Dieselbe Regel steht als SQL in GroupOverview.
    public function isActive(): bool
    {
        return Period::activeNow($this->status, $this->valid === 'limited', $this->validFrom, $this->validTill);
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
