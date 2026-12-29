<?php

namespace Cube\Client;

use Cube\Form\Period;

/* Ein gespeicherter Mandant */

final class Client
{
    private function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?string $comment,
        public readonly ?string $protocol,
        public readonly ?string $domain,    # Der erste Mandant hat nach der Installation evtl. noch keine
        public readonly ?string $port,
        public readonly string $status,     # active|inactive, wie eingestellt (siehe isActive)
        public readonly bool $limited,
        public readonly ?string $validFrom,
        public readonly ?string $validTill,
        public readonly int $version,
        public readonly bool $deleted
    ) {}

    // $row ist ein Datensatz der Tabelle `client` (SELECT *)
    public static function fromRow(
        array $row
    ): self
    {
        return new self(
            (int)$row['id'],
            (string)$row['name'],
            $row['comment'],
            $row['protocol'],
            $row['domain'],
            $row['port'],
            $row['status'] === 'active' ? 'active' : 'inactive',
            $row['valid'] === 'limited',
            $row['validFrom'],
            $row['validTill'],
            (int)$row['version'],
            $row['deleted'] == 1
        );
    }

    // Gilt der Mandant gerade als aktiv?
    public function isActive(): bool
    {
        return Period::activeNow($this->status, $this->limited, $this->validFrom, $this->validTill);
    }
}
