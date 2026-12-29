<?php

namespace Cube\Workflow;

use Cube\Database\Repository;
use Cube\Overview\ListState;
use Cube\Overview\SearchCriteria;
use PDO;

/* Workflows in der Datenbank. Alle Abfragen für die Verwaltung der Workflows stehen hier. */

// Der Mandant steht fest im Objekt und gilt für jede Abfrage. Eine PDOException wird an den Aufrufer weitergereicht.
final class WorkflowRepository extends Repository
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
    ): ?Workflow
    {
        $row = $this->run("SELECT * FROM `{$this->prefix}workflow` WHERE `id` = :id AND `clientId` = :clientId LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetch(PDO::FETCH_ASSOC);

        return $row ? Workflow::fromRow($row) : null;
    }

    public function hasTrash(): bool
    {
        return (bool)$this->run("SELECT `id` FROM `{$this->prefix}workflow` WHERE `clientId` = :clientId AND `deleted` = 1 LIMIT 1", [
            ':clientId' => $this->clientId
        ])->fetchColumn();
    }

    // Gibt es einen anderen aktiven Workflow mit diesem Namen?
    public function nameTaken(
        string $name,
        ?int $exceptId = null
    ): bool
    {
        $sql = "SELECT `id` FROM `{$this->prefix}workflow` WHERE `clientId` = :clientId AND `name` = :name AND `deleted` IS NULL";
        $params = [':clientId' => $this->clientId, ':name' => $name];

        if( $exceptId !== null ) {
            $sql .= " AND `id` != :id";
            $params[':id'] = $exceptId;
        }

        return (bool)$this->run($sql .' LIMIT 1', $params)->fetchColumn();
    }

    // Wer hat den Workflow wann angelegt und zuletzt geändert?
    // Rückgabe: ['created' => [...], 'changed' => [...]] mit date, ugcId, groupId, deleted, firstname, lastname (ugcId null = unbekannt)
    public function history(
        int $id
    ): array
    {
        $history = [];

        foreach( ['created', 'changed'] as $event )
        {
            $history[$event] = $this->run("SELECT
    w.`{$event}` AS `date`,
    ugc.`id` AS `ugcId`,
    ugc.`groupId`,
    ( ugc.`deleted` = 1 OR g.`deleted` = 1 ) AS `deleted`,
    u.`firstname`,
    u.`lastname`
FROM `{$this->prefix}workflow` AS w
LEFT JOIN `{$this->prefix}user_group_client` AS ugc ON ugc.`id` = w.`{$event}By` AND ugc.`clientId` = w.`clientId`
LEFT JOIN `{$this->prefix}user` AS u ON u.`id` = ugc.`userId`
LEFT JOIN `{$this->prefix}group` AS g ON g.`id` = ugc.`groupId`
WHERE w.`id` = :id AND w.`clientId` = :clientId", [
                ':id' => $id,
                ':clientId' => $this->clientId
            ])->fetch(PDO::FETCH_ASSOC) ?: ['date' => null, 'ugcId' => null];
        }

        return $history;
    }

    // Freigabe-Prozesse der Übergänge "mit Freigabe": [Übergang => Prozess-ID]
    public function approvals(
        int $id
    ): array
    {
        return array_map('intval', $this->run("SELECT wa.`transition`, wa.`processId` FROM `{$this->prefix}workflow_approval` AS wa
INNER JOIN `{$this->prefix}workflow` AS w ON w.`id` = wa.`workflowId` AND w.`clientId` = :clientId
WHERE wa.`workflowId` = :id", [
            ':clientId' => $this->clientId,
            ':id' => $id
        ])->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    // Alle Freigabe-Prozesse des Mandanten, auch die im Papierkorb: [ID => ['name' => ..., 'deleted' => bool]]
    public function processes(): array
    {
        $processes = [];

        foreach( $this->run("SELECT `id`, `name`, `deleted` FROM `{$this->prefix}approval_process` WHERE `clientId` = :clientId ORDER BY `name`", [
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_ASSOC) as $row ) {
            $processes[(int)$row['id']] = ['name' => $row['name'], 'deleted' => $row['deleted'] == 1];
        }

        return $processes;
    }

    // Wer nutzt den Workflow? Ein genutzter Workflow darf nicht gelöscht werden.
    //
    // Container und Rollen im Papierkorb zählen mit: Beim endgültigen Löschen des Workflows würden sie ihn verlieren
    // (Fremdschlüssel) und nach dem Wiederherstellen ohne Workflow dastehen.
    // Rückgabe: ['containers' => [...], 'roles' => [...]], Einträge mit id, name, deleted, Container dazu type
    public function usage(
        int $id
    ): array
    {
        $params = [':id' => $id, ':clientId' => $this->clientId];

        return [
            'containers' => $this->run("SELECT `id`, `name`, `deleted`, `type` FROM `{$this->prefix}content_container` WHERE `defaultWorkflow` = :id AND `clientId` = :clientId ORDER BY `name`", $params)->fetchAll(PDO::FETCH_ASSOC),
            'roles' => $this->run("SELECT DISTINCT r.`id`, r.`name`, r.`deleted` FROM `{$this->prefix}role_workflow` AS rw INNER JOIN `{$this->prefix}role` AS r ON r.`id` = rw.`roleId` AND r.`clientId` = :clientId WHERE rw.`workflowId` = :id ORDER BY r.`name`", $params)->fetchAll(PDO::FETCH_ASSOC)
        ];
    }



    // Übersicht -----------------------------------------------------------------------------------

    // Workflows einer Seite. $search ist die aktive Suche, siehe SearchCriteria, leer = keine.
    public function page(
        ListState $list,
        array $search = []
    ): array
    {
        [$where, $params] = $this->filter($list, $search);

        // Sortierfeld und Reihenfolge lässt ListState nur aus festen Listen zu
        return $this->run("SELECT w.`id`, w.`name` FROM `{$this->prefix}workflow` AS w WHERE {$where} ORDER BY w.`{$list->sort}` {$list->order} LIMIT {$list->offset()}, {$list->itemsPerPage}", $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Anzahl der Workflows auf allen Seiten
    public function count(
        ListState $list,
        array $search = []
    ): int
    {
        [$where, $params] = $this->filter($list, $search);

        return (int)$this->run("SELECT COUNT(*) FROM `{$this->prefix}workflow` AS w WHERE {$where}", $params)->fetchColumn();
    }

    private function filter(
        ListState $list,
        array $search
    ): array
    {
        return SearchCriteria::table('w', ['name'])->append(
            'w.`clientId` = :clientId AND w.`deleted` '. ( $list->view === 'trash' ? '= 1' : 'IS NULL' ),
            [':clientId' => $this->clientId],
            $search
        );
    }



    // Speichern (nacheinander in einer Transaktion, siehe WorkflowService) ------------------------

    // Rückgabe: ID des neuen Workflows
    public function insert(
        array $columns,
        int $ugcId
    ): int
    {
        [$set, $params] = $this->set($columns);

        $this->run("INSERT INTO `{$this->prefix}workflow` SET {$set}, `clientId` = :clientId, `created` = NOW(), `createdBy` = :ugcId", $params + [
            ':clientId' => $this->clientId,
            ':ugcId' => $ugcId
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function update(
        int $id,
        array $columns,
        int $ugcId
    ): void
    {
        [$set, $params] = $this->set($columns);

        $this->run("UPDATE `{$this->prefix}workflow` SET {$set}, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId", $params + [
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    // Alle Freigabe-Prozesse eines Workflows ersetzen, $approvals wie in approvals()
    public function replaceApprovals(
        int $id,
        array $approvals
    ): void
    {
        $this->run("DELETE FROM `{$this->prefix}workflow_approval` WHERE `workflowId` = :id", [':id' => $id]);

        foreach( $approvals as $transition => $processId ) {
            $this->run("INSERT INTO `{$this->prefix}workflow_approval` SET `workflowId` = :id, `transition` = :transition, `processId` = :processId", [
                ':id' => $id,
                ':transition' => $transition,
                ':processId' => $processId
            ]);
        }
    }



    // Papierkorb ----------------------------------------------------------------------------------

    // Genutzte Workflows bleiben, wo sie sind. Das steht in derselben Anweisung, damit zwischen Prüfen
    // und Löschen niemand den Workflow zuordnen kann.
    public function moveToTrash(
        int $id,
        int $ugcId
    ): void
    {
        $this->run("UPDATE `{$this->prefix}workflow` AS w SET w.`deleted` = 1, w.`changed` = NOW(), w.`changedBy` = :ugcId WHERE w.`id` = :id AND w.`clientId` = :clientId AND w.`deleted` IS NULL AND {$this->unused()}", [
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
        $this->run("UPDATE `{$this->prefix}workflow` SET `deleted` = NULL, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId AND `deleted` = 1", [
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    // Workflows im Papierkorb endgültig löschen, genutzte bleiben. Mit $id nur diesen einen.
    // Die Zuordnungen der Freigabe-Prozesse löscht die Datenbank mit (Fremdschlüssel).
    public function deleteFromTrash(
        ?int $id = null
    ): void
    {
        $this->run("DELETE w FROM `{$this->prefix}workflow` AS w WHERE w.`clientId` = :clientId AND w.`deleted` = 1 AND {$this->unused()}". ( $id !== null ? " AND w.`id` = :id" : '' ),
            [':clientId' => $this->clientId] + ( $id !== null ? [':id' => $id] : [] )
        );
    }

    // Bedingung für die Tabelle "w": weder Container noch Rolle nutzen den Workflow
    private function unused(): string
    {
        return "NOT EXISTS ( SELECT 1 FROM `{$this->prefix}content_container` AS cc WHERE cc.`defaultWorkflow` = w.`id` )
AND NOT EXISTS ( SELECT 1 FROM `{$this->prefix}role_workflow` AS rw WHERE rw.`workflowId` = w.`id` )";
    }
}
