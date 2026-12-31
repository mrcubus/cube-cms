<?php

// CUBE CMS, Copyright (C) Daniel Smolcic. Lizenz: AGPL-3.0-only (LICENSE) mit Zusatzerlaubnis für Templates, Regeln und Inhalte
// (LICENSE-EXCEPTION.md). Ohne jede Gewährleistung.

// Diese Datei wird initial vor allen andern Dateien geladen. Sie komprimiert z.B. eine Seite mit
// GZIP und muss als allererstes aufgerufen werden - noch vor der Session, sonst gibt es Probleme.

// Hilf-Funktion zur Darstellung von Fehlern
function __pre($data, $class = "data", $name = '', $indent = 0) {
    $colors = ['aliceblue' => '#F0F8FF', 'antiquewhite' => '#FAEBD7', 'aqua' => '#00FFFF', 'aquamarine' => '#7FFFD4', 'azure' => '#F0FFFF',
    'beige' => '#F5F5DC', 'bisque' => '#FFE4C4', 'black' => '#000000', 'blanchedalmond' => '#FFEBCD', 'blue' => '#0000FF', 'blueviolet' => '#8A2BE2', 'brown' => '#A52A2A',
    'burlywood' => '#DEB887', 'cadetblue' => '#5F9EA0', 'chartreuse' => '#7FFF00', 'chocolate' => '#D2691E', 'coral' => '#FF7F50', 'cornflowerblue' => '#6495ED', 'cornsilk' => '#FFF8DC',
    'crimson' => '#DC143C', 'cyan' => '#00FFFF', 'darkblue' => '#00008B', 'darkcyan' => '#008B8B', 'darkgoldenrod' => '#B8860B', 'darkgray' => '#A9A9A9', 'darkgreen' => '#006400',
    'darkkhaki' => '#BDB76B', 'darkmagenta' => '#8B008B', 'darkolivegreen' => '#556B2F', 'darkorange' => '#FF8C00', 'darkorchid' => '#9932CC', 'darkred' => '#8B0000',
    'darksalmon' => '#E9967A', 'darkseagreen' => '#8FBC8F', 'darkslateblue' => '#483D8B', 'darkslategray' => '#2F4F4F', 'darkturquoise' => '#00CED1', 'darkviolet' => '#9400D3',
    'deeppink' => '#FF1493', 'deepskyblue' => '#00BFFF', 'dimgray' => '#696969', 'dodgerblue' => '#1E90FF', 'firebrick' => '#B22222', 'floralwhite' => '#FFFAF0',
    'forestgreen' => '#228B22', 'fuchsia' => '#FF00FF', 'gainsboro' => '#DCDCDC', 'ghostwhite' => '#F8F8FF', 'gold' => '#FFD700', 'goldenrod' => '#DAA520', 'gray' => '#808080',
    'green' => '#008000', 'greenyellow' => '#ADFF2F', 'honeydew' => '#F0FFF0', 'hotpink' => '#FF69B4', 'indianred ' => '#CD5C5C', 'indigo ' => '#4B0082', 'ivory' => '#FFFFF0',
    'khaki' => '#F0E68C', 'lavender' => '#E6E6FA', 'lavenderblush' => '#FFF0F5', 'lawngreen' => '#7CFC00', 'lemonchiffon' => '#FFFACD', 'lightblue' => '#ADD8E6', 'lightcoral' => '#F08080',
    'lightcyan' => '#E0FFFF', 'lightgoldenrodyellow' => '#FAFAD2', 'lightgrey' => '#D3D3D3', 'lightgreen' => '#90EE90', 'lightpink' => '#FFB6C1', 'lightsalmon' => '#FFA07A',
    'lightseagreen' => '#20B2AA', 'lightskyblue' => '#87CEFA', 'lightslategray' => '#778899', 'lightsteelblue' => '#B0C4DE', 'lightyellow' => '#FFFFE0', 'lime' => '#00FF00', 'limegreen' => '#32CD32',
    'linen' => '#FAF0E6', 'magenta' => '#FF00FF', 'maroon' => '#800000', 'mediumaquamarine' => '#66CDAA', 'mediumblue' => '#0000CD', 'mediumorchid' => '#BA55D3', 'mediumpurple' => '#9370D8',
    'mediumseagreen' => '#3CB371', 'mediumslateblue' => '#7B68EE', 'mediumspringgreen' => '#00FA9A', 'mediumturquoise' => '#48D1CC', 'mediumvioletred' => '#C71585', 'midnightblue' => '#191970',
    'mintcream' => '#F5FFFA', 'mistyrose' => '#FFE4E1', 'moccasin' => '#FFE4B5', 'navajowhite' => '#FFDEAD', 'navy' => '#000080', 'oldlace' => '#FDF5E6', 'olive' => '#808000', 'olivedrab' => '#6B8E23',
    'orange' => '#FFA500', 'orangered' => '#FF4500', 'orchid' => '#DA70D6', 'palegoldenrod' => '#EEE8AA', 'palegreen' => '#98FB98', 'paleturquoise' => '#AFEEEE', 'palevioletred' => '#DB7093',
    'papayawhip' => '#FFEFD5', 'peachpuff' => '#FFDAB9', 'peru' => '#CD853F', 'pink' => '#FFC0CB', 'plum' => '#DDA0DD', 'powderblue' => '#B0E0E6', 'purple' => '#800080', 'rebeccapurple' => '#663399',
    'red' => '#FF0000', 'rosybrown' => '#BC8F8F', 'royalblue' => '#4169E1', 'saddlebrown' => '#8B4513', 'salmon' => '#FA8072', 'sandybrown' => '#F4A460', 'seagreen' => '#2E8B57', 'seashell' => '#FFF5EE',
    'sienna' => '#A0522D', 'silver' => '#C0C0C0', 'skyblue' => '#87CEEB', 'slateblue' => '#6A5ACD', 'slategray' => '#708090', 'snow' => '#FFFAFA', 'springgreen' => '#00FF7F', 'steelblue' => '#4682B4',
    'tan' => '#D2B48C', 'teal' => '#008080', 'thistle' => '#D8BFD8', 'tomato' => '#FF6347', 'turquoise' => '#40E0D0', 'violet' => '#EE82EE', 'wheat' => '#F5DEB3', 'white' => '#FFFFFF',
    'whitesmoke' => '#F5F5F5', 'yellow' => '#FFFF00', 'yellowgreen' => '#9ACD32'];

    if (array_key_exists($class, $colors)) {
        $opacity = 0.2;
        $color = $colors[$class];
        if ($color[0] == '#') {
            $color = substr($color, 1);
        }
        if (strlen($color) == 6) {
            $hex = [
                0 => hexdec(substr($color, 0, 2)),
                1 => hexdec(substr($color, 2, 2)),
                2 => hexdec(substr($color, 4, 2))
            ];
        } elseif (strlen($color) == 3) {
            $hex = [
                0 => hexdec(str_repeat(substr($color, 0, 1), 2)),
                1 => hexdec(str_repeat(substr($color, 1, 1), 2)),
                2 => hexdec(str_repeat(substr($color, 2, 1), 2))
            ];
        }
        if ($opacity) {
            if (abs($opacity) > 1) $opacity = 1.0;
            $output = 'rgba(' . implode(",", $hex) . ',' . $opacity . ')';
        } else {
            $output = 'rgb(' . implode(",", $hex) . ')';
        }
    } else {
        $output = $class;
    }

    echo '<style>
        .xbeforepre{background:#fff;position: relative;z-index:9990}
        .xpredev{position: relative; z-index:100;font-family:Consolas,"Courier New";margin:0 10px 10px 10px;font-size:11px;}
        .xselect{padding:3px 6px;color:#06c;background:#D9F2FF;border:2px solid #6CF;}
        .select-div{background:#6CF;color:#036}
        .xinsert{padding:3px 6px;background:#F8FCEF;border:2px solid #9c0;color:#360}
        .insert-div{background:#9C0;color:#060}
        .xdark{color:#666;padding:3px 6px;background:#ccc;border:2px solid #333;}
        .dark-div{background:#333;color:#fff}
        .xdelete{color:#C00;padding:3px 6px;background:#FFF2F2;border:2px solid #F00;}
        .delete-div{background:#F00;color:#600}
        .xupdate{color:#960;padding:3px 6px;background:#FFFCEF;border:2px solid #fc0;}
        .update-div{background:#FC0;color:#330}
        .xdata{color: #666;padding:3px 6px;background:#F2F2F2;border:2px solid #CCC;}
        .data-div{background:#CCC;}
        .xhr{border:none;border-bottom:1px dotted #CCC;margin:0 10px 10px 10px;}
        .xdiv{z-index:1000;position:relative;font-family:Consolas,"Courier New";font-size:11px;font-weight:bold;padding:3px 6px 2px 6px;margin:10px 10px 0 10px;}
    </style>';

    if (!empty($name)) {
        echo '<div class="xdiv';
        if (in_array($class, ['insert', 'update', 'select', 'data', 'delete', 'dark'])) {
            echo ' ' . $class . '-div" style="';
        } else {
            echo ' data-div" style="background-color: ' . $class . '; border: 1px solid ' . $output . '; ';
        }
        echo 'margin-left: ' . (($indent * 25) + 10) . 'px">' . htmlentities($name) . '</div>';
    }

    echo '<div class="xbeforepre">';
    if (is_string($data)) {
        echo highlightSql($data, $class, $output);
    } else {
        echo '<pre class="xpredev xdata" style="margin-left: ' . (($indent * 25) + 10) . 'px">';
        print_r($data);
        echo '</pre>';
    }
    echo "\n" . '</div><hr class="xhr">' . "\n";
}

function highlightSql(string $sql, string $mode = 'select', string $customBorder = '#cccccc'): string
{
    $mode = strtolower(trim($mode));

    $themes = [
        'select' => [
            'bg' => '#f0f8ff', 'border' => '#66ccff', 'text' => '#000',
            'kw' => 'blue', 'str' => '#7b1fa2', 'param' => '#d32f2f', 'backtick' => 'peru', 'num' => '#e65100', 'comment' => '#78909c'
        ],
        'insert' => [
            'bg' => '#fafafa', 'border' => '#7cb342', 'text' => '#1a1a1a',
            'kw' => '#0d47a1', 'str' => '#d32f2f', 'param' => '#c2185b', 'backtick' => '#006064', 'num' => '#8e24aa', 'comment' => '#757575'
        ],
        'update' => [
            'bg' => '#fffdf0', 'border' => '#ffcc00', 'text' => '#000',
            'kw' => '#b78103', 'str' => '#2e7d32', 'param' => '#d32f2f', 'backtick' => '#00838f', 'num' => '#8e24aa', 'comment' => '#8d6e63'
        ],
        'delete' => [
            'bg' => '#fff5f5', 'border' => '#ff0000', 'text' => '#4a1515',
            'kw' => '#c62828', 'str' => '#2e7d32', 'param' => '#8e24aa', 'backtick' => '#00838f', 'num' => '#d81b60', 'comment' => '#9e9e9e'
        ],
        'dark' => [
            'bg' => '#f0f0f0', 'border' => '#333333', 'text' => '#333333',
            'kw' => '#5c6bc0', 'str' => '#2e7d32', 'param' => '#d32f2f', 'backtick' => '#00838f', 'num' => '#e65100', 'comment' => '#757575'
        ],
    ];

    if (array_key_exists($mode, $themes)) {
        $t = $themes[$mode];
    } else {
        $t = [
            'bg' => '#f8f9fa',
            'border' => $customBorder,
            'text' => '#333333',
            'kw' => '#0055aa',
            'str' => '#2e7d32',
            'param' => '#c2185b',
            'backtick' => '#00838f',
            'num' => '#6a1b9a',
            'comment' => '#78909c'
        ];
    }

    $keywords = [
        'LEFT JOIN', 'RIGHT JOIN', 'INNER JOIN', 'OUTER JOIN', 'CROSS JOIN', 'JOIN',
        'ORDER BY', 'GROUP BY', 'IS NOT NULL', 'IS NULL', 'INSERT INTO',
        'SELECT', 'FROM', 'WHERE', 'AND', 'OR', 'LIMIT', 'OFFSET', 'ON',
        'AS', 'ASC', 'DESC', 'NULL', 'NOT', 'IN', 'EXISTS',
        'UPDATE', 'DELETE', 'VALUES', 'SET', 'HAVING', 'UNION', 'ALL',
        'CASE', 'WHEN', 'THEN', 'ELSE', 'END', 'LIKE', 'BETWEEN'
    ];

    $spans = [];
    $addSpan = function($content, $style) use (&$spans) {
        $key = '___SPAN_' . count($spans) . '___';
        $spans[$key] = '<span style="' . $style . '">' . $content . '</span>';
        return $key;
    };

    $sql = htmlspecialchars($sql, ENT_NOQUOTES, 'UTF-8');

    // Strings
    $sql = preg_replace_callback('/\'([^\']*)\'/s', fn($m) => $addSpan('\'' . $m[1] . '\'', "color: {$t['str']}; font-weight: bold;"), $sql);
    // Kommentare
    $sql = preg_replace_callback('/(--.*$|\/\*[\s\S]*?\*\/)/m', fn($m) => $addSpan($m[1], "color: {$t['comment']}; font-style: italic;"), $sql);
    // Parameter (:clientId)
    $sql = preg_replace_callback('/(:\w+)/', fn($m) => $addSpan($m[1], "color: {$t['param']}; font-weight: bold;"), $sql);
    // Backticks
    $sql = preg_replace_callback('/`([^`]+)`/', fn($m) =>$addSpan('`' . $m[1] . '`', "color: {$t['backtick']};"), $sql);
    // Zahlen
    $sql = preg_replace_callback('/\b(\d+)\b/', fn($m) => $addSpan($m[1], "color: {$t['num']}; font-weight: bold;"), $sql);

    // Keywords
    usort($keywords, fn($a,$b) => strlen($b) <=> strlen($a));
    foreach ($keywords as $keyword) {$pattern = '/\b(' . preg_quote($keyword, '/') . ')\b/i';$sql = preg_replace_callback($pattern, fn($m) => $addSpan(strtoupper($m[1]), "color: {$t['kw']}; font-weight: bold;"), $sql);
    }

    $formattedSql = strtr($sql,$spans);

    return '<pre class="xpredev" style="background: ' . $t['bg'] . '; border: 2px solid ' . $t['border'] . '; color: ' .$t['text'] . '; padding: 8px 10px; border-radius: 0; font-family: Consolas, \'Courier New\', monospace; font-size: 11px; line-height: 1.4; overflow-x: auto;">' . $formattedSql . '</pre>';
}

// Informationen über die CUBE CMS Version
$cmsVersion = '6.5.1';

// Seite mit GZIP komprimieren, wenn die zlib extension verfügbar ist
if( in_array( 'zlib', get_loaded_extensions() ) ) {
    if( !headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') ) {
        ob_start('ob_gzhandler');
    }
}

// Backend-Seiten enthalten personenbezogene und sicherheitsrelevante Daten
// (Formular-Hashes, Private Keys) und dürfen nicht im Browser-Cache landen.
// Statische Dateien (CSS, JS, Bilder) liefert der Webserver direkt aus; sie sind davon nicht betroffen.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// Schutz gegen Clickjacking: Fremde Websites dürfen das Backend nicht in einem Frame anzeigen.
// Die eigene Domain muss erlaubt sein, die Lightbox öffnet Seiten des Backends in einem iframe.
// Für neuere Browser steht dasselbe in Content-Security-Policy, siehe unten.
header('X-Frame-Options: SAMEORIGIN');

// Zeichensatz UTF-8 einstellen
if( extension_loaded('mbstring') ) {
    mb_internal_encoding('UTF-8');
}

// Skript-Ausführung bei Verbindungsabbruch des Clients abbrechen
ignore_user_abort(false);

// Max. execution time auf 120 Sekunden setzen
ini_set( 'max_execution_time', 120 );
set_time_limit(120);

// Ohne config.php ist das CMS noch nicht installiert: zum Installer weiterleiten
if( !is_file(__DIR__ . '/config.php') )
{
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $installUrl = preg_replace('#/admin/.*$#', '/install/', $scriptName);

    // Weiterleiten nur bei Seitenaufrufen im Browser, nicht bei API/CLI oder fehlendem Installer
    if(
        PHP_SAPI === 'cli' ||
        defined('C_API_REQUEST') ||
        $installUrl === $scriptName ||
        !is_file(__DIR__ . '/../../install/index.php')
    ) {
        http_response_code(503);
        exit(defined('C_API_REQUEST') ? json_encode(['status' => 'error', 'code' => 'unavailable', 'message' => 'CUBE CMS is not installed yet.']) : 'CUBE CMS is not installed yet.');
    }

    header('Location: ' . $installUrl, true, 302);
    exit;
}

// Konfiguration laden
include_once(__DIR__ . '/config.php');

// Klassen aus src/ bei der ersten Verwendung laden
require_once(__DIR__ . '/../src/autoload.php');

// Nur eigenes JavaScript ausführen und nur von bekannten Servern laden
header('Content-Security-Policy: '. Cube\Http\ContentSecurityPolicy::value(C_BACKEND_URL, C_MEDIA_URL));

// Fehlerausgabe: nur in der Entwicklung im Browser, sonst ins Log
error_reporting(E_ALL);
ini_set('display_errors', C_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

// Session starten (die API meldet sich pro Aufruf per Token an und braucht keine)
if( !defined('C_API_REQUEST') ) {
    include_once(C_BACKEND_PATH . 'function/function.cbSessionStart.php');
}

// Formular-Hash erzeugen/prüfen
include_once(C_BACKEND_PATH . 'function/function.cbFormHash.php');

// Berechtigung im Verwaltungsbereich prüfen
include_once(C_BACKEND_PATH . 'function/function.cbHasAdminPermission.php');

// Text in HTML Zeichen umwandeln
include_once(C_BACKEND_PATH . 'function/function.cbHtml.php');

// Tastenkürzel (n, e, Escape, ...)
include_once(C_BACKEND_PATH . 'function/function.cbPart.php');
include_once(C_BACKEND_PATH . 'function/function.cbShortcut.php');

// Zeitstempel der letzten Aktion eines Benutzers aktualisieren
include_once(C_BACKEND_PATH . 'function/function.cbUpdateLastAction.php');

// Array (z.B. Länder, Sprachen) alphabetisch sortieren
include_once(C_BACKEND_PATH . 'function/function.cbSortAlphabet.php');

// Array (z.B. Länder, Sprachen) alphabetisch sortieren
include_once(C_BACKEND_PATH . 'function/function.cbSortAlphabetAssoc.php');

// Alphabetisch sortierten Query-String für die URL erzeugen
include_once(C_BACKEND_PATH . 'function/function.cbBuildQuery.php');

// SVG rendern, falls Datei existiert und vorhanden
include_once(C_BACKEND_PATH . 'function/function.cbRenderSvg.php');

// Hilfsfunktion um Dateien ins UTF-8-Format zu bringen

// Jedes Zeichen löschen, das kein Buchstabe ist
function cbParamLetter(mixed $value): ?string
{
    if( !is_string($value) ) {
        return NULL;
    }
    $clean = preg_replace( '/[^a-zA-Z]+/', '', $value );
    return ( $clean === $value ? $value : NULL );
}

// Jedes Zeichen löschen, das kein Buchstabe/Zahl/Leerzeichen ist
function cbParamLetterNumber(mixed $value): ?string
{
    if( !is_string($value) ) {
        return NULL;
    }
    $clean = preg_replace( '/[^a-zA-Z0-9\s]+/', '', $value );
    return ( $clean === $value ? $value : NULL );
}

// Jedes Zeichen löschen, das kein Buchstabe/Zahl/Unterstrich ist
function cbParamLetterNumberUnderscore(mixed $value): ?string
{
    if( !is_string($value) ) {
        return NULL;
    }
    $clean = preg_replace( '/[^a-zA-Z0-9_]+/', '', $value );
    return ( $clean === $value ? $value : NULL );
}

// Jedes Zeichen löschen, das kein Buchstabe/Zahl/Bindestrich ist
function cbParamLetterNumberDash(mixed $value): ?string
{
    if( !is_string($value) ) {
        return NULL;
    }
    $clean = preg_replace( '/[^a-zA-Z0-9-]+/', '', $value );
    return ( $clean === $value ? $value : NULL );
}

// Jedes Zeichen löschen, das keine Zahl ist
function cbParamNumber(mixed $value): ?string
{
    if( !is_string($value) ) {
        return NULL;
    }
    $clean = preg_replace( '/[^0-9]+/', '', $value );
    return ( $clean === $value ? $value : NULL );
}

// Sortiert einen mehrdimensionalen Array
function cbSortArrayAlphabetical($a, $b, $key)
{
    // Sonderzeichen suchen und ersetzen
    $search   = ['Å', 'Ä',  'ä',  'Ö',  'ö',  'Ü',  'ü',  'ß',  '-', 'Ç', 'é', 'â', 'à', 'å', 'ç', 'ê', 'ë', 'è', 'ï', 'î', 'ì', 'Å', 'É', 'æ', 'Æ', 'ô', 'ò', 'û', 'ù', 'ÿ', 'á', 'í', 'ó', 'ú', 'ñ', 'Ñ', 'Á', 'Â', 'À', 'ã', 'Ã', 'Ð', 'Ê', 'Ë', 'È', 'Í', 'Î', 'Ï', 'Ì', 'Ó', 'Ô', 'Ò', 'õ', 'Õ', 'Ú', 'Û', 'Ù', 'ý', 'Ý'];
    $replace  = ['A', 'Ae', 'ae', 'Oe', 'oe', 'Ue', 'ue', 'ss', ' ', 'c', 'e', 'a', 'a', 'a', 'c', 'e', 'e', 'e', 'i', 'i', 'i', 'a', 'e', 'ae', 'ae', 'o', 'o', 'u', 'u', 'y', 'a', 'i', 'o', 'u', 'n', 'n', 'a', 'a', 'a', 'a', 'a', 'd', 'e', 'e', 'e', 'i', 'i', 'i', 'i', 'o', 'o', 'o', 'o', 'o', 'u', 'u', 'u', 'y', 'y'];

    $valueA = ( ( $a[$key] !== NULL ) ? str_replace($search, $replace, strtolower($a[$key])) : '' );
    $valueB = ( ( $b[$key] !== NULL ) ? str_replace($search, $replace, strtolower($b[$key])) : '' );

    return strcmp($valueA, $valueB);
}

// Zufälligen String erzeugen
function cbRandomString( int $length = 6 )
{
    // Verfügbare Zeichen
    $chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
    $string = $chars[rand(0,25)]; // Erstes Zeichen ist immer ein Buchstabe
    for( $i = 0; $i < ($length-1); $i++ ) {
        $string .= $chars[rand(0,35)];
    }

    return $string;
}

// Pfade (z.B. 12|34|new-a1b2c3): nur Buchstaben, Ziffern, Unterstrich, Bindestrich und Pipe
function cbParamPath(mixed $value): ?string
{
    if( !is_string($value) ) {
        return NULL;
    }
    return preg_match('/^[a-zA-Z0-9_|-]*$/', $value) ? $value : NULL;
}

// Prüfen, ob ein String ein JSON-Array ist
function cbIsJsonArray($string)
{
    // Versuchen die JSON-Zeichenfolge zu dekodieren
    $decoded = json_decode($string);

    // Überprüfen, ob die Dekodierung erfolgreich war und ob das Ergebnis ein Array ist
    return (json_last_error() == JSON_ERROR_NONE) && is_array($decoded);
}

// Alle SVG-Dateien auslesen, die als Icon für Container verwendet werden können
function cbGetListSvgContainerIcons(string $folderPath, array $lang): array
{
    $result = [];

    // Alle .svg Dateien aus dem Ordner einlesen
    $files = glob(rtrim($folderPath, '/') . '/*.svg');
    // __pre($files, 'data', '#01 - Alle SVG-Dateien aus dem Ordner einlesen');

    if( $files === false ) {
        return [];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);

    foreach( $files as $filePath )
    {
        $filename = basename($filePath); // z.B. "home.svg"
        // __pre($filename, 'data', '#02 - Aktuelle SVG-Datei');

        // Key ohne Endung für die Sprachvariable (z.B. "home")
        // $filenameWithoutExt = pathinfo($filename, PATHINFO_FILENAME);

        // Echtes SVG prüfen
        if( !cbIsValidSvg($filePath, $finfo) ) {
            continue; // Keine echte SVG-Datei -> ignorieren
        }

        // Prüfen, ob eine Übersetzung existiert
        if( !empty($lang['container']['icon'][$filename]) ) {
            $result[$filename] = $lang['container']['icon'][$filename];
        }
    }

    // Sortierung A -> Z nach Werten (Übersetzung), erhält die Keys ($filename). cbSortAlphabet statt
    // strcoll: strcoll sortiert UTF-8-Umlaute unter Windows falsch (z. B. "Überschrift" zwischen "A…")
    return cbSortAlphabet($result);
}

// Mime-Type und XML-Inhalt der Datei prüfen, um sicherzustellen, dass es sich um eine echte SVG-Datei handelt
function cbIsValidSvg(string $filePath, $finfo): bool
{
    $mimeType = finfo_file($finfo, $filePath);

    // Mime-Type prüfen (kann je nach Server image/svg+xml oder text/plain/xml sein)
    $allowedMimes = ['image/svg+xml', 'text/xml', 'application/xml', 'image/svg'];
    if( !in_array($mimeType, $allowedMimes, true) ) {
        return false;
    }

    // Zusätzlicher Check: Ist der Inhalt ein valides XML mit einem <svg> Tag?
    $content = file_get_contents($filePath);
    if( $content === false || strpos($content, '<svg') === false ) {
        return false;
    }

    return true;
}

// Liste aller GET-Parameter, die über die URL übertragen werden können.
// Parameter, die nicht in dieser Liste stehen, werden später ignoriert.
$param = [
    'action'     => null,
    'area'       => null,
    'container'  => null,
    'export'     => null,
    'field'      => null,
    'filter'     => null,
    'fieldset'   => null,
    'group'      => null,
    'hash'       => null,
    'id'         => null,
    'items'      => null,
    'lightbox'   => null,
    'line'       => null,
    'order'      => null,
    'page'       => null,
    'path'       => null,
    'post'       => null,
    'set'        => null,
    'sort'       => null,
    'tab'        => null,
    'type'       => null,
    'view'       => null,
    'version'    => null
];

// Alle GET-Parameter werden, abhängig vom Typ, gefiltert
foreach( $_GET as $key => $value )
{
    // Namen aller Parameter in Kleinbuchstaben umwandeln
    switch( strtolower($key) )
    {
        // Buchstaben
        case 'export':           # Export-Format (Übersicht/Suchergebnisse)
        case 'filter':           # Filter
        case 'type':             # Typ
        case 'view':             # Kacheln|Tabelle
        case 'zone':             # Zone
            $param[strtolower($key)] = cbParamLetter($_GET[$key]);
            break;

        // Buchstaben/Ziffern/Unterstriche
        case 'action':           # Aktion
        case 'area':             # Bereich
        case 'field':            # Feld
        case 'hash':             # Hash (bei Lightbox von Relationen)
        case 'post':             # Post-ID
        case 'sort':             # Sortierfeld
            $param[strtolower($key)] = cbParamLetterNumberUnderscore($_GET[$key]);
            break;

        // Buchstaben/Ziffern/Bindestriche
        case 'fieldset':         # Fieldset
        case 'line':             # Line (bei Suche)
        case 'set':              # Set (bei Suche)
        case 'tab':              # Tab ID
            $param[strtolower($key)] = cbParamLetterNumberDash($_GET[$key]);
            break;

        // Ziffern
        case 'container':        # Container-ID
        case 'group':            # Gruppen-ID
        case 'id':               # ID allgemein
        case 'items':            # Einträge pro Seite
        case 'lightbox':         # Lightbox (1=ja)
        case 'lookup':           # Lookup (1=ja)
        case 'page':             # Seite
        case 'version':          # Version
            // $param[strtolower($key)] = filter_var( $_GET[$key], FILTER_VALIDATE_INT );
            $param[strtolower($key)] = cbParamNumber($_GET[$key]);
            break;

        // Pfad (bei Absätzen)
        case 'path':
            $param['path'] = cbParamPath($_GET[$key]);
            break;

        // Alle mögliche Zeichen
        case 'order':            # Sortierreihenfolge
            $order = is_string($_GET[$key]) ? strtolower($_GET[$key]) : null;
            $param['order'] = in_array($order, ['asc', 'desc'], true) ? $order : null;
            break;
    }
}

// Zeitformat
$timeFormat = ( ( isset($_SESSION['timeFormat']) && $_SESSION['timeFormat'] == '12h' ) ) ? 'h:i a' : 'H:i';

// Mit Datenbank verbinden
try {
    $pdo = new PDO(
        "mysql:host=" . C_DBHOST . ";dbname=" . C_DBNAME . ";charset=utf8mb4",
        C_DBUSER,
        C_DBPASSWORD,
        [
            // Zeigt Fehler als Exceptions an
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // Deaktiviert emulierte Prepared Statements
            PDO::ATTR_EMULATE_PREPARES => false,
            // Setzt den Standard-Fetch-Modus (z.B. als assoziatives Array)
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    // Logge den Fehler, zeige ihn aber nicht direkt dem Nutzer
    error_log("Database connection error: " . $e->getMessage());
    // API: maschinenlesbare Antwort
    if( defined('C_API_REQUEST') ) {
        http_response_code(503);
        exit(json_encode(['status' => 'error', 'code' => 'unavailable', 'message' => 'Database is not available. Please try again later.']));
    }
    // Zeige eine generische Fehlermeldung
    die('An error occurred. Please try again later.');
}

// Datenbank-Update erforderlich? (neue Dateien in admin/migrations/, z. B. nach dem Hochladen einer neuen Version)
// Bis der Superadmin das Update ausgeführt hat, sind nur die Anmeldung und die Update-Seite erreichbar,
// denn der neue Code erwartet womöglich Tabellen oder Spalten, die es noch nicht gibt.
include_once(C_BACKEND_PATH . 'function/function.cbMigrationPending.php');
$cbSchema = cbMigrationPending($pdo);

if( !empty($cbSchema['pending']) && !in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), ['index.php', 'update.php'], true) )
{
    // API: maschinenlesbare Antwort
    if( defined('C_API_REQUEST') ) {
        http_response_code(503);
        header('Retry-After: 600');
        echo json_encode(['status' => 'error', 'code' => 'maintenance', 'message' => 'Maintenance: database update required.']);
        exit;
    }

    header('Location: ' . C_BACKEND_URL . 'update/');
    exit;
}

?>