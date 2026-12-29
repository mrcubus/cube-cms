<?php

namespace Cube\Rule;

use Cube\Database\Repository;
use PDO;

/* Regeln in der Datenbank. Alle Abfragen für Regeln stehen hier, außer denen der Übersicht (RuleOverview). */

// Der Mandant steht fest im Objekt und gilt für jede Abfrage. Eine PDOException wird an den Aufrufer weitergereicht.
final class RuleRepository extends Repository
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
    ): ?Rule
    {
        $row = $this->run("SELECT * FROM `{$this->prefix}rule` WHERE `id` = :id AND `clientId` = :clientId LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetch(PDO::FETCH_ASSOC);

        return $row ? Rule::fromRow($row) : null;
    }

    // Liegen Regeln des Ordners im Papierkorb?
    public function hasTrash(
        int $folderId
    ): bool
    {
        return (bool)$this->run("SELECT `id` FROM `{$this->prefix}rule` WHERE `clientId` = :clientId AND `containerId` = :folderId AND `deleted` = 1 LIMIT 1", [
            ':clientId' => $this->clientId,
            ':folderId' => $folderId
        ])->fetchColumn();
    }

    // Gibt es im Mandanten eine andere aktive Regel mit diesem Namen, egal in welchem Ordner?
    public function nameTaken(
        string $name,
        ?int $exceptId = null
    ): bool
    {
        $sql = "SELECT `id` FROM `{$this->prefix}rule` WHERE `clientId` = :clientId AND `name` = :name AND `deleted` IS NULL";
        $params = [':clientId' => $this->clientId, ':name' => $name];

        if( $exceptId !== null ) {
            $sql .= " AND `id` != :id";
            $params[':id'] = $exceptId;
        }

        return (bool)$this->run($sql .' LIMIT 1', $params)->fetchColumn();
    }

    // Wer hat die Regel wann angelegt und zuletzt geändert? Siehe historyOf().
    public function history(
        int $id
    ): array
    {
        return $this->historyOf('rule', $id, $this->clientId);
    }

    // Sichtbare Ordner für die Navigation, $ids = nur diese: [['id' => ..., 'parentId' => ..., 'title' => ...], ...]
    public function folders(
        ?array $ids
    ): array
    {
        if( $ids === [] ) {
            return [];
        }

        $sql = "SELECT `id`, `parentId`, `name` AS `title` FROM `{$this->prefix}rule_container` WHERE `clientId` = ? AND `deleted` IS NULL AND `visibility` = 'visible'";

        if( $ids !== null ) {
            $sql .= ' AND `id` IN ('. implode(', ', array_fill(0, count($ids), '?')) .')';
        }

        return $this->run($sql, [$this->clientId, ...array_values($ids ?? [])])->fetchAll(PDO::FETCH_ASSOC);
    }

    // Beitragsarten und Medienordner, für die eine Regel verfügbar sein kann: [['id', 'parentId', 'title', 'type'], ...]
    public function containers(): array
    {
        return $this->run("SELECT `id`, `parentId`, `name` AS `title`, `type` FROM `{$this->prefix}content_container` WHERE `clientId` = :clientId AND `deleted` IS NULL ORDER BY `id`", [
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_ASSOC);
    }



    // Speichern -----------------------------------------------------------------------------------

    // Rückgabe: ID der neuen Regel
    public function insert(
        array $columns,
        int $ugcId
    ): int
    {
        [$set, $params] = $this->set($columns);

        $this->run("INSERT INTO `{$this->prefix}rule` SET {$set}, `clientId` = :clientId, `created` = NOW(), `createdBy` = :ugcId", $params + [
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

        $this->run("UPDATE `{$this->prefix}rule` SET {$set}, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId", $params + [
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }



    // Papierkorb und Löschen ----------------------------------------------------------------------

    // Die Zuweisungen zu Feldern entfallen sofort, beim Wiederherstellen kommen sie nicht zurück
    public function moveToTrash(
        int $id,
        int $ugcId
    ): void
    {
        $this->transaction(function() use ( $id, $ugcId ): void
        {
            $this->run("UPDATE `{$this->prefix}rule` SET `deleted` = 1, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId AND `deleted` IS NULL", [
                ':ugcId' => $ugcId,
                ':id' => $id,
                ':clientId' => $this->clientId
            ]);
            $this->unassign([$id]);
        });
    }

    public function restore(
        int $id,
        int $ugcId
    ): void
    {
        $this->run("UPDATE `{$this->prefix}rule` SET `deleted` = NULL, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId AND `deleted` = 1", [
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    public function delete(
        int $id
    ): void
    {
        $this->transaction(function() use ( $id ): void
        {
            $this->unassign([$id]);
            $this->run("DELETE FROM `{$this->prefix}rule` WHERE `id` = :id AND `clientId` = :clientId", [
                ':id' => $id,
                ':clientId' => $this->clientId
            ]);
        });
    }

    // Alle Regeln eines Ordners im Papierkorb endgültig löschen
    public function clearTrash(
        int $folderId
    ): void
    {
        $this->transaction(function() use ( $folderId ): void
        {
            $ids = $this->run("SELECT `id` FROM `{$this->prefix}rule` WHERE `clientId` = :clientId AND `containerId` = :folderId AND `deleted` = 1 FOR UPDATE", [
                ':clientId' => $this->clientId,
                ':folderId' => $folderId
            ])->fetchAll(PDO::FETCH_COLUMN);

            if( !$ids ) {
                return;
            }

            $this->unassign($ids);
            $this->run("DELETE FROM `{$this->prefix}rule` WHERE `clientId` = ? AND `id` IN (". implode(', ', array_fill(0, count($ids), '?')) .')', [$this->clientId, ...$ids]);
        });
    }

    // Zuweisungen zu Feldern entfernen. Der Fremdschlüssel leert nur die Regel, die Zeile bliebe stehen.
    private function unassign(
        array $ids
    ): void
    {
        $this->run("DELETE FROM `{$this->prefix}content_container_rules` WHERE `clientId` = ? AND `ruleId` IN (". implode(', ', array_fill(0, count($ids), '?')) .')', [$this->clientId, ...$ids]);
    }
}
