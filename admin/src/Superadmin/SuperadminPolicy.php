<?php

namespace Cube\Superadmin;

use Cube\Access\Access;
use Cube\User\User;

/* Regeln: Was darf ein Superadmin mit einem anderen machen? */

// Das eigene Konto ändert man im Profil. Löschen kann man sich nicht, so bleibt immer ein Superadmin übrig.
final class SuperadminPolicy
{
    public function __construct(
        private readonly Access $access
    ) {}

    public function canEnter(): bool
    {
        return $this->access->isSuperadmin();
    }

    public function canEdit(
        User $user
    ): bool
    {
        return $this->canEnter() && !$user->deleted && !$this->isOwn($user);
    }

    // In den Papierkorb verschieben oder daraus endgültig löschen
    public function canDelete(
        User $user
    ): bool
    {
        return $this->canEnter() && !$this->isOwn($user);
    }

    public function canRestore(
        User $user
    ): bool
    {
        return $this->canEnter() && $user->deleted;
    }

    // Einladung erneut verschicken, solange sie nicht angenommen ist
    public function canInvite(
        User $user
    ): bool
    {
        return $this->canEdit($user) && !$user->verified;
    }

    private function isOwn(
        User $user
    ): bool
    {
        return $user->id === $this->access->ugcId();
    }
}
