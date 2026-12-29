<?php

namespace Cube\User;

use Cube\Database\Repository;
use PDO;

/* Benutzer in der Datenbank. Hier stehen ihre Zuordnung und die Gruppen, das Konto in AccountRepository, die Übersicht in UserOverview. */

// Ein Benutzer besteht aus seinem Konto (Tabelle user, $accountId) und je Mandant einer Zuordnung zu einer Gruppe
// (Tabelle user_group_client, $id). Der Mandant steht fest im Objekt und gilt für jede Abfrage einer Zuordnung.
// Superadmins sind hier nie änderbar. Eine PDOException wird an den Aufrufer weitergereicht.
final class UserRepository extends Repository
{
    public function __construct(
        PDO $pdo,
        string $prefix,
        private readonly int $clientId,
        private readonly AccountRepository $accounts
    )
    {
        parent::__construct($pdo, $prefix);
    }



    // Gruppen -------------------------------------------------------------------------------------

    // Sichtbare Gruppen, $ids schränkt auf diese ein (null = alle). Rückgabe: Zeilen mit id, parentId und title
    public function groups(
        ?array $ids
    ): array
    {
        if( $ids === [] ) {
            return [];
        }

        $sql = "SELECT `id`, `parentId`, `name` AS `title` FROM `{$this->prefix}group` WHERE `clientId` = ? AND `deleted` IS NULL AND `visibility` = 'visible'";

        if( $ids !== null ) {
            $sql .= " AND `id` IN (". implode(', ', array_fill(0, count($ids), '?')) .")";
        }

        return $this->run($sql, [$this->clientId, ...array_values($ids ?? [])])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findGroup(
        int $id
    ): ?UserGroup
    {
        $row = $this->run("SELECT `id`, `name`, `itemsPerPage`, `sort`, `order`, `trash`, `status`, `valid`, `validFrom`, `validTill` FROM `{$this->prefix}group` WHERE `id` = :id AND `clientId` = :clientId AND `deleted` IS NULL LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetch(PDO::FETCH_ASSOC);

        return $row ? UserGroup::fromRow($row) : null;
    }

    public function hasTrash(
        int $groupId
    ): bool
    {
        return (bool)$this->run("SELECT `id` FROM `{$this->prefix}user_group_client` WHERE `groupId` = :groupId AND `clientId` = :clientId AND `deleted` = 1 LIMIT 1", [
            ':groupId' => $groupId,
            ':clientId' => $this->clientId
        ])->fetchColumn();
    }



    // Lesen ---------------------------------------------------------------------------------------

    public function find(
        int $id
    ): ?User
    {
        $row = $this->run("SELECT u.*, ugc.* FROM `{$this->prefix}user_group_client` AS ugc INNER JOIN `{$this->prefix}user` AS u ON u.`id` = ugc.`userId` WHERE ugc.`id` = :id AND ugc.`clientId` = :clientId LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetch(PDO::FETCH_ASSOC);

        return $row ? User::fromRow($row) : null;
    }

    // Wer hat den Benutzer wann angelegt und zuletzt geändert?
    // Rückgabe: ['created' => [...], 'changed' => [...]] mit date, ugcId, deleted, firstname, lastname (ugcId null = unbekannt)
    public function history(
        int $id
    ): array
    {
        $history = [];

        foreach( ['created', 'changed'] as $event )
        {
            $history[$event] = $this->run("SELECT
    ugc.`{$event}` AS `date`,
    by_ugc.`id` AS `ugcId`,
    ( by_ugc.`deleted` = 1 OR g.`deleted` = 1 ) AS `deleted`,
    u.`firstname`,
    u.`lastname`
FROM `{$this->prefix}user_group_client` AS ugc
LEFT JOIN `{$this->prefix}user_group_client` AS by_ugc ON by_ugc.`id` = ugc.`{$event}By` AND by_ugc.`clientId` = ugc.`clientId`
LEFT JOIN `{$this->prefix}user` AS u ON u.`id` = by_ugc.`userId`
LEFT JOIN `{$this->prefix}group` AS g ON g.`id` = by_ugc.`groupId`
WHERE ugc.`id` = :id AND ugc.`clientId` = :clientId", [
                ':id' => $id,
                ':clientId' => $this->clientId
            ])->fetch(PDO::FETCH_ASSOC) ?: ['date' => null, 'ugcId' => null];
        }

        return $history;
    }

    // Mandanten des Kontos: [Typ => [Mandant-ID => Name]]. Mit $viewerId (user.id) nur die, zu denen auch er gehört.
    public function clients(
        int $accountId,
        ?int $viewerId
    ): array
    {
        $sql = "SELECT c.`id`, c.`name`, ugc.`type` FROM `{$this->prefix}client` AS c INNER JOIN `{$this->prefix}user_group_client` AS ugc ON ugc.`clientId` = c.`id` AND ugc.`userId` = :accountId AND ugc.`groupId` IS NOT NULL";
        $params = [':accountId' => $accountId];

        if( $viewerId !== null ) {
            $sql .= " INNER JOIN `{$this->prefix}user_group_client` AS viewer ON viewer.`clientId` = c.`id` AND viewer.`userId` = :viewerId AND viewer.`groupId` IS NOT NULL";
            $params[':viewerId'] = $viewerId;
        }

        $clients = [];

        foreach( $this->run($sql, $params)->fetchAll(PDO::FETCH_ASSOC) as $row ) {
            $clients[$row['type']][(int)$row['id']] = $row['name'];
        }

        return $clients;
    }

    // Gehört das Konto schon zum Mandanten? active|trash, null = nein. Ein Superadmin gilt überall als aktiv.
    public function assignmentState(
        int $accountId
    ): ?string
    {
        $row = $this->run("SELECT `type`, `deleted` FROM `{$this->prefix}user_group_client` WHERE `userId` = :accountId AND ( `clientId` = :clientId OR `type` = 'superadmin' ) ORDER BY `deleted` ASC LIMIT 1", [
            ':accountId' => $accountId,
            ':clientId' => $this->clientId
        ])->fetch(PDO::FETCH_ASSOC);

        return $row ? ( $row['deleted'] == 1 && $row['type'] !== 'superadmin' ? 'trash' : 'active' ) : null;
    }



    // Speichern (nacheinander in einer Transaktion, siehe UserService) ----------------------------

    // Konto dem Mandanten zuordnen. Rückgabe: ID der Zuordnung
    public function assign(
        int $accountId,
        int $groupId,
        array $columns,
        int $ugcId
    ): int
    {
        [$set, $params] = $this->set($columns + ['userId' => $accountId, 'groupId' => $groupId, 'clientId' => $this->clientId, 'createdBy' => $ugcId]);
        $this->run("INSERT INTO `{$this->prefix}user_group_client` SET {$set}, `created` = NOW()", $params);

        return (int)$this->pdo->lastInsertId();
    }

    public function updateAssignment(
        int $id,
        array $columns,
        int $ugcId
    ): void
    {
        [$set, $params] = $this->set($columns + ['changedBy' => $ugcId]);
        $this->run("UPDATE `{$this->prefix}user_group_client` SET {$set}, `changed` = NOW() WHERE `id` = :id AND `clientId` = :client AND `type` != 'superadmin'", $params + [
            ':id' => $id,
            ':client' => $this->clientId
        ]);
    }



    // Papierkorb ----------------------------------------------------------------------------------

    public function moveToTrash(
        int $id,
        int $ugcId
    ): void
    {
        $this->run("UPDATE `{$this->prefix}user_group_client` SET `deleted` = 1, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId AND `type` != 'superadmin'", [
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    // Wiederhergestellte Benutzer sind inaktiv, bis sie jemand wieder freischaltet
    public function restore(
        User $user,
        int $ugcId
    ): void
    {
        $this->transaction(function() use ( $user, $ugcId ): void
        {
            $this->run("UPDATE `{$this->prefix}user_group_client` SET `deleted` = NULL, `status` = 'inactive', `valid` = 'permanent', `validFrom` = NULL, `validTill` = NULL, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId AND `deleted` = 1", [
                ':ugcId' => $ugcId,
                ':id' => $user->id,
                ':clientId' => $this->clientId
            ]);

            $this->accounts->raiseVersion($user->accountId);
        });
    }

    // Endgültig löschen
    public function delete(
        int $id
    ): void
    {
        $this->deleteAssignments("`id` = :id", [':id' => $id]);
    }

    // Papierkorb einer Gruppe leeren. Ohne $withAdmins bleiben Admins darin liegen.
    public function clearTrash(
        int $groupId,
        bool $withAdmins
    ): void
    {
        $this->deleteAssignments("`groupId` = :groupId AND `deleted` = 1". ( $withAdmins ? '' : " AND `type` = 'user'" ), [':groupId' => $groupId]);
    }

    // Zuordnungen löschen. Ein Konto, das danach zu keinem Mandanten mehr gehört (auch in keinem Papierkorb), verschwindet ganz.
    private function deleteAssignments(
        string $where,
        array $params
    ): void
    {
        $this->transaction(function() use ( $where, $params ): void
        {
            $from = "FROM `{$this->prefix}user_group_client` WHERE {$where} AND `clientId` = :clientId AND `type` != 'superadmin'";
            $params[':clientId'] = $this->clientId;

            // Gesperrt lesen: Zwischen Lesen und Löschen darf nichts dazukommen
            $accountIds = $this->run("SELECT `userId` {$from} FOR UPDATE", $params)->fetchAll(PDO::FETCH_COLUMN);

            $this->run("DELETE {$from}", $params);
            $this->accounts->deleteOrphans($accountIds);
        });
    }



    // Spalten der Übersicht -----------------------------------------------------------------------

    // Gespeicherte Auswahl (JSON, null = keine): [des Benutzers, der Gruppe]
    public function columns(
        int $groupId,
        int $ugcId
    ): array
    {
        $own = $this->run("SELECT `columns` FROM `{$this->prefix}overview_columns` WHERE `ugcId` = :ugcId AND `area` = 'group' AND `parentId` = :groupId AND `clientId` = :clientId LIMIT 1", [
            ':ugcId' => $ugcId,
            ':groupId' => $groupId,
            ':clientId' => $this->clientId
        ])->fetchColumn();

        $group = $this->run("SELECT `overviewColumns` FROM `{$this->prefix}group` WHERE `id` = :groupId AND `clientId` = :clientId LIMIT 1", [
            ':groupId' => $groupId,
            ':clientId' => $this->clientId
        ])->fetchColumn();

        return [$own ?: null, $group ?: null];
    }

    // Auswahl des Benutzers speichern, leer = löschen
    public function saveOwnColumns(
        int $groupId,
        int $ugcId,
        array $columns
    ): void
    {
        $params = [':ugcId' => $ugcId, ':groupId' => $groupId, ':clientId' => $this->clientId];

        if( !$columns ) {
            $this->run("DELETE FROM `{$this->prefix}overview_columns` WHERE `ugcId` = :ugcId AND `area` = 'group' AND `parentId` = :groupId AND `clientId` = :clientId", $params);
            return;
        }

        $this->run("INSERT INTO `{$this->prefix}overview_columns` (`clientId`, `ugcId`, `area`, `parentId`, `columns`, `changed`) VALUES (:clientId, :ugcId, 'group', :groupId, :columns, NOW()) ON DUPLICATE KEY UPDATE `columns` = VALUES(`columns`), `changed` = NOW()", $params + [
            ':columns' => json_encode($columns)
        ]);
    }

    // Standard der Gruppe speichern, leer = entfernen. Das ist nur eine Einstellung der Ansicht: Version und Datum der
    // Gruppe bleiben.
    public function saveGroupColumns(
        int $groupId,
        array $columns
    ): void
    {
        $this->run("UPDATE `{$this->prefix}group` SET `overviewColumns` = :columns WHERE `id` = :groupId AND `clientId` = :clientId", [
            ':columns' => $columns ? json_encode($columns) : null,
            ':groupId' => $groupId,
            ':clientId' => $this->clientId
        ]);
    }
}
