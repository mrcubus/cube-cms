<?php

namespace Cube\Field\Type;

use Cube\Field\FieldForm;
use Cube\Field\FieldRepository;

/* Ein Feldtyp: Vorgaben für neue Felder, Prüfung der Angaben und was nach dem Speichern noch zu tun ist */

// Neuer Feldtyp: Klasse <Typ>Type anlegen, in TYPES ergänzen, dazu die Ausgabe in tpl/field*.php und die Spalten der Tabelle `fields`.
abstract class FieldType
{
    public const TYPES = [
        'action', 'checkbox', 'coordinates', 'date', 'float', 'headline', 'index', 'integer', 'link',
        'note', 'password', 'relation', 'search', 'select', 'text', 'thumbnail', 'upload'
    ];

    // Steht das Feld in der Bearbeiten-Maske? Sonst gibt es den Schalter dafür nicht.
    public const EDITABLE = true;

    // Lässt sich das Feld in der Maske auf "nur lesen" stellen?
    public const LOCKABLE = true;

    // Hat das Feld in der Maske ein Label und damit auch einen Hilfetext?
    public const HELP = true;

    // $type muss in TYPES stehen
    public static function of(
        string $type
    ): self
    {
        return new ( __NAMESPACE__ .'\\'. ucfirst($type) .'Type' )();
    }

    // Vorgaben, die nur dieser Feldtyp hat oder die von values() abweichen
    protected function defaults(): array
    {
        return [];
    }

    // Vorgaben für die Maske eines neuen Felds
    final public function values(): array
    {
        return $this->defaults() + [
            'fieldname' => '',
            'reserved' => false,
            'label' => '',
            'comment' => '',
            'help' => '',
            'note' => '',
            'displayLabel' => 'row',
            'view' => true,
            'edit' => true,
            'hideEmpty' => false,
            'readonly' => false
        ];
    }

    // Angaben prüfen, die nur dieser Feldtyp hat. Rückgabe: zu speichernde Spalten, siehe auch FieldService::commonColumns()
    abstract public function columns(
        FieldForm $form,
        FieldRepository $fields
    ): array;

    // Nach dem Speichern, noch in derselben Transaktion. Dateien nur mit cbFileBeforeWrite() und cbFileDeleteLater() ändern.
    public function saved(
        int $id,
        FieldForm $form,
        FieldRepository $fields,
        int $ugcId  # Wer speichert
    ): void
    {
    }

    // Spalten, die fast alle Feldtypen gemeinsam haben
    protected function displayColumns(
        FieldForm $form
    ): array
    {
        return [
            'note' => $form->data['note'],
            'displayLabel' => $form->data['displayLabel'],
            'edit' => self::bit($form->data['edit']),
            // Nur Lesezugriff gibt es nur in der Bearbeiten-Maske
            'readonly' => self::bit($form->data['edit'] && $form->data['readonly']),
            'hideEmpty' => $this->hideEmpty($form)
        ];
    }

    // Ausblenden, wenn leer: gibt es nur in der Lesen-Ansicht
    protected function hideEmpty(
        FieldForm $form
    ): ?int
    {
        return self::bit($form->data['view'] && $form->data['hideEmpty']);
    }

    // Schalter in der Datenbank: 1 = an, NULL = aus
    protected static function bit(
        bool $on
    ): ?int
    {
        return $on ? 1 : null;
    }
}
