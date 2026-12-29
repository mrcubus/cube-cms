<?php

/* Dateien und Bilder beim Speichern: Zeilen der Datenbank und Dateien nach jedem Schritt, mit uploads.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\uploads.php neu
// schreibt uploads.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Dass Fehler nichts halb Gespeichertes hinterlassen, prüft save.php, die Maße der Vorschaubilder thumbnails.php.

include __DIR__ .'/lib.php';
include_once __DIR__ .'/../../admin/function/function.cbImageSize.php';

mkdir(T_WORK .'media');
mkdir(T_WORK .'cache/1', 0777, true);

/* Beispieldaten */

$pdo = tDatabase();
tInsert($pdo, 'client', ['id' => 1, 'name' => 'Test']);
tInsert($pdo, 'user', ['id' => 1, 'email' => 'test@example.test', 'password' => '']);
tInsert($pdo, 'user_group_client', ['id' => 1, 'clientId' => 1, 'userId' => 1]);
tInsert($pdo, 'content_container', ['id' => 1, 'clientId' => 1, 'type' => 'media', 'name' => 'Medien', 'cachedrop' => 'disabled',
    'structure' => json_encode(['tabs' => ['a' => 'A'], 'fieldsets' => ['a' => ['rows' => [['blocks' => [[1, 2, 8, 17]]]]]]])]);

$thumbnail = fn(int $source, int $size, array $values = []) => $values + ['mode' => 'crop', 'targetField' => $source, 'width' => $size, 'height' => $size, 'filetype' => 'jpg', 'edit' => null];
foreach( [
    [1, 'title', 'text', []], [2, 'url', 'text', []],
    [8, 'file', 'upload', []], [9, 'preview', 'thumbnail', $thumbnail(8, 20)], [10, 'gross', 'thumbnail', $thumbnail(8, 30, ['filetype' => null])],
    [17, 'zweite', 'upload', []], [18, 'klein', 'thumbnail', $thumbnail(17, 10)]
] as [$id, $name, $type, $values] ) {
    tInsert($pdo, 'fields', $values + ['id' => $id, 'clientId' => 1, 'containerId' => 1, 'fieldname' => $name, 'type' => $type, 'keepRatio' => 1, 'quality' => 80, 'upscale' => 1, 'edit' => 1, 'view' => 1]);
}
$pdo->exec('ALTER TABLE `cube_posts` AUTO_INCREMENT = 200');

$files = ['text' => 'Nur Text', 'pdf' => "%PDF-1.4\nkein Bild", 'svg' => '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="20"></svg>', 'kaputt' => "\x89PNG\r\n\x1a\nkaputt", 'leer' => ''];
foreach( ['quer' => [60, 40], 'hoch' => [30, 50], 'riesig' => [2600, 10]] as $name => [$width, $height] ) {
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, imagecolorallocate($image, 200, 90, 20));
    ob_start();
    imagepng($image);
    $files[$name] = ob_get_clean();
}

/* Aufruf und Vergleich */

foreach( ['T_WORK' => T_WORK, 'T_DB' => T_DB, 'T_DBHOST' => T_DBHOST, 'T_DBUSER' => T_DBUSER, 'T_DBPASSWORD' => T_DBPASSWORD] as $name => $value ) {
    putenv("$name=$value");
}
$curl = curl_init(tServer(__DIR__, [], __DIR__ .'/save_endpoint.php'));

// $fields: Eingaben je Feld. 'upload' => [Inhalt, Dateiname], 'pdf' => Inhalt des Vorschaubilds
$call = function(?int $id, array $fields, array $extra = []) use ( $curl, $files ): array
{
    $post = ['id' => (string)$id, 'zone' => 'media'] + $extra;
    foreach( $fields as $fieldId => $values )
    {
        if( isset($values['upload']) ) {
            $post["f$fieldId"] = new CURLStringFile($files[$values['upload'][0]], $values['upload'][1], 'x/y');
            $fields[$fieldId]['file'] = "f$fieldId";
        }
        if( isset($values['pdf']) ) {
            $post["p$fieldId"] = new CURLStringFile($files[$values['pdf']], 'seite.png', 'image/png');
            $fields[$fieldId]['preview'] = "p$fieldId";
        }
        unset($fields[$fieldId]['upload'], $fields[$fieldId]['pdf']);
    }
    $post['content'] = json_encode([$id ?? 'new-1' => $fields + [1 => ['content' => 'Medium'], 2 => ['content' => 'medium-'. ( $id ?? 'neu' )], 8 => [], 17 => []]]);
    curl_setopt_array($curl, [CURLOPT_POSTFIELDS => $post, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60]);
    $body = (string)curl_exec($curl);
    return json_decode($body, true) ?? ['result' => 'KEINE ANTWORT', 'exception' => substr($body, 0, 300), 'failed' => null];
};

// Zufällige Verzeichnisse bekommen eine Nummer, solange es sie gibt behalten sie ihren Namen
$names = [];
$short = function(string $path) use ( &$names ): string {
    return preg_replace_callback('~/([0-9a-f]{10})(?=/)~', function($match) use ( &$names ) {
        return '/'. ( $names[$match[1]] ??= 'ordner'. ( count($names) + 1 ) );
    }, $path);
};
$state = function(?int $id) use ( $pdo, $short ): array
{
    clearstatcache();
    $lines = ['posts '. json_encode($pdo->query('SELECT `filesize`, `width`, `height` FROM `cube_posts` WHERE `id` = '. (int)$id)->fetch(PDO::FETCH_NUM))];
    foreach( $pdo->query('SELECT f.`fieldname` AS `name`, c.`content`, c.`filesize`, c.`width`, c.`height`, c.`focus`, LEFT(c.`hash`, 6) AS `hash` FROM `cube_content` AS c JOIN `cube_fields` AS f ON f.`id` = c.`fieldId` WHERE c.`postId` = '. (int)$id ." AND c.`type` IN('upload', 'thumbnail') ORDER BY c.`fieldId`, c.`id`")->fetchAll(PDO::FETCH_ASSOC) as $row )
    {
        $name = $row['name'];
        unset($row['name']);
        // Größe und Maße müssen zur Datei passen
        if( $row['content'] !== null ) {
            $path = T_WORK .'media/'. $row['content'];
            $row['Datei'] = !is_file($path) ? 'fehlt' : ( filesize($path) == $row['filesize'] && ( @cbImageSize($path)[0] ?? null ) == $row['width'] ? 'passt' : 'passt nicht' );
            $row['content'] = $short($row['content']);
        }
        // Hängt von der Version der Grafik-Bibliothek ab
        if( in_array($name, ['preview', 'gross', 'klein']) && $row['filesize'] !== null ) {
            $row['filesize'] = 'gesetzt';
        }
        $lines[] = "$name ". json_encode(array_filter($row, fn($value) => $value !== null), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    $found = [];
    foreach( new RecursiveIteratorIterator(new RecursiveDirectoryIterator(T_WORK .'media', FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::LEAVES_ONLY) as $file ) {
        $found[] = str_replace('\\', '/', substr($file->getPathname(), strlen(T_WORK .'media/')));
    }
    $stored = $pdo->query("SELECT `content` FROM `cube_content` WHERE `type` IN('upload', 'thumbnail') AND `content` IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
    sort($found);
    foreach( ['Datei ohne Eintrag' => array_diff($found, $stored), 'Eintrag ohne Datei' => array_diff($stored, $found)] as $label => $paths ) {
        foreach( $paths as $path ) {
            $lines[] = "$label: ". $short($path);
        }
    }
    $temporary = array_merge(glob(sys_get_temp_dir() .'/cbpdf_*') ?: [], glob(T_WORK .'tmp/cbu*') ?: []);
    return $temporary ? [...$lines, 'Temporäre Dateien: '. count($temporary)] : $lines;
};

$cases = [];
$log = function(): array {
    $lines = is_file(T_WORK .'php.log') ? file(T_WORK .'php.log', FILE_IGNORE_NEW_LINES) : [];
    file_put_contents(T_WORK .'php.log', '');
    return array_map(fn($line) => preg_replace(['/^\[.*?\] /', '~ (in|from) [A-Z]?:?[/\\\\].*$~', '~\b\d+/\d+/\d+/[0-9a-f]{10}/~'], ['', '', '[ordner]/'], $line), $lines);
};
$case = function(string $name, ?int $id, array $fields, ?string $sql = null) use ( &$cases, $pdo, $call, $state, $log ): int
{
    if( $sql ) {
        $pdo->exec($sql);
    }
    $before = $state($id);
    $result = $call($id, $fields);
    $id = is_numeric($result['result']) ? (int)$result['result'] : (int)$id;
    $after = $state($id);
    $cases[$name] = implode("\n", [
        is_numeric($result['result']) ? 'gespeichert' : json_encode($result),
        ...( $after === $before ? ['unverändert'] : $after ),
        ...$log()
    ]);
    return $id;
};
$path = fn(int $id, int $fieldId) => $pdo->query("SELECT `content` FROM `cube_content` WHERE `postId` = $id AND `fieldId` = $fieldId")->fetchColumn();

/* 1. Neue Dateien */

foreach( ['Bild' => ['quer', 'Foto Größe_1.PNG'], 'Text' => ['text', 'notiz.txt'], 'SVG' => ['svg', 'logo.svg'], 'kaputtes Bild' => ['kaputt', 'k.png'], 'leere Datei' => ['leer', 'leer.txt'], 'Bild mit falscher Endung' => ['quer', 'bild.txt'],
    'ohne Endung' => ['text', 'LIESMICH'], 'nur Sonderzeichen' => ['text', '§§§.txt'], 'doppelte Endung' => ['quer', 'bild.php.png'], 'gesperrt' => ['text', 'seite.php'], 'versteckt' => ['text', '.htaccess'] ] as $label => $upload ) {
    $case("Neu: $label", null, [8 => ['upload' => $upload]]);
}
$case('Neu: ohne Datei', null, []);
$case('Neu: beide Felder', null, [8 => ['upload' => ['quer', 'a.png']], 17 => ['upload' => ['hoch', 'a.png']]]);
foreach( ['mit Vorschaubild' => 'quer', 'ohne Vorschaubild' => null, 'Vorschaubild ist kein Bild' => 'text', 'Vorschaubild zu groß' => 'riesig'] as $label => $preview ) {
    $case("Neu: PDF, $label", null, [8 => ['upload' => ['pdf', 'Heft.pdf']] + ( $preview ? ['pdf' => $preview] : [] )]);
}
$case('Neu: PDF im zweiten Feld', null, [17 => ['upload' => ['pdf', 'Heft.pdf'], 'pdf' => 'quer']]);

/* 2. Vorhandene Datei bearbeiten */

$id = $case('Ausgangslage', null, [8 => ['upload' => ['quer', 'foto.png']], 17 => ['upload' => ['hoch', 'zwei.png']]]);
$case('Nichts geändert', $id, []);
$case('Name unverändert geschickt', $id, [8 => ['rename' => 'foto']]);
$case('Umbenannt', $id, [8 => ['rename' => 'Neuer Name']]);
$case('Umbenannt, nach dem Bereinigen gleich', $id, [8 => ['rename' => 'Neuer Name']]);
$case('Neuer Pfad', $id, [8 => ['newPath' => 1]]);
$case('Vorschaubilder neu', $id, [8 => ['rebuild' => 1]]);
$case('Fokuspunkt gesetzt', $id, [8 => ['focus' => '10/20']]);
$case('Fokuspunkt bleibt', $id, [8 => ['focus' => '10/20']]);
$case('Vorschaubilder neu mit Fokuspunkt', $id, [8 => ['rebuild' => 1, 'focus' => '10/20']]);
$case('Alles zusammen', $id, [8 => ['rename' => 'alles', 'rebuild' => 1, 'newPath' => 1, 'focus' => '30/40']]);
unlink(T_WORK .'media/'. $path($id, 9));
$case('Zeile eines Vorschaubilds fehlt', $id, [8 => ['rebuild' => 1, 'focus' => '30/40']], "DELETE FROM `cube_content` WHERE `postId` = $id AND `fieldId` = 9");
$case('Neues Bild über Bild mit Fokuspunkt', $id, [8 => ['upload' => ['hoch', 'anders.png']]]);
$case('Neues Bild mit gleichem Namen', $id, [8 => ['upload' => ['hoch', 'anders.png']]]);
$case('Kaputtes Bild über Bild', $id, [8 => ['upload' => ['kaputt', 'anders.png']]]);
$case('Vorschaubilder neu bei kaputtem Bild', $id, [8 => ['rebuild' => 1]]);
$case('Bild über kaputtes Bild', $id, [8 => ['upload' => ['quer', 'wieder.png'], 'delete' => 1, 'rename' => 'egal']]);
$case('PDF über Bild', $id, [8 => ['upload' => ['pdf', 'Heft.pdf'], 'pdf' => 'hoch']]);
$case('Vorschaubilder neu bei PDF', $id, [8 => ['rebuild' => 1]]);
$case('Text über PDF', $id, [8 => ['upload' => ['text', 'notiz.txt']]]);
$case('Gesperrte Datei über Text', $id, [8 => ['upload' => ['text', 'notiz.php']]]);
$case('Fokuspunkt an einer Textdatei umbenannt', $id, [8 => ['rename' => 'zettel', 'focus' => '1/1']]);
$case('Bild über Text', $id, [8 => ['upload' => ['quer', 'neu.png']]]);

/* 3. Löschen und fehlende Dateien */

$case('Fokuspunkt vor dem Löschen', $id, [8 => ['focus' => '50/60']]);
$case('Gelöscht', $id, [8 => ['delete' => 1]]);
$case('Nochmal gelöscht', $id, [8 => ['delete' => 1]]);
$case('Leeres Feld umbenannt', $id, [8 => ['rename' => 'x', 'newPath' => 1, 'rebuild' => 1, 'focus' => '1/2']]);
$case('Neue Datei nach dem Löschen', $id, [8 => ['upload' => ['quer', 'danach.png']]]);
$case('Zweites Feld gelöscht', $id, [17 => ['delete' => 1]]);
unlink(T_WORK .'media/'. $path($id, 8));
$case('Datei fehlt, nichts geändert', $id, []);
$case('Datei fehlt, umbenannt', $id, [8 => ['rename' => 'x', 'newPath' => 1]]);
$case('Datei fehlt, gelöscht', $id, [8 => ['delete' => 1]]);
$case('Datei fehlt, neue Datei', $id, [8 => ['upload' => ['hoch', 'ersatz.png']]]);
unlink(T_WORK .'media/'. $path($id, 9));
$case('Vorschaubild fehlt, neu erzeugt', $id, [8 => ['rebuild' => 1]]);
$case('Keine Vorschaubild-Felder', $id, [8 => ['upload' => ['quer', 'ohne.png']]], 'UPDATE `cube_fields` SET `targetField` = NULL WHERE `targetField` = 8');
$pdo->exec('UPDATE `cube_fields` SET `targetField` = 8 WHERE `id` IN(9, 10)');

/* 4. Jeder Schreibbefehl scheitert einmal */

foreach( ['neue Datei' => ['upload' => ['hoch', 'x.png']], 'bearbeiten' => ['rename' => 'y', 'newPath' => 1, 'rebuild' => 1, 'focus' => '9/9'], 'löschen' => ['delete' => 1]] as $label => $values )
{
    $lines = [];
    $before = $state($id);
    $log();
    for( $i = 1; $i < 50; $i++ ) {
        $result = $call($id, [8 => $values], ['failAt' => $i]);
        if( $result['failed'] === null ) {
            break;
        }
        $lines[] = implode(' | ', [...array_unique($log()), ...( $state($id) === $before && $result['result'] === false ? [] : ['GESPEICHERT'] )]);
    }
    $cases["Fehler: $label"] = implode("\n", $lines);
}

/* Vergleich */

$file = __DIR__ .'/uploads.txt';
if( ( $argv[1] ?? '' ) === 'neu' ) {
    file_put_contents($file, implode("\n\n", array_map(fn($name, $text) => "=== $name\n$text", array_keys($cases), $cases)) ."\n");
    echo count($cases) ." Fälle nach uploads.txt geschrieben\n";
    tDone();
}
$expected = [];
foreach( array_slice(preg_split('/^=== /m', str_replace("\r\n", "\n", (string)@file_get_contents($file))), 1) as $part ) {
    [$name, $text] = explode("\n", $part, 2);
    $expected[$name] = rtrim($text);
}
foreach( $cases as $name => $text ) {
    tCheck($name, rtrim($text) === ( $expected[$name] ?? null ), ['ist' => array_values(array_diff(explode("\n", $text), explode("\n", $expected[$name] ?? ''))), 'soll' => array_values(array_diff(explode("\n", $expected[$name] ?? ''), explode("\n", $text)))]);
}
tCheck('Alle Fälle aus uploads.txt geprüft', !array_diff_key($expected, $cases), array_keys(array_diff_key($expected, $cases)));
tDone();