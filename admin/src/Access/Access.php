<?php

namespace Cube\Access;

/* Was darf der angemeldete Benutzer? */

// Admins dürfen im eigenen Mandanten alles, Benutzer nur, was ihre Rolle erlaubt.
//
// Superadmins bekommen hier immer "nein". Wo sie etwas dürfen (z.B. Benutzer verwalten), prüft das bisher der
// jeweilige Bereich selbst. Nie pauschal erlauben: Inhalte und Rollen der Mandanten sind für sie gesperrt.
final class Access
{
    // $permission ist das Ergebnis von cbPermission()
    public function __construct(
        private readonly array $permission
    ) {}

    // Zuordnung des Benutzers zu Gruppe und Mandant (user_group_client.id), steht in createdBy/changedBy
    public function ugcId(): int
    {
        return (int)( $this->permission['ugcId'] ?? 0 );
    }

    // Konto des Benutzers (user.id), kann zu mehreren Mandanten gehören
    public function userId(): int
    {
        return (int)( $this->permission['userId'] ?? 0 );
    }

    // Eigene Gruppe, null = keine (Superadmins)
    public function groupId(): ?int
    {
        return isset($this->permission['groupId']) ? (int)$this->permission['groupId'] : null;
    }

    // Eigene Rolle, null = keine
    public function roleId(): ?int
    {
        return isset($this->permission['roleId']) ? (int)$this->permission['roleId'] : null;
    }

    public function isAdmin(): bool
    {
        return $this->type() === 'admin';
    }

    public function isSuperadmin(): bool
    {
        return $this->type() === 'superadmin';
    }

    // Verwaltung, z.B. admin('role', 'edit'). Aktionen: view, new, edit, delete
    public function admin(
        string $area,
        string $action
    ): bool
    {
        return $this->isAdmin()
            || ( $this->isUser() && ( $this->permission['admin'][$area][$action] ?? null ) == 1 );
    }

    // Recht an einem Container, z.B. container('content', 'delete', 12)
    public function container(
        string $area,
        string $right,
        int|string $id
    ): bool
    {
        if( $this->isAdmin() ) {
            return true;
        }

        $ids = $this->permission[$area][$right] ?? null;

        // In der Datenbank stehen die IDs als Text oder als Zahl
        return $this->isUser()
            && is_array($ids)
            && in_array((string)$id, array_map('strval', array_filter($ids, 'is_scalar')), true);
    }

    // IDs aller Container, für die ein Benutzer das Recht hat. Admins dürfen alle, für sie ist die Liste leer.
    public function containers(
        string $area,
        string $right
    ): array
    {
        $ids = $this->isUser() ? $this->permission[$area][$right] ?? null : null;

        return is_array($ids) ? array_values(array_filter(array_map('intval', array_filter($ids, 'is_scalar')), fn(int $id) => $id > 0)) : [];
    }

    // Container ansehen, wenn der Bereich nicht bekannt ist. IDs sind über Beitragsarten und Medien hinweg eindeutig.
    public function containerView(
        int|string $id
    ): bool
    {
        return $this->container('content', 'view', $id) || $this->container('media', 'view', $id);
    }

    // Container verwalten (Felder, Struktur, Regeln, Thumbnails neu erzeugen): Benutzer müssen in der Verwaltung den
    // Bereich bearbeiten dürfen und den Container sehen
    public function containerManage(
        string $area,
        int|string $id
    ): bool
    {
        return $this->admin($area, 'edit') && $this->container($area, 'view', $id);
    }

    // Globale Suche in einem Bereich
    public function searchGlobal(
        string $area
    ): bool
    {
        return $this->isAdmin()
            || ( $this->isUser() && !empty($this->permission[$area]['searchGlobal']) );
    }

    private function isUser(): bool
    {
        return $this->type() === 'user';
    }

    private function type(): ?string
    {
        return $this->permission['type'] ?? null;
    }
}
