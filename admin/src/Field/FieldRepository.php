<?php

namespace Cube\Field;

use Cube\Database\Repository;
use Cube\Structure\Structure;
use PDO;

/* Felder der Container in der Datenbank. Alle Abfragen dafür stehen hier. */

// Der Mandant steht fest im Objekt und gilt für jede Abfrage. Eine PDOException wird an den Aufrufer weitergereicht.
final class FieldRepository extends Repository
{
    public function __construct(
        PDO $pdo,
        string $prefix,
        public readonly int $clientId
    )
    {
        parent::__construct($pdo, $prefix);
    }



    // Lesen ---------------------------------------------------------------------------------------

    // null = gibt es nicht. Das gilt auch für Links und Relationen, deren Ziele alle im Papierkorb liegen.
    public function find(
        int $id
    ): ?Field
    {
        $row = $this->run("SELECT f.*, c.`type` AS `containerType` FROM `{$this->prefix}fields` AS f INNER JOIN `{$this->prefix}content_container` AS c ON c.`id` = f.`containerId` WHERE f.`id` = :id AND f.`clientId` = :clientId LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetch(PDO::FETCH_ASSOC);

        if( !$row ) {
            return null;
        }

        // Gespeicherter Name, siehe FieldService::commonColumns()
        $values = ['storedLabel' => $row['label']];
        $row['label'] = FieldLabel::of($row['fieldname'], $row['label']);
        $targets = Field::targets($row);

        if( is_array($targets) && in_array($row['type'], ['link', 'relation'], true) )
        {
            $values['containers'] = array_values(array_intersect($this->activeContainers(), $targets));

            if( !$values['containers'] ) {
                return null;
            }
        }

        if( $row['type'] === 'relation' ) {
            $values['subfield'] = $row['mode'] !== 'embed' && $row['subfield'] !== null ? $this->subfield((int)$row['subfield']) : null;
        }

        return Field::fromRow($row, $values);
    }

    // IDs aller Container, die nicht im Papierkorb liegen
    public function activeContainers(): array
    {
        return $this->run("SELECT `id` FROM `{$this->prefix}content_container` WHERE `clientId` = :clientId AND `deleted` IS NULL ORDER BY `id`", [
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_COLUMN);
    }

    // Zusätzliches Feld einer Relation: ['id' => ..., 'containerId' => ..., 'fieldname' => ..., 'label' => ...]
    private function subfield(
        int $id
    ): ?array
    {
        $row = $this->run("SELECT `id`, `containerId`, `fieldname`, `label` FROM `{$this->prefix}fields` WHERE `id` = :id AND `clientId` = :clientId LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetch(PDO::FETCH_ASSOC);

        return $row ? ['label' => FieldLabel::of($row['fieldname'], $row['label'])] + $row : null;
    }

    // Alle Felder eines Containers, sortiert nach Label: [ID => ['id' => ..., 'label' => ..., 'fieldname' => ..., 'type' => ...]]
    public function all(
        int $containerId
    ): array
    {
        $fields = FieldLabel::rows($this->run("SELECT `id`, `id`, `label`, `fieldname`, `type` FROM `{$this->prefix}fields` WHERE `containerId` = :containerId AND `clientId` = :clientId ORDER BY `label`", [
            ':containerId' => $containerId,
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_ASSOC | PDO::FETCH_UNIQUE));

        $labels = cbSortAlphabet(array_column($fields, 'label', 'id'));

        return array_replace($labels, $fields);
    }

    // Felder eines Containers mit einem dieser Typen, sortiert: [ID => Label]
    public function labels(
        int $containerId,
        array $types
    ): array
    {
        $rows = $this->run("SELECT `id`, `label`, `fieldname` FROM `{$this->prefix}fields` WHERE `containerId` = ? AND `clientId` = ? AND `type` IN (". implode(', ', array_fill(0, count($types), '?')) .')', [
            $containerId,
            $this->clientId,
            ...$types
        ])->fetchAll(PDO::FETCH_ASSOC | PDO::FETCH_UNIQUE);

        return cbSortAlphabet(array_map(fn(array $row) => FieldLabel::of($row['fieldname'], $row['label']), $rows));
    }

    // Felder, die eine Relation von den Beiträgen eines Containers zusätzlich zeigen kann
    public function subfields(
        int $containerId
    ): array
    {
        return $this->labels($containerId, ['text', 'date', 'float', 'integer', 'thumbnail', 'upload']);
    }

    // Einstellungen eines Feldes vom Typ "Aktion" (siehe Type\ActionConfig), null = Feld fehlt, ist nicht bearbeitbar
    // oder nicht eingerichtet
    public function actionConfig(
        int $id,
        int $containerId,
        string $area  # content oder media
    ): ?array
    {
        $config = $this->run("SELECT f.`action` FROM `{$this->prefix}fields` AS f INNER JOIN `{$this->prefix}content_container` AS c ON c.`id` = f.`containerId` AND c.`clientId` = f.`clientId` WHERE f.`id` = :id AND f.`containerId` = :containerId AND f.`clientId` = :clientId AND f.`type` = 'action' AND f.`edit` = 1 AND c.`type` = :area AND c.`deleted` IS NULL LIMIT 1", [
            ':id' => $id,
            ':containerId' => $containerId,
            ':clientId' => $this->clientId,
            ':area' => $area
        ])->fetchColumn();
        $config = is_string($config) ? json_decode($config, true) : null;

        return is_array($config) ? $config : null;
    }

    // Felder, die eine Aktion lesen oder füllen kann: [ID => ['label' => ..., 'type' => ..., 'fieldname' => ...]]
    public function actionFields(
        int $containerId
    ): array
    {
        return FieldLabel::rows($this->run("SELECT `id`, `label`, `type`, `fieldname` FROM `{$this->prefix}fields` WHERE `containerId` = :containerId AND `clientId` = :clientId AND `type` IN ('text', 'integer', 'float', 'date', 'coordinates') AND `fieldname` NOT IN ('id', 'changed', 'changedBy', 'created', 'createdBy') ORDER BY `label`", [
            ':containerId' => $containerId,
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_ASSOC | PDO::FETCH_UNIQUE));
    }

    // Gegenstück einer Relation: ['containerId' => ..., 'fieldname' => ..., 'label' => ..., 'mode' => ...], null = fehlt
    public function counterpart(
        Field $field
    ): ?array
    {
        return $this->run("SELECT `containerId`, `fieldname`, `label`, `mode` FROM `{$this->prefix}fields` WHERE `id` = :id AND `clientId` = :clientId LIMIT 1", [
            ':id' => $field->targetField,
            ':clientId' => $this->clientId
        ])->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function nameTaken(
        int $containerId,
        string $fieldname,
        ?int $exceptId = null
    ): bool
    {
        return (bool)$this->run("SELECT `id` FROM `{$this->prefix}fields` WHERE `containerId` = :containerId AND `clientId` = :clientId AND `fieldname` = :fieldname AND `id` != :id LIMIT 1", [
            ':containerId' => $containerId,
            ':clientId' => $this->clientId,
            ':fieldname' => $fieldname,
            ':id' => $exceptId ?? 0
        ])->fetchColumn();
    }

    // Wer hat das Feld wann angelegt und zuletzt geändert? Siehe historyOf().
    public function history(
        int $id
    ): array
    {
        return $this->historyOf('fields', $id, $this->clientId);
    }

    // Werden die Thumbnails des Felds noch neu erzeugt?
    public function hasJob(
        int $id
    ): bool
    {
        return (bool)$this->run("SELECT `id` FROM `{$this->prefix}job` WHERE `fieldId` = :id AND `clientId` = :clientId LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetchColumn();
    }



    // Speichern (nacheinander in einer Transaktion, siehe FieldService) ---------------------------------

    // Rückgabe: ID des neuen Felds
    public function insert(
        int $containerId,
        string $type,
        array $columns,
        int $ugcId
    ): int
    {
        [$set, $params] = $this->set(['containerId' => $containerId, 'type' => $type] + $columns);

        $this->run("INSERT INTO `{$this->prefix}fields` SET {$set}, `clientId` = :clientId, `created` = NOW(), `createdBy` = :ugcId", $params + [
            ':clientId' => $this->clientId,
            ':ugcId' => $ugcId
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    // Leeren Inhalt für ein neues Feld bei jedem vorhandenen Beitrag anlegen
    public function insertContents(
        int $id
    ): void
    {
        $this->run("INSERT INTO `{$this->prefix}content` (`containerId`, `clientId`, `postId`, `fieldId`, `fieldname`, `type`) SELECT f.`containerId`, f.`clientId`, p.`id`, f.`id`, f.`fieldname`, f.`type` FROM `{$this->prefix}fields` AS f INNER JOIN `{$this->prefix}posts` AS p ON p.`containerId` = f.`containerId` WHERE f.`id` = :id AND f.`clientId` = :clientId", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    public function update(
        int $id,
        array $columns,
        ?int $ugcId = null  # null = der Benutzer hat nicht dieses Feld geändert, sondern ein anderes
    ): void
    {
        [$set, $params] = $this->set($columns);

        if( $ugcId !== null ) {
            $set .= ', `changed` = NOW(), `changedBy` = :ugcId';
            $params[':ugcId'] = $ugcId;
        }

        $this->run("UPDATE `{$this->prefix}fields` SET {$set} WHERE `id` = :id AND `clientId` = :clientId", $params + [
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    // Der Feldname steht auch bei den Inhalten und Verknüpfungen
    public function rename(
        Field $field,
        string $fieldname
    ): void
    {
        $this->run("UPDATE `{$this->prefix}content` SET `fieldname` = :fieldname WHERE `fieldId` = :id AND `clientId` = :clientId", [
            ':fieldname' => $fieldname,
            ':id' => $field->id,
            ':clientId' => $this->clientId
        ]);

        if( in_array($field->type, ['link', 'relation'], true) ) {
            $this->run("UPDATE `{$this->prefix}relation` SET `fieldname` = :fieldname WHERE `fieldId` = :id", [
                ':fieldname' => $fieldname,
                ':id' => $field->id
            ]);
        }
    }

    // Gegenstück einer Relation aus der Bearbeiten-Maske nehmen
    public function hideCounterparts(
        int $id
    ): void
    {
        $this->run("UPDATE `{$this->prefix}fields` SET `edit` = NULL WHERE `targetField` = :id AND `clientId` = :clientId", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    // Thumbnails neu erzeugen lassen, siehe Thumbnail\RebuildController
    public function insertJob(
        int $id,
        int $containerId
    ): void
    {
        $this->run("INSERT INTO `{$this->prefix}job` SET `clientId` = :clientId, `containerId` = :containerId, `fieldId` = :id", [
            ':clientId' => $this->clientId,
            ':containerId' => $containerId,
            ':id' => $id
        ]);
    }



    // Löschen (nacheinander in einer Transaktion, siehe FieldService) -----------------------------------

    // Strukturen der Container lesen und bis zum Ende der Transaktion sperren: [Container-ID => Structure], ohne nicht lesbare
    public function lockStructures(
        array $containerIds
    ): array
    {
        $structures = [];

        foreach( array_unique($containerIds) as $id ) {
            $structures[$id] = Structure::fromJson($this->run("SELECT `structure` FROM `{$this->prefix}content_container` WHERE `id` = :id AND `clientId` = :clientId FOR UPDATE", [
                ':id' => $id,
                ':clientId' => $this->clientId
            ])->fetchColumn() ?: null);
        }

        return array_filter($structures);
    }

    public function saveStructure(
        int $containerId,
        Structure $structure
    ): void
    {
        $this->run("UPDATE `{$this->prefix}content_container` SET `structure` = :structure WHERE `id` = :id AND `clientId` = :clientId", [
            ':structure' => $structure->json(),
            ':id' => $containerId,
            ':clientId' => $this->clientId
        ]);
    }

    // Dateien und Vorschaubilder, die in den Beiträgen zu diesem Feld gehören, sonst leer
    public function files(
        int $id
    ): array
    {
        return $this->run("SELECT DISTINCT `content` FROM `{$this->prefix}content` WHERE `fieldId` = :id AND `clientId` = :clientId AND `type` IN ('thumbnail', 'upload') AND `content` IS NOT NULL AND `content` != ''", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_COLUMN);
    }

    // Feld samt Inhalten, zugewiesenen Regeln und allen Verweisen löschen.
    // Verknüpfungen und offene Jobs entfernt die Datenbank selbst (ON DELETE CASCADE).
    public function delete(
        int $id,
        int $containerId
    ): void
    {
        // Verweise anderer Felder: Quelle eines Thumbnails, Gegenstück einer Relation, Suchmaschinen-Vorschau
        foreach( ['targetField', 'serpTitle', 'serpDescription'] as $column ) {
            $this->run("UPDATE `{$this->prefix}fields` SET `{$column}` = NULL WHERE `{$column}` = :id AND `clientId` = :clientId", [
                ':id' => $id,
                ':clientId' => $this->clientId
            ]);
        }

        $indexes = $this->run("SELECT `id`, `index` FROM `{$this->prefix}fields` WHERE `containerId` = :containerId AND `clientId` = :clientId AND `index` IS NOT NULL", [
            ':containerId' => $containerId,
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_KEY_PAIR);

        foreach( $indexes as $indexId => $json )
        {
            $index = json_decode($json, true);

            if( is_array($index) && in_array($id, $index) ) {
                $index = array_values(array_filter($index, fn($fieldId) => (int)$fieldId !== $id));
                $this->update($indexId, ['index' => $index ? json_encode($index) : null]);
            }
        }

        foreach( ['content', 'content_container_rules'] as $table ) {
            $this->run("DELETE FROM `{$this->prefix}{$table}` WHERE `fieldId` = :id AND `clientId` = :clientId", [
                ':id' => $id,
                ':clientId' => $this->clientId
            ]);
        }

        $this->run("DELETE FROM `{$this->prefix}fields` WHERE `id` = :id AND `clientId` = :clientId AND `containerId` = :containerId", [
            ':id' => $id,
            ':clientId' => $this->clientId,
            ':containerId' => $containerId
        ]);
    }
}
