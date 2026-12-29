<?php

namespace Cube\Role;

use Cube\Access\Rights;

/* Die Rechte einer Rolle, gespeichert oder gerade im Formular ausgewählt */

final class RoleRights
{
    public function __construct(
        private readonly array $containers,   # [Bereich][Recht] => Liste mit Container-IDs (Text)
        private readonly array $searchGlobal, # [Bereich] => bool
        private readonly array $admin         # [Bereich][Aktion] => bool
    ) {}

    public static function none(): self
    {
        return self::fromRow([]);
    }

    // $row ist ein Datensatz der Tabelle `role`
    public static function fromRow(
        array $row
    ): self
    {
        $containers = $searchGlobal = $admin = [];

        foreach( Rights::AREAS as $area )
        {
            $searchGlobal[$area] = !empty($row[Rights::searchGlobalColumn($area)]);

            foreach( Rights::RIGHTS as $right )
            {
                $ids = json_decode($row[Rights::column($area, $right)] ?? '', true);

                // Ungültige Einträge bleiben als leere ID stehen. Kein Benutzer besitzt sie, die Rolle gilt also als stärker.
                $containers[$area][$right] = is_array($ids) ? array_map(fn($id) => is_scalar($id) ? (string)$id : '', array_values($ids)) : [];
            }
        }

        foreach( Rights::ADMIN_AREAS as $area ) {
            foreach( Rights::ADMIN_ACTIONS as $action ) {
                $admin[$area][$action] = !empty($row[Rights::adminColumn($area, $action)]);
            }
        }

        return new self($containers, $searchGlobal, $admin);
    }

    // IDs aller Container, für die das Recht gilt
    public function containers(
        string $area,
        string $right
    ): array
    {
        return $this->containers[$area][$right];
    }

    public function container(
        string $area,
        string $right,
        int|string $id
    ): bool
    {
        return in_array((string)$id, $this->containers[$area][$right], true);
    }

    public function searchGlobal(
        string $area
    ): bool
    {
        return $this->searchGlobal[$area];
    }

    public function admin(
        string $area,
        string $action
    ): bool
    {
        return $this->admin[$area][$action];
    }

    // Spalten und Werte zum Speichern
    public function columns(): array
    {
        $columns = [];

        foreach( Rights::AREAS as $area )
        {
            $columns[Rights::searchGlobalColumn($area)] = $this->searchGlobal[$area] ? 1 : null;

            foreach( Rights::RIGHTS as $right ) {
                $ids = $this->containers[$area][$right];
                $columns[Rights::column($area, $right)] = $ids ? json_encode($ids) : null;
            }
        }

        foreach( Rights::ADMIN_AREAS as $area ) {
            foreach( Rights::ADMIN_ACTIONS as $action ) {
                $columns[Rights::adminColumn($area, $action)] = $this->admin[$area][$action] ? 1 : null;
            }
        }

        return $columns;
    }
}
