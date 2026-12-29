<?php

namespace Cube\Template;

use Cube\Access\Access;

/* Templates: Was darf der angemeldete Benutzer mit den Templates und Abfragen eines Ordners machen? */

// Admins dürfen alles, andere nur mit dem Recht für den Ordner. Ohne das Recht "Lesen" gilt keines der anderen.
// Superadmins haben hier keinen Zugriff.
final class TemplatePolicy
{
    public function __construct(
        private readonly Access $access
    ) {}

    // Bereich überhaupt aufrufen
    public function canEnter(): bool
    {
        return $this->access->isAdmin() || $this->access->containers('template', 'view') !== [];
    }

    // Ordner, die der Benutzer sehen darf, null = alle
    public function visibleFolders(): ?array
    {
        return $this->access->isAdmin() ? null : $this->access->containers('template', 'view');
    }

    // Templates und Abfragen im Ordner anlegen oder dorthin verschieben
    public function canCreate(
        int $folderId
    ): bool
    {
        return $this->may('new', $folderId);
    }

    public function canSearch(
        int $folderId
    ): bool
    {
        return $this->may('searchLocal', $folderId);
    }

    public function canClearTrash(
        int $folderId
    ): bool
    {
        return $this->may('delete', $folderId);
    }

    // Den Ordner selbst bearbeiten
    public function canEditFolder(): bool
    {
        return $this->access->admin('template', 'edit');
    }

    // Dazu gehören auch die früheren Versionen: ansehen und wiederherstellen
    public function canEdit(
        Template $template
    ): bool
    {
        return !$template->deleted && $this->canEditIn($template->folderId);
    }

    // Aktive Einträge des Ordners bearbeiten
    public function canEditIn(
        int $folderId
    ): bool
    {
        return $this->may('edit', $folderId);
    }

    // In den Papierkorb verschieben oder endgültig löschen
    public function canDelete(
        Template $template
    ): bool
    {
        return $this->may('delete', $template->folderId)
            || ( $this->may('deleteOwn', $template->folderId) && $template->createdBy === $this->access->ugcId() );
    }

    public function canRestore(
        Template $template
    ): bool
    {
        return $template->deleted && $this->may('new', $template->folderId);
    }

    // Ein Template öffnen, das ein anderes verwendet
    public function canOpen(
        int $folderId,
        bool $visible  # Ist sein Ordner eingeblendet?
    ): bool
    {
        return $visible && $this->access->container('template', 'view', $folderId);
    }

    private function may(
        string $right,
        int $folderId
    ): bool
    {
        return $this->access->container('template', 'view', $folderId) && $this->access->container('template', $right, $folderId);
    }
}
