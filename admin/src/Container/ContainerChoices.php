<?php

namespace Cube\Container;

/* Was sich in der Maske eines Containers auswählen lässt */

final class ContainerChoices
{
    public function __construct(
        public readonly array $parents,    # Mögliche Eltern wie im Baum: [ID => ['title' => ..., 'depth' => ...]]
        public readonly array $workflows,  # [ID => Name]
        public readonly array $templates,  # [ID => Bezeichnung], bei einem neuen Container leer
        public readonly array $icons       # [Datei => Name]
    ) {}
}
