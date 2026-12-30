<?php

include_once(__DIR__ .'/function.cbHtml.php');

/* Zellen der Übersichts-Tabelle */

// Aufruf aus cbBuildTableRow(). Kennzeichnungen wie der Status hängen vom Bereich und vom Namen der Spalte ab, alles
// andere vom Typ der Spalte.
//
//   cbBuildTableCell()          Einstieg
//   cbBuildTableCellBadge()     Status, Sichtbarkeit und Typ als farbige Kennzeichnung
//   cbBuildTableCellLink()      Verlinkte Spalte mit Ebenen, Pfeil zum Aufklappen und Pfad
//   cbBuildTableCellFilesize()  Dateigröße
//   cbBuildTableCellPercent()   Prozentwert mit Balken
//   cbBuildTableBadge()         HTML einer Kennzeichnung
//   cbBuildTableNumber()        Zahl in der Schreibweise der Sprache

// Farbe und Klasse der Kennzeichnungen
const CB_TABLE_BADGES = [
    'status' => [
        'active'    => 'green badge-active',
        'inactive'  => 'lightgrey badge-inactive'
    ],
    'template' => [
        'code'      => 'green badge-code',
        'query'     => 'pink badge-query'
    ],
    'user' => [
        'superadmin' => 'violet badge-superadmin',
        'admin'     => 'red badge-admin',
        'user'      => 'blue badge-user'
    ],
    'workflow' => [
        'active'    => 'green badge-online',
        'inactive'  => 'lightgrey badge-inactive',
        'draft'     => 'lightbrown badge-draft',
        'planned'   => 'azure badge-planned',
        'expired'   => 'grey badge-expired',
        'unplanned' => 'fuchsia badge-offline',  # Aktiv, aber das Onlinedatum fehlt
        'private'   => 'black badge-private'
    ]
];

function cbBuildTableCell(
    array $table,   # Umgebung, siehe cbBuildTable()
    string $name,   # Name der Spalte
    array $column,  # Einstellungen der Spalte
    array $item     # Eintrag
): string
{
    $badge = cbBuildTableCellBadge($table, $name, $item);

    if( !is_null($badge) ) {
        return $badge;
    }

    $lang = $table['lang'];
    $value = $item[$name] ?? null;

    switch( $column['type'] ?? null )
    {
        case 'boolean':
            return '<td class="boolean"><span class="toggle-read'. ( !empty($value) ? ' checked' : '' ) .'"></span></td>';

        case 'date':
            return '<td>'. ( $value ? date($_SESSION['dateFormat'] .', '. $table['timeFormat'], strtotime($value)) : '' ) .'</td>';

        case 'dimensions':
            return '<td>'. ( $value ? cbBuildTableNumber($lang, $value) .' '. $lang['px'] : '' ) .'</td>';

        case 'filesize':
            return '<td>'. cbBuildTableCellFilesize($lang, $value) .'</td>';

        case 'image':
            return '<td class="image">'. ( $value ? '<img src="'. cbHtml(C_MEDIA_URL . $value) .'" alt="" loading="lazy">' : '' ) .'</td>';

        case 'percent':
            return '<td>'. cbBuildTableCellPercent($lang, $value, (int)( $column['decimals'] ?? 0 )) .'</td>';
    }

    if( $column['link'] ?? false ) {
        return cbBuildTableCellLink($table, $value, $column, $item);
    }

    return '<td>'. ( ( $column['secondary'] ?? false ) ? '<span class="secondary">'. cbHtml($value) .'</span>' : cbHtml($value) ) .'</td>';
}



// Rückgabe: null, wenn die Spalte in diesem Bereich keine Kennzeichnung ist
function cbBuildTableCellBadge(
    array $table,  # Umgebung, siehe cbBuildTable()
    string $name,  # Name der Spalte
    array $item    # Eintrag
): ?string
{
    $lang = $table['lang'];
    $zone = $table['zone'];
    $value = $item[$name] ?? null;

    if( $name == 'visibility' ) {
        return '<td>'. cbBuildTableBadge($value == 'hidden' ? 'lightgrey badge-invisible' : 'green badge-visible', $lang[$value]) .'</td>';
    }

    if( $name == 'status' && in_array($zone, ['settingsApi', 'settingsSuperadmin', 'settingsClient', 'settingsGroup', 'rule', 'user']) )
    {
        // Benutzer können auch unbestätigt sein
        $default = in_array($zone, ['settingsSuperadmin', 'user']) ? 'grey badge-pending' : '';

        return '<td>'. ( $value ? cbBuildTableBadge(CB_TABLE_BADGES['status'][$value] ?? $default, $lang['status'][$value]) : '' ) .'</td>';
    }

    if( $name == 'type' && $zone == 'template' ) {
        $type = $value == 'code' ? 'code' : 'query';
        return '<td>'. cbBuildTableBadge(CB_TABLE_BADGES['template'][$type], $lang['template']['type'][$type]) .'</td>';
    }

    if( $name == 'type' && $zone == 'user' )
    {
        if( !$value ) {
            return '<td></td>';
        }

        $type = isset(CB_TABLE_BADGES['user'][$value]) ? $value : 'user';
        return '<td class="type">'. cbBuildTableBadge(CB_TABLE_BADGES['user'][$type], $lang['user']['type'][$type]) .'</td>';
    }

    // Ohne Status ist ein Beitrag privat
    if( $name == 'workflow' && in_array($zone, ['content', 'media']) ) {
        $workflow = isset(CB_TABLE_BADGES['workflow'][$value ?? '']) ? $value : 'private';
        return '<td class="type">'. cbBuildTableBadge(CB_TABLE_BADGES['workflow'][$workflow], $lang['status'][$workflow]) .'</td>';
    }

    return null;
}

function cbBuildTableBadge( string $class, ?string $text ): string
{
    return '<span class="badge badge-'. $class .'">'. cbHtml($text) .'</span>';
}



function cbBuildTableCellLink(
    array $table,   # Umgebung, siehe cbBuildTable()
    mixed $value,   # Wert
    array $column,  # Einstellungen der Spalte
    array $item     # Eintrag
): string
{
    $isMain = ( $column['class'] ?? null ) == 'main-cell';
    $depth = $item['depth'] ?? 0;
    $path = $item['path'] ?? null;
    $isUser = in_array($table['zone'], ['settingsSuperadmin', 'user']);
    $content = '';

    // Linie zum übergeordneten Eintrag
    if( $isMain && $depth > 0 ) {
        $content .= '<span class="root" style="left: '. ( ( $depth - 2 ) * 35 + 30 ) .'px"></span>';
    }

    // Pfeil zum Aufklappen, der Zustand steht in der Session
    if( $isMain && ( $item['hasChildren'] ?? null ) == 1 ) {
        $isOpen = ( $_SESSION[$table['zone']]['overviewTree'][$item['id']] ?? null ) == 1;
        $content .= '<button type="button" data-level="'. cbHtml($depth) .'" data-current-state="'. ( $isOpen ? 'open' : 'closed' ) .'" class="toggle '. ( $isOpen ? 'close' : 'open' ) .'" aria-expanded="'. ( $isOpen ? 'true' : 'false' ) .'" aria-label="'. cbHtml($value ?? $table['lang']['untitled']) .'"></button>';
    }

    // Einträge ohne Namen müssen anklickbar bleiben
    if( is_null($value) && !$isUser ) {
        $value = $table['lang']['untitled'];
    }

    $content .= cbBuildTableLink($table, $item, $value);

    // Pfad unter dem Namen. Bei Benutzern bleibt er weg
    if( $path && !$isUser ) {
        $content .= '<b class="path">'. cbHtml($path) .'</b>';
    }

    if( !$path ) {
        $content = '<div class="flexbox">'. $content .'</div>';
    }

    // Untergeordnete Einträge einrücken
    return '<td class="text'. ( $depth > 1 ? ' parent" style="padding-left: '. ( 10 + ( $depth - 1 ) * 35 ) .'px' : '' ) .'">'. $content .'</td>';
}



function cbBuildTableCellFilesize( array $lang, mixed $value ): string
{
    if( !$value ) {
        return '';
    }

    return match( true ) {
        $value > 1024 * 1024 => cbBuildTableNumber($lang, $value / ( 1024 * 1024 ), 1) .' '. $lang['mb'],
        $value > 1024        => cbBuildTableNumber($lang, $value / 1024, 2) .' '. $lang['kb'],
        default              => cbBuildTableNumber($lang, $value) .' '. $lang['byte']
    };
}

// Der Wert ist bereits Prozent (-189 = -189 %). Der Balken endet bei 100 %, negativ rot, positiv grün
function cbBuildTableCellPercent( array $lang, mixed $value, int $decimals ): string
{
    if( !is_numeric($value) ) {
        return cbHtml($value);
    }

    // Höchstens 1 Nachkommastelle; „,0“ entfällt (45,0 -> 45)
    $decimals = min($decimals, 1);
    $percent = round((float)$value, $decimals);

    if( $percent == round($percent) ) {
        $decimals = 0;
    }

    // Kein „-0 %“
    if( $percent == 0 ) {
        $percent = 0.0;
    }

    $bar = '<i><span class="bar '. ( $percent < 0 ? 'negative' : 'positive' ) .'" style="width: '. round(min(abs($percent), 100), 2) .'%"></span></i>';

    return '<div class="range">'. $bar .'<span class="unit">'. cbHtml(cbBuildTableNumber($lang, $percent, $decimals)) .' %</span></div>';
}

function cbBuildTableNumber( array $lang, mixed $value, int $decimals = 0 ): string
{
    return number_format((float)$value, $decimals, $lang['decPoint'], $lang['thousandsSep']);
}

?>
