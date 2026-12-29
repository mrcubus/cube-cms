<?php

namespace Cube\Role;

use Cube\Access\Access;
use Cube\Access\Rights;

/* Regeln: Was darf der Benutzer mit einer Rolle machen? */

// Die eigene Rolle ist gesperrt, sonst könnte sich ein Benutzer selbst Rechte geben. Löschen und wiederherstellen
// darf er nur Rollen, die nicht mehr können als er selbst. Welche Rechte er beim Bearbeiten vergeben darf,
// entscheidet RoleForm. Admins dürfen alles.
final class RolePolicy
{
    public function __construct(
        private readonly Access $access
    ) {}

    public function canCreate(): bool
    {
        return $this->access->admin('role', 'new');
    }

    public function canEdit(
        Role $role
    ): bool
    {
        return $this->access->admin('role', 'edit') && !$role->deleted && !$this->isOwn($role);
    }

    // In den Papierkorb verschieben oder endgültig löschen
    public function canDelete(
        Role $role
    ): bool
    {
        return $this->access->admin('role', 'delete') && !$this->isOwn($role) && $this->covers($role);
    }

    public function canRestore(
        Role $role
    ): bool
    {
        return $role->deleted && $this->access->admin('role', 'new') && !$this->isOwn($role) && $this->covers($role);
    }

    public function isOwn(
        Role $role
    ): bool
    {
        return !$this->access->isAdmin() && $this->access->roleId() === $role->id;
    }

    // Besitzt der Benutzer alle Rechte der Rolle selbst?
    public function covers(
        Role $role
    ): bool
    {
        foreach( Rights::AREAS as $area )
        {
            if( $role->rights->searchGlobal($area) && !$this->access->searchGlobal($area) ) {
                return false;
            }

            foreach( Rights::RIGHTS as $right ) {
                foreach( $role->rights->containers($area, $right) as $id ) {
                    if( !$this->access->container($area, $right, $id) ) {
                        return false;
                    }
                }
            }
        }

        foreach( Rights::ADMIN_AREAS as $area ) {
            foreach( Rights::ADMIN_ACTIONS as $action ) {
                if( $role->rights->admin($area, $action) && !$this->access->admin($area, $action) ) {
                    return false;
                }
            }
        }

        return true;
    }
}
