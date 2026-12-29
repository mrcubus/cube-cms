<?php

namespace Cube\Container;

use Cube\Access\Access;

/* Beitragsarten und Medien-Ordner: Was darf der Benutzer damit machen? */

// Ob ein Container gerade gelöscht werden kann, hängt auch von den Containern darunter ab, siehe ContainerController::obstacle().
final class ContainerPolicy
{
    public function __construct(
        private readonly Access $access,
        private readonly ContainerType $type
    ) {}

    public function canView(): bool
    {
        return $this->access->admin($this->type->value, 'view');
    }

    public function canCreate(): bool
    {
        return $this->access->admin($this->type->value, 'new');
    }

    public function canEdit(
        Container $container
    ): bool
    {
        return $this->access->admin($this->type->value, 'edit') && !$container->deleted;
    }

    // In den Papierkorb verschieben, endgültig löschen und den Papierkorb leeren
    public function canDelete(): bool
    {
        return $this->access->admin($this->type->value, 'delete');
    }

    public function canRestore(
        Container $container
    ): bool
    {
        return $container->deleted && $this->canCreate();
    }
}
