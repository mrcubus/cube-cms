<?php

namespace Cube\View;

use Cube\Access\Access;

/* Subnavigation der Einstellungen */

final class SettingsNav
{
    // [Symbol, Text in $lang['navSub'], Adresse] je Bereich der Verwaltung
    private const ITEMS = [
        'content'  => ['folder', 'content', 'settingsContent/'],
        'media'    => ['photo', 'media', 'settingsMedia/'],
        'template' => ['code', 'templates', 'settingsTemplate/'],
        'rule'     => ['status-change', 'rules', 'settingsRule/'],
        'group'    => ['users', 'groups', 'group/'],
        'role'     => ['user-circle', 'roles', 'role/'],
        'workflow' => ['route-x', 'workflow', 'workflow/'],
        'approval' => ['circle-dashed-check', 'approval', 'approval/'],
        'api'      => ['terminal-2', 'api', 'apis/']
    ];

    // Superadmins verwalten nur die Gruppen des gewählten Mandanten, dazu Bereiche für alle Mandanten
    private const SUPERADMIN_ITEMS = [
        'group'      => self::ITEMS['group'],
        'client'     => ['buildings', 'clients', 'client/'],
        'superadmin' => ['tower', 'superadmins', 'superadmin/'],
        'security'   => ['shield', 'security', 'security/']
    ];

    // Überschrift und Punkte für cbNavSub(), nur Bereiche, die der Benutzer sehen darf
    public static function build(
        Access $access,
        array $lang,
        string $active
    ): array
    {
        $items = [];

        foreach( $access->isSuperadmin() ? self::SUPERADMIN_ITEMS : self::ITEMS as $area => [$icon, $text, $path] )
        {
            // API-Zugänge verwalten nur Admins
            if( !$access->isSuperadmin() && ( $area === 'api' ? !$access->isAdmin() : !$access->admin($area, 'view') ) ) {
                continue;
            }

            $items[] = [
                'active' => $area === $active,
                'icon' => cbRenderSvg(C_BACKEND_PATH ."img/icon/$icon.svg"),
                'title' => cbHtml($lang['navSub'][$text]),
                'url' => C_BACKEND_URL . $path
            ];
        }

        return ['headline' => $lang['navMain']['settings'], 'items' => $items];
    }
}
