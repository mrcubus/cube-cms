<?php

namespace Cube\Website\Template;

use Cube\Database\Repository;
use PDO;

/* Templates und Abfragen lesen, die ein anderes Template aufruft */

// Eine Seite ruft dieselben Templates oft mehrmals auf, deshalb wird jede Antwort für den Rest des Seitenaufrufs gemerkt.
final class TemplateRepository extends Repository
{
    private array $templates = [];  # [Name => Template oder null]
    private array $pairs = [];      # [Name des Templates => [Name der Abfrage => [Template, Abfrage]]]

    public function __construct(
        PDO $pdo,
        string $prefix,
        private readonly int $clientId,
        private readonly string $templatePath
    )
    {
        parent::__construct($pdo, $prefix);
    }

    // Rückgabe: Template mit dem Pfad seiner Datei, null = gibt es nicht
    public function template(
        string $filename
    ): ?array
    {
        if( array_key_exists($filename, $this->templates) ) {
            return $this->templates[$filename];
        }

        $row = $this->run("SELECT `id`, `type`, `random`, `filename`, `cachetime` FROM `{$this->prefix}template` WHERE `clientId` = ? AND `filename` = ? AND `type` = 'code' AND `deleted` IS NULL LIMIT 1", [
            $this->clientId,
            $filename
        ])->fetch(PDO::FETCH_ASSOC);

        return $this->templates[$filename] = $row ? $this->withPath($row) : null;
    }

    // Beides mit einer Abfrage. Rückgabe: [Template oder null, Abfrage oder null]
    public function templateAndQuery(
        string $filename,
        string $query
    ): array
    {
        if( isset($this->pairs[$filename][$query]) ) {
            return $this->pairs[$filename][$query];
        }

        $template = $found = null;

        $rows = $this->run("SELECT `id`, `type`, `random`, `filename`, `cachetime`, `containers`, `sort`, `order` FROM `{$this->prefix}template` WHERE `clientId` = ? AND `filename` IN (?, ?) AND `deleted` IS NULL LIMIT 2", [
            $this->clientId,
            $filename,
            $query
        ])->fetchAll(PDO::FETCH_ASSOC);

        foreach( $rows as $row )
        {
            $common = ['id' => $row['id'], 'type' => $row['type']];

            if( $row['type'] === 'code' ) {
                $template = $this->withPath($common + ['random' => $row['random'], 'filename' => $row['filename'], 'cachetime' => $row['cachetime']]);
            } else {
                $found = $common + ['containers' => $row['containers'], 'sort' => $row['sort'], 'order' => $row['order']];
            }
        }

        return $this->pairs[$filename][$query] = [$template, $found];
    }

    private function withPath(
        array $template
    ): ?array
    {
        $template['path'] = "{$this->templatePath}{$this->clientId}/{$template['id']}_{$template['random']}.cube";

        return is_file($template['path']) ? $template : null;
    }
}
