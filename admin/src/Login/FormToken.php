<?php

namespace Cube\Login;

use Cube\Http\Request;

/* Schutz der Formulare ohne Anmeldung vor untergeschobenen Aufrufen (CSRF) */

// Ohne Anmeldung gibt es keinen Hash (Http\Csrf). Der Token steht in der Session und im Formular unter demselben Namen und gilt,
// bis er mit forget() oder der Session endet.
final class FormToken
{
    public function __construct(
        private readonly string $name
    ) {}

    // Für das Formular
    public function value(): string
    {
        if( empty($_SESSION[$this->name]) ) {
            $_SESSION[$this->name] = bin2hex(random_bytes(32));
        }

        return $_SESSION[$this->name];
    }

    // Kommt das Formular von uns und aus derselben Session?
    public function valid(
        Request $request
    ): bool
    {
        $token = $request->post($this->name);

        return !empty($_SESSION[$this->name]) && is_string($token) && hash_equals($_SESSION[$this->name], $token);
    }

    public function forget(): void
    {
        unset($_SESSION[$this->name]);
    }
}
