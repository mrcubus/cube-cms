<?php

namespace Cube\Api;

use RuntimeException;

/* Eine Angabe im Aufruf der API ist ungültig. Die Meldung geht an den Aufrufer, sie ist deshalb englisch. */

final class RequestError extends RuntimeException
{
}
