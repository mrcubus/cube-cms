<?php

include_once(__DIR__ .'/function.cbBuildEmpty.php');
include_once(__DIR__ .'/function.cbBuildQuery.php');
include_once(__DIR__ .'/function.cbBuildTableCell.php');
include_once(__DIR__ .'/function.cbHtml.php');
include_once(__DIR__ .'/function.cbRenderSvg.php');

/* Übersichts-Tabelle erzeugen */

// Alle Ausgaben vergleicht _dev/tests/buildtable.php mit buildtable.txt.
//
//   cbBuildTable()          Einstieg
//   cbBuildTableHead()      Kopf mit den Namen der Spalten
//   cbBuildTableHeadSort()  Link zum Sortieren
//   cbBuildTableRow()       Zeile eines Eintrags
//   cbBuildTableLink()      Link zum Eintrag
//   cbBuildTableCell()      Zelle, siehe function.cbBuildTableCell.php
//
// $structure: Spalten [Name => Einstellungen]. Der Name ist zugleich der Schlüssel des Wertes in $items.
//   'name'       Überschrift
//   'class'      CSS-Klasse der Überschrift, „main-cell“ ist die Hauptspalte (mit Ebenen und Pfeil zum Aufklappen)
//   'link'       true = Wert führt zum Eintrag
//   'secondary'  true = Wert unauffällig darstellen
//   'sortable', 'filterable'  true = Überschrift sortiert die Liste
//   'type'       boolean, date, dimensions, filesize, image, percent ('decimals'), ohne = Text
//
// $items: Einträge mit 'id', den Werten der Spalten und bei Bedarf 'parentId', 'depth', 'hasChildren', 'path'. In den
// Bereichen der Benutzer steht die ID für den Link in 'ugcId'.
function cbBuildTable(
    array $lang,          # Sprachdatei
    array $permission,    # Zugriffsrechte
    string $timeFormat,   # Zeitformat
    array $structure,     # Struktur (Spalten, Namen, Eigenschaften)
    array $items,         # Einträge
    string $sort,         # Sortierfeld
    string $order,        # Reihenfolge
    string $baseUrl,      # Basis-URL
    array $param,         # URL-Parameter
    string $zone,         # Bereich
    ?string $dataParent,  # ID des Eltern-Elements (relevant für Lightbox von Links/Relationen)
    ?string $mode,        # null = ganze Tabelle, „ajax“ = nur die Zeilen (Aufklappen eines Eintrags)
    ?string $lightbox     # Modal (null|1)
): string
{
    if( empty($items) ) {
        return cbBuildEmpty($lang, $param['action'] == 'searchResult');
    }

    // Umgebung für alle Zeilen und Zellen
    $table = [
        'lang' => $lang,
        'permission' => $permission,
        'timeFormat' => $timeFormat,
        'baseUrl' => $baseUrl,
        'param' => $param,
        'zone' => $zone,
        'lightbox' => $lightbox
    ];

    $rows = '';

    foreach( $items as $item ) {
        $rows .= cbBuildTableRow($table, $structure, $item);
    }

    if( !is_null($mode) ) {
        return $rows;
    }

    return '                        <div class="card-table"'. ( !is_null($dataParent) ? ' data-parent="'. cbHtml($dataParent) .'"' : '' ) .'>
                            <table>
'. cbBuildTableHead($table, $structure, $sort, $order) . $rows .'                            </table>
                        </div>'."\n";
}



function cbBuildTableHead(
    array $table,      # Umgebung, siehe cbBuildTable()
    array $structure,  # Spalten
    string $sort,      # Sortierfeld
    string $order      # Reihenfolge
): string
{
    $data = '                                <tr>'."\n";

    foreach( $structure as $name => $column )
    {
        $data .= '                                    <th'. ( !empty($column['class']) ? ' class="'. $column['class'] .'"' : '' ) .'>';

        if( ( $column['sortable'] ?? false ) || ( $column['filterable'] ?? false ) ) {
            $data .= cbBuildTableHeadSort($table, $name, $column, $sort, $order);
        } else {
            $data .= '<span>'. cbHtml($column['name']) .'</span>';
        }

        $data .= "</th>\n";

        // Mandanten: Spalte für den aktiven Mandanten
        if( $table['zone'] == 'settingsClient' && $name == 'name' ) {
            $data .= "                                            <th></th>\n";
        }
    }

    return $data .'                                    <th class="end"></th>
                                </tr>'."\n";
}

function cbBuildTableHeadSort(
    array $table,   # Umgebung, siehe cbBuildTable()
    string $name,   # Name der Spalte
    array $column,  # Einstellungen der Spalte
    string $sort,   # Sortierfeld
    string $order   # Reihenfolge
): string
{
    // Die Reihenfolge aus der Adresse gilt vor dem Standard der Liste
    $current = ( $table['param']['order'] ?? null ) ?: $order;
    $icon = 'selector';

    // Nach dieser Spalte ist sortiert: Das Symbol zeigt die Reihenfolge, ein Klick dreht sie um
    if( $sort == $name ) {
        $icon = $current == 'asc' ? 'sort-ascending' : 'sort-descending';
        $current = $current == 'asc' ? 'desc' : 'asc';
    }

    $query = cbBuildQuery(['sort' => $name, 'order' => $current] + array_filter($table['param']));

    return '
                                        <a href="'. $table['baseUrl'] .'?'. $query .'" class="sortable">
                                            <span>'. cbHtml($column['name']) .'</span>
                                            '. cbRenderSvg(C_BACKEND_PATH ."img/icon/$icon.svg") .'
                                        </a>
                                    ';
}



function cbBuildTableRow(
    array $table,      # Umgebung, siehe cbBuildTable()
    array $structure,  # Spalten
    array $item        # Eintrag
): string
{
    $data = '                                <tr data-area="'. $table['zone'] .'" data-container-id="'. cbHtml(( $table['param']['container'] ?? null ) ?: 1) .'" data-item-id="'. $item['id'] .'"';

    if( !empty($item['parentId']) ) {
        $data .= ' data-parent-id="'. cbHtml($item['parentId']) .'"';
    }

    if( $table['lightbox'] == 1 ) {
        $data .= ' data-lightbox="1"';
    }

    $data .= ">\n";

    foreach( $structure as $name => $column )
    {
        $data .= '                                    '. cbBuildTableCell($table, $name, $column, $item) ."\n";

        // Mandanten: Kennzeichnung des aktiven Mandanten
        if( $table['zone'] == 'settingsClient' && $name == 'name' ) {
            $isActive = $item['id'] == $table['permission']['clientId'];
            $data .= '                                    <td'. ( $isActive ? ' class="type">'. cbBuildTableBadge('pink badge-active', $table['lang']['client']['activeClient']) : '>' ) ."</td>\n";
        }
    }

    $button = $table['lang']['button'][cbBuildTableIsDialog($table) ? 'select' : 'open'];

    return $data .'                                    <td class="end">'. cbBuildTableLink($table, $item, $button, 'btn btn-white') .'</td>
                                </tr>'."\n";
}

// Auswahl-Dialog für Links und Relationen: Ein Klick wählt den Eintrag aus, statt ihn zu öffnen
function cbBuildTableIsDialog( array $table ): bool
{
    return ( $table['param']['lightbox'] ?? null ) == 1;
}

function cbBuildTableLink(
    array $table,           # Umgebung, siehe cbBuildTable()
    array $item,            # Eintrag
    ?string $text,          # Beschriftung
    ?string $class = null   # CSS-Klasse
): string
{
    $isUser = in_array($table['zone'], ['settingsSuperadmin', 'user']);

    if( cbBuildTableIsDialog($table) && !$isUser ) {
        $tag = 'button';
        $attributes = 'type="button" class="'. ( $class ? "$class " : '' ) .'selectPost" data-attr="'. cbHtml($item['id']) .'"';
    } else {
        $tag = 'a';
        $attributes = 'href="'. $table['baseUrl'] .'?'. cbBuildQuery(['id' => $item[$isUser ? 'ugcId' : 'id']]) .'"'. ( $class ? ' class="'. $class .'"' : '' );
    }

    return "<$tag $attributes>". cbHtml($text) ."</$tag>";
}

?>
