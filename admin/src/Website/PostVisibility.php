<?php

namespace Cube\Website;

use Cube\Database\Repository;
use PDO;

/* Welche Beiträge dürfen auf der Website erscheinen? */

// Ein Beitrag muss zum Mandanten gehören, aktiv und online sein. Ausnahme: In der Vorschau gelten Status und Zeitraum nicht für
// den Beitrag, der gerade angesehen wird.
final class PostVisibility extends Repository
{
    private array $known = [];  # Schon geprüft: [Post-ID => sichtbar]

    public function __construct(
        private readonly RenderState $state,
        string $prefix
    )
    {
        parent::__construct($state->pdo, $prefix);
    }

    // Bedingung für eine Abfrage, der Mandant ist nicht enthalten
    public static function sql(
        string $alias  # Kürzel der Tabelle "posts"
    ): string
    {
        return "{$alias}.`deleted` IS NULL AND {$alias}.`workflow` = 'active' AND {$alias}.`online` IS NOT NULL AND {$alias}.`online` <= NOW() AND ( {$alias}.`offline` IS NULL OR {$alias}.`offline` >= NOW() )";
    }

    // Jeder Beitrag wird nur einmal geprüft, in einer Liste die folgenden gleich mit. Nach einem Datenbankfehler: nicht sichtbar.
    public function isVisible(
        int $postId
    ): bool
    {
        if( $postId <= 0 ) {
            return false;
        }

        return $this->known[$postId] ?? $this->state->attempt('PostVisibility', fn() => $this->check($postId), false);
    }

    private function check(
        int $postId
    ): bool
    {
        // Für den angesehenen Beitrag gilt etwas anderes, er wird deshalb immer einzeln geprüft
        $isPreview = $postId === $this->state->previewId;
        $ids = $isPreview ? [$postId] : array_values(array_diff(Preload::ids($this->state->preload, $postId), [$this->state->previewId]));

        $visible = $this->run("SELECT p.`id` FROM `{$this->prefix}posts` AS p WHERE p.`id` IN (". implode(', ', array_fill(0, count($ids), '?')) .") AND p.`clientId` = ? AND ". ( $isPreview ? 'p.`deleted` IS NULL' : self::sql('p') ), [
            ...$ids,
            $this->state->clientId
        ])->fetchAll(PDO::FETCH_COLUMN);

        $this->known = array_fill_keys($visible, true) + array_fill_keys($ids, false) + $this->known;

        return $this->known[$postId];
    }
}
