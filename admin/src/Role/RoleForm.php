<?php

namespace Cube\Role;

use Closure;
use Cube\Access\Access;
use Cube\Access\Rights;

/* Inhalt der Maske einer Rolle: Name, Kommentar, Rechte und Workflows, dazu die Meldungen nach einer Prüfung */

// Auch die Leseansicht zeigt eine Rolle damit an.
final class RoleForm
{
    // Bereiche, deren Containern ein Workflow zugeordnet werden kann
    public const WORKFLOW_AREAS = ['content', 'media'];

    private function __construct(
        public readonly ?string $name,
        public readonly ?string $comment,
        public readonly RoleRights $rights,
        public readonly array $assignments,     # Workflow-Zuordnungen [Container-ID => Workflow-ID]
        public readonly RoleOptions $options,
        public readonly array $errors = []
    ) {}

    // Neue Rolle, $assignments sind die vorgegebenen Workflows
    public static function blank(
        RoleOptions $options,
        array $assignments
    ): self
    {
        return new self(null, null, RoleRights::none(), $assignments, $options);
    }

    public static function fromRole(
        Role $role,
        RoleOptions $options,
        array $assignments
    ): self
    {
        return new self($role->name, $role->comment, $role->rights, $assignments, $options);
    }

    // Abgeschickte Angaben übernehmen und prüfen
    //
    // Benutzer dürfen nur Rechte vergeben oder entziehen, die sie selbst besitzen, Admins alle. Alle anderen Rechte
    // bleiben, wie sie in $role gespeichert sind. Ebenso die Workflows, wenn der Benutzer keine bearbeiten darf.
    public static function fromPost(
        array $post,         # Angaben aus dem Formular (role[...])
        ?Role $role,         # Bisherige Rolle, null = neue Rolle
        array $assignments,  # Bisherige oder vorgegebene Workflow-Zuordnungen
        RoleOptions $options,
        Access $access,
        array $lang,
        Closure $nameTaken  # Prüft, ob es den Namen (string) schon gibt
    ): self
    {
        $old = $role->rights ?? RoleRights::none();

        $name = $post['name'] ?? null;
        $name = is_string($name) ? $name : null;

        $comment = $post['comment'] ?? null;
        $comment = is_string($comment) && $comment !== '' ? $comment : null;

        return new self(
            $name,
            $comment,
            self::rights($post, $old, $options, $access),
            $access->admin('workflow', 'edit') ? self::assignments($post, $options) : array_intersect_key($assignments, array_flip($options->workflowContainerIds())),
            $options,
            self::check($name, $comment, $lang, $nameTaken)
        );
    }

    public function withError(
        string $message
    ): self
    {
        return new self($this->name, $this->comment, $this->rights, $this->assignments, $this->options, [...$this->errors, $message]);
    }

    private static function check(
        ?string $name,
        ?string $comment,
        array $lang,
        Closure $nameTaken
    ): array
    {
        $errors = [];
        $text = $lang['role']['error'];

        if( $name === null || trim($name) === '' ) {
            $errors[] = $text[1];
        } elseif( strlen($name) > 200 ) {
            $errors[] = sprintf($text[2], $lang['label']['name'], 200);
        } elseif( in_array(trim(strtolower($name)), ['admin', 'superadmin'], true) ) {
            $errors[] = $text[3];
        } elseif( $nameTaken($name) ) {
            $errors[] = $text[4];
        }

        if( $comment !== null && strlen($comment) > 1000 ) {
            $errors[] = sprintf($text[2], $lang['label']['comment'], 1000);
        }

        return $errors;
    }

    private static function rights(
        array $post,
        RoleRights $old,
        RoleOptions $options,
        Access $access
    ): RoleRights
    {
        $containers = $searchGlobal = $admin = [];

        foreach( Rights::AREAS as $area )
        {
            $ids = $options->containerIds($area);

            // Ohne Container gibt es in dem Bereich keine Rechte
            $searchGlobal[$area] = $ids && ( $access->searchGlobal($area) ? ( $post[$area]['searchGlobal'] ?? null ) == 1 : $old->searchGlobal($area) );

            foreach( Rights::RIGHTS as $right )
            {
                $posted = $post[$area][$right] ?? null;
                $posted = is_array($posted) ? array_map('strval', array_filter($posted, 'is_scalar')) : [];

                $containers[$area][$right] = array_values(array_filter($ids, fn(string $id) => $access->container($area, $right, $id)
                    ? in_array($id, $posted, true)
                    : $old->container($area, $right, $id)
                ));
            }
        }

        foreach( Rights::ADMIN_AREAS as $area ) {
            foreach( Rights::ADMIN_ACTIONS as $action ) {
                $admin[$area][$action] = $access->admin($area, $action) ? ( $post['admin'][$area][$action] ?? null ) == 1 : $old->admin($area, $action);
            }
        }

        return new RoleRights($containers, $searchGlobal, $admin);
    }

    // Ausgewählte Workflows, unbekannte fallen weg
    private static function assignments(
        array $post,
        RoleOptions $options
    ): array
    {
        $assignments = [];

        foreach( self::WORKFLOW_AREAS as $area ) {
            foreach( $options->containerIds($area) as $id )
            {
                $workflowId = $post[$area]['workflow'][$id] ?? null;

                if( is_scalar($workflowId) && isset($options->workflows[$workflowId]) ) {
                    $assignments[$id] = $workflowId;
                }
            }
        }

        return $assignments;
    }
}
