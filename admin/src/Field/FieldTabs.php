<?php

namespace Cube\Field;

/* Reiter eines Felds in Maske und Ansicht: welche es gibt, was sie enthalten und welcher offen ist */

final class FieldTabs
{
    // Je Feldtyp die Reiter in ihrer Reihenfolge: [Name aus $lang['tab'] => Vorlagen in tpl/fieldEdit/ und tpl/fieldView/]
    // Fehlt ein Feldtyp, gibt es nur "Allgemein". In der Ansicht kommt bei allen "Info" dazu.
    private const TABS = [
        'action'      => ['general' => ['general', 'actionGeneral'], 'request' => ['actionRequest'], 'response' => ['actionResponse']],
        'checkbox'    => ['general' => ['general', 'checkboxGeneral']],
        'coordinates' => self::GENERAL + ['map' => ['coordinatesMap']] + self::VALIDATION,
        'date'        => ['general' => ['general', 'dateGeneral']] + self::VALIDATION,
        'float'       => self::GENERAL + ['display' => ['inputDisplay']] + self::VALIDATION,
        'index'       => self::GENERAL + ['index' => ['indexFields']],
        'integer'     => self::GENERAL + ['display' => ['inputDisplay']] + self::VALIDATION,
        'link'        => self::GENERAL + ['settings' => ['linkSettings']] + self::VALIDATION,
        'password'    => self::GENERAL + ['display' => ['passwordDisplay']] + self::VALIDATION,
        'relation'    => self::GENERAL + ['settings' => ['relationSettings']] + self::VALIDATION,
        'search'      => self::GENERAL + ['display' => ['searchDisplay']],
        'select'      => self::GENERAL + ['settings' => ['selectSettings']] + self::VALIDATION,
        'text'        => self::GENERAL + ['display' => ['inputDisplay'], 'counter' => ['textCounter']] + self::VALIDATION,
        'thumbnail'   => self::GENERAL + ['settings' => ['thumbnailSettings'], 'watermark' => ['thumbnailWatermark']],
        'upload'      => self::GENERAL + self::VALIDATION
    ];

    private const GENERAL = ['general' => ['general']];
    private const VALIDATION = ['validation' => ['validation']];
    private const INFO = ['info' => ['info']];

    // Unter dieser Nummer merkt sich der Browser den Reiter, für alle Felder gemeinsam (siehe Ajax\UiState)
    private const NUMBERS = [
        'general' => 1, 'validation' => 2,
        'display' => 3, 'index' => 3, 'map' => 3, 'request' => 3, 'settings' => 3,
        'counter' => 4, 'response' => 4, 'watermark' => 4,
        'info' => 5
    ];

    // Systemfelder, bei denen Angaben feststehen
    private const NO_SETTINGS = ['parent', 'template', 'workflow'];
    private const ONLY_GENERAL = ['changed', 'changedBy', 'created', 'createdBy'];

    // Nummer des offenen Reiters
    public readonly int $active;

    private readonly array $tabs;

    public function __construct(
        string $type,
        ?string $system,   # Name des Systemfelds, null = eigenes Feld
        bool $isView,
        mixed $remembered  # Zuletzt angeklickter Reiter, gibt es ihn hier nicht, ist der erste offen
    )
    {
        $tabs = self::TABS[$type] ?? self::GENERAL;

        if( in_array($system, self::ONLY_GENERAL, true) ) {
            $tabs = array_intersect_key($tabs, self::GENERAL);
        } elseif( in_array($system, self::NO_SETTINGS, true) ) {
            unset($tabs['settings']);
        }

        $this->tabs = $tabs + ( $isView ? self::INFO : [] );
        $this->active = isset($this->all()[$remembered ?? '']) ? (int)$remembered : 1;
    }

    // [Nummer => Name aus $lang['tab']]
    public function all(): array
    {
        $all = [];

        foreach( array_keys($this->tabs) as $tab ) {
            $all[self::NUMBERS[$tab]] = $tab;
        }

        return $all;
    }

    // Vorlagen, aus denen der Reiter besteht
    public function parts(
        string $tab
    ): array
    {
        return $this->tabs[$tab];
    }
}
