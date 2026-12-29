<?php

namespace Cube\Field\Type;

use Cube\Field\FieldForm;
use Cube\Field\FieldRepository;

/* Feldtyp Auswahl */

final class SelectType extends FieldType
{
    protected function defaults(): array
    {
        return [
            'emptyOption' => true,
            'itemsMax' => '',
            'itemsMin' => '',
            'mode' => 'select',
            'notEmpty' => false,
            'selectAllOption' => null,
            'selectItems' => ''
        ];
    }

    public function columns(
        FieldForm $form,
        FieldRepository $fields
    ): array
    {
        $columns = $this->displayColumns($form) + ['notEmpty' => self::bit($form->flag('notEmpty'))];

        // Beim Template und beim Workflow stehen Eingabemaske und Werte fest
        if( $form->isSystem() ) {
            return $columns;
        }

        $mode = $form->option('mode', ['checkbox', 'radio', 'select'], 'select');
        $emptyOption = $form->flag('emptyOption');
        $items = $form->text('selectItems');

        if( empty($items) ) {
            $form->error(12);
        }

        // Jede Zeile besteht aus Wert, Gleichzeichen und Bezeichnung
        else
        {
            $lines = array_map(fn(string $line) => array_map('trim', explode('=', $line)), explode("\n", $items));
            $pairs = array_filter($lines, fn(array $line) => count($line) === 2);

            if( count($pairs) < count($lines) ) {
                $form->error(13);
            }

            if( array_filter($pairs, fn(array $pair) => in_array('', $pair, true)) ) {
                $form->error(14);
            }
        }

        $form->items([79, 80, 81]);

        return $columns + [
            'mode' => $mode,
            'itemsMin' => $form->data['itemsMin'],
            'itemsMax' => $form->data['itemsMax'],
            'emptyOption' => self::bit($emptyOption && $mode === 'select'),
            'selectAllOption' => self::bit($form->flag('selectAllOption')),
            'selectItems' => $items
        ];
    }
}
