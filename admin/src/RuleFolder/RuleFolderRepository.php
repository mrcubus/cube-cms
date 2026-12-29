<?php

namespace Cube\RuleFolder;

use Cube\Database\TreeRepository;
use PDO;

/* Ordner für Regeln in der Datenbank. Alle Abfragen dafür stehen hier oder in TreeRepository, außer denen der Übersicht (RuleFolderOverview). */

final class RuleFolderRepository extends TreeRepository
{
    protected const TABLE = 'rule_container';

    // Zuweisungen der aktiven Regeln eines Ordners, auch inaktive und in Containern im Papierkorb (beides lässt sich zurückholen)
    private const ASSIGNMENTS = '`{PREFIX}content_container_rules` AS ccr
INNER JOIN `{PREFIX}rule` AS r ON r.`id` = ccr.`ruleId` AND r.`clientId` = ccr.`clientId` AND r.`deleted` IS NULL
INNER JOIN `{PREFIX}content_container` AS cc ON cc.`id` = ccr.`containerId` AND cc.`clientId` = ccr.`clientId`
WHERE r.`containerId` = :folderId AND ccr.`clientId` = :assignedClientId';

    public function find(
        int $id
    ): ?RuleFolder
    {
        $row = $this->row($id);

        return $row ? RuleFolder::fromRow($row) : null;
    }

    // Beitragsarten und Medienordner, in denen Regeln des Ordners zugewiesen sind: [['name' => ..., 'deleted' => ...], ...]
    public function assignedTo(
        int $id
    ): array
    {
        return $this->run('SELECT DISTINCT cc.`id`, cc.`name`, cc.`deleted` FROM '. $this->assignments() .' ORDER BY cc.`name`, cc.`id`', [
            ':folderId' => $id,
            ':assignedClientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_ASSOC);
    }

    private function assignments(): string
    {
        return str_replace('{PREFIX}', $this->prefix, self::ASSIGNMENTS);
    }



    // Papierkorb ----------------------------------------------------------------------------------

    // Rückgabe false: nicht verschoben, weil inzwischen eine Regel des Ordners zugewiesen wurde
    public function moveToTrash(
        int $id,
        int $ugcId
    ): bool
    {
        return $this->run("UPDATE {$this->table()} SET `deleted` = 1, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId AND `deleted` IS NULL AND NOT EXISTS ( SELECT 1 FROM ". $this->assignments() .' )', [
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId,
            ':folderId' => $id,
            ':assignedClientId' => $this->clientId
        ])->rowCount() > 0;
    }

    // Ordner im Papierkorb samt ihren Regeln und deren Zuweisungen endgültig löschen. Mit $id nur diesen einen Ordner.
    //
    // Ein Ordner mit einem Unterordner, der nicht mitgelöscht wird, bleibt, siehe lockDeletable().
    public function deleteFromTrash(
        ?int $id = null
    ): void
    {
        $this->transaction(function() use ( $id ): void
        {
            $ids = $this->lockDeletable($id);

            if( !$ids ) {
                return;
            }

            $placeholders = implode(', ', array_fill(0, count($ids), '?'));

            $this->run("DELETE FROM `{$this->prefix}content_container_rules` WHERE `clientId` = ? AND `ruleId` IN (
    SELECT `id` FROM `{$this->prefix}rule` WHERE `clientId` = ? AND `containerId` IN ({$placeholders})
)", [$this->clientId, $this->clientId, ...$ids]);
            $this->run("DELETE FROM `{$this->prefix}rule` WHERE `clientId` = ? AND `containerId` IN ({$placeholders})", [$this->clientId, ...$ids]);
            $this->run("DELETE FROM {$this->table()} WHERE `clientId` = ? AND `id` IN ({$placeholders})", [$this->clientId, ...$ids]);
        });
    }
}
