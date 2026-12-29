<?php

namespace Cube\Group;

use Cube\Database\TreeRepository;
use PDO;

/* Gruppen in der Datenbank. Alle Abfragen für Gruppen stehen hier oder in TreeRepository, außer denen der Übersicht (GroupOverview). */

final class GroupRepository extends TreeRepository
{
    protected const TABLE = 'group';

    public function find(
        int $id
    ): ?Group
    {
        $row = $this->row($id);

        return $row ? Group::fromRow($row) : null;
    }

    public function hasUsers(
        int $id
    ): bool
    {
        return (bool)$this->run("SELECT `id` FROM `{$this->prefix}user_group_client` WHERE `groupId` = :id AND `clientId` = :clientId LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetchColumn();
    }



    // Papierkorb ----------------------------------------------------------------------------------

    public function moveToTrash(
        int $id
    ): void
    {
        $this->run("UPDATE `{$this->prefix}group` SET `deleted` = 1 WHERE `id` = :id AND `clientId` = :clientId AND `deleted` IS NULL", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    // Gruppen im Papierkorb endgültig löschen, für die $allowed(Group) zutrifft. Mit $id nur diese eine Gruppe.
    //
    // Die Zuordnungen der Benutzer und API-Zugänge löscht die Datenbank mit (Fremdschlüssel). Benutzer, die danach
    // zu keiner Gruppe mehr gehören, verschwinden ganz.
    public function deleteFromTrash(
        callable $allowed,
        ?int $id = null
    ): void
    {
        require_once __DIR__ .'/../../function/function.cbUserDeleteOrphans.php';

        $this->transaction(function() use ( $allowed, $id ): void
        {
            // Gesperrt lesen: Zwischen Prüfen und Löschen darf sich die Gruppe nicht ändern
            $sql = "SELECT * FROM `{$this->prefix}group` WHERE `clientId` = :clientId AND `deleted` = 1";
            $params = [':clientId' => $this->clientId];

            if( $id !== null ) {
                $sql .= " AND `id` = :id";
                $params[':id'] = $id;
            }

            $ids = [];

            foreach( $this->run($sql .' FOR UPDATE', $params)->fetchAll(PDO::FETCH_ASSOC) as $row )
            {
                $group = Group::fromRow($row);

                if( $allowed($group) ) {
                    $ids[] = $group->id;
                }
            }

            if( !$ids ) {
                return;
            }

            $placeholders = implode(', ', array_fill(0, count($ids), '?'));
            $userIds = $this->run("SELECT DISTINCT `userId` FROM `{$this->prefix}user_group_client` WHERE `groupId` IN ({$placeholders})", $ids)->fetchAll(PDO::FETCH_COLUMN);

            $this->run("DELETE FROM `{$this->prefix}group` WHERE `id` IN ({$placeholders}) AND `clientId` = ? AND `deleted` = 1", [...$ids, $this->clientId]);
            cbUserDeleteOrphans($this->pdo, $userIds);
        });
    }
}
