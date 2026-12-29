<?php

namespace Cube\Dashboard;

use PDO;

/* Dashboard: Freigabe-Anfragen und Arbeitskopien des angemeldeten Benutzers */

// Jede Zeile enthält 'postId', 'title', 'containerName' und 'url'.
final class ApprovalInbox extends PostList
{
    private const DECIDE = 100;  # Höchstzahl der Anfragen, die zur Entscheidung angezeigt werden
    private const RECENT = 20;   # Höchstzahl abgeschlossener Anfragen
    private const DAYS = 14;     # So lange bleiben sie stehen, steht auch im Hinweis der Karte

    // Offene Anfragen, älteste zuerst: 'decide' = der Benutzer darf in der aktuellen Stufe entscheiden, 'mine' = seine eigenen
    public function open(
        array $lang
    ): array
    {
        $open = ['decide' => [], 'mine' => []];

        if( !$this->containers ) {
            return $open;
        }

        include_once C_BACKEND_PATH .'function/function.cbApprovalState.php';

        [$where, $params] = $this->visible();

        foreach( $this->requests("{$where} AND ar.`status` = 'open' ORDER BY ar.`requested`, ar.`id`", $params) as $row )
        {
            $isOwn = (int)$row['requestedBy'] === $this->ugcId();

            // Eigene Anfragen erscheinen immer, auch wenn vorher schon genug zu entscheiden ist
            if( !$isOwn && count($open['decide']) >= self::DECIDE ) {
                continue;
            }

            $state = cbApprovalState($this->pdo, $lang, $this->permission, $row);
            $row += ['stepCount' => $state['stepCount'], 'stepName' => $state['step']['name'] ?? null];

            if( $state['canDecide'] && count($open['decide']) < self::DECIDE ) {
                $open['decide'][] = $row;
            }

            if( $isOwn ) {
                $open['mine'][] = $row;
            }
        }

        return $open;
    }

    // Eigene Anfragen, die vor Kurzem abgeschlossen wurden, Neueste zuerst. Dazu die letzte Entscheidung ('decidedBy', 'comment')
    // und bei Freigaben die Namen der Felder, die Prüfer abgewählt haben ('excluded').
    public function recent(): array
    {
        if( !$this->containers ) {
            return [];
        }

        include_once C_BACKEND_PATH .'function/function.cbApprovalExcluded.php';

        [$where, $params] = $this->visible();

        $rows = $this->requests("{$where} AND ar.`requestedBy` = ? AND ar.`status` IN('approved', 'rejected', 'returned') AND ar.`finished` >= DATE_SUB(NOW(), INTERVAL ". self::DAYS ." DAY)
ORDER BY ar.`finished` DESC, ar.`id` DESC
LIMIT ". self::RECENT, [...$params, $this->ugcId()]);

        $decisions = $this->decisions(array_column($rows, 'id'));

        return array_map(function(array $row) use ( $decisions ): array
        {
            $history = $decisions[$row['id']] ?? [];
            $last = $history ? end($history) : [];
            $excluded = $row['status'] === 'approved' && $row['checkoutId'] !== null ? cbApprovalExcluded($history) : [];

            return [
                'decidedBy' => $last['name'] ?? '',
                'comment' => (string)( $last['comment'] ?? '' ),
                'excluded' => array_column($excluded, 'label')
            ] + $row;
        }, $rows);
    }

    // Eigene Arbeitskopien, die noch nicht eingereicht sind, älteste zuerst: 'hasChanges' = etwas gespeichert,
    // 'returned' = von der Freigabe zur Überarbeitung zurückgegeben
    public function checkouts(): array
    {
        if( !$this->containers ) {
            return [];
        }

        [$where, $params] = $this->visible();

        $rows = $this->run("SELECT
    pc.`postId`,
    pc.`checkedOut`,
    pc.`changed`,
    pc.`data` IS NOT NULL AS `hasChanges`,
    p.`title`,
    p.`containerId`,
    ( SELECT ar.`status` FROM `{$this->prefix}approval_request` AS ar WHERE ar.`checkoutId` = pc.`id` ORDER BY ar.`id` DESC LIMIT 1 ) AS `lastStatus`
FROM `{$this->prefix}post_checkout` AS pc
INNER JOIN `{$this->prefix}posts` AS p ON p.`id` = pc.`postId` AND p.`clientId` = pc.`clientId`
WHERE {$where} AND pc.`checkedOutBy` = ? AND pc.`status` = 'open'
ORDER BY pc.`checkedOut`, pc.`id`", [...$params, $this->ugcId()])->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $row) => $this->link(['returned' => $row['lastStatus'] === 'returned'] + $row, 'postId'), $rows);
    }

    // Anfragen samt Beitrag und Person, die sie gestellt hat ('requestedByName')
    private function requests(
        string $where,  # Bedingung, danach auch Reihenfolge und Grenze
        array $params
    ): array
    {
        $rows = $this->run("SELECT ar.*, p.`title`, p.`containerId`, TRIM(CONCAT_WS(' ', u.`firstname`, u.`lastname`)) AS `requestedByName`
FROM `{$this->prefix}approval_request` AS ar
INNER JOIN `{$this->prefix}posts` AS p ON p.`id` = ar.`postId` AND p.`clientId` = ar.`clientId`
LEFT JOIN `{$this->prefix}user` AS u ON u.`id` = ar.`requestedByUserId`
WHERE {$where}", $params)->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $row) => $this->link($row, 'postId'), $rows);
    }

    // Entscheidungen in zeitlicher Reihenfolge: [ID der Anfrage => [Zeile, ...]]
    private function decisions(
        array $requestIds
    ): array
    {
        if( !$requestIds ) {
            return [];
        }

        $rows = $this->run("SELECT ad.`requestId`, ad.`decision`, ad.`comment`, ad.`excluded`, CONCAT_WS(' ', u.`firstname`, u.`lastname`) AS `name`
FROM `{$this->prefix}approval_decision` AS ad
LEFT JOIN `{$this->prefix}user` AS u ON u.`id` = ad.`userId`
WHERE ad.`requestId` IN(". implode(', ', array_fill(0, count($requestIds), '?')) .")
ORDER BY ad.`id`", $requestIds)->fetchAll(PDO::FETCH_ASSOC);

        $decisions = [];

        foreach( $rows as $row ) {
            $decisions[$row['requestId']][] = $row;
        }

        return $decisions;
    }
}
