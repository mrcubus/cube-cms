<?php

namespace Cube\Field;

use Cube\Field\Type\FieldType;
use Cube\Post\PostColumnRepository;
use PDO;
use PDOException;
use Throwable;

/* Felder prüfen, speichern und löschen */

final class FieldService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly FieldRepository $fields,
        private readonly PostColumnRepository $columns,
        private readonly int $ugcId
    ) {}

    // Angaben prüfen und speichern: alles oder nichts.
    // Rückgabe: ID des gespeicherten Felds, null = nicht gespeichert, die Meldungen stehen in $form->errors
    public function save(
        FieldForm $form
    ): ?int
    {
        $type = FieldType::of($form->type);

        $this->checkCommon($form, $type);

        // Die Spalten des Feldtyps gehen vor
        $columns = $type->columns($form, $this->fields);
        $columns += $this->commonColumns($form);

        // Ohne vollständige Prüfung wird nicht gespeichert
        if( $form->failed )
        {
            $form->errors = [];
            $form->error(86);
        }

        if( $form->errors ) {
            return null;
        }

        try {
            return cbTransaction($this->pdo, fn() => $this->store($form, $type, $columns));
        } catch( Throwable $e ) {
            error_log('PDO error '. self::class .' save: '. $e->getMessage() .' ('. basename($e->getFile()) .':'. $e->getLine() .')');
            $form->error(86);

            return null;
        }
    }

    // Angaben, die alle Feldtypen gemeinsam haben
    private function checkCommon(
        FieldForm $form,
        FieldType $type
    ): void
    {
        // Der Name eines Systemfelds steht fest
        if( !$form->isSystem() ) {
            $this->checkName($form);
        }

        if( $form->text('label') === null ) {
            $form->error(1);
        } elseif( mb_strlen($form->data['label']) > 200 ) {
            $form->error(2, $form->lang['label']['label'], 200);
        }

        $comment = $form->raw('comment');
        $form->data['comment'] = is_string($comment) && !empty($comment) ? $comment : null;
        $form->option('displayLabel', ['col'], 'row');
        $form->data['note'] = is_string($form->raw('note')) ? $form->raw('note') : null;

        // Beim statischen Text ist der Kommentar der Text selbst
        [$maxLength, $label] = $form->type === 'note' ? [2000, 'staticText'] : [1000, 'comment'];

        if( mb_strlen($form->data['comment'] ?? '') > $maxLength ) {
            $form->error(2, $form->lang['label'][$label], $maxLength);
        }

        // Hilfetext (Rich-Text), Tags allein zählen als leer. Die Länge ist wegen der Spalte in Byte begrenzt.
        $help = $type::HELP && is_string($form->raw('help')) ? trim($form->raw('help')) : '';
        $form->data['help'] = trim(strip_tags($help)) === '' ? null : $help;

        if( strlen($form->data['help'] ?? '') > 20000 ) {
            $form->error(2, $form->lang['label']['help'], 20000);
        }

        $form->flag('view');
        $form->flag('hideEmpty');

        if( $type::EDITABLE ) {
            $form->flag('edit');
        }

        if( $type::LOCKABLE ) {
            $form->flag('readonly');
        }

        // Wer wann etwas angelegt oder geändert hat, trägt das System ein
        if( $form->isSystem() && in_array($form->data['fieldname'], ['changed', 'changedBy', 'created', 'createdBy'], true) ) {
            $form->data['readonly'] = true;
        }
    }

    private function checkName(
        FieldForm $form
    ): void
    {
        $name = $form->text('fieldname');

        if( $name === null ) {
            $form->error(3);
        } elseif( strlen($name) > 200 ) {
            $form->error(2, $form->lang['label']['fieldname'], 200);
        } elseif( $name !== cbParamLetterNumberUnderscore(strtolower($name)) ) {
            $form->error(4);
        } elseif( in_array($name, Field::SYSTEM, true) ) {
            $form->error(58);
        } elseif( $form->query('fieldname', fn() => $this->fields->nameTaken($form->containerId, $name, $form->field?->id)) ) {
            $form->error(5);
        }
    }

    private function commonColumns(
        FieldForm $form
    ): array
    {
        // Zeigt die Maske den Namen eines festen Felds übersetzt und er wurde nicht geändert, bleibt der gespeicherte
        $isSame = $form->field && $form->data['label'] === $form->field->label;

        return [
            'label' => $isSame ? $form->field->values['storedLabel'] : $form->data['label'],
            'comment' => $form->data['comment'],
            'help' => $form->data['help'],
            'view' => $form->data['view'] ? 1 : null
        ] + ( $form->isSystem() ? [] : ['fieldname' => $form->data['fieldname']] );
    }

    // Schritte der Transaktion. Rückgabe: ID des Felds
    private function store(
        FieldForm $form,
        FieldType $type,
        array $columns
    ): int
    {
        if( $form->field )
        {
            $id = $form->field->id;
            $this->fields->update($id, $columns, $this->ugcId);

            if( !$form->isSystem() ) {
                $this->fields->rename($form->field, $form->data['fieldname']);
            }
        }

        else {
            $id = $this->fields->insert($form->containerId, $form->type, $columns, $this->ugcId);
            $this->fields->insertContents($id);
        }

        $type->saved($id, $form, $this->fields, $this->ugcId);

        return $id;
    }

    // Feld samt Inhalten, Dateien und Verweisen löschen, bei einer Relation auch das Gegenstück im anderen Container.
    // Systemfelder darf der Aufrufer nicht übergeben. Rückgabe: false = es wurde nichts gelöscht
    public function delete(
        Field $field,
        string $emptyTab  # Name des Tabs, der in einer Struktur ohne Felder übrig bleibt
    ): bool
    {
        // Zu löschende Felder: [Feld-ID => Container-ID]
        $targets = [$field->id => $field->containerId];

        if( $field->targetContainer !== null && $field->targetField !== null ) {
            $targets[$field->targetField] = $field->targetContainer;
        }

        try {
            $files = cbTransaction($this->pdo, fn() => $this->remove($targets, $emptyTab));
        } catch( Throwable $e ) {
            error_log('PDO error '. self::class .' delete: '. $e->getMessage());
            return false;
        }

        // Erst nach der Transaktion, denn Dateien lassen sich nicht wiederherstellen
        cbMediaDeleteFiles([$field->watermarkFile, ...$files]);

        try {
            foreach( $targets as $id => $containerId ) {
                $this->columns->removeField($containerId, $id);
            }
        } catch( PDOException $e ) {
            // Das Feld ist gelöscht, die Übersicht lässt unbekannte Spalten weg
            error_log('PDO error '. self::class .' delete columns: '. $e->getMessage());
        }

        return true;
    }

    // Schritte der Transaktion. Rückgabe: Dateien der gelöschten Felder
    private function remove(
        array $targets,
        string $emptyTab
    ): array
    {
        $files = [];
        $structures = $this->fields->lockStructures($targets);

        foreach( $targets as $id => $containerId )
        {
            $files = [...$files, ...$this->fields->files($id)];
            $this->fields->delete($id, $containerId);

            if( isset($structures[$containerId]) ) {
                $structures[$containerId] = $structures[$containerId]->without($id, $emptyTab);
            }
        }

        foreach( $structures as $containerId => $structure ) {
            $this->fields->saveStructure($containerId, $structure);
        }

        return $files;
    }
}
