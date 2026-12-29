<?php

namespace Cube\Post;

use Cube\Database\Repository;
use Cube\Structure\Structure;
use PDO;

/* Gespeicherte Spalten der Übersicht von Beiträgen und Medien, siehe PostColumns */

final class PostColumnRepository extends Repository
{
    public function __construct(
        PDO $pdo,
        string $prefix,
        private readonly int $clientId
    )
    {
        parent::__construct($pdo, $prefix);
    }

    public function load(
        array $lang,
        bool $isMedia,
        int $containerId,
        int $ugcId,
        array $fields      # Lesbare Felder, cbContentContainerFields()['view']
    ): PostColumns
    {
        $row = $this->run("SELECT cc.`overviewColumns`, cc.`structure`, oc.`columns`
FROM `{$this->prefix}content_container` AS cc
LEFT JOIN `{$this->prefix}overview_columns` AS oc ON oc.`parentId` = cc.`id` AND oc.`clientId` = cc.`clientId` AND oc.`area` = 'container' AND oc.`ugcId` = :ugcId
WHERE cc.`id` = :containerId AND cc.`clientId` = :clientId
LIMIT 1", [
            ':ugcId' => $ugcId,
            ':containerId' => $containerId,
            ':clientId' => $this->clientId
        ])->fetch(PDO::FETCH_ASSOC) ?: [];

        return PostColumns::create($lang, $isMedia, $fields, Structure::fromJson($row['structure'] ?? null), $row['columns'] ?? null, $row['overviewColumns'] ?? null);
    }

    // Auswahl des Benutzers speichern, leer = löschen
    public function saveOwn(
        int $containerId,
        int $ugcId,
        array $columns
    ): void
    {
        $params = [':ugcId' => $ugcId, ':containerId' => $containerId, ':clientId' => $this->clientId];

        if( !$columns ) {
            $this->run("DELETE FROM `{$this->prefix}overview_columns` WHERE `ugcId` = :ugcId AND `area` = 'container' AND `parentId` = :containerId AND `clientId` = :clientId", $params);
            return;
        }

        $this->run("INSERT INTO `{$this->prefix}overview_columns` (`clientId`, `ugcId`, `area`, `parentId`, `columns`, `changed`) VALUES (:clientId, :ugcId, 'container', :containerId, :columns, NOW()) ON DUPLICATE KEY UPDATE `columns` = VALUES(`columns`), `changed` = NOW()", $params + [
            ':columns' => json_encode($columns)
        ]);
    }

    // Standard des Containers speichern, leer = entfernen. Das ist nur eine Einstellung der Ansicht: Version und Datum
    // des Containers bleiben.
    public function saveDefault(
        int $containerId,
        array $columns
    ): void
    {
        $this->run("UPDATE `{$this->prefix}content_container` SET `overviewColumns` = :columns WHERE `id` = :containerId AND `clientId` = :clientId", [
            ':columns' => $columns ? json_encode($columns) : null,
            ':containerId' => $containerId,
            ':clientId' => $this->clientId
        ]);
    }

    // Auswahl des Benutzers zum Standard des Containers machen: beides oder nichts
    public function saveForAll(
        int $containerId,
        int $ugcId,
        array $columns
    ): void
    {
        $this->transaction(function() use ( $containerId, $ugcId, $columns ): void {
            $this->saveOwn($containerId, $ugcId, []);
            $this->saveDefault($containerId, $columns);
        });
    }

    // Gelöschtes Feld aus allen Auswahlen eines Containers entfernen. Beim Lesen entfallen unbekannte Spalten ohnehin.
    public function removeField(
        int $containerId,
        int $fieldId
    ): void
    {
        $params = [':containerId' => $containerId, ':clientId' => $this->clientId];

        $own = $this->run("SELECT `ugcId`, `columns` FROM `{$this->prefix}overview_columns` WHERE `area` = 'container' AND `parentId` = :containerId AND `clientId` = :clientId", $params)->fetchAll(PDO::FETCH_KEY_PAIR);
        $default = $this->run("SELECT `overviewColumns` FROM `{$this->prefix}content_container` WHERE `id` = :containerId AND `clientId` = :clientId LIMIT 1", $params)->fetchColumn();

        foreach( $own as $ugcId => $json ) {
            if( ( $columns = self::without($json, $fieldId) ) !== null ) {
                $this->saveOwn($containerId, $ugcId, $columns);
            }
        }

        if( ( $columns = self::without($default ?: null, $fieldId) ) !== null ) {
            $this->saveDefault($containerId, $columns);
        }
    }

    // Rückgabe: null, wenn das Feld nicht dabei war
    private static function without(
        ?string $json,
        int $fieldId
    ): ?array
    {
        $columns = json_decode((string)$json, true);
        $key = PostColumns::key($fieldId);

        return is_array($columns) && in_array($key, $columns, true) ? array_values(array_diff($columns, [$key])) : null;
    }
}
