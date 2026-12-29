<?php

namespace Cube\Api;

use Cube\Access\Access;

/* Regeln: Was darf der Benutzer mit einem API-Zugang machen? */

// API-Zugänge verwalten nur Admins, ein Recht dafür gibt es in den Rollen nicht.
final class ApiPolicy
{
    public function __construct(
        private readonly Access $access
    ) {}

    public function canEnter(): bool
    {
        return $this->access->isAdmin();
    }

    public function canEdit(
        Api $api
    ): bool
    {
        return $this->access->isAdmin() && !$api->deleted;
    }

    public function canRestore(
        Api $api
    ): bool
    {
        return $this->access->isAdmin() && $api->deleted;
    }
}
