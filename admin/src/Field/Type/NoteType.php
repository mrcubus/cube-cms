<?php

namespace Cube\Field\Type;

use Cube\Field\FieldForm;
use Cube\Field\FieldRepository;

/* Feldtyp Statischer Text */

final class NoteType extends FieldType
{
    public const LOCKABLE = false;
    public const HELP = false;

    protected function defaults(): array
    {
        return ['readonly' => true];
    }

    public function columns(
        FieldForm $form,
        FieldRepository $fields
    ): array
    {
        return ['note' => $form->data['note'], 'edit' => self::bit($form->data['edit'])];
    }
}
