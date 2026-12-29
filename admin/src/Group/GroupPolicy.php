<?php

namespace Cube\Group;

use Cube\Access\Access;

/* Regeln: Was darf der Benutzer mit einer Gruppe machen? */

// Superadmins verwalten die Gruppen des gewählten Mandanten wie ein Admin, dürfen aber keine Rollen vergeben.
// Die eigene Gruppe ist für alle gesperrt, auch für Admins. Sonst könnte sich ein Benutzer selbst aussperren
// oder mehr Rechte geben.
final class GroupPolicy
{
    public function __construct(
        private readonly Access $access
    ) {}

    public function canView(): bool
    {
        return $this->may('view');
    }

    public function canCreate(): bool
    {
        return $this->may('new');
    }

    public function canEdit(
        Group $group
    ): bool
    {
        return $this->may('edit') && !$group->deleted && !$this->isOwn($group);
    }

    // In den Papierkorb verschieben oder endgültig löschen
    public function canDelete(
        Group $group,
        bool $hasChildren = false
    ): bool
    {
        return $this->may('delete') && !$this->isOwn($group) && ( $group->deleted || !$hasChildren );
    }

    public function canClearTrash(): bool
    {
        return $this->may('delete');
    }

    public function canRestore(
        Group $group
    ): bool
    {
        return $group->deleted && $this->may('new');
    }

    public function canAssignRoles(): bool
    {
        return !$this->access->isSuperadmin();
    }

    // Benutzer der Gruppe ansehen
    public function canSeeUsers(
        int $groupId
    ): bool
    {
        return $this->access->container('group', 'view', $groupId);
    }

    public function isOwn(
        Group $group
    ): bool
    {
        return $this->access->groupId() === $group->id;
    }

    private function may(
        string $action
    ): bool
    {
        return $this->access->isSuperadmin() || $this->access->admin('group', $action);
    }
}
