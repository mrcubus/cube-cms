<?php

/* Gemeinsames der Tests für ganze Seiten (rolepages.php, grouppages.php usw.): Seiten festhalten und mit einer Textdatei vergleichen */

// Wird nach site_setup.php eingebunden.
//   $case(Name, Antwort)   Antwort einer Seite festhalten
//   $compare(Datei)        alle Fälle mit <Datei>.txt vergleichen und den Test beenden, mit dem Argument "neu" die Datei schreiben

// Statt der Symbole stehen deren Namen im HTML (site_setup.php kopiert den Ordner img nicht)
@mkdir($site .'admin/img/icon', 0777, true);
copy(T_ROOT .'admin/img/empty.svg', $site .'admin/img/empty.svg');
foreach( glob(T_ROOT .'admin/img/icon/*.svg') as $file ) {
    $name = basename($file, '.svg');
    file_put_contents($site ."admin/img/icon/$name.svg", '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg"><title>'. $name .'</title></svg>');
}

$cases = [];
$head = null;
$case = function(string $name, array $response) use ( &$cases, &$head, $url ): void
{
    // Was sich bei jedem Aufruf ändert, durch feste Werte ersetzen
    $clean = function(string $text) use ( $url ): string {
        $text = str_replace(["\r\n", $url, trim(json_encode($url), '"')], ["\n", 'http://test/', 'http:\/\/test\/'], $text);
        $text = preg_replace(['~(name="hash"(?: type="hidden")? value=")[0-9a-f]{40,64}"~', '~(<script type="\w+" nonce=")[^"]+"~'], ['$1[hash]"', '$1[einmalig]"'], $text);

        // Welche Bausteine es in js/cb gibt, steht im Kopf jeder Seite. Ob sie laufen, prüfen clickpages.php und clickparts.php
        $text = preg_replace('~^\s*"(?:cb|page)/\w+": .*\n~m', '', $text);

        // Zufällige Namen der Suchblöcke und -zeilen durchnummerieren
        preg_match_all('~search\[([a-z0-9]{5,6})\]\[([a-z0-9]{5,6})\]~', $text, $m, PREG_SET_ORDER);
        foreach( array_values(array_unique(array_merge(...array_map(fn($match) => [$match[1], $match[2]], $m)))) as $i => $random ) {
            $text = preg_replace('~\b'. $random .'\b~', "[block$i]", $text);
        }
        return $text;
    };

    $html = $clean($response['html']);

    // Kopf der Seite bis zum Inhalt nur einmal festhalten, danach nur noch Abweichungen
    if( $response['code'] === 200 && ( $position = strpos($html, '<div class="body">') ) !== false ) {
        $top = substr($html, 0, $position);
        $head ??= $top;
        if( $cases && $top === $head ) {
            $html = "[Kopf wie im ersten Fall]\n". substr($html, $position);
        }
    }
    $cases[$name] = $response['code'] . ( $response['location'] === '' ? '' : ' '. $clean($response['location']) ) ."\n". $html;
};

$compare = function(string $file) use ( &$cases, $argv ): never
{
    $log = tLog();
    tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));

    $path = __DIR__ ."/$file.txt";

    if( ( $argv[1] ?? '' ) === 'neu' ) {
        $text = '';
        foreach( $cases as $name => $html ) {
            $text .= "=== $name\n". rtrim($html) ."\n\n";
        }
        file_put_contents($path, $text);
        echo count($cases) ." Fälle nach $file.txt geschrieben\n";
        tDone();
    }

    $expected = [];
    foreach( array_slice(preg_split('/^=== /m', str_replace("\r\n", "\n", (string)@file_get_contents($path))), 1) as $part ) {
        [$name, $html] = explode("\n", $part, 2);
        $expected[$name] = rtrim($html);
    }
    foreach( $cases as $name => $html )
    {
        $info = "fehlt in $file.txt";
        if( isset($expected[$name]) ) {
            // Erste Abweichung mit etwas Text davor zeigen
            $is = rtrim($html);
            $same = strspn($is ^ $expected[$name], "\0");
            $line = substr_count($is, "\n", 0, $same) + 1;
            $info = "Zeile $line ist: ". mb_strcut($is, max(0, $same - 40), 150) .' | soll: '. mb_strcut($expected[$name], max(0, $same - 40), 150);
        }
        tCheck($name, rtrim($html) === ( $expected[$name] ?? null ), $info);
    }
    tCheck("Alle Fälle aus $file.txt geprüft", !array_diff_key($expected, $cases), array_keys(array_diff_key($expected, $cases)));

    tDone();
};
