<?php

namespace Cube\RuleFolder;

use Cube\Access\Access;

/* Regeln: Was darf der Benutzer mit einem Ordner für Regeln machen? */

// Ob ein Ordner gerade gelöscht werden kann, hängt auch von seinem Inhalt ab, siehe RuleFolderController::obstacle().
final class RuleFolderPolicy
{
    public function __construct(
        private readonly Access $access
    ) {}

    public function canView(): bool
    {
        return $this->access->admin('rule', 'view');
    }

    public function canCreate(): bool
    {
        return $this->access->admin('rule', 'new');
    }

    public function canEdit(
        RuleFolder $folder
    ): bool
    {
        return $this->access->admin('rule', 'edit') && !$folder->deleted;
    }

    // In den Papierkorb verschieben, endgültig löschen und den Papierkorb leeren
    public function canDelete(): bool
    {
        return $this->access->admin('rule', 'delete');
    }

    public function canRestore(
        RuleFolder $folder
    ): bool
    {
        return $folder->deleted && $this->canCreate();
    }
}
