<?php

namespace Cube\Group;

/* Auswahlmöglichkeiten in der Maske einer Gruppe */

final class GroupOptions
{
    public function __construct(
        public readonly array $parents,    # Mögliche Elterngruppen wie im Baum: [ID => ['title' => ..., 'depth' => ...]]
        public readonly array $roles,      # Rollen, die der Benutzer vergeben darf: [ID => Name]
        public readonly bool $roleLocked,  # Die bisherige Rolle muss bleiben, weil sie mehr kann als der Benutzer
        public readonly bool $withRole     # Superadmins sehen und vergeben keine Rollen
    ) {}
}
