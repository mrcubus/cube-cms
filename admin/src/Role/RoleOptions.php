<?php

namespace Cube\Role;

/* Woraus man in der Maske einer Rolle wählen kann: Container je Bereich und Workflows des Mandanten */

final class RoleOptions
{
    public function __construct(
        public readonly array $containers,  # [Bereich][Container-ID] => ['title' => ..., 'depth' => ...], sortiert
        public readonly array $workflows    # [Workflow-ID] => Name, sortiert
    ) {}

    // Immer Text, damit sich IDs aus Datenbank, Formular und Array-Schlüsseln vergleichen lassen
    public function containerIds(
        string $area
    ): array
    {
        return array_map('strval', array_keys($this->containers[$area]));
    }

    public function workflowContainerIds(): array
    {
        return array_merge(...array_map($this->containerIds(...), RoleForm::WORKFLOW_AREAS));
    }
}
