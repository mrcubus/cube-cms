<?php

namespace Cube\Workflow;

use Cube\Access\Access;

/* Regeln: Was darf der Benutzer mit einem Workflow machen? */

final class WorkflowPolicy
{
    public function __construct(
        private readonly Access $access
    ) {}

    public function canCreate(): bool
    {
        return $this->access->admin('workflow', 'new');
    }

    public function canEdit(
        Workflow $workflow
    ): bool
    {
        return $this->access->admin('workflow', 'edit') && !$workflow->deleted;
    }

    // In den Papierkorb verschieben oder endgültig löschen. Genutzte Workflows bleiben zusätzlich
    // immer erhalten, siehe WorkflowRepository::usage().
    public function canDelete(): bool
    {
        return $this->access->admin('workflow', 'delete');
    }

    public function canRestore(
        Workflow $workflow
    ): bool
    {
        return $workflow->deleted && $this->access->admin('workflow', 'new');
    }
}
