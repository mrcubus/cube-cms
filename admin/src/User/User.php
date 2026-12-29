<?php

namespace Cube\User;

use Cube\Form\Period;

/* Ein Benutzer des Mandanten oder Superadmin: seine Zuordnung (user_group_client) und sein Konto (user) */

// Das Konto gilt für alle Mandanten, die Zuordnung mit Typ, Status und Frist nur für diesen.
final class User
{
    // Spalten des Kontos, die sich in der Maske ändern lassen, mit der höchsten Länge (null = feste Auswahl)
    public const PROFILE = [
        'firstname' => 200,
        'lastname' => 200,
        'organization' => 200,
        'department' => 200,
        'position' => 200,
        'street' => 200,
        'hnr' => 20,
        'postalCode' => 20,
        'city' => 200,
        'phone' => 100,
        'language' => null,
        'dateFormat' => null,
        'timeFormat' => null
    ];

    private function __construct(
        public readonly int $id,           # user_group_client.id, steht in der Adresse
        public readonly int $accountId,    # user.id
        public readonly int $groupId,      # 0 = keine (Superadmins)
        public readonly string $type,      # superadmin|admin|user|api
        public readonly string $status,    # active|inactive ohne Rücksicht auf die Frist
        public readonly ?string $validFrom,
        public readonly ?string $validTill,
        public readonly bool $limited,     # Gibt es eine Frist?
        public readonly bool $deleted,
        public readonly ?int $createdBy,   # user_group_client.id
        public readonly string $email,
        public readonly bool $verified,    # E-Mail-Adresse bestätigt, also Einladung angenommen
        public readonly ?string $emailPending,
        public readonly ?int $version,
        public readonly array $profile     # [Spalte aus PROFILE => Wert]
    ) {}

    // $row kommt aus UserRepository::find() oder SuperadminRepository::find()
    public static function fromRow(
        array $row
    ): self
    {
        return new self(
            (int)$row['id'],
            (int)$row['userId'],
            (int)$row['groupId'],
            (string)$row['type'],
            $row['status'],
            $row['validFrom'],
            $row['validTill'],
            $row['valid'] === 'limited',
            $row['deleted'] == 1,
            $row['createdBy'] === null ? null : (int)$row['createdBy'],
            $row['email'],
            $row['verified'] == 1,
            $row['emailPending'],
            $row['version'] === null ? null : (int)$row['version'],
            array_intersect_key($row, self::PROFILE)
        );
    }

    public function name(
        array $lang
    ): string
    {
        return self::nameOf($this->profile, $lang);
    }

    // Name einer Person in der Schreibweise der Sprache. $person hat firstname und lastname.
    public static function nameOf(
        array $person,
        array $lang
    ): string
    {
        $parts = array_map(fn(string $part) => $person[$part] ?? null, $lang['nameFormat']['structure']);

        return implode($lang['nameFormat']['divider'], array_filter($parts, fn($part) => $part !== null));
    }

    // Zeilen der Adresse in der Schreibweise der Sprache, leere entfallen
    public function address(
        array $lang
    ): array
    {
        $lines = array_map(
            fn(array $fields) => trim(implode(' ', array_filter(array_map(fn(string $field) => $this->profile[$field] ?? null, $fields), fn($value) => $value !== null))),
            $lang['addressFormat']
        );

        return array_values(array_filter($lines, fn(string $line) => $line !== ''));
    }

    // Ohne Angabe gilt derselbe Standard wie in SessionGuard
    public function dateFormat(): string
    {
        return $this->profile['dateFormat'] ?: 'Y-m-d';
    }

    public function timeFormat(): string
    {
        return $this->profile['timeFormat'] ?: '24h';
    }

    // Gilt der Benutzer gerade als aktiv?
    public function isActive(): bool
    {
        return Period::activeNow($this->status, $this->limited, $this->validFrom, $this->validTill);
    }

    // Weicht ein neues Profil vom gespeicherten ab?
    public function differsFrom(
        array $profile
    ): bool
    {
        foreach( $profile as $field => $value ) {
            if( (string)( $this->profile[$field] ?? '' ) !== (string)( $value ?? '' ) ) {
                return true;
            }
        }

        return false;
    }
}
