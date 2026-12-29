<?php

namespace Cube\Role;

use Cube\Database\Repository;
use Cube\Overview\ListState;
use Cube\Overview\SearchCriteria;
use PDO;

/* Rollen in der Datenbank. Alle Abfragen für Rollen stehen hier. */

// Der Mandant steht fest im Objekt und gilt für jede Abfrage. Eine PDOException wird an den Aufrufer weitergereicht.
final class RoleRepository extends Repository
{
    public function __construct(
        PDO $pdo,
        string $prefix,
        private readonly int $clientId
    )
    {
        parent::__construct($pdo, $prefix);
    }



    // Lesen ---------------------------------------------------------------------------------------

    public function find(
        int $id
    ): ?Role
    {
        $row = $this->run("SELECT * FROM `{$this->prefix}role` WHERE `id` = :id AND `clientId` = :clientId LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetch(PDO::FETCH_ASSOC);

        return $row ? Role::fromRow($row) : null;
    }

    // Alle Rollen, auch die im Papierkorb
    public function all(): array
    {
        return array_map(Role::fromRow(...), $this->run("SELECT * FROM `{$this->prefix}role` WHERE `clientId` = :clientId", [
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_ASSOC));
    }

    public function hasTrash(): bool
    {
        return (bool)$this->run("SELECT `id` FROM `{$this->prefix}role` WHERE `clientId` = :clientId AND `deleted` = 1 LIMIT 1", [
            ':clientId' => $this->clientId
        ])->fetchColumn();
    }

    // Gibt es eine andere aktive Rolle mit diesem Namen?
    public function nameTaken(
        string $name,
        ?int $exceptId = null
    ): bool
    {
        $sql = "SELECT `id` FROM `{$this->prefix}role` WHERE `clientId` = :clientId AND `name` = :name AND `deleted` IS NULL";
        $params = [':clientId' => $this->clientId, ':name' => $name];

        if( $exceptId !== null ) {
            $sql .= " AND `id` != :id";
            $params[':id'] = $exceptId;
        }

        return (bool)$this->run($sql .' LIMIT 1', $params)->fetchColumn();
    }

    // Wer hat die Rolle wann angelegt und zuletzt geändert?
    // Rückgabe: ['created' => [...], 'changed' => [...]] mit date, ugcId, groupId, deleted, firstname, lastname (ugcId null = unbekannt)
    public function history(
        int $id
    ): array
    {
        $history = [];

        foreach( ['created', 'changed'] as $event )
        {
            $history[$event] = $this->run("SELECT
    r.`{$event}` AS `date`,
    ugc.`id` AS `ugcId`,
    ugc.`groupId`,
    ( ugc.`deleted` = 1 OR g.`deleted` = 1 ) AS `deleted`,
    u.`firstname`,
    u.`lastname`
FROM `{$this->prefix}role` AS r
LEFT JOIN `{$this->prefix}user_group_client` AS ugc ON ugc.`id` = r.`{$event}By` AND ugc.`clientId` = r.`clientId`
LEFT JOIN `{$this->prefix}user` AS u ON u.`id` = ugc.`userId`
LEFT JOIN `{$this->prefix}group` AS g ON g.`id` = ugc.`groupId`
WHERE r.`id` = :id AND r.`clientId` = :clientId", [
                ':id' => $id,
                ':clientId' => $this->clientId
            ])->fetch(PDO::FETCH_ASSOC) ?: ['date' => null, 'ugcId' => null];
        }

        return $history;
    }

    // Aktive Gruppen, die diese Rolle haben: [ID => Name]
    public function groups(
        int $id
    ): array
    {
        return $this->run("SELECT `id`, `name` FROM `{$this->prefix}group` WHERE `roleId` = :id AND `clientId` = :clientId AND `deleted` IS NULL", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_KEY_PAIR);
    }



    // Übersicht -----------------------------------------------------------------------------------

    // Rollen einer Seite. $search ist die aktive Suche, siehe SearchCriteria, leer = keine.
    public function page(
        ListState $list,
        array $search = []
    ): array
    {
        [$where, $params] = $this->filter($list, $search);

        // Sortierfeld und Reihenfolge lässt ListState nur aus festen Listen zu
        return $this->run("SELECT r.`id`, r.`name` FROM `{$this->prefix}role` AS r WHERE {$where} ORDER BY r.`{$list->sort}` {$list->order} LIMIT {$list->offset()}, {$list->itemsPerPage}", $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Anzahl der Rollen auf allen Seiten
    public function count(
        ListState $list,
        array $search = []
    ): int
    {
        [$where, $params] = $this->filter($list, $search);

        return (int)$this->run("SELECT COUNT(*) FROM `{$this->prefix}role` AS r WHERE {$where}", $params)->fetchColumn();
    }

    private function filter(
        ListState $list,
        array $search
    ): array
    {
        return SearchCriteria::table('r', ['name'])->append(
            'r.`clientId` = :clientId AND r.`deleted` '. ( $list->view === 'trash' ? '= 1' : 'IS NULL' ),
            [':clientId' => $this->clientId],
            $search
        );
    }



    // Auswahl für die Maske -----------------------------------------------------------------------

    // Aktive Container eines Bereichs, sortiert wie im Baum: [ID => ['title' => ..., 'depth' => ...]]
    public function containers(
        string $area,
        array $lang
    ): array
    {
        require_once __DIR__ .'/../../function/function.cbBuildNestedParentArray.php';

        $table = ['content' => 'content_container', 'media' => 'content_container', 'template' => 'template_container', 'rule' => 'rule_container', 'group' => 'group'][$area];
        $sql = "SELECT `id`, `parentId`, `name` AS `title` FROM `{$this->prefix}{$table}` WHERE `clientId` = :clientId AND `deleted` IS NULL";
        $params = [':clientId' => $this->clientId];

        if( $table === 'content_container' ) {
            $sql .= " AND `type` = :type";
            $params[':type'] = $area;
        }

        $tree = cbBuildNestedParentArray($this->run($sql, $params)->fetchAll(PDO::FETCH_ASSOC), $lang);
        cbSortNestedParentArray($tree, 'title', 'asc');

        return cbBuildFlatParentArray($tree);
    }

    // Aktive Workflows, sortiert: [ID => Name]
    public function workflows(): array
    {
        return cbSortAlphabet($this->run("SELECT `id`, `name` FROM `{$this->prefix}workflow` WHERE `clientId` = :clientId AND `deleted` IS NULL", [
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    // Workflow-Zuordnungen einer Rolle: [Container-ID => Workflow-ID], mit $activeOnly ohne Workflows im Papierkorb
    public function assignments(
        int $id,
        bool $activeOnly = false
    ): array
    {
        return $this->run("SELECT rw.`containerId`, rw.`workflowId` FROM `{$this->prefix}role_workflow` AS rw
INNER JOIN `{$this->prefix}role` AS r ON r.`id` = rw.`roleId` AND r.`clientId` = :clientId
LEFT JOIN `{$this->prefix}workflow` AS wf ON wf.`id` = rw.`workflowId` AND wf.`clientId` = r.`clientId` AND wf.`deleted` IS NULL
WHERE rw.`roleId` = :id". ( $activeOnly ? " AND wf.`id` IS NOT NULL" : '' ), [
            ':clientId' => $this->clientId,
            ':id' => $id
        ])->fetchAll(PDO::FETCH_KEY_PAIR);
    }



    // Speichern (nacheinander in einer Transaktion, siehe RoleService) ----------------------------

    // Rückgabe: ID der neuen Rolle
    public function insert(
        array $columns,
        int $ugcId
    ): int
    {
        [$set, $params] = $this->set($columns);

        $this->run("INSERT INTO `{$this->prefix}role` SET {$set}, `clientId` = :clientId, `version` = 1, `created` = NOW(), `createdBy` = :ugcId", $params + [
            ':clientId' => $this->clientId,
            ':ugcId' => $ugcId
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function update(
        int $id,
        array $columns,
        bool $newVersion,
        int $ugcId
    ): void
    {
        [$set, $params] = $this->set($columns);

        $this->run("UPDATE `{$this->prefix}role` SET {$set}, ". ( $newVersion ? "`version` = `version`+1, " : '' ) ."`changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId", $params + [
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    public function addAssignments(
        int $id,
        array $assignments
    ): void
    {
        foreach( $assignments as $containerId => $workflowId ) {
            $this->run("INSERT INTO `{$this->prefix}role_workflow` SET `roleId` = :id, `containerId` = :containerId, `workflowId` = :workflowId", [
                ':id' => $id,
                ':containerId' => $containerId,
                ':workflowId' => $workflowId
            ]);
        }
    }

    public function removeAssignments(
        int $id,
        array $containerIds
    ): void
    {
        if( $containerIds ) {
            $placeholders = implode(', ', array_fill(0, count($containerIds), '?'));
            $this->run("DELETE FROM `{$this->prefix}role_workflow` WHERE `roleId` = ? AND `containerId` IN ({$placeholders})", [$id, ...$containerIds]);
        }
    }



    // Papierkorb ----------------------------------------------------------------------------------

    public function moveToTrash(
        int $id,
        int $ugcId
    ): void
    {
        $this->run("UPDATE `{$this->prefix}role` SET `deleted` = 1, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId AND `deleted` IS NULL", [
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    public function restore(
        int $id,
        int $ugcId
    ): void
    {
        $this->run("UPDATE `{$this->prefix}role` SET `deleted` = NULL, `changed` = NOW(), `changedBy` = :ugcId, `version` = `version`+1 WHERE `id` = :id AND `clientId` = :clientId AND `deleted` = 1", [
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    // Rollen im Papierkorb samt Workflow-Zuordnungen endgültig löschen, für die $allowed(Role) zutrifft.
    // Mit $id nur diese eine Rolle.
    public function deleteFromTrash(
        callable $allowed,
        ?int $id = null
    ): void
    {
        $this->transaction(function() use ( $allowed, $id ): void
        {
            // Gesperrt lesen: Zwischen Prüfen und Löschen darf sich die Rolle nicht ändern
            $sql = "SELECT * FROM `{$this->prefix}role` WHERE `clientId` = :clientId AND `deleted` = 1";
            $params = [':clientId' => $this->clientId];

            if( $id !== null ) {
                $sql .= " AND `id` = :id";
                $params[':id'] = $id;
            }

            $ids = [];

            foreach( $this->run($sql .' FOR UPDATE', $params)->fetchAll(PDO::FETCH_ASSOC) as $row )
            {
                $role = Role::fromRow($row);

                if( $allowed($role) ) {
                    $ids[] = $role->id;
                }
            }

            if( !$ids ) {
                return;
            }

            $placeholders = implode(', ', array_fill(0, count($ids), '?'));
            $this->run("DELETE FROM `{$this->prefix}role_workflow` WHERE `roleId` IN ({$placeholders})", $ids);
            $this->run("DELETE FROM `{$this->prefix}role` WHERE `id` IN ({$placeholders}) AND `clientId` = ? AND `deleted` = 1", [...$ids, $this->clientId]);
        });
    }
}
