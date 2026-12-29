<?php

namespace Cube\Field\Type;

use Cube\Field\FieldForm;
use Cube\Field\FieldRepository;
use Cube\Field\Field;

/* Feldtyp Relation */

final class RelationType extends FieldType
{
    private const MODES = ['checkbox', 'embed', 'lookup', 'radio', 'select'];

    protected function defaults(): array
    {
        return [
            'containers' => '',
            'emptyOption' => true,
            'inherit' => false,
            'itemsMax' => '',
            'itemsMin' => '',
            'mode' => 'lookup',
            'notEmpty' => false,
            'selectAllOption' => null,
            'sortable' => true,
            'subfield' => null,
            'targetFieldname' => '',
            'targetLabel' => ''
        ];
    }

    public function columns(
        FieldForm $form,
        FieldRepository $fields
    ): array
    {
        $target = $form->isNew() ? $this->newTarget($form, $fields) : $this->storedTarget($form, $fields);
        $mode = $form->data['mode'];

        // Zusätzliches Feld aus dem anderen Container
        $subfields = $target && $mode !== 'embed' ? $form->query('subfields', fn() => $fields->subfields($target), []) : [];
        $subfield = $form->option('subfield', array_map('strval', array_keys($subfields)), null);
        $form->data['subfield'] = ['id' => $subfield];

        // Schalter, die es nur bei manchen Eingabemasken gibt
        $form->data['inherit'] = $form->flag('inherit') && $mode === 'embed';
        $form->data['sortable'] = $form->flag('sortable') && in_array($mode, ['embed', 'lookup'], true);

        $form->items([63, 64, 65]);

        $columns = $this->displayColumns($form) + [
            'subfield' => $subfield,
            'inherit' => self::bit($form->data['inherit']),
            'emptyOption' => self::bit($form->flag('emptyOption') && $mode === 'select'),
            'selectAllOption' => self::bit($form->flag('selectAllOption')),
            'sortable' => self::bit($form->data['sortable']),
            'mode' => $mode,
            'notEmpty' => self::bit($form->flag('notEmpty')),
            'itemsMin' => $form->data['itemsMin'],
            'itemsMax' => $form->data['itemsMax']
        ];

        // Der andere Container steht danach fest
        if( $form->isNew() ) {
            $columns['containers'] = json_encode([$form->data['containers']]);
        }

        return $columns;
    }

    // Neue Relation: anderer Container und die Angaben für das Gegenstück dort. Rückgabe: ID des Containers, null = ungültig
    private function newTarget(
        FieldForm $form,
        FieldRepository $fields
    ): ?int
    {
        $target = $form->option('containers', array_map('strval', array_keys($form->choices->all)), '');
        $fieldname = $form->text('targetFieldname');
        $label = $form->text('targetLabel');

        if( $target === '' ) {
            $form->error(87);
        }

        // Eine Relation auf den eigenen Container ist ihr eigenes Gegenstück
        if( (int)$target === $form->containerId ) {
            $form->option('mode', array_diff(self::MODES, ['embed']), 'lookup');
            return (int)$target;
        }

        if( $fieldname === null ) {
            $form->error(66);
        } elseif( strlen($fieldname) > 200 ) {
            $form->error(67, $form->lang['label']['targetFieldname'], 200);
        } elseif( $fieldname !== cbParamLetterNumberUnderscore(strtolower($fieldname)) ) {
            $form->error(68);
        } elseif( in_array($fieldname, Field::SYSTEM, true) ) {
            $form->error(69);
        } elseif( $form->query('targetFieldname', fn() => $fields->nameTaken((int)$target, $fieldname)) ) {
            $form->error(72);
        }

        if( $label === null ) {
            $form->error(70);
        } elseif( mb_strlen($label) > 200 ) {
            $form->error(71, 200);
        }

        $form->option('mode', self::MODES, 'lookup');

        return (int)$target ?: null;
    }

    // Vorhandene Relation: Der andere Container steht fest. Rückgabe: seine ID, null = das Gegenstück fehlt
    private function storedTarget(
        FieldForm $form,
        FieldRepository $fields
    ): ?int
    {
        $counterpart = $form->query('counterpart', fn() => $fields->counterpart($form->field));

        if( !$counterpart ) {
            $form->error(88);
        }

        // Zeigt das Gegenstück Absätze, bleibt hier nur die Suche
        $form->option('mode', ( $counterpart['mode'] ?? null ) === 'embed' ? [] : self::MODES, 'lookup');

        return $counterpart ? (int)$counterpart['containerId'] : null;
    }

    // Gegenstück im anderen Container anlegen bzw. ausblenden
    public function saved(
        int $id,
        FieldForm $form,
        FieldRepository $fields,
        int $ugcId
    ): void
    {
        if( $form->isNew() )
        {
            $target = (int)$form->data['containers'];

            $counterpartId = $target === $form->containerId ? $id : $fields->insert($target, 'relation', [
                'fieldname' => $form->data['targetFieldname'],
                'label' => $form->data['targetLabel'],
                'containers' => json_encode([(string)$form->containerId]),
                'targetField' => $id,
                'mode' => 'lookup'
            ], $ugcId);

            $fields->update($id, ['targetField' => $counterpartId]);
        }

        // Steht die Relation in der Bearbeiten-Maske, verschwindet das Gegenstück aus der des anderen Containers
        elseif( $form->data['edit'] && $form->field->targetContainer !== $form->containerId ) {
            $fields->hideCounterparts($id);
        }
    }
}
