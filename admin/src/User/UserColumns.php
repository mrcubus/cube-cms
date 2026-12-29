<?php

namespace Cube\User;

/* Spalten in der Übersicht der Benutzer: Auswahl des Benutzers, sonst Standard der Gruppe, sonst fester Standard */

final class UserColumns
{
    private const DEFAULT = ['id', 'name', 'email', 'type', 'status'];

    private function __construct(
        public readonly array $available,    # Alle Spalten wie available()
        public readonly array $selected,     # Angezeigte Spalten in ihrer Reihenfolge
        public readonly string $source,      # user|container|default
        public readonly bool $hasGroupDefault
    ) {}

    // $own und $group sind die gespeicherten Angaben (JSON), null = keine
    public static function create(
        array $lang,
        ?string $own,
        ?string $group
    ): self
    {
        $available = self::available($lang);
        $group = self::filter(json_decode((string)$group, true), $available);
        $own = self::filter(json_decode((string)$own, true), $available);

        return new self(
            $available,
            $own ?: $group ?: self::DEFAULT,
            $own ? 'user' : ( $group ? 'container' : 'default' ),
            (bool)$group
        );
    }

    // Spalten für cbBuildTable()
    public function table(): array
    {
        return array_replace(array_flip($this->selected), array_intersect_key($this->available, array_flip($this->selected)));
    }

    // Reihenfolge in der Auswahl: zuerst die angezeigten Spalten, dann der Rest
    public function keys(): array
    {
        return [...$this->selected, ...array_values(array_diff(array_keys($this->available), $this->selected))];
    }

    // Alle Spalten zur Auswahl. Sortierbare müssen in UserOverview::sortFields() stehen.
    public static function available(
        array $lang
    ): array
    {
        $table = fn(string $key, array $data = []) => ['name' => $lang['table'][$key], 'label' => $lang['sortBy'][$key]] + $data;
        $label = fn(string $key) => ['name' => $lang['label'][$key], 'label' => $lang['label'][$key], 'sortable' => true];

        return [
            'id'           => $table('id', ['class' => 'id']),
            'name'         => $table('name', ['class' => 'main-cell', 'link' => true, 'sortable' => true, 'required' => true]),
            'email'        => $table('email', ['sortable' => true]),
            'organization' => $label('organization'),
            'department'   => $label('department'),
            'position'     => $label('position'),
            'address'      => $label('address'),
            'phone'        => $label('phone'),
            'type'         => $table('type', ['sortable' => true]),
            'status'       => $table('status', ['sortable' => true])
        ];
    }

    // Gewählte Spalten prüfen: unbekannte und doppelte entfallen, der Name (Link zum Benutzer) ist immer dabei
    public static function filter(
        mixed $keys,
        array $available
    ): array
    {
        $keys = array_values(array_unique(array_filter(is_array($keys) ? $keys : [], fn($key) => is_string($key) && isset($available[$key]))));

        if( $keys && !in_array('name', $keys, true) ) {
            $position = array_search('id', $keys, true);
            array_splice($keys, $position === false ? 0 : $position + 1, 0, ['name']);
        }

        return $keys;
    }
}
