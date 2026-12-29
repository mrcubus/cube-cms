<?php

namespace Cube\RuleFolder;

/* Ein gespeicherter Ordner für Regeln */

final class RuleFolder
{
    private function __construct(
        public readonly int $id,
        public readonly ?int $parentId,
        public readonly int $depth,         # Oberste Ebene = 1
        public readonly string $name,
        public readonly ?string $comment,
        public readonly bool $deleted,
        public readonly int $version,

        // Vorgaben für die Übersicht der Regeln
        public readonly ?int $itemsPerPage,
        public readonly ?string $sort,
        public readonly ?string $order,
        public readonly ?string $visibility,

        // Papierkorb für Regeln und Tage bis zum endgültigen Löschen
        public readonly ?string $trash,
        public readonly ?int $recoverable,
        private readonly array $row
    ) {}

    // $row ist ein Datensatz der Tabelle `rule_container` (SELECT *)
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
            $row['deleted'] == 1,
            (int)$row['version'],
            $int('itemsPerPage'),
            $row['sort'],
            $row['order'],
            $row['visibility'],
            $row['trash'],
            $int('recoverable'),
            $row
        );
    }

    public function hasTrash(): bool
    {
        return $this->trash === 'enabled';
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
