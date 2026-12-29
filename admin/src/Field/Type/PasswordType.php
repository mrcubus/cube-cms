<?php

namespace Cube\Field\Type;

use Cube\Field\FieldForm;
use Cube\Field\FieldRepository;

/* Feldtyp Passwort */

final class PasswordType extends FieldType
{
    protected function defaults(): array
    {
        return ['lengthMax' => '', 'lengthMin' => '', 'notEmpty' => false, 'regex' => '', 'width' => 100, 'widthUnit' => 'percent'];
    }

    public function columns(
        FieldForm $form,
        FieldRepository $fields
    ): array
    {
        $form->width();
        $form->length();
        $form->regex();

        return $this->displayColumns($form) + [
            'width' => $form->data['width'],
            'widthUnit' => $form->data['widthUnit'],
            'notEmpty' => self::bit($form->flag('notEmpty')),
            'lengthMin' => $form->data['lengthMin'],
            'lengthMax' => $form->data['lengthMax'],
            'regex' => $form->data['regex']
        ];
    }
}
