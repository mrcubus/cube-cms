<?php

namespace Cube\Field\Type;

use Cube\Field\FieldForm;
use Cube\Field\FieldRepository;

/* Feldtyp Koordinaten */

final class CoordinatesType extends FieldType
{
    protected function defaults(): array
    {
        return [
            'height' => 200,
            'mapType' => 'map',
            'notEmpty' => false,
            'showMap' => false,
            'unique' => false,
            'width' => 100,
            'widthUnit' => 'percent',
            'zoom' => 7
        ];
    }

    public function columns(
        FieldForm $form,
        FieldRepository $fields
    ): array
    {
        $showMap = $form->flag('showMap');
        $unit = $form->option('widthUnit', ['px'], 'percent');
        $width = $form->data['width'] = $form->text('width') ?: null;
        $height = $form->data['height'] = $form->text('height') ?: null;

        // Die Maße gelten nur für die Karte
        if( $showMap )
        {
            if( $width === null ) {
                $form->error(17);
            } elseif( !ctype_digit($width) ) {
                $form->error(18);
            } elseif( $unit === 'percent' && !FieldForm::isPercent($width) ) {
                $form->error(19);
            }

            if( $height === null ) {
                $form->error(21);
            } elseif( !ctype_digit($height) ) {
                $form->error(22);
            }
        }

        return $this->displayColumns($form) + [
            'showMap' => self::bit($showMap),
            'width' => $width,
            'widthUnit' => $unit,
            'height' => $height,
            'mapType' => $form->option('mapType', ['map'], 'satellite'),
            'zoom' => $form->option('zoom', array_map('strval', range(0, 22)), '7'),
            'notEmpty' => self::bit($form->flag('notEmpty')),
            'unique' => self::bit($form->flag('unique'))
        ];
    }
}
