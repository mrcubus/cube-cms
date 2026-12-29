<?php

namespace Cube\Role;

/* Eine gespeicherte Rolle */

final class Role
{
    private function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?string $comment,
        public readonly bool $deleted,
        public readonly int $version,
        public readonly RoleRights $rights,
        private readonly array $row
    ) {}

    // $row ist ein Datensatz der Tabelle `role` (SELECT *)
    public static function fromRow(
        array $row
    ): self
    {
        return new self(
            (int)$row['id'],
            (string)$row['name'],
            $row['comment'] ?? null,
            ( $row['deleted'] ?? null ) == 1,
            (int)( $row['version'] ?? 0 ),
            RoleRights::fromRow($row),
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
