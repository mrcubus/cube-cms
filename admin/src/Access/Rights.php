<?php

namespace Cube\Access;

/* Alle Rechte, die eine Rolle vergeben kann, und ihre Spalten in der Tabelle `role` */

final class Rights
{
    // Bereiche mit Containern bzw. Gruppen
    public const AREAS = ['content', 'media', 'template', 'rule', 'group'];

    // Rechte pro Container: Die Spalte (z. B. `contentView`) enthält eine JSON-Liste mit Container-IDs
    public const RIGHTS = ['view', 'edit', 'delete', 'deleteOwn', 'new', 'searchLocal'];

    // Verwaltung: content = Beitragsarten, media/template/rule = Ordner, role = Berechtigungen, approval = Freigabe-Prozesse
    public const ADMIN_AREAS = ['content', 'media', 'template', 'rule', 'group', 'role', 'workflow', 'approval'];

    // Die Spalte (z. B. `adminContentNew`) enthält 1 oder NULL. "view" ist keine Spalte, sondern gilt,
    // sobald mindestens eine dieser Aktionen erlaubt ist (siehe cbPermission).
    public const ADMIN_ACTIONS = ['new', 'edit', 'delete'];

    // z.B. contentView
    public static function column(
        string $area,
        string $right
    ): string
    {
        return $area . ucfirst($right);
    }

    // z.B. contentSearchGlobal (1 oder NULL)
    public static function searchGlobalColumn(
        string $area
    ): string
    {
        return $area .'SearchGlobal';
    }

    // z.B. adminContentNew
    public static function adminColumn(
        string $area,
        string $action
    ): string
    {
        return 'admin'. ucfirst($area) . ucfirst($action);
    }
}
