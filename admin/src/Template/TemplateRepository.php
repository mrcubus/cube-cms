<?php

namespace Cube\Template;

use Cube\Database\Repository;
use PDO;

/* Templates und Abfragen in der Datenbank. Alle Abfragen dafür stehen hier, außer denen der Übersicht (TemplateOverview). */

// Der Mandant steht fest im Objekt und gilt für jede Abfrage. Eine PDOException wird an den Aufrufer weitergereicht.
final class TemplateRepository extends Repository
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
    ): ?Template
    {
        $row = $this->run("SELECT * FROM `{$this->prefix}template` WHERE `id` = :id AND `clientId` = :clientId LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetch(PDO::FETCH_ASSOC);

        return $row ? Template::fromRow($row) : null;
    }

    // Liegen Templates oder Abfragen des Ordners im Papierkorb?
    public function hasTrash(
        int $folderId
    ): bool
    {
        return (bool)$this->run("SELECT `id` FROM `{$this->prefix}template` WHERE `clientId` = :clientId AND `containerId` = :folderId AND `deleted` = 1 LIMIT 1", [
            ':clientId' => $this->clientId,
            ':folderId' => $folderId
        ])->fetchColumn();
    }

    // Anderer aktiver Eintrag des Mandanten mit diesem Dateinamen, egal in welchem Ordner. null = der Name ist frei
    public function withFilename(
        string $filename,
        ?int $exceptId = null
    ): ?Template
    {
        $sql = "SELECT * FROM `{$this->prefix}template` WHERE `clientId` = :clientId AND `filename` = :filename AND `deleted` IS NULL";
        $params = [':clientId' => $this->clientId, ':filename' => $filename];

        if( $exceptId !== null ) {
            $sql .= " AND `id` != :id";
            $params[':id'] = $exceptId;
        }

        $row = $this->run($sql .' LIMIT 1', $params)->fetch(PDO::FETCH_ASSOC);

        return $row ? Template::fromRow($row) : null;
    }

    // Einträge zu diesen IDs, sortiert nach dem Dateinamen:
    // [['id' => ..., 'type' => code|query, 'folderId' => ..., 'filename' => ..., 'label' => ..., 'visible' => ...], ...]
    public function named(
        array $ids
    ): array
    {
        if( !$ids ) {
            return [];
        }

        return $this->run("SELECT t.`id`, t.`type`, t.`containerId` AS `folderId`, t.`filename`, t.`label`, ( tc.`visibility` = 'visible' ) AS `visible`
FROM `{$this->prefix}template` AS t
INNER JOIN `{$this->prefix}template_container` AS tc ON tc.`id` = t.`containerId`
WHERE t.`clientId` = ? AND t.`id` IN (". implode(', ', array_fill(0, count($ids), '?')) .")
ORDER BY t.`filename`", [$this->clientId, ...array_values($ids)])->fetchAll(PDO::FETCH_ASSOC);
    }

    // Wer hat das Template wann angelegt und zuletzt geändert? Siehe historyOf().
    public function history(
        int $id
    ): array
    {
        return $this->historyOf('template', $id, $this->clientId);
    }

    // Sichtbare Ordner für die Navigation, $ids = nur diese: [['id' => ..., 'parentId' => ..., 'title' => ...], ...]
    public function folders(
        ?array $ids
    ): array
    {
        if( $ids === [] ) {
            return [];
        }

        $sql = "SELECT `id`, `parentId`, `name` AS `title` FROM `{$this->prefix}template_container` WHERE `clientId` = ? AND `deleted` IS NULL AND `visibility` = 'visible'";

        if( $ids !== null ) {
            $sql .= ' AND `id` IN ('. implode(', ', array_fill(0, count($ids), '?')) .')';
        }

        return $this->run($sql, [$this->clientId, ...array_values($ids ?? [])])->fetchAll(PDO::FETCH_ASSOC);
    }

    // Beitragsarten und Medienordner für die Masken der Templates und Abfragen: [['id', 'parentId', 'title', 'type'], ...]
    public function containers(): array
    {
        return $this->run("SELECT `id`, `parentId`, `name` AS `title`, `type` FROM `{$this->prefix}content_container` WHERE `clientId` = :clientId AND `deleted` IS NULL ORDER BY `id`", [
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_ASSOC);
    }



    // Speichern -----------------------------------------------------------------------------------

    // Rückgabe: ID des neuen Eintrags
    public function insert(
        array $columns,
        int $ugcId
    ): int
    {
        [$set, $params] = $this->set($columns);

        $this->run("INSERT INTO `{$this->prefix}template` SET {$set}, `clientId` = :clientId, `version` = 1, `created` = NOW(), `createdBy` = :ugcId", $params + [
            ':clientId' => $this->clientId,
            ':ugcId' => $ugcId
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function update(
        int $id,
        array $columns,
        bool $newVersion,  # Wurde der bisherige Stand als Version gesichert?
        int $ugcId
    ): void
    {
        [$set, $params] = $this->set($columns);

        $this->run("UPDATE `{$this->prefix}template` SET {$set}, `version` = `version` + :step, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId", $params + [
            ':step' => $newVersion ? 1 : 0,
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    // Das Template ist nur noch in diesen Containern (IDs) Standard
    public function limitDefault(
        int $id,
        array $containerIds
    ): void
    {
        $sql = "UPDATE `{$this->prefix}content_container` SET `defaultTemplate` = NULL WHERE `defaultTemplate` = ? AND `clientId` = ?";

        if( $containerIds ) {
            $sql .= ' AND `id` NOT IN ('. implode(', ', array_fill(0, count($containerIds), '?')) .')';
        }

        $this->run($sql, [$id, $this->clientId, ...array_values($containerIds)]);
    }



    // Versionen -----------------------------------------------------------------------------------

    // Frühere Stände, der neueste zuerst: [['version' => ..., 'date' => ..., 'deleted' => ..., 'firstname' => ..., 'lastname' => ...], ...]
    public function versions(
        int $id
    ): array
    {
        return $this->run("SELECT
    v.`version`,
    COALESCE(v.`changed`, v.`created`) AS `date`,
    ( ugc.`deleted` = 1 OR g.`deleted` = 1 ) AS `deleted`,
    u.`firstname`,
    u.`lastname`
FROM `{$this->prefix}template_version` AS v
LEFT JOIN `{$this->prefix}user_group_client` AS ugc ON ugc.`id` = IF(v.`changed` IS NULL, v.`createdBy`, v.`changedBy`) AND ugc.`clientId` = v.`clientId`
LEFT JOIN `{$this->prefix}user` AS u ON u.`id` = ugc.`userId`
LEFT JOIN `{$this->prefix}group` AS g ON g.`id` = ugc.`groupId`
WHERE v.`templateId` = :id AND v.`clientId` = :clientId
ORDER BY v.`version` DESC", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function hasVersions(
        int $id
    ): bool
    {
        return (bool)$this->run("SELECT `id` FROM `{$this->prefix}template_version` WHERE `templateId` = :id AND `clientId` = :clientId LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetchColumn();
    }

    public function version(
        int $id,
        int $version
    ): ?Template
    {
        $row = $this->run("SELECT * FROM `{$this->prefix}template_version` WHERE `templateId` = :id AND `clientId` = :clientId AND `version` = :version LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId,
            ':version' => $version
        ])->fetch(PDO::FETCH_ASSOC);

        return $row ? Template::fromRow($row) : null;
    }

    // Wer hat den früheren Stand angelegt und zuletzt geändert? $versionId siehe Template
    public function versionHistory(
        int $versionId
    ): array
    {
        return $this->historyOf('template_version', $versionId, $this->clientId);
    }

    // Jetzigen Stand als Version sichern, danach gibt es höchstens $max davon
    public function saveVersion(
        int $id,
        ?string $code,  # Inhalt der Datei, null bei Abfragen
        int $max
    ): void
    {
        $columns = '`clientId`, `containerId`, `version`, `type`, `random`, `filename`, `label`, `comment`, `available`, `selectable`, `default`, `cachetime`, `containers`, `sort`, `order`, `created`, `createdBy`, `changed`, `changedBy`';

        $this->run("INSERT INTO `{$this->prefix}template_version` (`templateId`, `code`, {$columns})
SELECT `id`, :code, {$columns} FROM `{$this->prefix}template` WHERE `id` = :id AND `clientId` = :clientId", [
            ':code' => $code === '' ? null : $code,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);

        // Älteste Version, die noch bleibt
        $oldest = $this->run("SELECT `version` FROM `{$this->prefix}template_version` WHERE `templateId` = :id AND `clientId` = :clientId ORDER BY `version` DESC LIMIT ". max($max - 1, 0) .', 1', [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetchColumn();

        if( $oldest !== false ) {
            $this->run("DELETE FROM `{$this->prefix}template_version` WHERE `templateId` = :id AND `clientId` = :clientId AND `version` < :oldest", [
                ':id' => $id,
                ':clientId' => $this->clientId,
                ':oldest' => $oldest
            ]);
        }
    }



    // Papierkorb und Löschen ----------------------------------------------------------------------

    public function moveToTrash(
        int $id,
        int $ugcId
    ): void
    {
        $this->run("UPDATE `{$this->prefix}template` SET `deleted` = 1, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId AND `deleted` IS NULL", [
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
        $this->run("UPDATE `{$this->prefix}template` SET `deleted` = NULL, `version` = `version` + 1, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId AND `deleted` = 1", [
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    // Rückgabe wie bei remove()
    public function delete(
        int $id
    ): array
    {
        return $this->transaction(fn() => $this->remove([$id]));
    }

    // Alles endgültig löschen, was aus dem Ordner im Papierkorb liegt. Rückgabe wie bei remove()
    public function clearTrash(
        int $folderId
    ): array
    {
        return $this->transaction(fn() => $this->remove(
            $this->run("SELECT `id` FROM `{$this->prefix}template` WHERE `clientId` = :clientId AND `containerId` = :folderId AND `deleted` = 1 FOR UPDATE", [
                ':clientId' => $this->clientId,
                ':folderId' => $folderId
            ])->fetchAll(PDO::FETCH_COLUMN)
        ));
    }

    // Templates samt ihren Versionen löschen und aus Beiträgen entfernen. Nur innerhalb von transaction() aufrufen.
    // Rückgabe: Templates, deren Dateien nach dem Festschreiben weg können: [ID => random], siehe TemplateFiles::delete()
    public function remove(
        array $ids
    ): array
    {
        if( !$ids ) {
            return [];
        }

        $in = implode(', ', array_fill(0, count($ids), '?'));
        $params = [$this->clientId, ...array_values($ids)];

        $files = $this->run("SELECT `id`, `random` FROM `{$this->prefix}template` WHERE `clientId` = ? AND `id` IN ({$in}) AND `type` = 'code'", $params)->fetchAll(PDO::FETCH_KEY_PAIR);

        // Das System-Feld "template" eines Beitrags enthält die ID in einer JSON-Liste, meist als Text: ["34"]
        foreach( $ids as $id ) {
            $this->run("UPDATE `{$this->prefix}content` SET `content` = NULL WHERE `clientId` = :clientId AND `fieldname` = 'template' AND JSON_VALID(`content`) AND ( JSON_CONTAINS(`content`, :asText) OR JSON_CONTAINS(`content`, :asNumber) )", [
                ':clientId' => $this->clientId,
                ':asText' => json_encode([(string)$id]),
                ':asNumber' => json_encode([(int)$id])
            ]);
        }

        // Kein Fremdschlüssel auf das Template
        $this->run("DELETE FROM `{$this->prefix}template_version` WHERE `clientId` = ? AND `templateId` IN ({$in})", $params);
        $this->run("DELETE FROM `{$this->prefix}template` WHERE `clientId` = ? AND `id` IN ({$in})", $params);

        return $files;
    }
}
