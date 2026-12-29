<?php

/* Feldtyp "Aktion": was der fremde Dienst bekommt und was aus seiner Antwort wird, mit actioncall.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\actioncall.php neu
// schreibt actioncall.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Knopf, Rechte und die Adresse ajax/fieldAction.php prüft systempages.php.

use Cube\FieldAction\ActionRunner;

include __DIR__ .'/contentsetup.php';

/* Fremder Dienst: merkt sich den Aufruf und antwortet, was in antwort.json steht */

mkdir(T_WORK .'dienst');
file_put_contents(T_WORK .'dienst/router.php', <<<'PHP'
<?php
$headers = array_diff_key(getallheaders(), ['Host' => 0]);
ksort($headers);
file_put_contents(__DIR__ .'/aufruf.json', json_encode([$_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI'], $headers, file_get_contents('php://input')]));
[$status, $body, $header] = json_decode(file_get_contents(__DIR__ .'/antwort.json'), true);
http_response_code($status);
if( $header ) {
    header($header);
}
if( str_starts_with($body, 'x mal ') ) {
    $body = str_repeat('x', (int)substr($body, 6));
}
if( str_starts_with($body, 'hex ') ) {
    $body = hex2bin(substr($body, 4));
}
if( $body === 'warten' ) {
    sleep(2);
}
if( $body === 'Anfang' ) {
    echo str_repeat(' ', 10000);
    flush();
    sleep(2);
}
echo $body;
PHP);
$service = tServer(T_WORK .'dienst', [], T_WORK .'dienst/router.php');

/* Hilfen */

$fields = [
    1 => ['label' => 'Text', 'type' => 'text', 'fieldname' => 'text'],
    2 => ['label' => 'Ganzzahl', 'type' => 'integer', 'fieldname' => 'ganz'],
    3 => ['label' => 'Kommazahl', 'type' => 'float', 'fieldname' => 'komma'],
    4 => ['label' => 'Datum', 'type' => 'date', 'fieldname' => 'datum'],
    5 => ['label' => 'Ort', 'type' => 'coordinates', 'fieldname' => 'ort'],
    6 => ['label' => 'Zweiter Text', 'type' => 'text', 'fieldname' => 'zweiter'],
];
$filled = [1 => 'Alt', 2 => '3', 3 => '1,5', 4 => ['date' => '2026-03-04', 'time' => '05:06'], 5 => ['lat' => '48,1', 'lng' => '11.5'], 6 => 'B'];
$map = fn(int $fieldId, string $key = '', string $condition = 'always', array $values = [], string $position = 'replace', string $separator = '') => compact('key', 'fieldId', 'condition', 'values', 'position', 'separator');

$json = fn(mixed $value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$cases = [];

// Einmal aufrufen. Rückgabe: Ergebnis, Meldungen und auf Wunsch der Aufruf, den der Dienst bekommen hat
$call = function(array $config, array $values, string $body, int $status = 200, string $header = '', bool $showRequest = false) use ( $lang, $fields, $service, $json, &$messages ): string
{
    $messages = [];
    file_put_contents(T_WORK .'php.log', '');
    file_put_contents(T_WORK .'dienst/antwort.json', json_encode([$status, $body, $header]));
    file_put_contents(T_WORK .'dienst/aufruf.json', '["kein Aufruf","",[],""]');

    $config += ['url' => $service .'daten', 'method' => 'POST', 'headers' => [], 'timeout' => 5, 'sourceFields' => [], 'response' => 'single', 'mappings' => []];
    $result = ( new ActionRunner($lang, $config, $fields) )->run($values);
    $text = $json($result) ?: 'Ergebnis ist kein UTF-8';

    if( $showRequest ) {
        [$method, $uri, $headers, $content] = json_decode(file_get_contents(T_WORK .'dienst/aufruf.json'), true);
        $text = "$method ". urldecode($uri) .' '. $json($headers) ."\n". $content ."\n". $text;
    }

    // Port und gemessene Zeiten sind jedes Mal andere
    return preg_replace(['~http://127\.0\.0\.1:\d+/~', '~port \d+~', '~\d+ (ms|milliseconds)~', '~\d+ (?=(out of \d+ )?bytes)~'], ['http://dienst/', 'port N', 'N ms', 'N '], tFieldHtml($text));
};

/* 1. Was der Dienst bekommt */

$request = function(string $name, array $config, array $values) use ( &$cases, $call ): void {
    $cases["Aufruf: $name"] = $call($config, $values, '', 200, '', true);
};
$all = ['sourceFields' => [1, 2, 3, 4, 5]];
foreach( ['POST', 'GET'] as $method )
{
    $config = ['method' => $method] + $all;
    $request("$method, ausgefüllt", $config, $filled);
    $request("$method, leer", $config, []);
    $request("$method, leere Eingaben", $config, [1 => '', 2 => ' ', 3 => '', 4 => ['date' => '', 'time' => ''], 5 => ['lat' => '', 'lng' => '']]);
    $request("$method, ungültige Eingaben", $config, [1 => ['a'], 2 => '1.5', 3 => 'x', 4 => 'gestern', 5 => ['lat' => '91', 'lng' => '0']]);
    $request("$method, halbe Eingaben", $config, [4 => ['time' => '10:00'], 5 => ['lat' => '1']]);
    $request("$method, Datum ohne Zeit", $config, [4 => ['date' => '2026-03-04']]);
    $request("$method, Null", $config, [1 => '0', 2 => '0', 3 => '0', 5 => ['lat' => '0', 'lng' => '0']]);
    $request("$method, ohne Quellfelder", ['method' => $method], $filled);
    $request("$method, unbekannte Felder", ['method' => $method, 'sourceFields' => [99, 1]], [99 => 'geheim'] + $filled);
    $request("$method, Sonderzeichen", ['method' => $method, 'sourceFields' => [1]], [1 => "ä&b=\"<c>\"\n/%20+"]);
    $request("$method, eigener Content-Type", ['method' => $method, 'headers' => ['content-type: text/plain']], []);
    $request("$method, eigene Header", ['method' => $method, 'headers' => ['X-Test: ja', 'Accept: text/plain', 'Authorization: Bearer abc']], []);
}
$request('GET, Adresse mit Parametern', ['method' => 'GET', 'url' => $service .'daten?a=1', 'sourceFields' => [1]], $filled);
$request('GET, Adresse mit Anker', ['method' => 'GET', 'url' => $service .'daten#oben', 'sourceFields' => [1]], $filled);
$request('große Zahlen', ['sourceFields' => [2, 3]], [2 => '99999999999999999999', 3 => '1e400']);

/* 2. Antworten */

$answer = function(string $name, array $config, string $body, int $status = 200, string $header = '', ?array $values = null) use ( &$cases, $call, $filled ): void {
    $cases["Antwort: $name"] = $call($config, $values ?? $filled, $body, $status, $header);
};
$one = ['mappings' => [$map(1)]];
$many = ['response' => 'multiple', 'mappings' => [$map(1, 'a'), $map(2, 'b.c'), $map(6, 'b.0'), $map(3, 'fehlt')]];

foreach( ['Text' => " Neu \n", 'leer' => '', 'nur Leerzeichen' => "  \n", 'JSON-Text' => '"Neu"', 'JSON-Zahl' => '12.50', 'JSON null' => 'null', 'JSON true' => 'true', 'JSON false' => 'false', 'Liste' => '["a"]', 'kaputtes JSON' => '{"a":', 'HTML' => '<b>x</b>', 'Umlaute' => 'Größe', 'halbes Zeichen' => '{"a":"\\ud800"}', 'kein UTF-8' => 'hex 4772f6df65'] as $name => $body ) {
    $answer("ein Wert, $name", $one, $body);
    $answer("mehrere Werte, $name", $many, $body);
}
$answer('ein Wert mit Schlüssel', ['mappings' => [$map(1, 'a.b')]], '{"a":{"b":"Neu"}}');
$answer('ein Wert mit Schlüssel, kein JSON', ['mappings' => [$map(1, 'a.b')]], 'Text');
$answer('mehrere Werte', $many, '{"a":"Neu","b":{"c":7,"0":"Null"}}');
$answer('mehrere Werte, null und leer', $many, '{"a":null,"b":{"c":"","0":"B"}}');
$answer('mehrere Werte ohne Schlüssel', ['response' => 'multiple', 'mappings' => [$map(1), $map(6, 'a')]], '{"a":"Neu"}');
$answer('Liste über Nummern', ['response' => 'multiple', 'mappings' => [$map(1, '1'), $map(6, '0.x')]], '[{"x":"eins"},"zwei"]');
$answer('Schlüssel mit Punkt', ['response' => 'multiple', 'mappings' => [$map(1, 'a.b')]], '{"a.b":"Neu"}');
$answer('keine Zuordnungen', [], 'Neu');
$answer('unbekanntes Zielfeld', ['mappings' => [$map(99), $map(1)]], 'Neu');
$answer('gleicher Wert', $one, 'Alt');

foreach( [201 => 'Neu', 204 => '', 302 => 'Neu', 404 => 'Neu', 500 => '{"a":1}'] as $status => $body ) {
    $answer("Status $status", $one, $body, $status, $status === 302 ? 'Location: /woanders' : '');
}
$answer('1 MB', ['mappings' => [$map(2)]], 'x mal 1048576');
$answer('über 1 MB', ['mappings' => [$map(2)]], 'x mal 1048577');
$answer('zu langsam', ['timeout' => 1] + $one, 'warten');
// Eigener Server: Der andere ist noch mit dem vorigen Aufruf beschäftigt
$answer('zu langsam nach dem Anfang', ['url' => tServer(T_WORK .'dienst', [], T_WORK .'dienst/router.php'), 'timeout' => 1] + $one, 'Anfang');
$answer('kein http', ['url' => 'file:///'. T_WORK .'dienst/router.php'] + $one, '');
$answer('niemand da', ['url' => 'http://127.0.0.1:1/'] + $one, '');

/* 3. Werte je Feldtyp: hinter jeder Antwort steht der neue Wert */

$list = [
    1 => ['"0"', '0', '1.10', '1e3', '" x "', '["a"]', '{"a":1}', '"<b>x</b>"'],
    2 => ['7', '"7"', '" 7 "', '"+7"', '-7', '"007"', '7.0', '7.5', '"7.0"', '"7,0"', '"x"', 'true', 'false', '[7]', '9223372036854775807', '"9223372036854775808"', '99999999999999999999', '"-0"', '1e3', '"1e3"'],
    3 => ['7', '7.25', '"7.25"', '"7,25"', '" 7,25 "', '"1.234,5"', '-0.5', '".5"', '"x"', 'true', '[1]', '"1e3"', '0.00001', '"0,00001"', '1e20', '"1e999"', '1e999', '1.10', '0.1', '1234567.891', '12345678901234567'],
    4 => ['"2026-12-28"', '"2026-12-28 14:30"', '"2026-12-28T14:30:59+01:00"', '"2026-12-28 24:00"', '"2026-12-28 10:60"', '"2026-02-30"', '"28.12.2026"', '"2026-12-28xyz"', '1767000000', '{"date":"2026-12-28","time":"08:15"}', '{"date":"2026-12-28"}', '{"date":1}', '"0000-00-00"', 'true', '" 2026-12-28 "', '"2026-1-2"'],
    5 => ['{"lat":1.5,"lng":2.5}', '{"latitude":"1,5","longitude":"2,5"}', '{"lat":1,"lon":2}', '"1.5,2.5"', '"1.5, 2.5"', '"1,5,2,5"', '[1,2]', '{"lat":1}', '{"lat":91,"lng":0}', '{"lat":0,"lng":-181}', '{"lat":0,"lng":0}', '{"lat":-90,"lng":180}', '{"lat":0.00001,"lng":"1e1"}', '"x,y"', 'true', '5', '{"lat":null,"lng":1}', '{"lat":[1],"lng":1}'],
];
foreach( $list as $fieldId => $answers )
{
    $text = '';
    foreach( $answers as $body ) {
        $text .= $body .' => '. $call(['mappings' => [$map($fieldId)]], [], $body) ."\n";
    }
    $cases['Werte: '. $fields[$fieldId]['label']] = $text;
}

/* 4. Bedingungen und Position */

$current = [
    1 => [null, 'a', ' a ', 'A', '0'], 2 => [null, '7', '007', '0'], 3 => [null, '7', '7,50', '0'],
    4 => [null, ['date' => '2026-01-02'], ['date' => '2026-01-02', 'time' => '03:04']], 5 => [null, ['lat' => '1,5', 'lng' => '2'], ['lat' => '0', 'lng' => '0']],
];
$new = [1 => 'neu', 2 => '99', 3 => '9.9', 4 => '2030-01-01', 5 => '8,9'];
foreach( ['always' => [], 'empty' => [], 'filled' => [], 'equals' => ['a', '7', '7,5', '2026-01-02', '2026-01-02 03:04', '1.5,2'], 'notEquals' => ['a', '7', '7,5', '2026-01-02', '2026-01-02 03:04', '1.5,2'], 'equals ohne Werte' => [], 'unbekannt' => []] as $condition => $values )
{
    $text = '';
    foreach( $current as $fieldId => $contents ) {
        foreach( $contents as $content ) {
            $result = json_decode($call(['mappings' => [$map($fieldId, '', explode(' ', $condition)[0], $values)]], [$fieldId => $content], $new[$fieldId]), true);
            $text .= $fields[$fieldId]['label'] .' '. $json($content) .' => '. ( $result['fields'] ? 'neu' : 'bleibt' ) ."\n";
        }
    }
    $cases["Bedingung: $condition"] = $text;
}

foreach( ['before', 'after', 'replace', 'unbekannt'] as $position )
{
    $text = '';
    foreach( ['', 'alt', '0'] as $content ) {
        $text .= $json($content) .' => '. $call(['mappings' => [$map(1, '', 'always', [], $position, ', ')]], [1 => $content], 'neu') ."\n";
    }
    $text .= 'Zahl => '. $call(['mappings' => [$map(2, '', 'always', [], $position, ', ')]], [2 => '1'], '2');
    $cases["Position: $position"] = $text;
}

$cases['Mehrere Zuordnungen: nacheinander anhängen'] = $call(['response' => 'multiple', 'mappings' => [$map(1, 'a'), $map(1, 'b', 'filled', [], 'after', ' / '), $map(1, 'c', 'empty')]], [], '{"a":"eins","b":"zwei","c":"drei"}');
$cases['Mehrere Zuordnungen: hin und zurück'] = $call(['response' => 'multiple', 'mappings' => [$map(1, 'a'), $map(1, 'b')]], $filled, '{"a":"eins","b":"Alt"}');
$cases['Mehrere Zuordnungen: mehrere ungültig'] = $call(['response' => 'multiple', 'mappings' => [$map(2, 'a'), $map(3, 'a'), $map(2, 'a'), $map(1, 'a')]], $filled, '{"a":"x"}');
$cases['Mehrere Zuordnungen: alle Typen'] = $call(['response' => 'multiple', 'mappings' => [$map(5, 'o'), $map(1, 't'), $map(2, 'g'), $map(3, 'k'), $map(4, 'd')]], $filled, '{"t":"T","g":1,"k":2.5,"d":"2027-01-01","o":"1,2"}');

tCompareCases($cases);