<?php

namespace Cube\Field\Type;

use Cube\Field\FieldForm;
use Cube\Field\FieldRepository;

/* Feldtyp Fließkommazahl */

final class FloatType extends NumberType
{
    protected function defaults(): array
    {
        return ['decimalsEdit' => '', 'decimalsView' => ''] + parent::defaults();
    }

    public function columns(
        FieldForm $form,
        FieldRepository $fields
    ): array
    {
        $form->width();
        $form->affixes();

        // Die Maske besteht aus Ziffern und Trennzeichen, z.B. 0.000,00
        if( !preg_match('/^[0-9.,]*$/', $form->text('mask') ?? '') ) {
            $form->error(38, $form->lang['label']['mask']);
        }

        // Dezimalstellen in der Lesen-Ansicht und in der Bearbeiten-Maske
        foreach( ['decimalsView' => 77, 'decimalsEdit' => 78] as $name => $error )
        {
            $decimals = $form->text($name) ?? '0';

            if( !ctype_digit($decimals) ) {
                $form->error($error);
            } elseif( strlen($decimals) > 5 ) {
                $form->error(2, $form->lang['label'][$name], 5);
            }
        }

        $form->range(is_numeric(...));
        $form->regex();

        return $this->numberColumns($form) + [
            'decimalsView' => $form->data['decimalsView'],
            'decimalsEdit' => $form->data['decimalsEdit']
        ];
    }
}
