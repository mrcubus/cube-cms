<?php

namespace Cube\Field\Type;

use Cube\Field\FieldForm;
use Cube\Field\FieldRepository;

/* Feldtyp Ganzzahl */

final class IntegerType extends NumberType
{
    public function columns(
        FieldForm $form,
        FieldRepository $fields
    ): array
    {
        $form->width();
        $form->affixes();

        // Die Maske besteht nur aus Nullen, z.B. 000
        if( trim($form->text('mask') ?? '', '0') !== '' ) {
            $form->error(84, $form->lang['label']['mask']);
        }

        $form->range(fn(string $value) => ctype_digit($value) && (int)$value == $value);
        $form->regex();

        return $this->numberColumns($form);
    }
}
