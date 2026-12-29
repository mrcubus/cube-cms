<?php

namespace Cube\Approval;

/* Ein gespeicherter Freigabe-Prozess. Die Stufen dazu liefert ApprovalRepository::steps(). */

final class ApprovalProcess
{
    private function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?string $comment,
        public readonly bool $deleted
    ) {}

    // $row ist ein Datensatz der Tabelle `approval_process` (SELECT *)
    public static function fromRow(
        array $row
    ): self
    {
        return new self(
            (int)$row['id'],
            (string)$row['name'],
            $row['comment'] ?? null,
            ( $row['deleted'] ?? null ) == 1
        );
    }
}
