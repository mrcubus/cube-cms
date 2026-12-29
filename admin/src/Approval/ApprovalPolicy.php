<?php

namespace Cube\Approval;

use Cube\Access\Access;

/* Regeln: Was darf der Benutzer mit einem Freigabe-Prozess machen? */

// Wer eine Anfrage freigeben darf, entscheidet nicht diese Klasse, sondern cbApprovalState().
final class ApprovalPolicy
{
    public function __construct(
        private readonly Access $access
    ) {}

    public function canCreate(): bool
    {
        return $this->access->admin('approval', 'new');
    }

    public function canEdit(
        ApprovalProcess $process
    ): bool
    {
        return $this->access->admin('approval', 'edit') && !$process->deleted;
    }

    // In den Papierkorb verschieben oder endgültig löschen. Genutzte Prozesse bleiben zusätzlich
    // immer erhalten, siehe ApprovalRepository::usage().
    public function canDelete(): bool
    {
        return $this->access->admin('approval', 'delete');
    }

    public function canRestore(
        ApprovalProcess $process
    ): bool
    {
        return $process->deleted && $this->access->admin('approval', 'new');
    }
}
