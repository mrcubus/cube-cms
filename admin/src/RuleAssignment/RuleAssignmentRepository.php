<?php

namespace Cube\RuleAssignment;

use Cube\Database\Repository;
use Cube\Field\FieldLabel;
use PDO;

/* Zuweisung von Regeln an die Felder eines Containers */

final class RuleAssignmentRepository extends Repository
{
    public function __construct(
        PDO $pdo,
        string $prefix,
        private readonly int $clientId
    )
    {
        parent::__construct($pdo, $prefix);
    }

    // Regeln, die sich im Container verwenden lassen: [ID => Name], sortiert. Regeln im Papierkorb oder in einem gelöschten
    // Ordner nur, wenn sie noch zugewiesen sind, sonst stünde beim Bearbeiten eine andere Regel in der Auswahl.
    public function available(
        int $containerId
    ): array
    {
        return cbSortAlphabet($this->run("SELECT r.`id`, r.`name`
FROM `{$this->prefix}rule` AS r
LEFT JOIN `{$this->prefix}rule_container` AS rc ON rc.`id` = r.`containerId`
WHERE r.`clientId` = ? AND JSON_CONTAINS(r.`available`, ?) AND (
    ( r.`deleted` IS NULL AND rc.`deleted` IS NULL ) OR
    EXISTS ( SELECT 1 FROM `{$this->prefix}content_container_rules` AS ccr WHERE ccr.`ruleId` = r.`id` AND ccr.`containerId` = ? AND ccr.`clientId` = ? )
)", [$this->clientId, (string)$containerId, $containerId, $this->clientId])->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    // Zuweisungen in der Reihenfolge, in der sie ausgeführt werden: [ID => ['status' => ..., 'fieldId' => ..., ...]]
    public function assigned(
        int $containerId
    ): array
    {
        // Die Spalte `order` ist Text, + 0 sortiert sie als Zahl
        $rows = $this->run("SELECT ccr.`id`, ccr.`status`, ccr.`fieldId`, ccr.`ruleId`, ccr.`apply`, ccr.`mode`, f.`label` AS `fieldLabel`, f.`fieldname`, r.`name` AS `ruleName`, r.`status` AS `ruleStatus`
FROM `{$this->prefix}content_container_rules` AS ccr
LEFT JOIN `{$this->prefix}fields` AS f ON f.`id` = ccr.`fieldId`
LEFT JOIN `{$this->prefix}rule` AS r ON r.`id` = ccr.`ruleId`
WHERE ccr.`clientId` = :clientId AND ccr.`containerId` = :containerId
ORDER BY ccr.`order` + 0, ccr.`id`", [
            ':clientId' => $this->clientId,
            ':containerId' => $containerId
        ])->fetchAll(PDO::FETCH_ASSOC | PDO::FETCH_UNIQUE);

        return array_map(fn(array $row) => ['fieldLabel' => FieldLabel::of($row['fieldname'], $row['fieldLabel'])] + $row, $rows);
    }

    // Alle Zuweisungen eines Containers ersetzen. Vorhandene Zeilen werden der Reihe nach weiterverwendet.
    public function replace(
        int $containerId,
        array $rows  # Zuweisungen mit den Spalten status, fieldId, ruleId, apply, mode
    ): void
    {
        $this->transaction(function() use ( $containerId, $rows ): void
        {
            $ids = array_keys($this->assigned($containerId));

            foreach( array_values($rows) as $index => $row )
            {
                [$set, $params] = $this->set(['order' => $index + 1] + $row);

                if( isset($ids[$index]) ) {
                    $this->run("UPDATE `{$this->prefix}content_container_rules` SET {$set} WHERE `id` = :id AND `clientId` = :clientId", $params + [
                        ':id' => $ids[$index],
                        ':clientId' => $this->clientId
                    ]);
                } else {
                    $this->run("INSERT INTO `{$this->prefix}content_container_rules` SET {$set}, `containerId` = :containerId, `clientId` = :clientId", $params + [
                        ':containerId' => $containerId,
                        ':clientId' => $this->clientId
                    ]);
                }
            }

            foreach( array_slice($ids, count($rows)) as $id ) {
                $this->run("DELETE FROM `{$this->prefix}content_container_rules` WHERE `id` = :id AND `clientId` = :clientId", [
                    ':id' => $id,
                    ':clientId' => $this->clientId
                ]);
            }
        });
    }
}
