<?php

namespace Cube\Search;

/* Suchmaske: neuer Block (UND) mit einer leeren Zeile */

final class AndPart extends SearchPart
{
    protected function render(
        SearchTarget $target,
        array $fields,
        array $param
    ): ?string
    {
        return cbSearchSet($this->app->lang, $target->area, $target->containerId, $target->fieldId, [cbRandomString() => $this->emptyLine()], 'ajax', $fields);
    }
}
