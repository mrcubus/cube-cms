<?php

namespace Cube\Approval;

/* Prüfer, die sich in der Maske eines Freigabe-Prozesses auswählen lassen */

// inactive: derzeit keine gültige Mitgliedschaft.
// missing:  steht nicht mehr zur Auswahl (Gruppe im Papierkorb, Mitgliedschaft gelöscht), ist einer Stufe aber noch
//           zugewiesen. Ohne diese Einträge gingen solche Prüfer beim Speichern unbemerkt verloren.
final class ApprovalOptions
{
    private function __construct(
        public readonly array $groups,  # Wie im Baum: [ID => ['name', 'depth', 'inactive', 'missing']]
        public readonly array $users    # Sortiert: [ID => ['name', 'inactive', 'missing', 'memberships' => [ugcId => Gruppen-ID]]]
    ) {}

    // $groupRows und $userRows kommen aus ApprovalRepository::groupRows() und userRows()
    public static function create(
        array $groupRows,
        array $userRows,
        array $lang
    ): self
    {
        return new self(self::groups($groupRows), self::users($userRows, $lang));
    }

    // Zugewiesene Prüfer der Stufen, die hier fehlen: [Gruppen-IDs, Benutzer-IDs]
    public function missing(
        array $steps
    ): array
    {
        $assigned = fn(string $key) => array_unique(array_merge([], ...array_column($steps, $key)));

        return [
            array_values(array_diff($assigned('groups'), array_keys($this->groups))),
            array_values(array_diff($assigned('users'), array_keys($this->users)))
        ];
    }

    // Fehlende Prüfer ergänzen: [ID => Name]. Ist der Name nicht bekannt, steht dort "#ID".
    public function withMissing(
        array $groupNames,
        array $userNames
    ): self
    {
        $entry = fn(?string $name, int $id) => ['name' => $name ?: "#$id", 'depth' => 0, 'inactive' => true, 'missing' => true, 'memberships' => []];
        $entries = fn(array $names) => array_combine(array_keys($names), array_map($entry, $names, array_keys($names)));

        return new self($this->groups + $entries($groupNames), $this->users + $entries($userNames));
    }

    public static function personName(
        array $row,  # Mit firstname und lastname
        array $lang
    ): string
    {
        return implode($lang['nameFormat']['divider'], array_filter(array_map(fn(string $part) => $row[$part] ?? '', $lang['nameFormat']['structure'])));
    }

    private static function users(
        array $rows,
        array $lang
    ): array
    {
        $rows = array_column($rows, null, 'id');
        $users = [];

        foreach( cbSortAlphabet(array_map(fn(array $row) => self::personName($row, $lang), $rows)) as $id => $name )
        {
            $memberships = [];

            foreach( array_filter(explode(',', (string)$rows[$id]['memberships'])) as $membership ) {
                [$ugcId, $groupId] = explode(':', $membership);
                $memberships[(int)$ugcId] = (int)$groupId;
            }

            $users[$id] = ['name' => $name, 'inactive' => $rows[$id]['isValid'] != 1, 'missing' => false, 'memberships' => $memberships];
        }

        return $users;
    }

    // Gruppen einer Ebene alphabetisch, nach jeder Gruppe ihre Untergruppen
    private static function groups(
        array $rows
    ): array
    {
        $rows = array_column($rows, null, 'id');
        $children = [];

        // Liegt die Elterngruppe im Papierkorb, steht die Gruppe ganz oben
        foreach( $rows as $id => $row ) {
            $children[isset($rows[$row['parentId'] ?? '']) ? $row['parentId'] : 0][$id] = $row['name'];
        }

        $groups = [];
        $add = function(int $parentId, int $depth) use ( &$add, &$groups, $children, $rows ): void
        {
            foreach( cbSortAlphabet($children[$parentId] ?? []) as $id => $name ) {
                $groups[$id] = ['name' => $name, 'depth' => $depth, 'inactive' => self::isInactive($rows[$id]), 'missing' => false];
                $add($id, $depth + 1);
            }
        };
        $add(0, 0);

        return $groups;
    }

    // Dieselbe Regel wie in cbApprovalCandidates()
    private static function isInactive(
        array $row
    ): bool
    {
        return $row['status'] === 'inactive' || ( $row['valid'] === 'limited' && (
            ( $row['validFrom'] !== null && strtotime($row['validFrom']) > time() ) ||
            ( $row['validTill'] !== null && strtotime($row['validTill']) < time() )
        ) );
    }
}
