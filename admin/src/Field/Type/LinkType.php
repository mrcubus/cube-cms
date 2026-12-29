<?php

namespace Cube\Field\Type;

use Cube\Field\FieldForm;
use Cube\Field\FieldRepository;

/* Feldtyp Link */

final class LinkType extends FieldType
{
    protected function defaults(): array
    {
        return [
            'containers' => null,
            'emptyOption' => true,
            'itemsMax' => '',
            'itemsMin' => '',
            'mode' => 'lookup',
            'notEmpty' => false,
            'selectAllOption' => null,
            'sortable' => true
        ];
    }

    public function columns(
        FieldForm $form,
        FieldRepository $fields
    ): array
    {
        $mode = $form->option('mode', ['checkbox', 'lookup', 'radio', 'select'], 'lookup');

        // Mindestens eine Beitragsart oder ein Medien-Ordner
        $form->data['containers'] = [
            ...self::known($form->raw('contentContainers'), $form->choices->content),
            ...self::known($form->raw('mediaContainers'), $form->choices->media)
        ];

        if( !$form->data['containers'] ) {
            $form->error(62);
        }

        $form->items([59, 60, 61]);

        return $this->displayColumns($form) + [
            'mode' => $mode,
            'emptyOption' => self::bit($form->flag('emptyOption') && $mode === 'select'),
            'selectAllOption' => self::bit($form->flag('selectAllOption')),
            'sortable' => self::bit($form->flag('sortable')),
            'containers' => json_encode($form->data['containers']),
            'notEmpty' => self::bit($form->flag('notEmpty')),
            'itemsMin' => $form->data['itemsMin'],
            'itemsMax' => $form->data['itemsMax']
        ];
    }

    // Gewählte Container, die es im Baum gibt
    private static function known(
        mixed $posted,
        array $tree
    ): array
    {
        $flat = cbBuildFlatParentArray($tree);

        return array_filter(is_array($posted) ? array_values($posted) : [], fn($id) => is_string($id) && isset($flat[$id]));
    }
}
