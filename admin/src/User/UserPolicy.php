<?php

namespace Cube\User;

use Cube\Access\Access;

/* Regeln: Was darf der angemeldete Benutzer mit den Benutzern einer Gruppe machen? */

// Admins und Superadmins (im gewählten Mandanten) dürfen alles, andere nur mit dem Recht für die Gruppe.
//
// Benutzer ohne Admin-Status dürfen Admins auch mit dem Recht für die Gruppe weder bearbeiten noch löschen. Sonst
// könnten sie z.B. über die E-Mail-Adresse deren Konto übernehmen. Superadmins verwaltet hier niemand.
final class UserPolicy
{
    public function __construct(
        private readonly Access $access
    ) {}

    // Admin oder Superadmin?
    public function isManager(): bool
    {
        return $this->access->isAdmin() || $this->access->isSuperadmin();
    }

    // Bereich überhaupt aufrufen
    public function canEnter(): bool
    {
        return $this->isManager() || $this->access->containers('group', 'view') !== [];
    }

    // Gruppen, die der Benutzer sehen darf, null = alle
    public function visibleGroups(): ?array
    {
        return $this->isManager() ? null : $this->access->containers('group', 'view');
    }

    // Benutzer in der Gruppe anlegen oder dorthin verschieben
    public function canCreate(
        int $groupId
    ): bool
    {
        return $this->may('new', $groupId);
    }

    // Admins anlegen und den Typ ändern
    public function canSetType(): bool
    {
        return $this->isManager();
    }

    public function canClearTrash(
        int $groupId
    ): bool
    {
        return $this->may('delete', $groupId);
    }

    // Die Gruppe selbst bearbeiten und die Standard-Spalten ihrer Übersicht festlegen
    public function canEditGroup(): bool
    {
        return $this->isManager() || $this->access->admin('group', 'edit');
    }

    public function canEdit(
        User $user
    ): bool
    {
        return $this->canManage($user) && !$user->deleted && $this->may('edit', $user->groupId);
    }

    // In den Papierkorb verschieben oder endgültig löschen
    public function canDelete(
        User $user
    ): bool
    {
        return $this->canManage($user) && !$this->isOwn($user) && (
            $this->may('delete', $user->groupId) ||
            ( $this->may('deleteOwn', $user->groupId) && $user->createdBy === $this->access->ugcId() )
        );
    }

    public function canRestore(
        User $user
    ): bool
    {
        return $this->canManage($user) && $user->deleted && $this->may('new', $user->groupId);
    }

    // Nur solange die Einladung nicht angenommen ist
    public function canInvite(
        User $user
    ): bool
    {
        return $this->canEdit($user) && !$this->isOwn($user) && !$user->verified;
    }

    public function isOwn(
        User $user
    ): bool
    {
        return $user->id === $this->access->ugcId();
    }

    private function canManage(
        User $user
    ): bool
    {
        return $user->type !== 'superadmin'
            && ( $this->isManager() || ( $user->type === 'user' && $this->may('view', $user->groupId) ) );
    }

    private function may(
        string $right,
        int $groupId
    ): bool
    {
        return $this->isManager() || $this->access->container('group', $right, $groupId);
    }
}
