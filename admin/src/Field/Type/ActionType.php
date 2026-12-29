<?php

namespace Cube\Field\Type;

use Cube\Field\FieldForm;
use Cube\Field\FieldRepository;

/* Feldtyp Aktion: Knopf, der eine Adresse aufruft und mit der Antwort Felder füllt */

final class ActionType extends FieldType
{
    public const LOCKABLE = false;

    protected function defaults(): array
    {
        return [
            'view' => false,
            'action' => [
                'buttonLabel' => '',
                'url' => '',
                'method' => 'POST',
                'headers' => [],
                'timeout' => 10,
                'sourceFields' => [],
                'response' => 'single',
                'mappings' => []
            ]
        ];
    }

    public function columns(
        FieldForm $form,
        FieldRepository $fields
    ): array
    {
        ['config' => $form->data['action'], 'error' => $errors] = ActionConfig::fromPost($form->raw('action'), $form->choices->action, $form->lang);
        $form->errors = [...$form->errors, ...$errors];

        // Den Knopf gibt es nur in der Bearbeiten-Maske
        $form->data['view'] = $form->data['hideEmpty'] = false;

        return [
            'readonly' => null,
            'action' => json_encode($form->data['action'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        ] + $this->displayColumns($form);
    }
}
