<?php

namespace Cube\User;

use Cube\Form\Period;

/* Gruppe, deren Benutzer angezeigt werden: Name und Einstellungen der Übersicht */

final class UserGroup
{
    private function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly bool $active,         # Gilt sie gerade als aktiv? Fristen sind berücksichtigt
        public readonly bool $trashEnabled,   # Sonst wird beim Löschen sofort endgültig gelöscht
        public readonly ?string $sort,        # Standard der Übersicht
        public readonly ?string $order,
        public readonly ?int $itemsPerPage
    ) {}

    // $row kommt aus UserRepository::findGroup()
    public static function fromRow(
        array $row
    ): self
    {
        return new self(
            (int)$row['id'],
            (string)$row['name'],
            Period::activeNow($row['status'], $row['valid'] === 'limited', $row['validFrom'], $row['validTill']),
            $row['trash'] === 'enabled',
            $row['sort'],
            $row['order'],
            $row['itemsPerPage'] === null ? null : (int)$row['itemsPerPage']
        );
    }
}
