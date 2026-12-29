<?php

namespace Cube\Api;

use Cube\Form\Period;

/* Ein gespeicherter API-Zugang */

final class Api
{
    private function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?string $comment,
        public readonly string $issuer,
        public readonly ?string $kid,        # Key ID, steht im Kopf jedes Tokens
        public readonly ?string $publicKey,
        public readonly string $status,      # active|inactive, wie eingestellt (siehe isActive)
        public readonly bool $limited,
        public readonly ?string $validFrom,
        public readonly ?string $validTill,
        public readonly bool $deleted
    ) {}

    // $row ist ein Datensatz der Tabelle `api` (SELECT *)
    public static function fromRow(
        array $row
    ): self
    {
        return new self(
            (int)$row['id'],
            (string)$row['name'],
            $row['comment'],
            (string)$row['issuer'],
            $row['kid'],
            $row['publicKey'],
            $row['status'] === 'active' ? 'active' : 'inactive',
            $row['valid'] === 'limited',
            $row['validFrom'],
            $row['validTill'],
            $row['deleted'] == 1
        );
    }

    // Gilt der Zugang gerade als aktiv?
    public function isActive(): bool
    {
        return Period::activeNow($this->status, $this->limited, $this->validFrom, $this->validTill);
    }
}
