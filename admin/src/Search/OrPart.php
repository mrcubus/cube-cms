<?php

namespace Cube\Search;

/* Suchmaske: neue leere Zeile (ODER) in einem vorhandenen Block */

final class OrPart extends SearchPart
{
    protected function render(
        SearchTarget $target,
        array $fields,
        array $param
    ): ?string
    {
        return empty($param['set'])
            ? null
            : cbSearchLine($this->app->lang, $target->area, $target->containerId, $target->fieldId, $param['set'], $this->emptyLine(), $fields);
    }
}
