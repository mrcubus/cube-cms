<?php

/* cbPostSave(): Beiträge mit Absätzen, Bildern und Verknüpfungen werden ganz oder gar nicht gespeichert */

// Speichert mehrere Beispiele nacheinander. Vor jedem erfolgreichen Speichern wird derselbe Aufruf so oft wiederholt,
// bis jeder einzelne Schreibbefehl einmal gescheitert ist: Datenbank und Dateien müssen danach unverändert sein.
//
// Aufruf: php save.php [strict]   strict = strenger SQL-Modus

include __DIR__ .'/lib.php';

$strict = ( $argv[1] ?? '' ) === 'strict';
$media = T_WORK .'media';
mkdir($media);
mkdir(T_WORK .'cache/1', 0777, true);

/* Beispieldaten */

$pdo = tDatabase();
tInsert($pdo, 'client', ['id' => 1, 'name' => 'Test']);
tInsert($pdo, 'user', ['id' => 1, 'email' => 'test@example.test', 'password' => '']);
tInsert($pdo, 'user_group_client', ['id' => 1, 'clientId' => 1, 'userId' => 1]);

// Container 1 = Beitrag, 2 = Absatz (eingebettet), 3 = Ziele der Verknüpfungen
$structure = fn(array $fieldIds) => json_encode(['tabs' => ['a' => 'A'], 'fieldsets' => ['a' => ['rows' => [['blocks' => [$fieldIds]]]]]]);
tInsert($pdo, 'content_container', ['id' => 1, 'clientId' => 1, 'type' => 'content', 'name' => 'Beitrag', 'cachedrop' => 'forced', 'structure' => $structure([1, 2, 3, 4, 5, 6, 7, 8, 10, 11, 12, 20])]);
tInsert($pdo, 'content_container', ['id' => 2, 'clientId' => 1, 'type' => 'content', 'name' => 'Absatz', 'cachedrop' => 'disabled', 'structure' => $structure([31, 32, 34, 35])]);
tInsert($pdo, 'content_container', ['id' => 3, 'clientId' => 1, 'type' => 'content', 'name' => 'Ziel', 'cachedrop' => 'disabled', 'structure' => $structure([41])]);

$thumbnail = fn(int $source, int $size) => ['mode' => 'crop', 'targetField' => $source, 'width' => $size, 'height' => $size, 'filetype' => 'jpg', 'edit' => null];
foreach( [
    [1, 1, 'title', 'text'], [2, 1, 'url', 'text'], [3, 1, 'text', 'text'],
    [4, 1, 'idx', 'index', ['index' => '["1","3"]']],
    [5, 1, 'workflow', 'select'], [6, 1, 'onlinedate', 'date'],
    [7, 1, 'parent', 'link', ['mode' => 'select', 'containers' => '[1]']],
    [8, 1, 'file', 'upload'], [9, 1, 'thumb', 'thumbnail', $thumbnail(8, 20)], [13, 1, 'thumb2', 'thumbnail', $thumbnail(8, 10)],
    [10, 1, 'rel_a', 'relation', ['mode' => 'lookup', 'containers' => '["3"]', 'targetField' => 42]],
    [11, 1, 'rel_b', 'relation', ['mode' => 'lookup', 'containers' => '["3"]', 'targetField' => 43]],
    [12, 1, 'links', 'link', ['mode' => 'lookup', 'containers' => '["3"]']],
    [14, 1, 'versteckt', 'text', ['edit' => null]],
    [20, 1, 'absatz', 'relation', ['mode' => 'embed', 'containers' => '["2"]', 'targetField' => 33, 'inherit' => 1]],
    [31, 2, 'title', 'text'], [32, 2, 'bild', 'upload'], [36, 2, 'bthumb', 'thumbnail', $thumbnail(32, 15)],
    [33, 2, 'eltern', 'relation', ['mode' => 'lookup', 'containers' => '["1"]', 'targetField' => 20, 'edit' => null]],
    [34, 2, 'workflow', 'select'], [35, 2, 'onlinedate', 'date'],
    [37, 2, 'url', 'text'], [41, 3, 'title', 'text'], [44, 3, 'url', 'text'],
    [42, 3, 'zu_a', 'relation', ['mode' => 'lookup', 'containers' => '["1"]', 'targetField' => 10]],
    [43, 3, 'zu_b', 'relation', ['mode' => 'lookup', 'containers' => '["1"]', 'targetField' => 11]],
] as $field ) {
    [$id, $containerId, $name, $type] = $field;
    tInsert($pdo, 'fields', ( $field[4] ?? [] ) + ['id' => $id, 'clientId' => 1, 'containerId' => $containerId, 'fieldname' => $name, 'type' => $type, 'keepRatio' => 1, 'quality' => 80, 'upscale' => 1, 'edit' => 1, 'view' => 1]);
}
foreach( [[101, 3, 'Ziel 1'], [102, 3, 'Ziel 2'], [103, 3, 'Ziel 3'], [104, 1, 'Eltern']] as [$id, $containerId, $title] ) {
    tInsert($pdo, 'posts', ['id' => $id, 'clientId' => 1, 'containerId' => $containerId, 'title' => $title, 'url' => "p$id", 'depth' => 1, 'workflow' => 'active']);
}
$pdo->exec('ALTER TABLE `cube_posts` AUTO_INCREMENT = 200');

$images = [];
foreach( ['gross' => [60, 40], 'breit' => [80, 30], 'quadrat' => [50, 50], 'hoch' => [33, 44]] as $name => [$width, $height] ) {
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, imagecolorallocate($image, $width, 90, 20));
    imagepng($image, $images[$name] = T_WORK ."$name.png");
}
file_put_contents($images['kaputt'] = T_WORK .'kaputt.png', "\x89PNG\r\n\x1a\nkaputt");

/* Aufruf und Momentaufnahme */

foreach( ['T_WORK' => T_WORK, 'T_DB' => T_DB, 'T_DBHOST' => T_DBHOST, 'T_DBUSER' => T_DBUSER, 'T_DBPASSWORD' => T_DBPASSWORD] as $name => $value ) {
    putenv("$name=$value");
}
$curl = curl_init(tServer(__DIR__, [], __DIR__ .'/save_endpoint.php'));

$call = function(?int $id, array $content, array $files, array $fault = []) use ( $curl, $images, $strict ): array
{
    $post = ['id' => (string)$id, 'content' => json_encode($content)] + $fault + ( $strict ? ['strict' => 1] : [] );
    foreach( $files as $name => [$image, $filename] ) {
        // Aus dem Speicher statt als CURLFile: curl hielte die Dateien offen, der Testordner ließe sich nicht löschen
        $post[$name] = new CURLStringFile(file_get_contents($images[$image]), $filename, 'image/png');
    }
    curl_setopt_array($curl, [CURLOPT_POSTFIELDS => $post, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60]);
    $body = (string)curl_exec($curl);
    return json_decode($body, true) ?? ['result' => 'KEINE ANTWORT', 'exception' => substr($body, 0, 300), 'failed' => null, 'open' => false];
};

$mediaFiles = function() use ( $media ): array
{
    $files = [];
    foreach( new RecursiveIteratorIterator(new RecursiveDirectoryIterator($media, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $file ) {
        $files[str_replace('\\', '/', substr($file->getPathname(), strlen($media) + 1))] = $file->isFile() ? md5_file($file->getPathname()) : 'Ordner';
    }
    ksort($files);
    return $files;
};
$snapshot = function() use ( $pdo, $mediaFiles ): array
{
    $lines = [];
    foreach( ['posts', 'content', 'relation'] as $table ) {
        foreach( $pdo->query("SELECT * FROM `cube_$table` ORDER BY `id`") as $row ) {
            $lines[] = "$table ". json_encode($row, JSON_UNESCAPED_UNICODE);
        }
    }
    foreach( $mediaFiles() as $path => $hash ) {
        $lines[] = "Datei $path $hash";
    }
    return $lines;
};

/* Schritte: Bezeichnung => [Post-ID, Felder, Dateien] */

// Felder, die ein Schritt nicht nennt, sind leer (wie im Formular)
$post = fn(string $title, array $fields = []) => $fields + [
    1 => ['content' => $title], 2 => ['content' => strtolower($title)], 3 => ['content' => "Text $title"],
    5 => ['content' => '["active"]'], 6 => ['content' => ['date' => '2026-01-02', 'time' => '10:00:00']],
    7 => ['content' => [104 => 'x']], 8 => [], 10 => [], 11 => [], 12 => [], 20 => [],
];
$paragraph = fn(string $title, array $file = []) => [31 => ['content' => $title], 32 => $file, 34 => ['content' => '["draft"]'], 35 => ['content' => null]];
$targets = fn(int ...$ids) => ['content' => array_fill_keys($ids, 'x')];
$changed = [7 => ['content' => null], 10 => $targets(102, 103), 11 => $targets(101, 102), 12 => $targets(102)];

$addThumbnail = fn() => tInsert($pdo, 'fields', $thumbnail(8, 12) + ['id' => 15, 'clientId' => 1, 'containerId' => 1, 'fieldname' => 'thumb3', 'type' => 'thumbnail', 'keepRatio' => 1, 'quality' => 80, 'upscale' => 1, 'view' => 1]);

$steps = [
    'Neu mit allem' => fn($id, $p) => [null, ['new-1' => $post('A', [
        8 => ['file' => 'f1'], 10 => $targets(101, 102), 11 => $targets(103), 12 => $targets(101, 103),
        20 => ['content' => ['new-7' => $paragraph('Absatz 1', ['file' => 'f2']), 'new-8' => $paragraph('Absatz 2')]],
    ])], ['f1' => ['gross', 'Foto.png'], 'f2' => ['breit', 'Klein.png']]],

    'Alles ändern' => fn($id, $p) => [$id, [$id => $post('B', [
        8 => ['file' => 'f1'],
        20 => ['content' => ['new-9' => $paragraph('Absatz 3', ['file' => 'f2']), $p['Absatz 2'] => $paragraph('Absatz 2', ['file' => 'f3'])]],
    ] + $changed)], ['f1' => ['quadrat', 'Neu.png'], 'f2' => ['hoch', 'Drei.png'], 'f3' => ['gross', 'Zwei.png']]],

    // Vorher kommt ein drittes Vorschaubild-Feld dazu: Es entsteht erst beim Neuerzeugen zum vorhandenen Bild
    'Dateien umbenennen' => fn($id, $p) => [$addThumbnail() ? $id : null, [$id => $post('B', [
        8 => ['rename' => 'umbenannt', 'newPath' => 1, 'rebuild' => 1, 'focus' => '10/20'],
        20 => ['content' => [$p['Absatz 2'] => $paragraph('Absatz 2', ['rename' => 'nurname']), $p['Absatz 3'] => $paragraph('Absatz 3', ['rebuild' => 1])]],
    ] + $changed)], []],

    'Auf gleichen Namen umbenennen' => fn($id, $p) => [$id, [$id => $post('B', [
        8 => ['rename' => 'UMBENANNT'],
        20 => ['content' => [$p['Absatz 2'] => $paragraph('Absatz 2', ['rebuild' => 1, 'focus' => '5/5']), $p['Absatz 3'] => $paragraph('Absatz 3')]],
    ] + $changed)], []],

    'Dateien löschen' => fn($id, $p) => [$id, [$id => $post('C', [
        8 => ['delete' => 1], 10 => $targets(103),
        20 => ['content' => [$p['Absatz 3'] => $paragraph('Absatz 3', ['delete' => 1]), $p['Absatz 2'] => $paragraph('Absatz 2')]],
    ])], []],

    'Alles leeren' => fn($id, $p) => [$id, [$id => $post('C')], []],

    'Neu mit kaputtem Bild' => fn($id, $p) => [null, ['new-1' => $post('K', [8 => ['file' => 'f1']])], ['f1' => ['kaputt', 'kaputt.png']]],
];

// Erwartung nach dem erfolgreichen Speichern: Verknüpfungen (rel_a, rel_b), Absätze, Dateien ohne/mit Vorschaubildern
$expected = [
    'Neu mit allem'                => [[101, 102], [103], ['Absatz 1', 'Absatz 2'], ['foto.png', 'klein.png'], 3],
    'Alles ändern'                 => [[102, 103], [101, 102], ['Absatz 2', 'Absatz 3'], ['drei.png', 'neu.png', 'zwei.png'], 4],
    'Dateien umbenennen'           => [[102, 103], [101, 102], ['Absatz 2', 'Absatz 3'], ['drei.png', 'nurname.png', 'umbenannt.png'], 5],
    'Auf gleichen Namen umbenennen' => [[102, 103], [101, 102], ['Absatz 2', 'Absatz 3'], ['drei.png', 'nurname.png', 'umbenannt.png'], 5],
    'Dateien löschen'              => [[103], [], ['Absatz 2', 'Absatz 3'], ['nurname.png'], 1],
    'Alles leeren'                 => [[], [], [], [], 0],
    'Neu mit kaputtem Bild'        => [[], [], [], ['kaputt.png'], 0],
];

/* Ablauf */

$column = fn(string $sql) => $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);
$id = null;

foreach( $steps as $label => $step )
{
    $paragraphs = $pdo->query('SELECT `title`, `id` FROM `cube_posts` WHERE `containerId` = 2')->fetchAll(PDO::FETCH_KEY_PAIR);
    [$postId, $content, $files] = $step($id, $paragraphs);

    // Fehler beim Festschreiben, danach bei jedem einzelnen Schreibbefehl. Der letzte Durchlauf löst keinen Fehler
    // mehr aus und ist damit das erfolgreiche Speichern.
    $before = $snapshot();
    $wrong = [];
    for( $number = 0; $number < 400; $number++ )
    {
        $fault = $number === 0 ? ['failCommit' => 1] : ['failAt' => $number];
        $result = $call($postId, $content, $files, $fault);
        if( is_null($result['failed']) ) {
            break;
        }
        $after = $snapshot();
        $temp = glob(T_WORK .'tmp/cbu*');
        if( $result['result'] !== false || $result['open'] || $after !== $before || $temp ) {
            $wrong[] = $fault + $result + ['neu' => array_slice(array_diff($after, $before), 0, 2), 'fehlt' => array_slice(array_diff($before, $after), 0, 2), 'temp' => count($temp)];
            $before = $after;
        }
    }
    tCheck("$label: ". ( $number ) .' Fehler ausgelöst, nie etwas gespeichert', $number > 5 && !$wrong, [count($wrong), $wrong[0] ?? null]);

    if( !is_numeric($result['result']) ) {
        tCheck("$label: gespeichert", false, $result);
        break;
    }
    $id = (int)$result['result'];

    [$relA, $relB, $children, $originals, $thumbnails] = $expected[$label];
    $relation = fn(int $fieldId) => array_map('intval', $column("SELECT `targetId` FROM `cube_relation` WHERE `postId` = $id AND `fieldId` = $fieldId ORDER BY `targetId`"));
    tCheck("$label: Verknüpfungen richtig und nicht doppelt", $relation(10) === $relA && $relation(11) === $relB, [$relation(10), $relation(11)]);

    $titles = $column("SELECT p.`title` FROM `cube_relation` r JOIN `cube_posts` p ON p.`id` = r.`targetId` WHERE r.`postId` = $id AND r.`fieldId` = 20 ORDER BY p.`title`");
    $all = $column('SELECT `title` FROM `cube_posts` WHERE `containerId` = 2 ORDER BY `title`');
    tCheck("$label: Absätze gespeichert, entfernte gelöscht", $titles === $children && $all === $children, [$titles, $all]);
    tCheck("$label: Absätze erben Status und Onlinedatum", !$column("SELECT `title` FROM `cube_posts` WHERE `containerId` = 2 AND NOT ( `workflow` <=> 'active' AND `online` <=> '2026-01-02 10:00:00' )"));

    $wrong = $pdo->query('SELECT c.`postId`, f.`fieldname` AS `soll`, c.`fieldname` AS `ist` FROM `cube_content` c JOIN `cube_fields` f ON f.`id` = c.`fieldId` WHERE NOT ( c.`fieldname` <=> f.`fieldname` AND c.`type` <=> f.`type` )')->fetchAll();
    tCheck("$label: jeder Wert steht unter dem Namen seines Feldes", !$wrong, $wrong);

    // Jede Datei gehört zu einem Feld und jedes Feld hat seine Datei
    $found = array_keys(array_filter($mediaFiles(), fn($hash) => $hash !== 'Ordner'));
    $stored = $column("SELECT `content` FROM `cube_content` WHERE `type` IN ('upload', 'thumbnail') AND `content` IS NOT NULL");
    sort($found);
    sort($stored);
    tCheck("$label: Dateien und Datenbank passen zusammen", $found === $stored, ['Dateien' => $found, 'Datenbank' => $stored]);

    $uploads = array_map('basename', $column("SELECT `content` FROM `cube_content` WHERE `type` = 'upload' AND `content` IS NOT NULL"));
    sort($uploads);
    tCheck("$label: ". count($originals) ." Dateien, $thumbnails Vorschaubilder", $uploads === $originals && count($stored) - count($uploads) === $thumbnails, $stored);
}

tCheck('Beiträge und Index vollständig', $column('SELECT `title` FROM `cube_posts` WHERE `containerId` = 1 ORDER BY `id`') === ['Eltern', 'C', 'K'] && $column('SELECT `content` FROM `cube_content` WHERE `fieldId` = 4 ORDER BY `postId`') === ['C Text C', 'K Text K']);

// Viele Verknüpfungen und Absätze: Reste ihrer Abfragen dürfen das Speichern des neuen Beitrags nicht stören
for( $i = 1; $i <= 20; $i++ ) {
    tInsert($pdo, 'posts', ['id' => 9000 + $i, 'clientId' => 1, 'containerId' => 3, 'title' => "Viele $i", 'url' => "viele$i", 'depth' => 1, 'workflow' => 'active']);
    $many["new-$i"] = $paragraph("Viele $i");
}
foreach( ['Verknüpfungen' => [10 => $targets(...range(9001, 9020))], 'Absätzen' => [20 => ['content' => $many]]] as $label => $fields ) {
    $result = $call(null, ['new-1' => $post("Viele $label", $fields)], []);
    $count = $column('SELECT COUNT(*) FROM `cube_relation` WHERE `fieldId` = '. key($fields) .' AND `postId` = '. (int)$result['result']);
    tCheck("Neuer Beitrag mit 20 $label", $result['result'] !== false && $count == [20], [$result, $count]);
}

// Medium mit zweitem Upload-Feld: Größe und Abmessungen des Beitrags gehören immer zum Feld „file“
tInsert($pdo, 'fields', ['id' => 17, 'clientId' => 1, 'containerId' => 1, 'fieldname' => 'zweite', 'type' => 'upload', 'edit' => 1, 'view' => 1]);
$pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = 1')->execute([$structure([1, 2, 8, 17])]);
$size = fn($id) => $pdo->query('SELECT `width`, `height`, `filesize` FROM `cube_posts` WHERE `id` = '. (int)$id)->fetch(PDO::FETCH_NUM);
$medium = fn(array $file, array $second) => [1 => ['content' => 'Medium'], 2 => ['content' => 'medium'], 8 => $file, 17 => $second];
$media = ['zone' => 'media'];
$first = [60, 40, filesize($images['gross'])];
$id = $call(null, ['new-1' => $medium(['file' => 'f1'], ['file' => 'f2'])], ['f1' => ['gross', 'a.png'], 'f2' => ['hoch', 'b.png']], $media)['result'];
tCheck('Medium neu: Größe und Abmessungen von „file“', $size($id) == $first, [$id, $size($id)]);
$call($id, [$id => $medium([], ['file' => 'f2'])], ['f2' => ['breit', 'c.png']], $media);
tCheck('Medium: Datei nur im zweiten Feld ändert sie nicht', $size($id) == $first, $size($id));
$call($id, [$id => $medium(['file' => 'f1'], [])], ['f1' => ['quadrat', 'd.png']], $media);
tCheck('Medium: neue Datei in „file“ ändert sie', $size($id) == [50, 50, filesize($images['quadrat'])], $size($id));

// Vorschaubild neu erzeugen, nachdem sich die Maße des Felds geändert haben: gleicher Pfad, neue Angaben
$preview = fn() => $pdo->query('SELECT `content`, `width`, `height`, `filesize` FROM `cube_content` WHERE `fieldId` = 9 AND `postId` = '. (int)$id)->fetch(PDO::FETCH_NUM);
$before = $preview();
$pdo->exec('UPDATE `cube_fields` SET `width` = 30, `height` = 30 WHERE `id` = 9');
$call($id, [$id => $medium(['rebuild' => 1], [])], [], $media);
$after = $preview();
clearstatcache();
tCheck('Vorschaubild mit anderen Maßen neu erzeugt: Angaben passen zur Datei', $before[1] == 20 && $after == [$before[0], 30, 30, filesize(T_WORK .'media/'. $after[0])], [$before, $after]);

// Nur lesbares Feld mit Regel: Gespeichert wird es nur, wenn die Regel lief. Dann schickt cbValidatePost() das Feld mit.
tInsert($pdo, 'fields', ['id' => 18, 'clientId' => 1, 'containerId' => 1, 'fieldname' => 'fest', 'type' => 'text', 'edit' => 1, 'view' => 1, 'readonly' => 1]);
$pdo->prepare('UPDATE `cube_content_container` SET `structure` = ? WHERE `id` = 1')->execute([$structure([1, 2, 18])]);
tInsert($pdo, 'content', ['clientId' => 1, 'containerId' => 1, 'postId' => $id, 'fieldId' => 18, 'fieldname' => 'fest', 'type' => 'text', 'content' => 'bisher']);
$ruleId = tInsert($pdo, 'rule', ['clientId' => 1, 'name' => 'Regel', 'function' => 'regel', 'status' => 'active']);
tInsert($pdo, 'content_container_rules', ['clientId' => 1, 'containerId' => 1, 'fieldId' => 18, 'ruleId' => $ruleId, 'status' => 'active', 'mode' => 'always', 'apply' => 'hidden', 'order' => 1]);
$fixed = fn() => $column('SELECT `content` FROM `cube_content` WHERE `fieldId` = 18 AND `postId` = '. (int)$id);
$text = [1 => ['content' => 'Medium'], 2 => ['content' => 'medium']];
$result = $call($id, [$id => $text], []);
tCheck('Nur lesbares Feld, Regel lief nicht: Wert bleibt', $result['result'] == $id && $fixed() === ['bisher'], [$result, $fixed()]);
$pdo->exec("UPDATE `cube_content_container_rules` SET `apply` = 'visible'");
$result = $call($id, [$id => $text + [18 => ['content' => 'aus der Regel']]], []);
tCheck('Nur lesbares Feld, Regel lief: Wert gespeichert', $result['result'] == $id && $fixed() === ['aus der Regel'], [$result, $fixed()]);

$log = tLog('/TESTFEHLER|kaputt|imagecreatefrompng/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', $log));
tDone();
