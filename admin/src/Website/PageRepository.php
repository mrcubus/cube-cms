<?php

namespace Cube\Website;

use Cube\Database\Repository;
use PDO;

/* Beitrag und Template für einen Seitenaufruf lesen */

final class PageRepository extends Repository
{
    public function __construct(
        PDO $pdo,
        string $prefix,
        private readonly int $clientId,
        private readonly string $templatePath  # C_TEMPLATE_PATH
    )
    {
        parent::__construct($pdo, $prefix);
    }

    // Beitrag mit seinem Template (assigned…) und dem Standard-Template seines Containers (default…). Ein Template im
    // Papierkorb oder ohne lesbare Datei zählt nicht, seine Angaben sind dann null.
    public function post(
        ?int $postId,
        ?string $url,
        bool $preview  # Vorschau: Status und Zeitraum gelten nicht
    ): ?array
    {
        $where = 'p.`clientId` = :clientId AND '. ( $preview ? 'p.`deleted` IS NULL' : PostVisibility::sql('p') );
        $params = [':clientId' => $this->clientId];

        if( $postId !== null ) {
            $where .= ' AND p.`id` = :postId';
            $params[':postId'] = $postId;
        }
        if( $url !== null ) {
            $where .= ' AND p.`url` = :url';
            $params[':url'] = $url;
        }

        $post = $this->run("SELECT
    p.`id`,
    p.`clientId`,
    p.`url`,
    p.`containerId`,
    t.`id` AS `assignedTemplateId`,
    t.`random` AS `assignedRandom`,
    t.`filename` AS `assignedFilename`,
    t.`cachetime` AS `assignedCachetime`,
    d.`id` AS `defaultTemplateId`,
    d.`random` AS `defaultRandom`,
    d.`filename` AS `defaultFilename`,
    d.`cachetime` AS `defaultCachetime`,
    tc.`caching` AS `assignedCaching`,
    tcd.`caching` AS `defaultCaching`
FROM `{$this->prefix}posts` AS p
LEFT JOIN `{$this->prefix}template` AS t ON t.`id` = p.`templateId` AND t.`deleted` IS NULL
LEFT JOIN `{$this->prefix}template_container` AS tc ON tc.`id` = t.`containerId`
LEFT JOIN `{$this->prefix}content_container` AS cc ON cc.`id` = p.`containerId`
LEFT JOIN `{$this->prefix}template` AS d ON d.`id` = cc.`defaultTemplate` AND d.`deleted` IS NULL
LEFT JOIN `{$this->prefix}template_container` AS tcd ON tcd.`id` = d.`containerId`
WHERE {$where}
LIMIT 1", $params)->fetch(PDO::FETCH_ASSOC);

        if( !$post ) {
            return null;
        }

        foreach( ['assigned', 'default'] as $kind )
        {
            $path = $this->path($post["{$kind}TemplateId"], $post["{$kind}Random"]);

            if( $path === null ) {
                $post["{$kind}TemplateId"] = $post["{$kind}Random"] = $post["{$kind}Filename"] = $post["{$kind}Cachetime"] = null;
            }
            $post["{$kind}Path"] = $path;
        }

        return $post;
    }

    // Template nach seinem Dateinamen, null = gibt es nicht
    public function template(
        string $filename
    ): ?array
    {
        $template = $this->run("SELECT
    t.`id`,
    t.`random`,
    t.`filename`,
    t.`cachetime`,
    t.`available`,
    tc.`caching`
FROM `{$this->prefix}template` AS t
LEFT JOIN `{$this->prefix}template_container` AS tc ON tc.`id` = t.`containerId`
WHERE t.`clientId` = :clientId AND t.`filename` = :filename AND t.`type` = 'code' AND t.`deleted` IS NULL
LIMIT 1", [
            ':clientId' => $this->clientId,
            ':filename' => $filename
        ])->fetch(PDO::FETCH_ASSOC);

        $path = $template ? $this->path($template['id'], $template['random']) : null;

        return $path === null ? null : $template + ['path' => $path];
    }

    // Datei eines Templates, null = fehlt oder ist nicht lesbar
    private function path(
        int|string|null $id,
        ?string $random
    ): ?string
    {
        $path = "{$this->templatePath}{$this->clientId}/{$id}_{$random}.cube";

        return $id !== null && is_file($path) && is_readable($path) ? $path : null;
    }
}
