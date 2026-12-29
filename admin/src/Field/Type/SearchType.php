<?php

namespace Cube\Field\Type;

use Cube\Field\FieldForm;
use Cube\Field\FieldRepository;

/* Feldtyp Suchmaschinen-Vorschau */

final class SearchType extends FieldType
{
    public const LOCKABLE = false;

    protected function defaults(): array
    {
        return ['richSnippet' => false, 'serpDescription' => '', 'serpTitle' => ''];
    }

    public function columns(
        FieldForm $form,
        FieldRepository $fields
    ): array
    {
        $options = array_map('strval', array_keys($form->choices->serp));

        return [
            'displayLabel' => $form->data['displayLabel'],
            'edit' => self::bit($form->data['edit']),
            'hideEmpty' => $this->hideEmpty($form),
            'serpTitle' => $form->option('serpTitle', $options, null),
            'serpDescription' => $form->option('serpDescription', $options, null),
            'richSnippet' => self::bit($form->flag('richSnippet'))
        ];
    }
}
