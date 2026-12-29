<?php

namespace Cube\Role;

use Cube\Access\Access;
use Cube\Access\Rights;
use PDOException;

/* Rollen für die Maske laden und speichern */

final class RoleService
{
    // Ist beim Laden für die Maske eine Abfrage fehlgeschlagen?
    private bool $failed = false;

    public function __construct(
        private readonly RoleRepository $roles,
        private readonly Access $access,
        private readonly array $lang
    ) {}

    // Maske mit den gespeicherten Angaben, null = neue Rolle. Rückgabe null, wenn die Rolle nicht vollständig lesbar ist.
    public function form(
        ?Role $role
    ): ?RoleForm
    {
        $options = $this->options();

        if( !$role ) {
            return RoleForm::blank($options, $this->defaultAssignments());
        }

        try {
            $assignments = $this->roles->assignments($role->id, true);
        } catch( PDOException $e ) {
            $this->log('form', $e);
            return null;
        }

        return RoleForm::fromRole($role, $options, $assignments);
    }

    // Angaben prüfen und speichern, $role null = neue Rolle.
    // Rückgabe: ID der gespeicherten Rolle, bei Fehlern die Maske mit den Eingaben und Meldungen
    public function save(
        ?Role $role,
        array $post
    ): int|RoleForm
    {
        $this->failed = false;
        $options = $this->options();
        $assignments = $role ? $this->read('assignments', fn() => $this->roles->assignments($role->id), []) : $this->defaultAssignments();

        $form = RoleForm::fromPost($post, $role, $assignments, $options, $this->access, $this->lang,
            fn(string $name) => $this->read('name', fn() => $this->roles->nameTaken($name, $role?->id), false)
        );

        // Nicht speichern: Ohne alle Container und Zuordnungen gingen Rechte verloren
        if( $this->failed ) {
            $form = $form->withError($this->lang['user']['error'][25]);
        }

        if( $form->errors ) {
            return $form;
        }

        try {
            return $this->roles->transaction(fn() => $role ? $this->update($role, $form, $assignments) : $this->create($form));
        } catch( PDOException $e ) {
            $this->log('save', $e);
            return $form->withError($this->lang['user']['error'][25]);
        }
    }

    private function create(
        RoleForm $form
    ): int
    {
        $id = $this->roles->insert($this->columns($form), $this->access->ugcId());
        $this->roles->addAssignments($id, $form->assignments);

        return $id;
    }

    private function update(
        Role $role,
        RoleForm $form,
        array $oldAssignments
    ): int
    {
        $columns = $this->columns($form);
        $containerIds = $form->options->workflowContainerIds();

        // Die Version steigt nur, wenn sich etwas geändert hat. Zuordnungen vergleicht != ohne Reihenfolge.
        $changed = $role->differsFrom($columns)
            || array_intersect_key($oldAssignments, array_flip($containerIds)) != $form->assignments;

        $this->roles->update($role->id, $columns, $changed, $this->access->ugcId());

        // Zuordnungen von Containern im Papierkorb bleiben erhalten
        $this->roles->removeAssignments($role->id, $containerIds);
        $this->roles->addAssignments($role->id, $form->assignments);

        return $role->id;
    }

    private function columns(
        RoleForm $form
    ): array
    {
        return ['name' => $form->name, 'comment' => $form->comment] + $form->rights->columns();
    }

    private function options(): RoleOptions
    {
        $containers = [];

        foreach( Rights::AREAS as $area ) {
            $containers[$area] = $this->read("containers $area", fn() => $this->roles->containers($area, $this->lang), []);
        }

        return new RoleOptions($containers, $this->read('workflows', fn() => $this->roles->workflows(), []));
    }

    // Wer keine Workflows bearbeiten darf, kann sie in Rollen nicht wählen. Neue Rollen übernehmen dann die Zuordnungen
    // der eigenen Rolle, damit sie nicht mit weniger Freigaben auskommen als der Benutzer selbst.
    private function defaultAssignments(): array
    {
        $ownRoleId = $this->access->roleId();

        if( $ownRoleId === null || $this->access->admin('workflow', 'edit') ) {
            return [];
        }

        return $this->read('own assignments', fn() => $this->roles->assignments($ownRoleId, true), []);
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
        error_log("PDO error RoleService {$what}: ". $e->getMessage());
    }
}
