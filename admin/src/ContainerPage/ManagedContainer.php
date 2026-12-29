<?php

namespace Cube\ContainerPage;

use Cube\Container\ContainerType;

/* Beitragsart oder Medien-Ordner, dessen Felder, Struktur oder Regeln gerade verwaltet werden */

final class ManagedContainer
{
    private function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ContainerType $type,
        public readonly bool $hasTrash,      # Papierkorb für Beiträge eingeschaltet
        public readonly ?string $structure   # JSON, siehe Structure\Structure
    ) {}

    // $row ist ein Datensatz der Tabelle `content_container`
    public static function fromRow(
        array $row
    ): self
    {
        return new self((int)$row['id'], (string)$row['name'], ContainerType::from($row['type']), $row['trash'] === 'enabled', $row['structure']);
    }
}
