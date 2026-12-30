<?php

namespace Cube\Cache;

use Cube\Database\Repository;
use PDO;

/* Verzeichnis der Cachedateien in der Datenbank: Welche Datei gehört zu welchem Beitrag und Template? */

final class CacheRepository extends Repository
{
    public function __construct(
        PDO $pdo,
        string $prefix,
        private readonly int $clientId
    )
    {
        parent::__construct($pdo, $prefix);
    }

    // Wie viele gültige Dateien gibt es für Beitrag und Template?
    public function countVariants(
        ?int $postId,
        int $templateId
    ): int
    {
        return (int)$this->run("SELECT COUNT(*) FROM `{$this->prefix}cache` WHERE `clientId` = :clientId AND `postId` <=> :postId AND `templateId` = :templateId AND `expires` > NOW()", [
            ':clientId' => $this->clientId,
            ':postId' => $postId,
            ':templateId' => $templateId
        ])->fetchColumn();
    }

    // Eintragen, oder den vorhandenen Eintrag derselben Datei erneuern
    public function save(
        CacheKey $key,
        ?int $postId,
        int $templateId,
        int $type,        # Siehe OutputCache
        int $expires,
        array $server,    # $_SERVER
        string $url
    ): void
    {
        [$set, $params] = $this->set([
            'clientId'   => $this->clientId,
            'postId'     => $postId,
            'templateId' => $templateId,
            'path'       => $key->path,
            'filename'   => $key->filename,
            'expires'    => date('Y-m-d H:i:s', $expires),
            'type'       => $type,
            'agent'      => mb_substr($server['HTTP_USER_AGENT'] ?? '', 0, 250),
            'referrer'   => mb_substr($server['HTTP_REFERER'] ?? '', 0, 250),
            'url'        => mb_substr($url, 0, 1000)
        ]);

        $this->run("INSERT INTO `{$this->prefix}cache` SET {$set}
ON DUPLICATE KEY UPDATE `postId` = VALUES(`postId`), `templateId` = VALUES(`templateId`), `expires` = VALUES(`expires`), `type` = VALUES(`type`)", $params);
    }

    // Dateien eines Templates: [['path' => ..., 'filename' => ...], ...]
    public function filesOfTemplate(
        int $templateId
    ): array
    {
        return $this->run("SELECT `path`, `filename` FROM `{$this->prefix}cache` WHERE `clientId` = :clientId AND `templateId` = :templateId", [
            ':clientId' => $this->clientId,
            ':templateId' => $templateId
        ])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function deletePost(
        int $postId
    ): void
    {
        $this->run("DELETE FROM `{$this->prefix}cache` WHERE `clientId` = :clientId AND `postId` = :postId", [
            ':clientId' => $this->clientId,
            ':postId' => $postId
        ]);
    }

    public function deleteAll(): void
    {
        $this->run("DELETE FROM `{$this->prefix}cache` WHERE `clientId` = :clientId", [':clientId' => $this->clientId]);
    }

    public function deleteTemplate(
        int $templateId
    ): void
    {
        $this->run("DELETE FROM `{$this->prefix}cache` WHERE `clientId` = :clientId AND `templateId` = :templateId", [
            ':clientId' => $this->clientId,
            ':templateId' => $templateId
        ]);
    }
}
