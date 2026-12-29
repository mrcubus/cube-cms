<?php

namespace Cube\Thumbnail;

use Cube\Database\Repository;
use Cube\Field\Field;
use PDO;

/* Auftrag, die Thumbnails eines Felds neu zu erzeugen (Tabelle `job`), und die Beiträge dazu */

final class RebuildRepository extends Repository
{
    public function __construct(
        PDO $pdo,
        string $prefix,
        private readonly int $clientId
    )
    {
        parent::__construct($pdo, $prefix);
    }

    // ID des zuletzt bearbeiteten Beitrags, 0 = noch keiner, null = kein Auftrag
    public function lastId(
        Field $field
    ): ?int
    {
        $row = $this->run("SELECT `lastId` FROM `{$this->prefix}job` WHERE `fieldId` = :fieldId AND `clientId` = :clientId ORDER BY `id` DESC LIMIT 1", [
            ':fieldId' => $field->id,
            ':clientId' => $this->clientId
        ])->fetch(PDO::FETCH_ASSOC);

        return $row ? (int)$row['lastId'] : null;
    }

    // Nächste Beiträge mit einer Datei im Upload-Feld: [['postId' => ..., 'source' => ..., 'focus' => ..., 'contentId' => ..., 'thumbnail' => ...], ...]
    public function next(
        Field $field,
        int $lastId,
        int $limit
    ): array
    {
        return $this->run("SELECT p.`id` AS `postId`, s.`content` AS `source`, s.`focus`, t.`id` AS `contentId`, t.`content` AS `thumbnail`
FROM `{$this->prefix}posts` AS p
INNER JOIN `{$this->prefix}content` AS s ON s.`postId` = p.`id` AND s.`fieldId` = :sourceId AND s.`content` IS NOT NULL
LEFT JOIN `{$this->prefix}content` AS t ON t.`postId` = p.`id` AND t.`fieldId` = :fieldId
WHERE p.`containerId` = :containerId AND p.`clientId` = :clientId AND p.`id` > :lastId
ORDER BY p.`id`
LIMIT {$limit}", [
            ':sourceId' => $field->targetField,
            ':fieldId' => $field->id,
            ':containerId' => $field->containerId,
            ':clientId' => $this->clientId,
            ':lastId' => $lastId
        ])->fetchAll(PDO::FETCH_ASSOC);
    }

    // Beiträge insgesamt und davon bis zu diesem bearbeitet: [total, done]
    public function progress(
        Field $field,
        int $lastId
    ): array
    {
        return array_map('intval', $this->run("SELECT COUNT(*), COALESCE(SUM(p.`id` <= :lastId), 0) FROM `{$this->prefix}posts` AS p INNER JOIN `{$this->prefix}content` AS s ON s.`postId` = p.`id` AND s.`fieldId` = :sourceId AND s.`content` IS NOT NULL WHERE p.`containerId` = :containerId AND p.`clientId` = :clientId", [
            ':lastId' => $lastId,
            ':sourceId' => $field->targetField,
            ':containerId' => $field->containerId,
            ':clientId' => $this->clientId
        ])->fetch(PDO::FETCH_NUM));
    }

    public function saveThumbnail(
        Field $field,
        array $post,      # Siehe next()
        array $thumbnail  # path, filesize, width, height
    ): void
    {
        [$set, $params] = $this->set([
            'content' => $thumbnail['path'],
            'filesize' => $thumbnail['filesize'],
            'width' => $thumbnail['width'],
            'height' => $thumbnail['height']
        ]);

        if( $post['contentId'] !== null )
        {
            $this->run("UPDATE `{$this->prefix}content` SET {$set} WHERE `id` = :id AND `clientId` = :clientId", $params + [
                ':id' => $post['contentId'],
                ':clientId' => $this->clientId
            ]);

            return;
        }

        $this->run("INSERT INTO `{$this->prefix}content` SET {$set}, `containerId` = :containerId, `clientId` = :clientId, `postId` = :postId, `fieldId` = :fieldId, `fieldname` = :fieldname, `type` = 'thumbnail'", $params + [
            ':containerId' => $field->containerId,
            ':clientId' => $this->clientId,
            ':postId' => $post['postId'],
            ':fieldId' => $field->id,
            ':fieldname' => $field->fieldname
        ]);
    }

    public function saveProgress(
        Field $field,
        int $lastId
    ): void
    {
        $this->run("UPDATE `{$this->prefix}job` SET `lastId` = :lastId WHERE `fieldId` = :fieldId AND `clientId` = :clientId", [
            ':lastId' => $lastId,
            ':fieldId' => $field->id,
            ':clientId' => $this->clientId
        ]);
    }

    public function finish(
        Field $field
    ): void
    {
        $this->run("DELETE FROM `{$this->prefix}job` WHERE `fieldId` = :fieldId AND `clientId` = :clientId", [
            ':fieldId' => $field->id,
            ':clientId' => $this->clientId
        ]);
    }
}
