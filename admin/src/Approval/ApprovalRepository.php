<?php

namespace Cube\Approval;

use Cube\Database\Repository;
use Cube\Overview\ListState;
use PDO;

/* Freigabe-Prozesse in der Datenbank. Alle Abfragen für die Verwaltung der Prozesse stehen hier. */

// Der Mandant steht fest im Objekt und gilt für jede Abfrage. Eine PDOException wird an den Aufrufer weitergereicht.
final class ApprovalRepository extends Repository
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
    ): ?ApprovalProcess
    {
        $row = $this->run("SELECT * FROM `{$this->prefix}approval_process` WHERE `id` = :id AND `clientId` = :clientId LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetch(PDO::FETCH_ASSOC);

        return $row ? ApprovalProcess::fromRow($row) : null;
    }

    public function hasTrash(): bool
    {
        return (bool)$this->run("SELECT `id` FROM `{$this->prefix}approval_process` WHERE `clientId` = :clientId AND `deleted` = 1 LIMIT 1", [
            ':clientId' => $this->clientId
        ])->fetchColumn();
    }

    // Gibt es einen anderen aktiven Prozess mit diesem Namen?
    public function nameTaken(
        string $name,
        ?int $exceptId = null
    ): bool
    {
        $sql = "SELECT `id` FROM `{$this->prefix}approval_process` WHERE `clientId` = :clientId AND `name` = :name AND `deleted` IS NULL";
        $params = [':clientId' => $this->clientId, ':name' => $name];

        if( $exceptId !== null ) {
            $sql .= " AND `id` != :id";
            $params[':id'] = $exceptId;
        }

        return (bool)$this->run($sql .' LIMIT 1', $params)->fetchColumn();
    }

    // Wer hat den Prozess wann angelegt und zuletzt geändert?
    // Rückgabe: ['created' => [...], 'changed' => [...]] mit date, ugcId, groupId, deleted, firstname, lastname (ugcId null = unbekannt)
    public function history(
        int $id
    ): array
    {
        $history = [];

        foreach( ['created', 'changed'] as $event )
        {
            $history[$event] = $this->run("SELECT
    ap.`{$event}` AS `date`,
    ugc.`id` AS `ugcId`,
    ugc.`groupId`,
    ( ugc.`deleted` = 1 OR g.`deleted` = 1 ) AS `deleted`,
    u.`firstname`,
    u.`lastname`
FROM `{$this->prefix}approval_process` AS ap
LEFT JOIN `{$this->prefix}user_group_client` AS ugc ON ugc.`id` = ap.`{$event}By` AND ugc.`clientId` = ap.`clientId`
LEFT JOIN `{$this->prefix}user` AS u ON u.`id` = ugc.`userId`
LEFT JOIN `{$this->prefix}group` AS g ON g.`id` = ugc.`groupId`
WHERE ap.`id` = :id AND ap.`clientId` = :clientId", [
                ':id' => $id,
                ':clientId' => $this->clientId
            ])->fetch(PDO::FETCH_ASSOC) ?: ['date' => null, 'ugcId' => null];
        }

        return $history;
    }

    // Stufen eines Prozesses in ihrer Reihenfolge. Je Stufe:
    //   name, mode (siehe ApprovalForm::MODES), minApprovals, selfApproval (1|null), onReject (siehe ApprovalForm::ON_REJECT)
    //   approvers         Einträge mit type (group|user), groupId, userId, includeSubgroups (1|null)
    //   groups, users     IDs aus approvers, includeSubgroups gilt in der Maske für alle Gruppen der Stufe
    public function steps(
        int $id
    ): array
    {
        $steps = [];

        foreach( $this->run("SELECT s.* FROM `{$this->prefix}approval_step` AS s
INNER JOIN `{$this->prefix}approval_process` AS ap ON ap.`id` = s.`processId` AND ap.`clientId` = :clientId
WHERE s.`processId` = :id ORDER BY s.`sort`, s.`id`", [
            ':clientId' => $this->clientId,
            ':id' => $id
        ])->fetchAll(PDO::FETCH_ASSOC) as $row ) {
            $steps[(int)$row['id']] = array_replace(ApprovalForm::EMPTY_STEP, [
                'name' => $row['name'],
                'mode' => $row['mode'],
                'minApprovals' => $row['minApprovals'],
                'selfApproval' => $row['selfApproval'] == 1 ? 1 : null,
                'onReject' => $row['onReject']
            ]);
        }

        if( !$steps ) {
            return [];
        }

        foreach( $this->run("SELECT a.* FROM `{$this->prefix}approval_step_approver` AS a
INNER JOIN `{$this->prefix}approval_step` AS s ON s.`id` = a.`stepId`
WHERE s.`processId` = :id ORDER BY a.`id`", [':id' => $id])->fetchAll(PDO::FETCH_ASSOC) as $row )
        {
            $isGroup = $row['type'] === 'group';
            $subgroups = $row['includeSubgroups'] == 1 ? 1 : null;
            $step = &$steps[(int)$row['stepId']];

            $step['approvers'][] = [
                'type' => $row['type'],
                'groupId' => $isGroup ? (int)$row['groupId'] : null,
                'userId' => $isGroup ? null : (int)$row['userId'],
                'includeSubgroups' => $subgroups
            ];
            $step[$isGroup ? 'groups' : 'users'][] = (int)$row[$isGroup ? 'groupId' : 'userId'];

            if( $isGroup && $subgroups ) {
                $step['includeSubgroups'] = 1;
            }

            unset($step);
        }

        return array_values($steps);
    }

    // Wer nutzt den Prozess? Ein genutzter Prozess darf nicht gelöscht werden.
    //
    // Sonst ließe sich ein Übergang "mit Freigabe" nicht mehr ausführen, und offene Anfragen hätten keine Prüfer mehr.
    // Rückgabe: ['workflows' => [Einträge mit id, name, deleted], 'openRequests' => Anzahl]
    public function usage(
        int $id
    ): array
    {
        $params = [':id' => $id, ':clientId' => $this->clientId];

        return [
            'workflows' => $this->run("SELECT DISTINCT w.`id`, w.`name`, w.`deleted` FROM `{$this->prefix}workflow_approval` AS wa INNER JOIN `{$this->prefix}workflow` AS w ON w.`id` = wa.`workflowId` AND w.`clientId` = :clientId WHERE wa.`processId` = :id ORDER BY w.`name`", $params)->fetchAll(PDO::FETCH_ASSOC),
            'openRequests' => (int)$this->run("SELECT COUNT(*) FROM `{$this->prefix}approval_request` WHERE `processId` = :id AND `clientId` = :clientId AND `status` = 'open'", $params)->fetchColumn()
        ];
    }



    // Prüfer --------------------------------------------------------------------------------------

    // Aktive Gruppen für ApprovalOptions
    public function groupRows(): array
    {
        return $this->run("SELECT `id`, `parentId`, `name`, `status`, `valid`, `validFrom`, `validTill` FROM `{$this->prefix}group` WHERE `clientId` = :clientId AND `deleted` IS NULL", [
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_ASSOC);
    }

    // Benutzer des Mandanten für ApprovalOptions
    // isValid: hat derzeit eine gültige Mitgliedschaft, memberships: "ugcId:Gruppen-ID,..." ohne gelöschte Gruppen, gültige zuerst
    public function userRows(): array
    {
        $valid = "( ugc.`status` = 'active' AND ( ugc.`valid` = 'permanent' OR ( ( ugc.`validFrom` IS NULL OR ugc.`validFrom` <= NOW() ) AND ( ugc.`validTill` IS NULL OR ugc.`validTill` >= NOW() ) ) ) )";

        return $this->run("SELECT u.`id`, u.`firstname`, u.`lastname`,
    MAX( {$valid} ) AS `isValid`,
    GROUP_CONCAT( IF( g.`id` IS NULL, NULL, CONCAT(ugc.`id`, ':', g.`id`) ) ORDER BY {$valid} DESC, ugc.`id` ) AS `memberships`
FROM `{$this->prefix}user_group_client` AS ugc
INNER JOIN `{$this->prefix}user` AS u ON u.`id` = ugc.`userId`
LEFT JOIN `{$this->prefix}group` AS g ON g.`id` = ugc.`groupId` AND g.`clientId` = ugc.`clientId` AND g.`deleted` IS NULL
WHERE ugc.`clientId` = :clientId AND ugc.`deleted` IS NULL AND ugc.`type` IN ('admin', 'user')
GROUP BY u.`id`, u.`firstname`, u.`lastname`", [
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_ASSOC);
    }

    // Namen von Gruppen, auch im Papierkorb: [ID => Name]
    public function groupNames(
        array $ids
    ): array
    {
        return $ids ? $this->run("SELECT `id`, `name` FROM `{$this->prefix}group` WHERE `id` IN ({$this->placeholders($ids)}) AND `clientId` = ?", [...$ids, $this->clientId])->fetchAll(PDO::FETCH_KEY_PAIR) : [];
    }

    // Personen, auch ohne Mitgliedschaft im Mandanten: [ID => ['firstname' => ..., 'lastname' => ...]]
    public function people(
        array $ids
    ): array
    {
        return $ids ? $this->run("SELECT `id`, `firstname`, `lastname` FROM `{$this->prefix}user` WHERE `id` IN ({$this->placeholders($ids)})", $ids)->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC) : [];
    }

    // Personen, die für die Einträge einer Stufe gerade prüfen können, null = nicht feststellbar (siehe cbApprovalCandidates)
    public function candidates(
        array $approvers,
        array $lang
    ): ?array
    {
        require_once __DIR__ .'/../../function/function.cbApprovalCandidates.php';

        $people = cbApprovalCandidates($this->pdo, $lang, $this->clientId, $approvers);

        return $people === false ? null : $people;
    }


    // Übersicht -----------------------------------------------------------------------------------

    // Prozesse einer Seite
    public function page(
        ListState $list
    ): array
    {
        [$where, $params] = $this->filter($list);

        // Sortierfeld und Reihenfolge lässt ListState nur aus festen Listen zu
        return $this->run("SELECT ap.`id`, ap.`name` FROM `{$this->prefix}approval_process` AS ap WHERE {$where} ORDER BY ap.`{$list->sort}` {$list->order} LIMIT {$list->offset()}, {$list->itemsPerPage}", $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Anzahl der Prozesse auf allen Seiten
    public function count(
        ListState $list
    ): int
    {
        [$where, $params] = $this->filter($list);

        return (int)$this->run("SELECT COUNT(*) FROM `{$this->prefix}approval_process` AS ap WHERE {$where}", $params)->fetchColumn();
    }

    private function filter(
        ListState $list
    ): array
    {
        return [
            'ap.`clientId` = :clientId AND ap.`deleted` '. ( $list->view === 'trash' ? '= 1' : 'IS NULL' ),
            [':clientId' => $this->clientId]
        ];
    }



    // Speichern (nacheinander in einer Transaktion, siehe ApprovalService) ------------------------

    // Rückgabe: ID des neuen Prozesses
    public function insert(
        array $columns,
        int $ugcId
    ): int
    {
        [$set, $params] = $this->set($columns);

        $this->run("INSERT INTO `{$this->prefix}approval_process` SET {$set}, `clientId` = :clientId, `created` = NOW(), `createdBy` = :ugcId", $params + [
            ':clientId' => $this->clientId,
            ':ugcId' => $ugcId
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function update(
        int $id,
        array $columns,
        int $ugcId
    ): void
    {
        [$set, $params] = $this->set($columns);

        $this->run("UPDATE `{$this->prefix}approval_process` SET {$set}, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId", $params + [
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    // Alle Stufen löschen, die Prüfer löscht die Datenbank mit (Fremdschlüssel)
    public function removeSteps(
        int $id
    ): void
    {
        $this->run("DELETE FROM `{$this->prefix}approval_step` WHERE `processId` = :id", [':id' => $id]);
    }

    // $steps wie in steps()
    public function addSteps(
        int $id,
        array $steps
    ): void
    {
        foreach( array_values($steps) as $index => $step )
        {
            $this->run("INSERT INTO `{$this->prefix}approval_step` SET `processId` = :id, `sort` = :sort, `name` = :name, `mode` = :mode, `minApprovals` = :minApprovals, `selfApproval` = :selfApproval, `onReject` = :onReject", [
                ':id' => $id,
                ':sort' => $index + 1,
                ':name' => $step['name'],
                ':mode' => $step['mode'],
                ':minApprovals' => $step['minApprovals'],
                ':selfApproval' => $step['selfApproval'],
                ':onReject' => $index === 0 ? 'author' : $step['onReject']  # Vor der ersten Stufe gibt es keine
            ]);

            $stepId = (int)$this->pdo->lastInsertId();

            foreach( $step['approvers'] as $approver ) {
                $this->run("INSERT INTO `{$this->prefix}approval_step_approver` SET `stepId` = :stepId, `type` = :type, `groupId` = :groupId, `userId` = :userId, `includeSubgroups` = :includeSubgroups", [
                    ':stepId' => $stepId,
                    ':type' => $approver['type'],
                    ':groupId' => $approver['groupId'],
                    ':userId' => $approver['userId'],
                    ':includeSubgroups' => $approver['includeSubgroups']
                ]);
            }
        }
    }

    // Offene Anfragen beginnen wieder bei Stufe 1. Der Eintrag "restart" im Verlauf sorgt dafür, dass frühere
    // Zustimmungen und abgewählte Felder nicht mehr zählen (cbApprovalState, cbApprovalExcluded).
    public function restartRequests(
        int $id,
        int $ugcId,
        int $userId
    ): void
    {
        $requests = $this->run("SELECT `id`, `stepNumber` FROM `{$this->prefix}approval_request` WHERE `processId` = :id AND `clientId` = :clientId AND `status` = 'open' ORDER BY `id` FOR UPDATE", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_ASSOC);

        foreach( $requests as $request )
        {
            // FOR UPDATE liest auch Entscheidungen, die während des Wartens auf die Sperre der Anfragen gespeichert wurden
            $last = $this->run("SELECT `decision` FROM `{$this->prefix}approval_decision` WHERE `requestId` = :requestId ORDER BY `id` DESC LIMIT 1 FOR UPDATE", [
                ':requestId' => $request['id']
            ])->fetchColumn();

            // Stufe 1 ohne Zustimmung in der laufenden Runde: Es gibt nichts zurückzusetzen
            if( (int)$request['stepNumber'] === 1 && $last !== 'approve' ) {
                continue;
            }

            $this->run("INSERT INTO `{$this->prefix}approval_decision` SET `requestId` = :requestId, `stepNumber` = :stepNumber, `decision` = 'restart', `ugcId` = :ugcId, `userId` = :userId, `created` = NOW()", [
                ':requestId' => $request['id'],
                ':stepNumber' => $request['stepNumber'],
                ':ugcId' => $ugcId,
                ':userId' => $userId
            ]);

            $this->run("UPDATE `{$this->prefix}approval_request` SET `stepNumber` = 1 WHERE `id` = :requestId AND `clientId` = :clientId", [
                ':requestId' => $request['id'],
                ':clientId' => $this->clientId
            ]);
        }
    }


    // Papierkorb ----------------------------------------------------------------------------------

    // Genutzte Prozesse bleiben, wo sie sind. Das steht in derselben Anweisung, damit zwischen Prüfen
    // und Löschen niemand den Prozess zuordnen kann.
    public function moveToTrash(
        int $id,
        int $ugcId
    ): void
    {
        $this->run("UPDATE `{$this->prefix}approval_process` AS ap SET ap.`deleted` = 1, ap.`changed` = NOW(), ap.`changedBy` = :ugcId WHERE ap.`id` = :id AND ap.`clientId` = :clientId AND ap.`deleted` IS NULL AND {$this->unused()}", [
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
        $this->run("UPDATE `{$this->prefix}approval_process` SET `deleted` = NULL, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId AND `deleted` = 1", [
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    // Prozesse im Papierkorb endgültig löschen, genutzte bleiben. Mit $id nur diesen einen.
    // Die Stufen löscht die Datenbank mit, erledigte Anfragen behalten ihren Verlauf (Fremdschlüssel).
    public function deleteFromTrash(
        ?int $id = null
    ): void
    {
        $this->run("DELETE ap FROM `{$this->prefix}approval_process` AS ap WHERE ap.`clientId` = :clientId AND ap.`deleted` = 1 AND {$this->unused()}". ( $id !== null ? " AND ap.`id` = :id" : '' ),
            [':clientId' => $this->clientId] + ( $id !== null ? [':id' => $id] : [] )
        );
    }

    // Bedingung für die Tabelle "ap": weder ein Workflow noch eine offene Anfrage nutzt den Prozess
    private function unused(): string
    {
        return "NOT EXISTS ( SELECT 1 FROM `{$this->prefix}workflow_approval` AS wa WHERE wa.`processId` = ap.`id` )
AND NOT EXISTS ( SELECT 1 FROM `{$this->prefix}approval_request` AS ar WHERE ar.`processId` = ap.`id` AND ar.`status` = 'open' )";
    }


    // Hilfen --------------------------------------------------------------------------------------

    // Platzhalter für IN (...)
    private function placeholders(
        array $values
    ): string
    {
        return implode(', ', array_fill(0, count($values), '?'));
    }
}
