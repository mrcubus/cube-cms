<?php

namespace Cube\Rule;

use Cube\Access\Access;

/* Regeln: Was darf der angemeldete Benutzer mit den Regeln eines Ordners machen? */

// Admins dürfen alles, andere nur mit dem Recht für den Ordner. Ohne das Recht "Lesen" gilt keines der anderen.
// Superadmins haben hier keinen Zugriff.
final class RulePolicy
{
    public function __construct(
        private readonly Access $access
    ) {}

    // Bereich überhaupt aufrufen
    public function canEnter(): bool
    {
        return $this->access->isAdmin() || $this->access->containers('rule', 'view') !== [];
    }

    // Ordner, die der Benutzer sehen darf, null = alle
    public function visibleFolders(): ?array
    {
        return $this->access->isAdmin() ? null : $this->access->containers('rule', 'view');
    }

    // Regeln im Ordner anlegen oder dorthin verschieben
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
        return $this->access->admin('rule', 'edit');
    }

    public function canEdit(
        Rule $rule
    ): bool
    {
        return !$rule->deleted && $this->may('edit', $rule->folderId);
    }

    // In den Papierkorb verschieben oder endgültig löschen
    public function canDelete(
        Rule $rule
    ): bool
    {
        return $this->may('delete', $rule->folderId)
            || ( $this->may('deleteOwn', $rule->folderId) && $rule->createdBy === $this->access->ugcId() );
    }

    public function canRestore(
        Rule $rule
    ): bool
    {
        return $rule->deleted && $this->may('new', $rule->folderId);
    }

    private function may(
        string $right,
        int $folderId
    ): bool
    {
        return $this->access->container('rule', 'view', $folderId) && $this->access->container('rule', $right, $folderId);
    }
}
