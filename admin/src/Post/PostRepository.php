<?php

namespace Cube\Post;

use Cube\Database\Repository;
use Cube\Field\FieldLabel;
use PDO;

/* Datenbankabfragen für Beiträge und ihre Arbeitskopien */

// Den Inhalt der Felder lesen und speichern die Funktionen in admin/function (z.B. cbPostSave), die auch die API nutzt.
final class PostRepository extends Repository
{
    public function __construct(
        PDO $pdo,
        string $prefix,
        private readonly int $clientId,
        private readonly int $ugcId  # Wer ändert, sieht und löscht?
    )
    {
        parent::__construct($pdo, $prefix);
    }

    // Anzahl der Unter-Beiträge: ['all' => mit Papierkorb, 'active' => ohne]
    public function children(
        int $id
    ): array
    {
        $row = $this->run("SELECT COUNT(*) AS `all`, COALESCE(SUM(`deleted` IS NULL), 0) AS `active` FROM `{$this->prefix}posts` WHERE `parentId` = :id AND `clientId` = :clientId", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetch(PDO::FETCH_ASSOC);

        return ['all' => (int)$row['all'], 'active' => (int)$row['active']];
    }

    // Gibt es den Beitrag und liegt er nicht im Papierkorb?
    public function isActive(
        int $id
    ): bool
    {
        return (bool)$this->run("SELECT 1 FROM `{$this->prefix}posts` WHERE `id` = :id AND `clientId` = :clientId AND `deleted` IS NULL LIMIT 1", [
            ':id' => $id,
            ':clientId' => $this->clientId
        ])->fetchColumn();
    }

    // Verknüpfte Beiträge je Link- oder Relationsfeld, private Ziele sieht nur ihr Ersteller
    // Rückgabe: [Feld-ID => ['label' => ..., 'items' => [Beitrags-ID => ['containerId', 'title', 'visibility', 'zone']]]]
    public function relations(
        Post $post
    ): array
    {
        include_once C_BACKEND_PATH .'function/function.cbContentOverview.php';

        $rows = $this->run("SELECT
    f.`id` AS `fieldId`,
    f.`label`,
    f.`fieldname`,
    p.`id`,
    p.`containerId`,
    p.`title`,
    cc.`visibility`,
    cc.`type`
FROM `{$this->prefix}fields` AS f
INNER JOIN `{$this->prefix}relation` AS r ON r.`fieldId` = f.`id` AND r.`postId` = :postId
INNER JOIN `{$this->prefix}posts` AS p ON p.`id` = r.`targetId` AND p.`clientId` = f.`clientId`
LEFT JOIN `{$this->prefix}content_container` AS cc ON cc.`id` = p.`containerId`
WHERE f.`containerId` = :containerId AND f.`clientId` = :clientId AND f.`type` IN ('link', 'relation') AND f.`containers` IS NOT NULL
    AND p.`deleted` IS NULL AND ". cbBuildVisibilitySql('p', ':ugcId') ."
ORDER BY f.`label`, f.`id`, p.`title`, r.`order`", [
            ':postId' => $post->id,
            ':containerId' => $post->containerId,
            ':clientId' => $this->clientId,
            ':ugcId' => $this->ugcId
        ]);

        $relations = [];

        foreach( $rows as $row )
        {
            $relations[$row['fieldId']]['label'] = FieldLabel::of($row['fieldname'], $row['label']);
            $relations[$row['fieldId']]['items'][$row['id']] = [
                'containerId' => $row['containerId'],
                'title' => $row['title'],
                'visibility' => $row['visibility'],
                'zone' => $row['type'] === 'media' ? 'media' : 'content'
            ];
        }

        return $relations;
    }



    // Papierkorb ----------------------------------------------------------------------------------

    public function moveToTrash(
        int $id
    ): void
    {
        $this->run("UPDATE `{$this->prefix}posts` SET `deleted` = 1, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId AND `deleted` IS NULL", [
            ':ugcId' => $this->ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    public function restore(
        int $id
    ): void
    {
        $this->run("UPDATE `{$this->prefix}posts` SET `deleted` = NULL, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId AND `deleted` = 1", [
            ':ugcId' => $this->ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    // Beiträge im Papierkorb, die sich löschen lassen: Hängt an einem noch etwas, das bleibt, bleibt auch er.
    // Sperrt die Beiträge, deshalb nur in einer Transaktion aufrufen.
    public function clearable(
        int $containerId,
        bool $onlyOwn
    ): array
    {
        $sql = "SELECT `id` FROM `{$this->prefix}posts` WHERE `clientId` = ? AND `containerId` = ? AND `deleted` = 1". ( $onlyOwn ? ' AND `createdBy` = ?' : '' ) .' FOR UPDATE';

        $ids = array_map('intval', $this->run($sql, [$this->clientId, $containerId, ...( $onlyOwn ? [$this->ugcId] : [] )])->fetchAll(PDO::FETCH_COLUMN));

        // Bleibt ein Beitrag, kann das wiederum seinen Eltern-Beitrag betreffen
        while( $ids )
        {
            $in = implode(', ', array_fill(0, count($ids), '?'));

            $needed = $this->run("SELECT DISTINCT `parentId` FROM `{$this->prefix}posts` WHERE `clientId` = ? AND `parentId` IN ($in) AND `id` NOT IN ($in)", [
                $this->clientId, ...$ids, ...$ids
            ])->fetchAll(PDO::FETCH_COLUMN);

            if( !$needed ) {
                break;
            }

            $ids = array_values(array_diff($ids, array_map('intval', $needed)));
        }

        return $ids;
    }



    // Status und Arbeitskopie ---------------------------------------------------------------------

    // Der Status steht am Beitrag und im Feld dafür
    public function setStatus(
        int $id,
        string $status
    ): void
    {
        $this->run("UPDATE `{$this->prefix}posts` SET `workflow` = :status, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId", [
            ':status' => $status,
            ':ugcId' => $this->ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);

        $this->run("UPDATE `{$this->prefix}content` SET `content` = :content WHERE `clientId` = :clientId AND `postId` = :id AND `fieldname` = 'workflow'", [
            ':content' => json_encode([$status]),
            ':clientId' => $this->clientId,
            ':id' => $id
        ]);
    }

    // Wirft eine PDOException, wenn der Beitrag schon ausgecheckt ist: `lockPostId` ist eindeutig
    public function checkOut(
        Post $post,
        int $userId
    ): void
    {
        $this->run("INSERT INTO `{$this->prefix}post_checkout` SET `clientId` = :clientId, `postId` = :postId, `containerId` = :containerId, `data` = NULL, `status` = 'open', `lockPostId` = :lockPostId, `checkedOut` = NOW(), `checkedOutBy` = :ugcId, `userId` = :userId", [
            ':clientId' => $this->clientId,
            ':postId' => $post->id,
            ':containerId' => $post->containerId,
            ':lockPostId' => $post->id,
            ':ugcId' => $this->ugcId,
            ':userId' => $userId
        ]);
    }

    // Eigene Arbeitskopie speichern. $state ist der Stand des Beitrags beim Öffnen der Maske, er zählt nur beim ersten Speichern.
    // `state` muss vor `data` stehen, die Datenbank wertet die Zuweisungen der Reihe nach aus. Ist der Stand einer
    // vorhandenen Kopie unbekannt, bleibt er es.
    public function saveCopy(
        int $copyId,
        array $content,
        ?string $state
    ): void
    {
        $this->run("UPDATE `{$this->prefix}post_checkout` SET `state` = IF(`data` IS NULL, :state, `state`), `data` = :data, `changed` = NOW() WHERE `id` = :id AND `clientId` = :clientId AND `status` = 'open' AND `checkedOutBy` = :ugcId", [
            ':state' => $state,
            ':data' => json_encode($content, JSON_UNESCAPED_UNICODE),
            ':id' => $copyId,
            ':clientId' => $this->clientId,
            ':ugcId' => $this->ugcId
        ]);
    }

    // Beim Einchecken: Auswahl der Änderungen und bestätigter Stand, null = bleibt wie er ist
    public function updateCopy(
        int $copyId,
        ?string $data,
        ?string $state
    ): void
    {
        $this->run("UPDATE `{$this->prefix}post_checkout` SET `data` = COALESCE(:data, `data`), `state` = COALESCE(:state, `state`) WHERE `id` = :id AND `clientId` = :clientId AND `checkedOutBy` = :ugcId", [
            ':data' => $data,
            ':state' => $state,
            ':id' => $copyId,
            ':clientId' => $this->clientId,
            ':ugcId' => $this->ugcId
        ]);
    }
}
