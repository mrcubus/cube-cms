<?php

namespace Cube\Relation;

use Cube\Access\Access;
use Cube\Container\ContainerType;

/* Link- oder Relationsfeld, für das der Dialog Beiträge zur Auswahl anbietet */

final class LookupField
{
    public function __construct(
        public readonly int $id,
        public readonly array $containers,       # Ziel-Container, die der Benutzer sehen darf: [ID => ContainerType], mindestens einer
        public readonly bool $replaceSelection,  # Nur ein Eintrag erlaubt: Die Auswahl ersetzt den bisherigen
        public readonly string $sort,
        public readonly string $order,
        public readonly int $itemsPerPage
    ) {}

    // Die Funktionen für Suche und Übersicht erwarten bei nur einem Container dessen ID, sonst eine Liste
    public function target(): int|array
    {
        $ids = array_keys($this->containers);

        return count($ids) === 1 ? $ids[0] : $ids;
    }

    // Sobald ein Medien-Ordner dabei ist, zeigt der Dialog Kacheln und sucht auch nach Medien-Angaben
    public function type(): ContainerType
    {
        return in_array(ContainerType::Media, $this->containers, true) ? ContainerType::Media : ContainerType::Content;
    }

    // Bei mehreren Containern nur, wenn der Benutzer in jedem suchen darf: Gesucht wird immer in allen
    public function canSearch(
        Access $access
    ): bool
    {
        foreach( $this->containers as $id => $type ) {
            if( !$access->container($type->value, 'searchLocal', $id) ) {
                return false;
            }
        }

        return true;
    }
}
