<?php

namespace Cube\TemplateFolder;

/* Ein gespeicherter Ordner für Templates */

final class TemplateFolder
{
    private function __construct(
        public readonly int $id,
        public readonly ?int $parentId,
        public readonly int $depth,         # Oberste Ebene = 1
        public readonly string $name,
        public readonly ?string $comment,
        public readonly bool $deleted,
        public readonly int $version,

        // Vorgaben für die Übersicht der Templates
        public readonly ?int $itemsPerPage,
        public readonly ?string $sort,
        public readonly ?string $order,
        public readonly ?string $visibility,

        // Versionen: disabled|forced|optional, Vorauswahl keep|new
        public readonly string $versionControl,
        public readonly string $versionControlDefault,
        public readonly int $maxVersions,

        // Cache: disabled|enabled, Dauer in Minuten, je Template änderbar
        public readonly string $caching,
        public readonly ?int $cachetime,
        public readonly bool $cacheChange,

        // Cache beim Speichern eines Templates leeren: disabled|forced|optional, Vorauswahl drop|keep
        public readonly string $cachedrop,
        public readonly string $cachedropDefault,

        // Papierkorb für Templates und Tage bis zum endgültigen Löschen
        public readonly ?string $trash,
        public readonly ?int $recoverable,
        private readonly array $row
    ) {}

    // $row ist ein Datensatz der Tabelle `template_container` (SELECT *)
    public static function fromRow(
        array $row
    ): self
    {
        $int = fn(string $column) => isset($row[$column]) ? (int)$row[$column] : null;

        return new self(
            (int)$row['id'],
            $int('parentId'),
            $int('depth') ?? 1,
            (string)$row['name'],
            $row['comment'],
            $row['deleted'] == 1,
            (int)$row['version'],
            $int('itemsPerPage'),
            $row['sort'],
            $row['order'],
            $row['visibility'],
            $row['versionControl'] ?? 'disabled',
            $row['versionControlDefault'] ?? 'keep',
            $int('maxVersions') ?? 10,
            $row['caching'] ?? 'disabled',
            $int('cachetime'),
            $row['cacheChange'] == 1,
            $row['cachedrop'] ?? 'disabled',
            $row['cachedropDefault'] ?? 'drop',
            $row['trash'],
            $int('recoverable'),
            $row
        );
    }

    public function hasTrash(): bool
    {
        return $this->trash === 'enabled';
    }

    // Darf ein Template eine eigene Cache-Dauer haben?
    public function hasOwnCachetime(): bool
    {
        return $this->caching === 'enabled' && $this->cacheChange;
    }

    // Weichen neue Werte ([Spalte => Wert]) von den gespeicherten ab?
    public function differsFrom(
        array $columns
    ): bool
    {
        foreach( $columns as $column => $value ) {
            if( (string)( $this->row[$column] ?? '' ) !== (string)( $value ?? '' ) ) {
                return true;
            }
        }

        return false;
    }
}
