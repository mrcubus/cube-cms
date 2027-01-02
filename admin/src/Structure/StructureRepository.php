<?php

namespace Cube\Structure;

use Cube\Database\Repository;
use Cube\Field\FieldLabel;
use PDO;

/* Struktur eines Containers in der Datenbank */

final class StructureRepository extends Repository
{
    public function __construct(
        PDO $pdo,
        string $prefix,
        private readonly int $clientId
    )
    {
        parent::__construct($pdo, $prefix);
    }

    // Felder eines Containers: [ID => ['type' => ..., 'label' => ..., 'isTrashed' => ..., 'isEmbedded' => ...]]
    // isTrashed: Alle Container, auf die der Link oder die Relation zeigt, liegen im Papierkorb.
    // isEmbedded: Das Gegenstück der Relation zeigt diese Beiträge als Absätze.
    public function fields(
        int $containerId,
        array $activeIds  # IDs der Container, die nicht im Papierkorb liegen
    ): array
    {
        $rows = $this->run("SELECT
    f.`id`,
    f.`type`,
    f.`label`,
    f.`fieldname`,
    f.`containers`,
    f.`type` = 'relation' AND EXISTS(SELECT 1 FROM `{$this->prefix}fields` AS t WHERE t.`targetField` = f.`id` AND t.`clientId` = f.`clientId` AND t.`type` = 'relation' AND t.`mode` = 'embed') AS `isEmbedded`
FROM `{$this->prefix}fields` AS f
WHERE f.`containerId` = :containerId AND f.`clientId` = :clientId
ORDER BY f.`label`", [
            ':containerId' => $containerId,
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_ASSOC);

        $fields = [];

        foreach( FieldLabel::rows($rows) as $row )
        {
            $targets = in_array($row['type'], ['link', 'relation'], true) ? json_decode($row['containers'] ?? '', true) : null;

            $fields[$row['id']] = [
                'type' => $row['type'],
                'label' => $row['label'],
                'isTrashed' => $targets && !array_intersect($targets, $activeIds),
                'isEmbedded' => (bool)$row['isEmbedded']
            ];
        }

        return $fields;
    }

    public function save(
        int $containerId,
        Structure $structure,
        int $ugcId
    ): void
    {
        $this->run("UPDATE `{$this->prefix}content_container` SET `structure` = :structure, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId", [
            ':structure' => $structure->json(),
            ':ugcId' => $ugcId,
            ':id' => $containerId,
            ':clientId' => $this->clientId
        ]);
    }
}
