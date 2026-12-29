<?php

namespace Cube\Relation;

use Cube\Access\Access;
use Cube\Container\ContainerType;
use Cube\Database\Repository;
use PDO;

/* Felder mit Auswahl-Dialog und ihre Ziel-Container */

final class LookupRepository extends Repository
{
    public function __construct(
        PDO $pdo,
        string $prefix,
        private readonly int $clientId
    )
    {
        parent::__construct($pdo, $prefix);
    }

    // null = kein solches Feld, oder der Benutzer darf keinen seiner Ziel-Container sehen
    public function find(
        int $id,
        Access $access
    ): ?LookupField
    {
        $row = $this->run("SELECT `containers`, `itemsMax`, `type` FROM `{$this->prefix}fields` WHERE `id` = :id AND `clientId` = :clientId AND `mode` = 'lookup' AND `type` IN ('link', 'relation') LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetch(PDO::FETCH_ASSOC);

        $ids = array_map('intval', $row ? (array)json_decode((string)$row['containers'], true) : []);

        // Eine Relation zeigt immer nur auf einen Container
        if( $ids && $row['type'] === 'relation' ) {
            $ids = [reset($ids)];
        }

        $rows = array_filter(
            $this->containers($ids),
            fn(array $container) => $access->container($container['type'], 'view', (int)$container['id'])
        );

        $containers = [];
        foreach( $rows as $container ) {
            $containers[(int)$container['id']] = ContainerType::from($container['type']);
        }

        // Sortierung und Anzahl wie in der Übersicht des Containers. Bei mehreren gibt es keinen gemeinsamen Standard.
        $defaults = count($rows) === 1 ? array_filter(reset($rows)) : [];

        return !$containers ? null : new LookupField($id, $containers, (int)$row['itemsMax'] === 1, $defaults['sort'] ?? 'title', $defaults['order'] ?? 'asc', (int)( $defaults['itemsPerPage'] ?? 25 ));
    }

    // Art eines Containers, null = gibt es nicht, im Papierkorb oder aus einem anderen Mandanten
    public function type(
        int $containerId
    ): ?ContainerType
    {
        $rows = $this->containers([$containerId]);

        return $rows ? ContainerType::from($rows[0]['type']) : null;
    }

    // Container des Mandanten, ohne die im Papierkorb
    private function containers(
        array $ids
    ): array
    {
        if( !$ids ) {
            return [];
        }

        return $this->run("SELECT `id`, `type`, `sort`, `order`, `itemsPerPage` FROM `{$this->prefix}content_container` WHERE `clientId` = ? AND `id` IN (". implode(', ', array_fill(0, count($ids), '?')) .") AND `deleted` IS NULL ORDER BY `id`", [$this->clientId, ...array_values($ids)])->fetchAll(PDO::FETCH_ASSOC);
    }
}
