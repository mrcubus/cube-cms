<?php

/* Seitenaufruf der Website (index.php): Adresse, Beitrag, Template, Vorschau, Cache und Fehler, mit website.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\website.php neu
// schreibt website.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.

include __DIR__ .'/websitesetup.php';

/* Beispieldaten */

// Container 1 ohne, 2 mit Standard-Template, 3 mit gecachtem, 4 mit gelöschtem Standard-Template
foreach( [1 => null, 2 => 11, 3 => 20, 4 => 14] as $id => $default ) {
    tInsert($pdo, 'content_container', ['id' => $id, 'clientId' => 1, 'type' => 'content', 'name' => "Container $id", 'defaultTemplate' => $default]);
}
tInsert($pdo, 'content_container', ['id' => 9, 'clientId' => 2, 'type' => 'content', 'name' => 'Fremd']);
tInsert($pdo, 'template_container', ['id' => 1, 'clientId' => 1, 'name' => 'Mit Cache', 'caching' => 'enabled']);
tInsert($pdo, 'template_container', ['id' => 2, 'clientId' => 1, 'name' => 'Ohne Cache', 'caching' => 'disabled']);
tInsert($pdo, 'template_container', ['id' => 9, 'clientId' => 2, 'name' => 'Fremd', 'caching' => 'enabled']);

$title = '<?php cbData(["field"=>"title"]); ?>';
$random = '{<?php echo bin2hex(random_bytes(4)); ?>}';

$template(10, 'zugewiesen', "zugewiesen: $title");
$template(11, 'standard', "standard: $title");
$template(12, 'frei', "frei: $title");
$template(13, 'gesperrt', "gesperrt: $title", ['available' => '[7]']);
$template(14, 'papierkorb', "papierkorb: $title", ['deleted' => 1]);
$template(15, 'ohnedatei', null);
$template(16, 'ungueltig', "ungueltig: $title", ['available' => '[1']);
$template(17, 'abfrage', null, ['type' => 'query', 'containers' => '[1]']);
$template(18, 'fremd', "fremd: $title", ['clientId' => 2, 'containerId' => 9]);
$template(19, 'ohnefreigabe', "ohnefreigabe: $title", ['available' => null]);
$template(20, 'cache', $random . $title, ['cachetime' => 10]);
$template(21, 'cacheaus', $random . $title, ['cachetime' => 10, 'containerId' => 2]);
$template(22, 'cachenie', $random .'<?php cbTemplate(["template"=>"teil","cachetime"=>"never"]); ?>', ['cachetime' => 10]);
$template(23, 'teil', $random);
$template(24, 'ohnezeit', $random . $title, ['cachetime' => 0]);
$template(25, 'suche', $random .'<?php echo cbHtml($_GET["q"] ?? "-"); ?>', ['cachetime' => 10]);
$template(26, 'abfragemitdatei', 'Abfrage', ['type' => 'query', 'containers' => '[1]']);
$template(30, 'fehler', 'vorher<?php gibtsNicht(); ?>nachher');
$template(31, 'fehlercache', 'vorher<?php gibtsNicht(); ?>nachher', ['cachetime' => 10]);
$template(34, 'ausnahmecache', $random .'<?php throw new RuntimeException("Absicht"); ?>', ['cachetime' => 10]);
$template(35, '0', "null: $title");

// Kopfzeilen und Status aus gecachten Templates
$template(60, 'xmlcache', '<?php header("Content-Type: application/xml; charset=utf-8"); header("X-Eigener: eins"); header("X-Eigener: zwei", false); ?><a>'. $random .'</a>', ['cachetime' => 10]);
$template(61, 'statuscache', '<?php http_response_code(410); ?>'. $random, ['cachetime' => 10]);
$template(62, 'umleitungcache', '<?php header("Location: /ziel", true, 301); ?>'. $random, ['cachetime' => 10]);
$template(63, 'cookiecache', '<?php setcookie("farbe", "rot"); ?>'. $random, ['cachetime' => 10]);
$template(64, 'eigenercache', '<?php header("Cache-Control: no-cache"); ?>'. $random, ['cachetime' => 10]);
$template(65, 'xmlteil', $random .'<?php cbTemplate(["template" => "xmlcache", "cachetime" => 5]); ?>');
$template(66, 'statusteil', $random .'<?php cbTemplate(["template" => "statuscache", "cachetime" => 5]); ?>', ['cachetime' => 10]);
// $tempvar über gecachte Teile hinweg: hinterlassen, lesen, in Teilen, die nie gecacht werden, und mit einem Objekt
$teil = fn(string $filename, string $cachetime = '5') => '<?php cbTemplate(["template" => "'. $filename .'", "cachetime" => '. $cachetime .']); ?>';
$template(68, 'setzt', $random .'<?php $tempvar["liste"][] = "a"; $tempvar["liste"][] = "b"; ?>');
$template(69, 'liest', $random .'<?php echo " liest ". json_encode($tempvar); ?>');
$template(70, 'aendert', '<?php $tempvar["liste"][] = count($tempvar["liste"] ?? []); ?>');
$template(71, 'tempvarcache', $random . $teil('setzt') . $teil('liest') .'<?php $tempvar["liste"] = ["c"]; ?>'. $teil('liest') . $teil('aendert') . $teil('aendert') .'<?php echo " am Ende ". json_encode($tempvar); ?>');
$template(72, 'tempvarnie', $random .'<?php $tempvar["x"] = "vorher"; ?>'. $teil('liest', '"never"') .'<?php $tempvar["x"] = "nachher"; ?>', ['cachetime' => 10]);
$template(73, 'tempvarobjekt', $random .'<?php $tempvar["x"] = new ArrayObject([1]); ?>'. $teil('zaehlt') . $teil('zaehlt') .'<?php $tempvar = null; ?>'. $teil('objekt') .'<?php echo get_class($tempvar["y"]); ?>');
$template(74, 'zaehlt', $random .'<?php echo count($tempvar["x"]); ?>');
$template(75, 'objekt', $random .'<?php $tempvar["y"] = new ArrayObject(); ?>');
$template(76, 'tempvarverschachtelt', $random . $teil('huelle') .'<?php echo " am Ende ". json_encode($tempvar); ?>');
$template(77, 'huelle', $random . $teil('setzt'));
// Fällt "stoerung" als Datei auf, ist die Tabelle der Templates während des Aufrufs nicht lesbar
$template(67, 'teilfehlt', $random .'<?php $weg = is_file(C_CACHE_PATH ."stoerung"); if( $weg ) $pdo->exec("RENAME TABLE cube_template TO cube_weg"); cbTemplate(["template" => "frei"]); if( $weg ) $pdo->exec("RENAME TABLE cube_weg TO cube_template"); ?>', ['cachetime' => 10]);
$template(32, 'exit', 'vorher<?php http_response_code(410); header("X-Eigener: ja"); exit; ?>nachher');
$template(33, 'umleitung', '<?php header("Location: /neu", true, 301); ?>');

// Variablen, auf die sich Templates verlassen können. Ein Seiten-Template läuft im globalen Bereich, ein eingebettetes nicht.
$variables = '<?php $names = array_diff(array_keys(get_defined_vars()), ["_GET", "_POST", "_COOKIE", "_FILES", "_SERVER", "_ENV", "_REQUEST", "_SESSION", "argv", "argc", "GLOBALS", "names"]); sort($names); echo implode(" ", $names); ?>';
$template(40, 'variablen', $variables);
$template(41, 'variablenteil', '<?php cbTemplate(["template"=>"variablen"]); ?>');
$template(42, 'variablenliste', '<?php cbTemplate(["template"=>"variablenlauf","query"=>"nureiner"]); ?>');
$template(43, 'variablenlauf', '<!-- CUBECMS: loop start -->'. $variables .'<!-- CUBECMS: loop end -->');
$template(44, 'nureiner', null, ['type' => 'query', 'containers' => '[2]']);
$template(45, 'werte', '<?php echo json_encode([$cbParam, $postId_TEMP ?? null, $clientId, $postId, $pdo instanceof PDO, $templateArray["id"], $contentArray["id"] ?? null, $contentArray["containerId"] ?? null, C_PREVIEW]); ?>');
$template(46, 'global', '<?php $eigene = "a"; $tempvar["x"] = "b"; function zeige() { global $eigene, $tempvar, $postId_TEMP; echo "$eigene $tempvar[x] $postId_TEMP"; } zeige(); ?>');
$template(47, 'tempvar', '<?php $tempvar["x"] = "vorher"; cbTemplate(["template"=>"tempvarteil"]); echo $tempvar["x"] ." ". $tempvar["titel"] ." ". ( isset($lokal) ? "sichtbar" : "unsichtbar" ); ?>');
$template(48, 'tempvarteil', '<?php echo $tempvar["x"] ."|"; $tempvar["x"] = "geändert"; $lokal = 1; cbData(["field"=>"title","tempvar"=>"titel"]); ?>');
$template(49, 'wechsel', '<?php $postId_TEMP = 3; cbData(["field"=>"title"]); echo "|"; cbTemplate(["template"=>"frei"]); echo "|". json_encode(cbRaw(["fields"=>["title"]])); ?>');

$post(1, 'Zugewiesen', ['templateId' => 10]);
$post(2, 'Ohne Template');
$post(3, 'Standard', ['containerId' => 2]);
$post(4, 'Beides', ['containerId' => 2, 'templateId' => 10]);
$post(5, 'Datei fehlt', ['templateId' => 15]);
$post(6, 'Datei fehlt, mit Standard', ['containerId' => 2, 'templateId' => 15]);
$post(7, 'Template im Papierkorb', ['templateId' => 14]);
$post(8, 'Standard-Template im Papierkorb', ['containerId' => 4]);
$post(27, 'Template im Papierkorb, mit Standard', ['containerId' => 2, 'templateId' => 14]);
$post(9, 'Abfrage zugewiesen', ['templateId' => 17]);
$post(10, 'Gesperrtes zugewiesen', ['templateId' => 13]);
$post(11, 'Entwurf', ['workflow' => 'draft', 'templateId' => 10]);
$post(12, 'Geplant', ['online' => '2099-01-01', 'templateId' => 10]);
$post(13, 'Abgelaufen', ['offline' => '2021-01-01', 'templateId' => 10]);
$post(14, 'Ohne Datum', ['online' => null, 'templateId' => 10]);
$post(15, 'Papierkorb', ['deleted' => 1, 'templateId' => 10]);
$post(16, 'Privat', ['workflow' => 'private', 'templateId' => 10]);
$post(17, 'Fremd', ['clientId' => 2, 'containerId' => 9, 'templateId' => 18]);
$post(18, 'Läuft noch', ['offline' => '2099-01-01', 'templateId' => 10]);
$post(19, 'Ohne Adresse', ['url' => null, 'templateId' => 10]);
$post(20, 'Cache', ['templateId' => 20]);
$post(21, 'Cache über Standard', ['containerId' => 3]);
$post(22, 'Cache aus', ['templateId' => 21]);
$post(23, 'Teil nie im Cache', ['templateId' => 22]);
$post(24, 'Entwurf mit Cache', ['workflow' => 'draft', 'templateId' => 20]);
$post(25, 'Gleiche Adresse', ['clientId' => 2, 'containerId' => 9, 'url' => 'seite-1', 'templateId' => 18]);
$post(26, 'Fremder Entwurf', ['clientId' => 2, 'containerId' => 9, 'workflow' => 'draft', 'templateId' => 18]);

/* Aufrufe */

$url = tServer($site, ['-d', 'display_errors=0', '-d', 'short_open_tag=0']);
$session = str_repeat('a', 32);
file_put_contents(T_WORK .'tmp/sess_'. $session, 'sessionId|'. serialize('sid') .'previewKey|'. serialize('key'));
$cookie = 'Cookie: cube_session_'. substr(md5('http://127.0.0.1/admin/'), 0, 8) .'='. $session;
$hash = fn(?int $id, int $client = 1) => hash_hmac('sha256', "$id#$client#sid", 'key');

// Zeiten auf ganze Minuten aufrunden, damit eine verstrichene Sekunde nichts ändert
$minutes = fn(int $seconds) => (int)ceil($seconds / 60) .' min';

// Rückgabe: Status, wichtige Kopfzeilen und Inhalt
$get = function(string $query, array $header = [], string $file = 'index.php') use ( $url, $minutes ): string
{
    $curl = curl_init($url . $file . ( $query === '' ? '' : "?$query" ));
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_HTTPHEADER => $header, CURLOPT_TIMEOUT => 30]);
    $response = (string)curl_exec($curl);
    $size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);

    $lines = [curl_getinfo($curl, CURLINFO_RESPONSE_CODE)];
    foreach( explode("\r\n", substr($response, 0, $size)) as $line )
    {
        // Mit einer Session sendet PHP selbst Kopfzeilen, das Datum darin ist fest
        if( preg_match('/^(Cache-Control|Content-type|Expires|Location|Retry-After|X-Eigener|Set-Cookie): (?!cube_session)(.*)$/i', $line, $m) ) {
            $value = preg_replace_callback('/max-age=(\d+)/', fn($n) => 'max-age='. $minutes((int)$n[1]), $m[2]);
            if( strtolower($m[1]) === 'expires' && strtotime($value) > time() ) {
                $value = 'in '. $minutes(strtotime($value) - time());
            }
            $lines[] = "$m[1]: $value";
        }
    }
    return implode("\n", $lines) ."\n\n". substr($response, $size);
};

// Zufallswerte {…} zeigen beim zweiten Aufruf, was neu erzeugt wurde und was aus dem Cache kommt
$twice = function(string $first, ?string $second = null, array $header = []) use ( $get ): string
{
    $seen = [];
    $mark = function(string $text) use ( &$seen ): string {
        return preg_replace_callback('/\{([0-9a-f]{8})\}/', function($m) use ( &$seen ) {
            $seen[$m[1]] ??= count($seen) + 1;
            return "{{$seen[$m[1]]}}";
        }, $text);
    };
    return $mark($get($first, $header)) ."\n--- zweiter Aufruf\n". $mark($get($second ?? $first, $header));
};

$cases = [];

// Adresse
foreach( [
    'Ohne Angaben' => '', 'Mandant fehlt' => 'id=1', 'Mandant 0' => 'client=0&id=1', 'Mandant negativ' => 'client=-1&id=1', 'Mandant als Text' => 'client=abc&id=1',
    'Mandant mit Nachkommastelle' => 'client=1.5&id=1', 'Mandant als Liste' => 'client[]=1&id=1', 'Mandant unbekannt' => 'client=77&id=1',
    'Weder ID noch Adresse noch Template' => 'client=1', 'ID leer' => 'client=1&id=', 'ID 0' => 'client=1&id=0', 'ID negativ' => 'client=1&id=-3', 'ID als Text' => 'client=1&id=1abc',
    'ID als Liste' => 'client=1&id[]=1', 'ID unbekannt' => 'client=1&id=999', 'url als Liste' => 'client=1&url[]=seite-1', 'Template als Liste' => 'client=1&template[]=frei',
    'Template als Liste, mit ID' => 'client=1&id=1&template[]=frei', 'url leer' => 'client=1&url=', 'url leer, mit ID' => 'client=1&id=1&url=', 'url 0' => 'client=1&url=0', 'url leer, mit Template' => 'client=1&url=&template=frei', 'Template 0' => 'client=1&id=1&template=0', 'Template leer' => 'client=1&template=', 'Template leer, mit ID' => 'client=1&id=1&template=',
] as $name => $query ) {
    $cases["Adresse: $name"] = $get($query);
}

// Beitrag
foreach( [
    'über die ID' => 'id=1', 'über die Adresse' => 'url=seite-1', 'Adresse in Großbuchstaben' => 'url=SEITE-1', 'ID und passende Adresse' => 'id=1&url=seite-1', 'ID und Adresse eines anderen' => 'id=1&url=seite-3',
    'unbekannte Adresse' => 'url=gibtsnicht', 'Entwurf' => 'id=11', 'geplant' => 'id=12', 'abgelaufen' => 'id=13', 'ohne Datum' => 'id=14', 'gelöscht' => 'id=15', 'privat' => 'id=16', 'fremder Mandant' => 'id=17',
    'Entwurf über die Adresse' => 'url=seite-11', 'läuft noch' => 'id=18', 'ohne Adresse' => 'id=19',
] as $name => $query ) {
    $cases["Beitrag: $name"] = $get("client=1&$query");
}
$cases['Beitrag: gleiche Adresse beim anderen Mandanten'] = $get('client=2&url=seite-1');

// Template
foreach( [
    'keines' => 'id=2', 'Standard des Containers' => 'id=3', 'zugewiesenes vor Standard' => 'id=4', 'Datei fehlt' => 'id=5', 'Datei fehlt, Standard vorhanden' => 'id=6',
    'im Papierkorb' => 'id=7', 'im Papierkorb, Standard vorhanden' => 'id=27', 'Standard im Papierkorb' => 'id=8', 'Abfrage statt Code zugewiesen' => 'id=9', 'zugewiesen, aber nicht freigegeben' => 'id=10',
    'aus der Adresse' => 'id=1&template=frei', 'aus der Adresse, nicht freigegeben' => 'id=1&template=gesperrt', 'aus der Adresse, nicht freigegeben, aber zugewiesen' => 'id=10&template=gesperrt',
    'aus der Adresse, nicht freigegeben, aber Standard' => 'id=3&template=standard', 'aus der Adresse, Freigabe ungültig' => 'id=1&template=ungueltig', 'aus der Adresse, ohne Freigabe' => 'id=1&template=ohnefreigabe',
    'aus der Adresse, im Papierkorb' => 'id=1&template=papierkorb', 'aus der Adresse, Datei fehlt' => 'id=1&template=ohnedatei', 'aus der Adresse, Abfrage' => 'id=1&template=abfrage', 'aus der Adresse, Abfrage mit Datei' => 'id=1&template=abfragemitdatei',
    'aus der Adresse, fremder Mandant' => 'id=1&template=fremd', 'aus der Adresse, unbekannt' => 'id=1&template=gibtsnicht', 'aus der Adresse, Pfad' => 'id=1&template=../1/10_r.cube',
    'aus der Adresse, Beitrag ohne Template' => 'id=2&template=frei', 'aus der Adresse, Beitrag unbekannt' => 'id=999&template=frei', 'aus der Adresse, Beitrag über url' => 'url=seite-2&template=frei',
    'ohne Beitrag' => 'template=frei', 'ohne Beitrag, nicht freigegeben' => 'template=gesperrt', 'ohne Beitrag, unbekannt' => 'template=gibtsnicht',
] as $name => $query ) {
    $cases["Template: $name"] = $get("client=1&$query");
}

// Eigene Antwort des Templates
foreach( ['Fehler im Code' => 'fehler', 'Fehler im Code, mit Cache' => 'fehlercache', 'exit mit eigenem Status' => 'exit', 'Weiterleitung' => 'umleitung'] as $name => $filename ) {
    $cases["Antwort: $name"] = $get("client=1&id=1&template=$filename");
}

$cases['Antwort: Ausnahme im Code, mit Cache'] = $twice('client=1&id=1&template=ausnahmecache');

foreach( ['XML und eigene Kopfzeilen' => 'xmlcache', 'eigener Status' => 'statuscache', 'Weiterleitung' => 'umleitungcache', 'Cookie' => 'cookiecache', 'eigene Angabe für den Browser' => 'eigenercache', 'XML aus einem Teil' => 'xmlteil', 'Status aus einem Teil' => 'statusteil'] as $name => $filename ) {
    $cases["Antwort mit Cache: $name"] = $twice("client=1&id=1&template=$filename");
}

foreach( ['über gecachte Teile hinweg' => 'tempvarcache', 'in einem Teil, der nie gecacht wird' => 'tempvarnie', 'mit einem Objekt' => 'tempvarobjekt', 'aus einem Teil im Teil' => 'tempvarverschachtelt'] as $name => $filename ) {
    $cases["Cache und tempvar: $name"] = $twice("client=1&id=1&template=$filename");
}

// Variablen
foreach( [
    'Seiten-Template' => 'id=1&template=variablen', 'Seiten-Template ohne Beitrag' => 'template=variablen', 'eingebettetes Template' => 'id=1&template=variablenteil', 'Liste' => 'id=1&template=variablenliste&skip=1',
    'Werte' => 'id=1&template=werte&skip=5', 'Werte über url' => 'url=seite-1&template=werte', 'Werte ohne Beitrag' => 'template=werte',
    'global in eigener Funktion' => 'id=1&template=global', 'tempvar und lokale Variablen' => 'id=1&template=tempvar', 'Template wechselt den Beitrag' => 'id=1&template=wechsel',
] as $name => $query ) {
    $cases["Variablen: $name"] = $get("client=1&$query");
}

// Vorschau
$cases['Vorschau: Entwurf'] = $get('client=1&id=11&hash='. $hash(11), [$cookie]);
$cases['Vorschau: Entwurf mit Adresse'] = $get('client=1&id=11&url=seite-11&hash='. $hash(11), [$cookie]);
$cases['Vorschau: gelöscht'] = $get('client=1&id=15&hash='. $hash(15), [$cookie]);
$cases['Vorschau: veröffentlicht'] = $get('client=1&id=1&hash='. $hash(1), [$cookie]);
$cases['Vorschau: ohne Anmeldung'] = $get('client=1&id=11&hash='. $hash(11));
$cases['Vorschau: Hash eines anderen Beitrags'] = $get('client=1&id=11&hash='. $hash(12), [$cookie]);
$cases['Vorschau: Hash eines anderen Mandanten'] = $get('client=1&id=11&hash='. $hash(11, 2), [$cookie]);
$cases['Vorschau: Entwurf beim anderen Mandanten'] = $get('client=2&id=26&hash='. $hash(26, 2), [$cookie]);
$cases['Vorschau: Hash für Mandant 1 beim anderen Mandanten'] = $get('client=2&id=26&hash='. $hash(26, 1), [$cookie]);
$cases['Vorschau: Hash leer'] = $get('client=1&id=11&hash=', [$cookie]);
$cases['Vorschau: Hash als Liste'] = $get('client=1&id=11&hash[]='. $hash(11), [$cookie]);
$cases['Vorschau: Werte'] = $get('client=1&id=1&template=werte&hash='. $hash(1), [$cookie]);
$cases['Vorschau: nie aus dem Cache'] = $twice('client=1&id=24&hash='. $hash(24), null, [$cookie]);

// Cache
foreach( [
    'zugewiesenes Template' => ['id=20'], 'Standard-Template' => ['id=21'], 'Template aus der Adresse' => ['id=1&template=cache'], 'im Ordner ausgeschaltet' => ['id=22'], 'Teil wird nie gecacht' => ['id=23'],
    'Cachezeit 0' => ['id=1&template=ohnezeit'], 'ohne Beitrag' => ['template=cache'], 'über id und url getrennt' => ['id=20&url=seite-20', 'url=seite-20'], 'Reihenfolge der Angaben egal' => ['id=2&template=cache', 'template=cache&id=2'],
    'andere Seite einer Liste' => ['id=20&skip=1', 'id=20&skip=2'], 'gleiche Seite, anders geschrieben' => ['id=20&skip=03', 'id=20&skip=3'], 'ungültige Seite einer Liste' => ['id=20&skip=abc'],
    'unbekannte Angabe in der Adresse zählt nicht' => ['id=1&template=suche&q=eins', 'id=1&template=suche&q=zwei'], 'zu lange Angabe' => ['id=20&url=seite-20&skip='. str_repeat('1', 201)],
] as $name => $queries ) {
    $cases["Cache: $name"] = $twice(...array_map(fn($query) => "client=1&$query", $queries));
}
$first = $get('client=1&id=20&skip=77');
$cases['Cache: anderer Rechnername bekommt eigene Seite'] = $first !== $get('client=1&id=20&skip=77', ['Host: andere.example']) && $first === $get('client=1&id=20&skip=77') ? 'ja' : 'nein';

$rows = $pdo->query("SELECT `clientId`, `postId`, `templateId`, `type`, `url`, `path`, `filename` FROM `cube_cache` ORDER BY `postId`, `templateId`, `url`, `id`")->fetchAll();
$cases['Cache: Einträge in der Datenbank'] = implode("\n", array_map(fn($row) => "Mandant {$row['clientId']}, Beitrag {$row['postId']}, Template {$row['templateId']}, Art {$row['type']}, {$row['url']}, Datei ". ( is_file("{$site}cache/{$row['path']}/{$row['filename']}") ? 'vorhanden' : 'fehlt' ), $rows));

// Wartung und Störungen. Die letzten Fälle beschädigen die Testkopie.
$pdo->exec("UPDATE `cube_system` SET `value` = '1' WHERE `name` = 'schemaVersion'");
$cases['Störung: Datenbank-Update steht aus'] = $get('client=1&id=1');
$cases['Störung: Datenbank-Update steht aus, Adresse ungültig'] = $get('client=1&id=abc');
$pdo->exec("UPDATE `cube_system` SET `value` = '999' WHERE `name` = 'schemaVersion'");

foreach( ['Beiträge' => ['posts', 'client=1&id=1'], 'Templates' => ['template', 'client=1&template=frei'], 'Inhalte' => ['content', 'client=1&id=1'], 'Cache' => ['cache', 'client=1&id=20&skip=88']] as $name => [$table, $query] ) {
    $pdo->exec("RENAME TABLE `cube_$table` TO `cube_weg`");
    $cases["Störung: Tabelle nicht lesbar, $name"] = preg_replace('/\{[0-9a-f]{8}\}/', '{…}', $get($query));
    $pdo->exec("RENAME TABLE `cube_weg` TO `cube_$table`");
}

// Unvollständige Seite: nicht in den Cache und nicht in den Browser. Danach kommt wieder die richtige.
$pdo->exec('RENAME TABLE `cube_content` TO `cube_weg`');
$first = $get('client=1&id=20&skip=99');
$pdo->exec('RENAME TABLE `cube_weg` TO `cube_content`');
$cases['Störung: Inhalte einer Seite mit Cache nicht lesbar'] = preg_replace('/\{[0-9a-f]{8}\}/', '{…}', $first ."\n--- danach\n". $get('client=1&id=20&skip=99'));

file_put_contents($site .'cache/stoerung', '');
$first = $get('client=1&id=1&template=teilfehlt');
unlink($site .'cache/stoerung');
$cases['Störung: eingebettetes Template einer Seite mit Cache nicht lesbar'] = preg_replace('/\{[0-9a-f]{8}\}/', '{…}', $first ."\n--- danach\n". $get('client=1&id=1&template=teilfehlt'));

$config = $site .'admin/include/config.php';
file_put_contents($config, str_replace("'". T_DB ."'", "'". T_DB ."_fehlt'", file_get_contents($config)));
$cases['Störung: keine Verbindung zur Datenbank'] = $get('client=1&id=1');
unlink($config);
$cases['Störung: nicht installiert, ohne Installer'] = $get('client=1&id=1');
mkdir($site .'install');
file_put_contents($site .'install/index.php', '');
$cases['Störung: nicht installiert'] = $get('client=1&id=1');

$log = tLog('/Database connection error|PDO error|Template error: Call to undefined function gibtsNicht|Uncaught Error: Call to undefined function gibtsNicht|Template error: Absicht/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', $log));

tCompareCases($cases);
