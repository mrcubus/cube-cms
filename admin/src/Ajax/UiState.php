<?php

namespace Cube\Ajax;

/* Merkt in der Session, was der Benutzer zuletzt geöffnet hatte: Tabs, Navigation, Absätze und Einträge in Übersichten */

// Rückgabe überall: false = Angaben fehlen oder sind ungültig. Die Seiten lesen die Werte direkt aus der Session.
// Gemerkt wird nur unter diesen festen Namen, sonst ließen sich über die Adresse auch andere Werte der Session überschreiben.
final class UiState
{
    // Bereiche mit einem gemeinsamen Tab für alle Einträge, Neues hier ergänzen
    private const TAB_AREAS = [
        'fields', 'profile', 'rule', 'settingsApi', 'settingsApproval', 'settingsClient', 'settingsContent', 'settingsGroup', 'settingsMedia',
        'settingsRole', 'settingsRule', 'settingsSuperadmin', 'settingsTemplate', 'settingsWorkflow', 'template', 'user'
    ];

    private const NAV_AREAS = ['content', 'media', 'rule', 'settings', 'template', 'user'];

    // Angeklickter Tab
    public static function tab(
        array $param
    ): bool
    {
        $area = $param['area'] ?? null;
        $tab = $param['tab'] ?? null;

        if( !self::isKey($tab, 64) ) {
            return false;
        }

        // Beiträge und Medien: je Beitrag
        if( in_array($area, ['content', 'media'], true) )
        {
            $containerId = (int)( $param['container'] ?? 0 );

            if( $containerId < 1 ) {
                return false;
            }

            // Neue Beiträge und Absätze haben noch keine ID, unter der sich der Tab merken ließe
            if( ctype_digit((string)( $param['post'] ?? '' )) ) {
                $_SESSION[$area][$containerId][(int)$param['post']]['tab'] = $tab;
            }

            return true;
        }

        // Struktur: je Container
        if( $area === 'structure' )
        {
            $containerId = (int)( $param['id'] ?? 0 );

            if( $containerId < 1 ) {
                return false;
            }

            $_SESSION['structure'][$containerId] = $tab;
            return true;
        }

        if( !in_array($area, self::TAB_AREAS, true) ) {
            return false;
        }

        $_SESSION[$area]['tab'] = $tab;
        return true;
    }

    // Eintrag der Navigation links auf- oder zugeklappt
    public static function subnav(
        array $param
    ): bool
    {
        $area = $param['area'] ?? null;
        $id = (int)( $param['id'] ?? 0 );
        $open = self::isOpen($param);

        if( !in_array($area, self::NAV_AREAS, true) || $id < 1 || $open === null ) {
            return false;
        }

        if( $open ) {
            $_SESSION[$area]['subnav'][$id] = true;
        } else {
            unset($_SESSION[$area]['subnav'][$id]);
        }

        return true;
    }

    // Absatz in der Maske eines Beitrags: set=1 zugeklappt, set=0 offen
    public static function embed(
        array $param
    ): bool
    {
        $hash = $param['hash'] ?? null;
        $set = $param['set'] ?? null;

        if( !self::isKey($hash, 128) || !in_array($set, ['0', '1'], true) ) {
            return false;
        }

        if( $set === '1' ) {
            $_SESSION['embed'][$hash] = 1;
        } else {
            unset($_SESSION['embed'][$hash]);
        }

        if( empty($_SESSION['embed']) ) {
            unset($_SESSION['embed']);
        }

        return true;
    }

    // Aufgeklappter Eintrag einer Übersicht. Ob der Benutzer den Bereich sehen darf, prüft TreePart.
    public static function openItem(
        string $area,
        int $id
    ): void
    {
        $_SESSION[$area]['overviewTree'][$id] = 1;
    }

    public static function closeItem(
        string $area,
        int $id
    ): void
    {
        unset($_SESSION[$area]['overviewTree'][$id]);
    }

    // Aufgeklappte Einträge: [ID => 1]
    public static function openItems(
        string $area
    ): array
    {
        $open = $_SESSION[$area]['overviewTree'] ?? null;

        return is_array($open) ? $open : [];
    }

    // Angabe "set": true = aufklappen, false = zuklappen, null = ungültig
    public static function isOpen(
        array $param
    ): ?bool
    {
        return ['open' => true, 'close' => false][$param['set'] ?? ''] ?? null;
    }

    private static function isKey(
        ?string $value,
        int $maxLength
    ): bool
    {
        return preg_match('/^[A-Za-z0-9_\-]{1,'. $maxLength .'}$/D', (string)$value) === 1;
    }
}
