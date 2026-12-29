<?php

namespace Cube\Rule;

/* Eine gespeicherte Regel */

final class Rule
{
    private function __construct(
        public readonly int $id,
        public readonly int $folderId,
        public readonly string $name,
        public readonly string $function,  # Name der Funktion und der Datei, siehe RuleCode
        public readonly ?string $comment,
        public readonly string $status,    # active|inactive
        public readonly array $available,  # IDs der Beitragsarten und Medienordner, in denen sie zugewiesen werden kann
        public readonly bool $deleted,
        public readonly ?int $createdBy    # user_group_client.id
    ) {}

    // $row ist ein Datensatz der Tabelle `rule` (SELECT *)
    public static function fromRow(
        array $row
    ): self
    {
        $available = json_decode($row['available'] ?? '', true);

        return new self(
            (int)$row['id'],
            (int)$row['containerId'],
            (string)$row['name'],
            (string)$row['function'],
            $row['comment'],
            $row['status'] === 'active' ? 'active' : 'inactive',
            is_array($available) ? array_map('intval', $available) : [],
            $row['deleted'] == 1,
            $row['createdBy'] === null ? null : (int)$row['createdBy']
        );
    }
}
