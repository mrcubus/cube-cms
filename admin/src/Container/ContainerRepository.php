<?php

namespace Cube\Container;

use Cube\Database\TreeRepository;
use PDO;

/* Beitragsarten oder Medien-Ordner in der Datenbank. Alle Abfragen dafür stehen hier oder in TreeRepository, außer denen der Übersicht (ContainerOverview). */

final class ContainerRepository extends TreeRepository
{
    protected const TABLE = 'content_container';

    public function __construct(
        PDO $pdo,
        string $prefix,
        int $clientId,
        private readonly ContainerType $type
    )
    {
        parent::__construct($pdo, $prefix, $clientId);
    }

    // Beide Arten stehen in derselben Tabelle
    protected function scope(): string
    {
        return " AND `type` = '{$this->type->value}'";
    }

    public function find(
        int $id
    ): ?Container
    {
        $row = $this->row($id);

        return $row ? Container::fromRow($row) : null;
    }

    // Aktive Workflows: [ID => Name]
    public function workflows(): array
    {
        return $this->run("SELECT `id`, `name` FROM `{$this->prefix}workflow` WHERE `clientId` = :clientId AND `deleted` IS NULL", [
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    // Aktive Templates, die für diesen Container als Standard wählbar sind: [ID => Bezeichnung]
    public function templates(
        int $id
    ): array
    {
        return $this->run("SELECT `id`, `label` FROM `{$this->prefix}template` WHERE `clientId` = :clientId AND `deleted` IS NULL AND JSON_CONTAINS(`default`, :id)", [
            ':clientId' => $this->clientId,
            ':id' => (string)$id
        ])->fetchAll(PDO::FETCH_KEY_PAIR);
    }



    // Speichern -----------------------------------------------------------------------------------

    public function insert(
        array $columns,
        int $ugcId
    ): int
    {
        return parent::insert(['type' => $this->type->value] + $columns, $ugcId);
    }

    // Rückgabe: ID des neuen Felds
    public function insertField(
        int $containerId,
        array $columns,
        int $ugcId
    ): int
    {
        [$set, $params] = $this->set(['containerId' => $containerId] + $columns);

        $this->run("INSERT INTO `{$this->prefix}fields` SET {$set}, `clientId` = :clientId, `created` = NOW(), `createdBy` = :ugcId", $params + [
            ':clientId' => $this->clientId,
            ':ugcId' => $ugcId
        ]);

        return (int)$this->pdo->lastInsertId();
    }



    // Papierkorb ----------------------------------------------------------------------------------

    public function moveToTrash(
        int $id,
        int $ugcId
    ): void
    {
        $this->run("UPDATE {$this->table()} SET `deleted` = 1, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId AND `deleted` IS NULL", [
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    // Wiederhergestellte Container sind erst einmal verborgen
    public function restore(
        int $id,
        int $ugcId
    ): void
    {
        $this->run("UPDATE {$this->table()} SET `deleted` = NULL, `visibility` = 'hidden', `changed` = NOW(), `changedBy` = :ugcId, `version` = `version`+1 WHERE `id` = :id AND `clientId` = :clientId AND `deleted` = 1", [
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    // Container im Papierkorb samt Beiträgen, Feldern und allen Verweisen endgültig löschen. Mit $id nur diesen einen.
    // Rückgabe: Dateien, die jetzt weg können, siehe cbMediaDeleteFiles()
    //
    // Ausdrücklich in dieser Reihenfolge, denn auf Beiträge, Felder und Container zeigen Fremdschlüssel.
    public function deleteFromTrash(
        ?int $id = null
    ): array
    {
        require_once __DIR__ .'/../../function/function.cbPostsDelete.php';

        return $this->transaction(function() use ( $id ): array
        {
            $ids = $this->lockDeletable($id);

            if( !$ids ) {
                return [];
            }

            $in = implode(', ', array_fill(0, count($ids), '?'));
            $params = [$this->clientId, ...$ids];

            $watermarks = $this->run("SELECT `watermarkFile` FROM `{$this->prefix}fields` WHERE `clientId` = ? AND `containerId` IN ({$in}) AND `type` = 'thumbnail' AND `watermarkFile` IS NOT NULL", $params)->fetchAll(PDO::FETCH_COLUMN);

            // Beiträge samt vererbten Absätzen, Feldinhalten und Verknüpfungen, danach Feldinhalte ohne Beitrag
            $posts = $this->run("SELECT `id` FROM `{$this->prefix}posts` WHERE `clientId` = ? AND `containerId` IN ({$in})", $params)->fetchAll(PDO::FETCH_COLUMN);
            $files = cbPostsDeleteRecords($this->pdo, $this->clientId, $posts);
            $this->run("DELETE FROM `{$this->prefix}content` WHERE `clientId` = ? AND `containerId` IN ({$in})", $params);

            // Offene Aufträge für Vorschaubilder und Workflows der Rollen
            $this->run("DELETE FROM `{$this->prefix}job` WHERE `clientId` = ? AND `containerId` IN ({$in})", $params);
            $this->run("DELETE FROM `{$this->prefix}role_workflow` WHERE `containerId` IN ({$in})", $ids);

            $this->removeReferences('template', $ids);
            $this->removeReferences('fields', $ids);
            $this->deleteFields($ids);

            $this->run("DELETE FROM {$this->table()} WHERE `clientId` = ? AND `id` IN ({$in})", $params);

            return [...$watermarks, ...$files];
        });
    }

    // Felder der Container löschen, vorher alles lösen, was auf sie zeigt
    private function deleteFields(
        array $ids
    ): void
    {
        $in = implode(', ', array_fill(0, count($ids), '?'));
        $fields = "SELECT `id` FROM `{$this->prefix}fields` WHERE `clientId` = ? AND `containerId` IN ({$in})";
        $fieldIds = $this->run($fields, [$this->clientId, ...$ids])->fetchAll(PDO::FETCH_COLUMN);

        foreach( array_chunk($fieldIds, 1000) as $chunk )
        {
            $chunkIn = implode(', ', array_fill(0, count($chunk), '?'));

            $this->run("UPDATE `{$this->prefix}fields` SET `targetField` = NULL WHERE `clientId` = ? AND `targetField` IN ({$chunkIn})", [$this->clientId, ...$chunk]);
            $this->run("UPDATE `{$this->prefix}fields` SET `subfield` = NULL WHERE `clientId` = ? AND `subfield` IN ({$chunkIn})", [$this->clientId, ...$chunk]);
            $this->run("DELETE FROM `{$this->prefix}relation` WHERE `fieldId` IN ({$chunkIn})", $chunk);
        }

        $this->run("DELETE FROM `{$this->prefix}fields` WHERE `clientId` = ? AND `containerId` IN ({$in})", [$this->clientId, ...$ids]);
    }

    // Container aus den Listen in Abfragen (template) und Link-Feldern (fields) nehmen, eine leere Liste wird NULL.
    // Die IDs stehen dort als Zahl oder als Text: [12] oder ["12"]
    private function removeReferences(
        string $table,
        array $ids
    ): void
    {
        $lists = $this->run("SELECT `id`, `containers` FROM `{$this->prefix}{$table}` WHERE `clientId` = :clientId AND JSON_TYPE(`containers`) = 'ARRAY'", [
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_KEY_PAIR);

        foreach( $lists as $id => $list )
        {
            $before = json_decode($list, true) ?? [];
            $after = array_values(array_filter($before, fn($value) => !is_scalar($value) || !in_array((string)$value, array_map('strval', $ids), true)));

            if( count($after) < count($before) ) {
                $this->run("UPDATE `{$this->prefix}{$table}` SET `containers` = :containers WHERE `id` = :id AND `clientId` = :clientId", [
                    ':containers' => $after ? json_encode($after) : null,
                    ':id' => $id,
                    ':clientId' => $this->clientId
                ]);
            }
        }
    }
}
