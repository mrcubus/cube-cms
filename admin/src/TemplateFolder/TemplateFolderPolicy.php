<?php

namespace Cube\TemplateFolder;

use Cube\Access\Access;

/* Templates: Was darf der Benutzer mit einem Ordner für Templates machen? */

// Ob ein Ordner gerade gelöscht werden kann, hängt auch von seinem Inhalt ab, siehe TemplateFolderController::obstacle().
final class TemplateFolderPolicy
{
    public function __construct(
        private readonly Access $access
    ) {}

    public function canView(): bool
    {
        return $this->access->admin('template', 'view');
    }

    public function canCreate(): bool
    {
        return $this->access->admin('template', 'new');
    }

    public function canEdit(
        TemplateFolder $folder
    ): bool
    {
        return $this->access->admin('template', 'edit') && !$folder->deleted;
    }

    // In den Papierkorb verschieben, endgültig löschen und den Papierkorb leeren
    public function canDelete(): bool
    {
        return $this->access->admin('template', 'delete');
    }

    public function canRestore(
        TemplateFolder $folder
    ): bool
    {
        return $folder->deleted && $this->canCreate();
    }
}
