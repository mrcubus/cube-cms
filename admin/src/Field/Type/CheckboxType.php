<?php

namespace Cube\Field\Type;

use Cube\Field\FieldForm;
use Cube\Field\FieldRepository;

/* Feldtyp Checkbox */

final class CheckboxType extends FieldType
{
    protected function defaults(): array
    {
        return ['default' => false, 'suffix' => ''];
    }

    public function columns(
        FieldForm $form,
        FieldRepository $fields
    ): array
    {
        return ['default' => self::bit($form->flag('default'))] + $this->displayColumns($form);
    }
}
