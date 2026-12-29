<?php

namespace Cube\Structure;

/* Eingaben aus der Maske der Struktur: Der Browser schickt sie als JSON */

final class StructureForm
{
    private function __construct(
        public readonly Structure $input,  # Eingaben für die Maske, auch leere Tabs und Reihen
        public readonly Structure $clean   # Zu speichern, leer = kein Tab mit Feldern
    ) {}

    // $fields sind die erlaubten Felder, siehe StructureRepository::fields()
    public static function fromPost(
        array $post,
        array $fields
    ): self
    {
        $data = json_decode(is_string($post['serial'] ?? null) ? $post['serial'] : '', true);

        // Tab-IDs stehen in HTML-Attributen: nur Buchstaben, Ziffern, "_" und "-"
        [$tabs, $fieldsets] = array_map(fn(string $part) => array_filter(
            is_array($data[$part] ?? null) ? $data[$part] : [],
            fn($tabId) => preg_match('/^[A-Za-z0-9_\-]{1,64}$/D', (string)$tabId) === 1,
            ARRAY_FILTER_USE_KEY
        ), ['tabs', 'fieldsets']);

        $input = new Structure(
            array_map(fn($name) => is_scalar($name) ? (string)$name : '', $tabs),
            array_map(fn($fieldset) => ['rows' => array_map(self::row(...), self::list($fieldset, 'rows'))], $fieldsets)
        );

        return new self($input, self::clean($input, $fields));
    }

    private static function row(
        mixed $row
    ): array
    {
        $headline = is_array($row) ? $row['headline'] ?? null : null;

        return [
            'headline' => is_string($headline) && !empty($headline) ? $headline : null,
            'blocks' => array_map(
                fn($block) => array_filter(is_array($block) ? $block : [], fn($id) => is_int($id) || is_string($id)),
                self::list($row, 'blocks')
            )
        ];
    }

    private static function list(
        mixed $data,
        string $key
    ): array
    {
        return is_array($data) && is_array($data[$key] ?? null) ? $data[$key] : [];
    }

    // Nur vorhandene Felder und jedes nur einmal, ohne leere Blöcke, Reihen und Tabs
    private static function clean(
        Structure $input,
        array $fields
    ): Structure
    {
        $fieldsets = [];

        foreach( $input->fieldsets as $tabId => $fieldset ) {
            foreach( $fieldset['rows'] as $rowId => $row )
            {
                $blocks = [];

                foreach( $row['blocks'] as $blockId => $block ) {
                    foreach( $block as $position => $fieldId ) {
                        if( isset($fields[$fieldId]) ) {
                            $blocks[$blockId][$position] = $fieldId;
                            unset($fields[$fieldId]);
                        }
                    }
                }

                if( $blocks ) {
                    $fieldsets[$tabId]['rows'][$rowId] = ['headline' => $row['headline'], 'blocks' => $blocks];
                }
            }
        }

        return new Structure(array_intersect_key($input->tabs, $fieldsets), array_intersect_key($fieldsets, $input->tabs));
    }
}
