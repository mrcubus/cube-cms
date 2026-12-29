<?php

namespace Cube\Login;

/* Angemeldeter Benutzer: was jede Seite des Backends von ihm braucht */

final class SignedIn
{
    public function __construct(
        public readonly array $permission,  # Zugriffsrechte, dazu 'clients' (Auswahl im Kopf) und 'twoFactorSetup' (Einrichtung fehlt noch)
        public readonly array $lang,        # Sprachdatei
        public readonly string $timeFormat  # Zeitformat für date()
    ) {}
}