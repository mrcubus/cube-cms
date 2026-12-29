<?php

namespace Cube\Structure;

/* Aufbau der Bearbeiten-Maske eines Containers: Tabs mit Reihen, Blöcken und Feldern */

// $fieldsets: [Tab-ID => ['rows' => [['headline' => ?string, 'blocks' => [[Feld-ID, ...], ...]], ...]]]
final class Structure
{
    public function __construct(
        public readonly array $tabs,      # [Tab-ID => Name]
        public readonly array $fieldsets
    ) {}

    // null = keine oder keine lesbare Struktur
    public static function fromJson(
        ?string $json
    ): ?self
    {
        $data = json_decode($json ?? '', true);

        return is_array($data) ? new self($data['tabs'] ?? [], $data['fieldsets'] ?? []) : null;
    }

    public function json(): string
    {
        return json_encode(['tabs' => $this->tabs, 'fieldsets' => $this->fieldsets]);
    }

    // IDs aller verwendeten Felder. In einem Block kann neben ihnen der Zähler "comment" stehen.
    public function fieldIds(): array
    {
        $ids = [];

        foreach( $this->fieldsets as $fieldset ) {
            foreach( $fieldset['rows'] ?? [] as $row ) {
                foreach( $row['blocks'] ?? [] as $block ) {
                    $ids = [...$ids, ...array_values(array_diff_key($block ?: [], ['comment' => 0]))];
                }
            }
        }

        return $ids;
    }

    // Dieselbe Struktur ohne ein Feld. Dadurch leere Blöcke, Reihen und Tabs entfallen, ohne Felder bleibt ein leerer Tab.
    public function without(
        int $fieldId,
        string $emptyTab  # Name des leeren Tabs
    ): self
    {
        $fieldsets = [];

        foreach( $this->fieldsets as $tabId => $fieldset ) {
            foreach( $fieldset['rows'] ?? [] as $rowId => $row )
            {
                $blocks = array_filter(array_map(
                    fn(array $block) => array_filter($block, fn($id) => (int)$id !== $fieldId),
                    $row['blocks'] ?? []
                ));

                if( $blocks ) {
                    $fieldsets[$tabId]['rows'][$rowId] = ['headline' => $row['headline'] ?? null, 'blocks' => $blocks];
                }
            }
        }

        if( !$fieldsets ) {
            $tabId = cbRandomString(10);
            return new self([$tabId => $emptyTab], [$tabId => ['rows' => []]]);
        }

        return new self(array_intersect_key($this->tabs, $fieldsets), $fieldsets);
    }
}
