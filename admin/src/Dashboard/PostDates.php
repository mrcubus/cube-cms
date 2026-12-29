<?php

namespace Cube\Dashboard;

use PDO;

/* Dashboard: zuletzt bearbeitete Beiträge und anstehende Termine */

// Jede Zeile enthält 'id', 'title', 'containerName', 'workflow', 'date' und 'url'.
final class PostDates extends PostList
{
    private const RECENT = 10;    # Höchstzahl zuletzt bearbeiteter Beiträge
    private const UPCOMING = 20;  # Höchstzahl anstehender Termine
    private const DAYS = 14;      # Zeitraum für Termine, steht auch im Hinweis der Karte

    // Zuletzt bearbeitet, auch von anderen, Neuestes zuerst. 'name' ist die Person, leer = unbekannt.
    public function recent(): array
    {
        if( !$this->containers ) {
            return [];
        }

        [$where, $params] = $this->visible();

        // Neue Beiträge haben noch keine Änderung, dann zählt das Anlegen
        $rows = $this->run("SELECT {$this->columns()}, IFNULL(p.`changed`, p.`created`) AS `date`, CONCAT_WS(' ', u.`firstname`, u.`lastname`) AS `name`
FROM `{$this->prefix}posts` AS p
LEFT JOIN `{$this->prefix}user_group_client` AS ugc ON ugc.`id` = IF(p.`changed` IS NULL, p.`createdBy`, p.`changedBy`)
LEFT JOIN `{$this->prefix}user` AS u ON u.`id` = ugc.`userId`
WHERE {$where}
ORDER BY `date` DESC, p.`id` DESC
LIMIT ". self::RECENT, $params)->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $row) => $this->link($row), $rows);
    }

    // Was bald online oder offline geht, das Nächste zuerst: 'event' = online|offline
    public function upcoming(): array
    {
        if( !$this->containers ) {
            return [];
        }

        [$where, $params] = $this->visible();

        // Ein Beitrag kann in beiden Teilen vorkommen. Ohne Onlinedatum ist er nie online, dann zählt auch das Ende nicht.
        $select = fn(string $event) => "SELECT {$this->columns()}, p.`{$event}` AS `date`, '{$event}' AS `event`
FROM `{$this->prefix}posts` AS p
WHERE {$where} AND p.`workflow` = 'active' AND p.`online` IS NOT NULL AND ( p.`offline` IS NULL OR p.`offline` > p.`online` )
    AND p.`{$event}` > NOW() AND p.`{$event}` <= DATE_ADD(NOW(), INTERVAL ". self::DAYS ." DAY)";

        $rows = $this->run($select('online') ."\nUNION ALL\n". $select('offline') ."\nORDER BY `date`, `id`\nLIMIT ". self::UPCOMING, [...$params, ...$params])->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $row) => $this->link($row), $rows);
    }

    private function columns(): string
    {
        return "p.`id`, p.`title`, p.`containerId`, ". cbWorkflowCaseSql('p') ." AS `workflow`";
    }
}
