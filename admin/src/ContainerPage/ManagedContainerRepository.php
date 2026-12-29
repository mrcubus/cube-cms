<?php

namespace Cube\ContainerPage;

use Cube\Container\ContainerType;
use Cube\Database\Repository;
use PDO;

/* Was die Seiten Felder, Struktur und Regeln über ihren Container und dessen Nachbarn wissen müssen */

final class ManagedContainerRepository extends Repository
{
    public function __construct(
        PDO $pdo,
        string $prefix,
        private readonly int $clientId
    )
    {
        parent::__construct($pdo, $prefix);
    }

    // Beide Arten, aber weder ausgeblendet noch im Papierkorb. null = gibt es nicht
    public function find(
        int $id
    ): ?ManagedContainer
    {
        $row = $this->run("SELECT `id`, `name`, `type`, `trash`, `structure` FROM `{$this->prefix}content_container` WHERE `id` = :id AND `clientId` = :clientId AND `deleted` IS NULL AND `visibility` = 'visible' LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetch(PDO::FETCH_ASSOC);

        return $row ? ManagedContainer::fromRow($row) : null;
    }

    // Art eines Containers, auch eines ausgeblendeten. null = gibt es nicht oder liegt im Papierkorb
    public function typeOf(
        int $id
    ): ?ContainerType
    {
        $type = $this->run("SELECT `type` FROM `{$this->prefix}content_container` WHERE `id` = :id AND `clientId` = :clientId AND `deleted` IS NULL LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetchColumn();

        return $type === false ? null : ContainerType::from($type);
    }

    // Eingeblendete Container einer Art für die Navigation, mit $ids höchstens diese
    public function visible(
        ContainerType $type,
        ?array $ids = null
    ): array
    {
        if( $ids === [] ) {
            return [];
        }

        $sql = "SELECT `id`, `parentId`, `name` AS `title`, `icon` FROM `{$this->prefix}content_container` WHERE `clientId` = ? AND `type` = ? AND `deleted` IS NULL AND `visibility` = 'visible'";

        if( $ids !== null ) {
            $sql .= ' AND `id` IN ('. implode(', ', array_fill(0, count($ids), '?')) .')';
        }

        return $this->run($sql, [$this->clientId, $type->value, ...array_values($ids ?? [])])->fetchAll(PDO::FETCH_ASSOC);
    }

    // Alle Container beider Arten, auch ausgeblendete
    public function all(): array
    {
        return $this->run("SELECT `id`, `parentId`, `name` AS `title`, `type`, `visibility` FROM `{$this->prefix}content_container` WHERE `clientId` = :clientId AND `deleted` IS NULL", [
            ':clientId' => $this->clientId
        ])->fetchAll(PDO::FETCH_ASSOC);
    }

    // Liegen Beiträge des Containers im Papierkorb? Private zählen nur für ihren Ersteller, sie stehen auch nur bei ihm in der Liste.
    public function hasDeletedPosts(
        int $id,
        int $ugcId
    ): bool
    {
        return (bool)$this->run("SELECT `id` FROM `{$this->prefix}posts` WHERE `containerId` = :id AND `clientId` = :clientId AND `deleted` = 1 AND ( `workflow` <> 'private' OR `createdBy` = :ugcId ) LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId,
            ':ugcId' => $ugcId
        ])->fetchColumn();
    }

    // Gibt es Regeln, die sich in diesem Container verwenden lassen?
    public function hasRules(
        int $id
    ): bool
    {
        return (bool)$this->run("SELECT r.`id` FROM `{$this->prefix}rule` AS r LEFT JOIN `{$this->prefix}rule_container` AS rc ON rc.`id` = r.`containerId` WHERE r.`clientId` = :clientId AND r.`deleted` IS NULL AND rc.`deleted` IS NULL AND JSON_CONTAINS(r.`available`, :id) LIMIT 1", [
            ':clientId' => $this->clientId,
            ':id' => (string)$id
        ])->fetchColumn();
    }
}
