<?php

namespace Cube\FieldAction;

use RuntimeException;

/* Der fremde Dienst war nicht erreichbar oder seine Antwort unbrauchbar */

final class ServiceException extends RuntimeException
{
    public function __construct(
        public readonly string $text,  # Schlüssel der Meldung in $lang['fieldAction']
        string $detail = ''            # Steht in Klammern dahinter
    )
    {
        parent::__construct($detail);
    }
}