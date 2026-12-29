<?php

namespace Cube\Login;

/* Geprüfte Zugangsdaten: wer sich anmeldet und welcher Mandant sich öffnet */

final class Login
{
    public function __construct(
        public readonly int $ugcId,
        public readonly int $userId,
        public readonly ?int $clientId,  # null = Superadmin, und es gibt keinen Mandanten
        public readonly string $passwordHash
    ) {}
}
