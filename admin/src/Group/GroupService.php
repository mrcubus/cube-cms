<?php

namespace Cube\Group;

use Cube\Access\Access;
use Cube\Role\RolePolicy;
use Cube\Role\RoleRepository;
use PDOException;

/* Gruppen für die Maske laden und speichern */

final class GroupService
{
    // Ist beim Laden für die Maske eine Abfrage fehlgeschlagen?
    private bool $failed = false;

    private readonly GroupPolicy $policy;
    private readonly RolePolicy $rolePolicy;

    public function __construct(
        private readonly GroupRepository $groups,
        private readonly RoleRepository $roles,
        private readonly Access $access,
        private readonly array $lang
    )
    {
        $this->policy = new GroupPolicy($access);
        $this->rolePolicy = new RolePolicy($access);
    }

    // Maske mit den gespeicherten Angaben, null = neue Gruppe
    public function form(
        ?Group $group
    ): GroupForm
    {
        return $group ? GroupForm::fromGroup($group, $this->options($group)) : GroupForm::blank($this->options(null));
    }

    // Angaben prüfen und speichern, $group null = neue Gruppe.
    // Rückgabe: ID der gespeicherten Gruppe, bei Fehlern die Maske mit den Eingaben und Meldungen
    public function save(
        ?Group $group,
        array $post
    ): int|GroupForm
    {
        $this->failed = false;

        $form = GroupForm::fromPost($post, $group, $this->options($group), $this->lang,
            fn(string $name) => $this->read('name', fn() => $this->groups->nameTaken($name, $group?->id), false)
        );

        // Nicht speichern: Ohne alle Gruppen und Rollen gingen Angaben verloren
        if( $this->failed ) {
            $form = $form->withError($this->lang['user']['error'][25]);
        }

        if( $form->errors ) {
            return $form;
        }

        try {
            return $this->groups->transaction(fn() => $group ? $this->update($group, $form) : $this->create($form));
        } catch( PDOException $e ) {
            $this->log('save', $e);
            return $form->withError($this->lang['user']['error'][25]);
        }
    }

    private function create(
        GroupForm $form
    ): int
    {
        return $this->groups->insert($form->columns() + ['depth' => $this->depth($form)], $this->access->ugcId());
    }

    private function update(
        Group $group,
        GroupForm $form
    ): int
    {
        $columns = $form->columns();
        $moved = $form->parentId !== $group->parentId;
        $depth = $moved ? $this->depth($form) : $group->depth;

        // Die Version steigt nur, wenn sich etwas geändert hat
        $this->groups->update($group->id, $columns + ['depth' => $depth], $group->differsFrom($columns), $this->access->ugcId());

        if( $moved ) {
            $this->groups->updateChildDepths($group->id, $depth);
        }

        return $group->id;
    }

    // Tiefe unter der gewählten Elterngruppe, oberste Ebene = 1
    private function depth(
        GroupForm $form
    ): int
    {
        return $form->parentId === null ? 1 : ( $this->groups->find($form->parentId)?->depth ?? 0 ) + 1;
    }

    private function options(
        ?Group $group
    ): GroupOptions
    {
        $parents = $this->read('parents', fn() => $this->groups->parents($this->lang, $group?->id), []);
        [$roles, $locked] = $this->policy->canAssignRoles() ? $this->read('roles', fn() => $this->roles($group?->roleId), [[], false]) : [[], false];

        return new GroupOptions(
            [0 => ['title' => $this->lang['content']['emptyOption'], 'depth' => 0]] + $parents,
            $roles ?: [0 => $this->lang['mdash']],
            $locked,
            $this->policy->canAssignRoles()
        );
    }

    // Rollen, die der Benutzer der Gruppe geben darf, und ob die bisherige bleiben muss
    //
    // Benutzer dürfen nur Rollen vergeben, deren Rechte sie vollständig selbst besitzen. Sonst könnten sie einer Gruppe
    // eine stärkere Rolle geben und sich dort ein zweites Konto anlegen. Hat die Gruppe bereits eine stärkere Rolle,
    // lässt sich diese weder ersetzen noch entfernen.
    private function roles(
        ?int $currentId
    ): array
    {
        $names = [];

        foreach( $this->roles->all() as $role )
        {
            $covered = $this->rolePolicy->covers($role);

            // Rollen im Papierkorb stehen nicht zur Auswahl
            if( $role->id === $currentId && !$covered ) {
                return [$role->deleted ? [] : [$role->id => $role->name], true];
            }

            if( $covered && !$role->deleted ) {
                $names[$role->id] = $role->name;
            }
        }

        return [[0 => $this->lang['mdash']] + cbSortAlphabet($names), false];
    }

    // Abfrage ausführen. Ein Fehler wird protokolliert und gemerkt, dann gilt $default.
    private function read(
        string $what,
        callable $query,
        mixed $default
    ): mixed
    {
        try {
            return $query();
        } catch( PDOException $e ) {
            $this->failed = true;
            $this->log($what, $e);
            return $default;
        }
    }

    private function log(
        string $what,
        PDOException $e
    ): void
    {
        error_log("PDO error GroupService {$what}: ". $e->getMessage());
    }
}
