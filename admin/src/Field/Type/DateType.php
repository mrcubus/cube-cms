<?php

namespace Cube\Field\Type;

use Cube\Field\FieldForm;
use Cube\Field\FieldRepository;

/* Feldtyp Datum/Zeit */

final class DateType extends FieldType
{
    protected function defaults(): array
    {
        return ['notEmpty' => false, 'time' => false, 'unique' => false];
    }

    public function columns(
        FieldForm $form,
        FieldRepository $fields
    ): array
    {
        return $this->displayColumns($form) + [
            'time' => self::bit($form->flag('time')),
            'notEmpty' => self::bit($form->flag('notEmpty')),
            'unique' => self::bit($form->flag('unique'))
        ];
    }
}
