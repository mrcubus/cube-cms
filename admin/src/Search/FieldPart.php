<?php

namespace Cube\Search;

/* Suchmaske: Eingabefeld für den Wert, nachdem das Feld einer Zeile gewählt wurde */

final class FieldPart extends SearchPart
{
    // "field" ist hier der Name des gewählten Suchfelds
    protected const LOOKUP = 'lookup';

    protected function render(
        SearchTarget $target,
        array $fields,
        array $param
    ): ?string
    {
        $name = $param['field'] ?? null;

        return empty($param['set']) || empty($param['line']) || $name === null || !isset($fields[$name])
            ? null
            : cbSearchField($target->area, $param['set'], $param['line'], $name, 'equal', '', $fields);
    }
}
