<?php

namespace Cube\Field\Type;

use Cube\Field\FieldForm;
use Cube\Field\FieldRepository;

/* Feldtyp Index */

final class IndexType extends FieldType
{
    public const EDITABLE = false;
    public const LOCKABLE = false;
    public const HELP = false;

    protected function defaults(): array
    {
        return ['index' => []];
    }

    public function columns(
        FieldForm $form,
        FieldRepository $fields
    ): array
    {
        $posted = is_array($form->raw('index')) ? $form->raw('index') : [];

        // Nur Felder, die es gibt und die sich indizieren lassen
        $form->data['index'] = array_values(array_filter(array_keys($form->choices->index), fn(int $id) => in_array($id, $posted)));
        sort($form->data['index']);

        if( !$form->data['index'] ) {
            $form->error(11);
        }

        return [
            'note' => $form->data['note'],
            'displayLabel' => $form->data['displayLabel'],
            'hideEmpty' => $this->hideEmpty($form),
            'index' => json_encode($form->data['index'])
        ];
    }
}
