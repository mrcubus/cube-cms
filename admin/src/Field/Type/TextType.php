<?php

namespace Cube\Field\Type;

use Cube\Field\FieldForm;
use Cube\Field\FieldRepository;

/* Feldtyp Text */

final class TextType extends FieldType
{
    protected function defaults(): array
    {
        return [
            'autolink' => true,
            'code' => false,
            'counter' => false,
            'counterMax' => '',
            'counterMin' => '',
            'height' => 1,
            'heightUnit' => 'line',
            'lengthMax' => '',
            'lengthMin' => '',
            'mask' => '',
            'notEmpty' => false,
            'placeholder' => '',
            'prefix' => '',
            'regex' => '',
            'rte' => false,
            'suffix' => '',
            'unique' => false,
            'width' => 100,
            'widthUnit' => 'percent'
        ];
    }

    public function columns(
        FieldForm $form,
        FieldRepository $fields
    ): array
    {
        // Bei "erstellt von" und "geändert von" lassen sich nur Sichtbarkeit und Label-Position einstellen
        if( in_array($form->data['fieldname'], ['changedBy', 'createdBy'], true) ) {
            return ['edit' => self::bit($form->data['edit']), 'displayLabel' => $form->data['displayLabel']];
        }

        $form->width();

        $height = $form->text('height');

        if( empty($height) ) {
            $form->error(53);
        } elseif( !ctype_digit($height) ) {
            $form->error(54);
        }

        $form->affixes();

        if( str_contains($form->text('mask') ?? '', '"') ) {
            $form->error(37, $form->lang['label']['mask']);
        }

        // Zeichenzähler: Die Grenzen zählen nur, wenn er eingeschaltet ist
        $counter = $form->flag('counter');
        $form->data['counterMin'] = $form->text('counterMin') ?: null;
        $form->data['counterMax'] = $form->text('counterMax') ?: null;

        if( $counter ) {
            $form->count('counterMin', 55);
            $form->count('counterMax', 56);
            $form->ascending('counterMin', 'counterMax', 57);
        }

        // Die URL eines Beitrags ist immer Pflicht und einzigartig
        $isUrl = $form->isSystem() && $form->data['fieldname'] === 'url';
        $form->data['notEmpty'] = $form->flag('notEmpty') || $isUrl;
        $form->data['unique'] = $form->flag('unique') || $isUrl;

        $form->length();
        $form->regex();

        $columns = $this->displayColumns($form) + [
            'heightUnit' => $form->option('heightUnit', ['px'], 'line'),
            'code' => self::bit($form->flag('code')),
            'rte' => self::bit($form->flag('rte')),
            'autolink' => self::bit($form->flag('autolink')),
            'counter' => self::bit($counter),
            'counterMin' => $counter ? $form->data['counterMin'] : null,
            'counterMax' => $counter ? $form->data['counterMax'] : null,
            'notEmpty' => self::bit($form->data['notEmpty']),
            'unique' => self::bit($form->data['unique'])
        ];

        foreach( ['mask', 'width', 'widthUnit', 'height', 'placeholder', 'prefix', 'suffix', 'lengthMin', 'lengthMax', 'regex'] as $name ) {
            $columns[$name] = $form->data[$name];
        }

        return $columns;
    }
}
