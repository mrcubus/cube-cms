<?php

namespace Cube\Field;

/* Was in der Maske eines Felds zur Auswahl steht. Je nach Feldtyp ist nur ein Teil gefüllt, siehe FieldController::choices() */

final class FieldChoices
{
    public function __construct(
        public readonly array $index = [],    # Index: indizierbare Felder [ID => Label]
        public readonly array $serp = [],     # Suchmaschinen-Vorschau: Felder für Titel und Beschreibung [ID => Label]
        public readonly array $uploads = [],  # Thumbnail: Upload-Felder [ID => Label]
        public readonly array $action = [],   # Aktion: Quell- und Zielfelder, siehe FieldRepository::actionFields()

        // Link und Relation: Container als Baum, $all alle zusammen als Liste [ID => ['title' => ..., 'depth' => ...]]
        public readonly array $all = [],
        public readonly array $content = [],
        public readonly array $media = [],

        // IDs der Container, die der Benutzer sehen darf, als Schlüssel
        public readonly array $visible = [],

        // Eine Abfrage ist gescheitert: Die Maske zeigt, was da ist, speichern lässt sie sich nicht
        public readonly bool $failed = false
    ) {}
}
