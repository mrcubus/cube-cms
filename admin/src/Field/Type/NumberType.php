<?php

namespace Cube\Field\Type;

use Cube\Field\FieldForm;

/* Gemeinsames der Feldtypen für Zahlen */

abstract class NumberType extends FieldType
{
    protected function defaults(): array
    {
        return [
            'mask' => '',
            'mode' => null,
            'notEmpty' => false,
            'placeholder' => '',
            'prefix' => '',
            'regex' => '',
            'suffix' => '',
            'unique' => false,
            'valueMax' => '',
            'valueMin' => '',
            'width' => 100,
            'widthUnit' => 'percent'
        ];
    }

    // Spalten beider Typen, nach dem Prüfen
    protected function numberColumns(
        FieldForm $form
    ): array
    {
        $columns = $this->displayColumns($form) + [
            // Darstellung in der Übersicht: NULL = Zahl, percent = Prozentwert mit Balken
            'mode' => $form->option('mode', ['percent'], null),
            'notEmpty' => self::bit($form->flag('notEmpty')),
            'unique' => self::bit($form->flag('unique'))
        ];

        foreach( ['mask', 'width', 'widthUnit', 'placeholder', 'prefix', 'suffix', 'valueMin', 'valueMax', 'regex'] as $name ) {
            $columns[$name] = $form->data[$name];
        }

        return $columns;
    }
}
