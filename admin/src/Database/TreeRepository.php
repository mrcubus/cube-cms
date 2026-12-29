<?php

namespace Cube\Database;

use PDO;

/* Gemeinsames der Einträge, die als Baum angeordnet sind, z.B. Gruppen und Ordner für Regeln */

// Jede dieser Tabellen hat die Spalten id, parentId, depth, clientId, name, deleted, version, created(By) und changed(By).
// Der Mandant steht fest im Objekt und gilt für jede Abfrage. Eine PDOException wird an den Aufrufer weitergereicht.
abstract class TreeRepository extends Repository
{
    // Tabelle ohne Präfix
    protected const TABLE = '';

    public function __construct(
        PDO $pdo,
        string $prefix,
        protected readonly int $clientId
    )
    {
        parent::__construct($pdo, $prefix);
    }

    // Weitere Bedingung, wenn sich mehrere Arten von Einträgen eine Tabelle teilen: beginnt mit " AND"
    protected function scope(): string
    {
        return '';
    }

    // Name der Tabelle für eine Abfrage
    protected function table(): string
    {
        return "`{$this->prefix}". static::TABLE .'`';
    }



    // Lesen ---------------------------------------------------------------------------------------

    // Datensatz mit allen Spalten, null = gibt es nicht
    protected function row(
        int $id
    ): ?array
    {
        return $this->run("SELECT * FROM {$this->table()} WHERE `id` = :id AND `clientId` = :clientId{$this->scope()} LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function hasTrash(): bool
    {
        return (bool)$this->run("SELECT `id` FROM {$this->table()} WHERE `clientId` = :clientId AND `deleted` = 1{$this->scope()} LIMIT 1", [
            ':clientId' => $this->clientId
        ])->fetchColumn();
    }

    // Liegt etwas darunter? Mit $withTrash zählen auch Einträge im Papierkorb.
    public function hasChildren(
        int $id,
        bool $withTrash = false
    ): bool
    {
        return (bool)$this->run("SELECT `id` FROM {$this->table()} WHERE `parentId` = :id AND `clientId` = :clientId". ( $withTrash ? '' : ' AND `deleted` IS NULL' ) .' LIMIT 1', [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetchColumn();
    }

    // Gibt es einen anderen aktiven Eintrag mit diesem Namen?
    public function nameTaken(
        string $name,
        ?int $exceptId = null
    ): bool
    {
        $sql = "SELECT `id` FROM {$this->table()} WHERE `clientId` = :clientId AND `name` = :name AND `deleted` IS NULL{$this->scope()}";
        $params = [':clientId' => $this->clientId, ':name' => $name];

        if( $exceptId !== null ) {
            $sql .= " AND `id` != :id";
            $params[':id'] = $exceptId;
        }

        return (bool)$this->run($sql .' LIMIT 1', $params)->fetchColumn();
    }

    // Wer hat den Eintrag wann angelegt und zuletzt geändert? Siehe historyOf().
    public function history(
        int $id
    ): array
    {
        return $this->historyOf(static::TABLE, $id, $this->clientId);
    }

    // Mögliche Eltern, sortiert wie im Baum: [ID => ['title' => ..., 'depth' => ...]].
    // Ohne den Eintrag selbst und alles darunter, sonst entstünde ein Kreis.
    public function parents(
        array $lang,
        ?int $exceptId = null
    ): array
    {
        require_once __DIR__ .'/../../function/function.cbBuildNestedParentArray.php';

        $rows = $this->run("SELECT `id`, `parentId`, `name` AS `title` FROM {$this->table()} WHERE `clientId` = :clientId AND `deleted` IS NULL{$this->scope()}", [
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_ASSOC);

        $tree = cbBuildNestedParentArray($rows, $lang, $exceptId);
        cbSortNestedParentArray($tree, 'title', 'asc');

        return cbBuildFlatParentArray($tree);
    }



    // Speichern (nacheinander in einer Transaktion, siehe z.B. GroupService) ---------------------------

    // Rückgabe: ID des neuen Eintrags
    public function insert(
        array $columns,
        int $ugcId
    ): int
    {
        [$set, $params] = $this->set($columns);

        $this->run("INSERT INTO {$this->table()} SET {$set}, `clientId` = :clientId, `created` = NOW(), `createdBy` = :ugcId", $params + [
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

        $this->run("UPDATE {$this->table()} SET {$set}, ". ( $newVersion ? "`version` = `version`+1, " : '' ) ."`changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId", $params + [
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    // Tiefe aller Kinder, Enkel usw. nach einem Umzug anpassen, $depth ist die Tiefe des Eintrags selbst
    public function updateChildDepths(
        int $id,
        int $depth
    ): void
    {
        $this->run("UPDATE {$this->table()} AS e INNER JOIN (
    WITH RECURSIVE `below` AS (
        SELECT `id`, 1 AS `level` FROM {$this->table()} WHERE `parentId` = :id AND `clientId` = :clientId1
        UNION ALL
        SELECT c.`id`, b.`level` + 1 FROM {$this->table()} AS c INNER JOIN `below` AS b ON c.`parentId` = b.`id` WHERE c.`clientId` = :clientId2 AND b.`level` < 50
    )
    SELECT `id`, `level` FROM `below`
) AS b ON b.`id` = e.`id` SET e.`depth` = :depth + b.`level`", [
            ':id' => $id,
            ':clientId1' => $this->clientId,
            ':clientId2' => $this->clientId,
            ':depth' => $depth
        ]);
    }



    // Papierkorb ----------------------------------------------------------------------------------

    public function restore(
        int $id,
        int $ugcId
    ): void
    {
        $this->run("UPDATE {$this->table()} SET `deleted` = NULL, `changed` = NOW(), `changedBy` = :ugcId, `version` = `version`+1 WHERE `id` = :id AND `clientId` = :clientId AND `deleted` = 1", [
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    // IDs der Einträge im Papierkorb, die endgültig gelöscht werden können, mit $id höchstens dieser eine.
    // Die Einträge sind danach gesperrt: Zwischen Prüfen und Löschen darf sich nichts ändern. Nur in einer Transaktion aufrufen.
    //
    // Ein Eintrag mit einem Unterpunkt, der nicht mitgelöscht wird, bleibt. Der Unterpunkt hinge sonst in der Luft.
    protected function lockDeletable(
        ?int $id = null
    ): array
    {
        $rows = $this->run("SELECT `id`, `parentId`, `deleted` FROM {$this->table()} WHERE `clientId` = :clientId{$this->scope()} FOR UPDATE", [
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_ASSOC);

        $delete = [];

        foreach( $rows as $row ) {
            if( $row['deleted'] == 1 && ( $id === null || (int)$row['id'] === $id ) ) {
                $delete[(int)$row['id']] = true;
            }
        }

        // Bleibt ein Unterpunkt, bleibt auch der Eintrag darüber. Wiederholen, bis sich nichts mehr ändert.
        do {
            $before = count($delete);

            foreach( $rows as $row ) {
                if( $row['parentId'] !== null && !isset($delete[(int)$row['id']]) ) {
                    unset($delete[(int)$row['parentId']]);
                }
            }
        } while( count($delete) < $before );

        return array_keys($delete);
    }
}
