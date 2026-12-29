<?php

namespace Cube\Client;

use Cube\Access\Access;

/**
 * Zugriffsregeln für Mandanten (Clients).
 * Grundregel: Nur Superadmins dürfen den Bereich betreten und verwalten;
 * Elemente im Papierkorb (deleted) sind schreibgeschützt.
 */

final class ClientPolicy
{
    public function __construct(
        private readonly Access $access
    ) {}

    // Darf den Mandantenbereich betreten/einsehen
    public function canEnter(): bool
    {
        return $this->access->isSuperadmin();
    }

    // Im Papierkorb wird nichts geändert
    public function canEdit(
        Client $client
    ): bool
    {
        return $this->canEnter() && !$client->deleted;
    }

    public function canRestore(
        Client $client
    ): bool
    {
        return $this->canEnter() && $client->deleted;
    }
}
