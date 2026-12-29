<?php

/* Vorschaubilder: Maße, Ausschnitt, Wasserzeichen, Dateiformat und Ablage, mit thumbnails.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\thumbnails.php neu
// schreibt thumbnails.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.
//
// Jedes Bild erscheint als kleine Karte aus Buchstaben. Das Ausgangsbild hat vier Viertel (R)ot, (G)rün, (B)lau und
// (Y) Gelb, das Wasserzeichen ist (M)agenta mit einem Streifen (C)yan links. (K) = Schwarz, (W) = Weiß, (?) = Mischfarbe.
// Geprüft wird mit GD. Ist auf dem Server Imagick geladen, nimmt cbCreateThumbnail() dieses.

include __DIR__ .'/contentsetup.php';

if( extension_loaded('imagick') ) {
    echo "Übersprungen: Die Bilder in thumbnails.txt stammen von GD, hier ist Imagick geladen\n";
    tDone();
}

foreach( ['cbTransaction', 'cbCleanString', 'cbPostSaveThumbnail'] as $function ) {
    include_once C_BACKEND_PATH ."function/function.$function.php";
}

/* Ausgangsbilder und Wasserzeichen */

const COLORS = ['R' => [255, 0, 0], 'G' => [0, 200, 0], 'B' => [0, 0, 255], 'Y' => [255, 255, 0], 'M' => [255, 0, 255], 'C' => [0, 255, 255], 'K' => [0, 0, 0], 'W' => [255, 255, 255]];

$image = function(string $name, int $width, int $height, string $format = 'png', bool $isTransparent = false): string
{
    $image = imagecreatetruecolor($width, $height);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    foreach( ['R', 'G', 'B', 'Y'] as $i => $color ) {
        $fill = $isTransparent && $color === 'G' ? imagecolorallocatealpha($image, 0, 0, 0, 127) : imagecolorallocate($image, ...COLORS[$color]);
        $x = $i % 2 * intdiv($width, 2);
        $y = intdiv($i, 2) * intdiv($height, 2);
        imagefilledrectangle($image, $x, $y, $i % 2 ? $width - 1 : $x + intdiv($width, 2) - 1, $i > 1 ? $height - 1 : $y + intdiv($height, 2) - 1, $fill);
    }
    ( "image$format" )($image, C_MEDIA_PATH ."1/$name", ...( ['jpeg' => [95], 'webp' => [95]][$format] ?? [] ));
    return "1/$name";
};
$wide = $image('quer.png', 80, 40);
$high = $image('hoch.png', 40, 80);
$square = $image('quadrat.png', 60, 60);
$banner = $image('banner.png', 120, 40);
$tower = $image('turm.png', 30, 100);
$clear = $image('durchsichtig.png', 80, 40, 'png', true);
$formats = ['png' => $wide, 'jpg' => $image('foto.jpg', 80, 40, 'jpeg'), 'gif' => $image('bild.gif', 80, 40, 'gif'), 'webp' => $image('neu.webp', 80, 40, 'webp')];

foreach( ['png', 'gif', 'jpeg'] as $format ) {
    $mark = imagecreatetruecolor(12, 6);
    imagefill($mark, 0, 0, imagecolorallocate($mark, ...COLORS['M']));
    imagefilledrectangle($mark, 0, 0, 3, 5, imagecolorallocate($mark, ...COLORS['C']));
    ( "image$format" )($mark, C_MEDIA_PATH ."1/marke.$format");
}

/* Hilfen */

$map = function(string $path): string
{
    $image = imagecreatefromstring(file_get_contents($path));
    [$width, $height] = [imagesx($image), imagesy($image)];
    $step = max(1, $width / 40, $height / 20);
    $map = '';
    for( $y = $step / 2; $y < $height; $y += $step * 2 )
    {
        $map .= '    ';
        for( $x = $step / 2; $x < $width; $x += $step )
        {
            $pixel = imagecolorsforindex($image, imagecolorat($image, (int)$x, (int)$y));
            $letter = $pixel['alpha'] > 100 ? '.' : '?';
            foreach( COLORS as $key => [$r, $g, $b] ) {
                if( $letter === '?' && abs($r - $pixel['red']) + abs($g - $pixel['green']) + abs($b - $pixel['blue']) < 120 ) {
                    $letter = $key;
                }
            }
            $map .= $letter;
        }
        $map = rtrim($map) ."\n";
    }
    return $map;
};
// Zufällige Ordnernamen stehen nicht im Vergleich
$mask = fn(string $text) => preg_replace('~/[0-9a-f]{10}(?=/|$)~m', '/ZUFALL', $text);
$files = function() use ( $mask ): string {
    $list = [];
    $base = strlen(C_MEDIA_PATH);
    foreach( is_dir(C_MEDIA_PATH .'1/7') ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator(C_MEDIA_PATH .'1/7', FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) : [] as $file ) {
        if( $file->isFile() || !glob($file->getPathname() .'/*') ) {
            $list[] = $mask(strtr(substr($file->getPathname(), $base), '\\', '/')) . ( $file->isFile() ? '' : '/ (leer)' );
        }
    }
    sort($list);
    return implode(', ', $list) ?: '-';
};

$default = ['fieldname' => 'bild', 'mode' => 'scale', 'keepratio' => 1, 'upscale' => null, 'width' => 40, 'height' => 40, 'filetype' => 'png', 'background' => '#FFFFFF', 'quality' => 90, 'currentPath' => null];
$cases = [];
$case = function(string $name, string $source, array $settings = [], array $watermark = [], ?string $focus = null, ?int $newPath = null, bool $withMap = true, ?callable $before = null) use ( &$cases, &$messages, $pdo, $admin, $default, $map, $mask, $files ): void
{
    tRemove(C_MEDIA_PATH .'1/7');
    $pdo->exec('DELETE FROM `cube_fields` WHERE `id` = 200');
    tInsert($pdo, 'fields', ['id' => 200, 'clientId' => 1, 'containerId' => 1, 'type' => 'thumbnail', 'fieldname' => 'bild', 'label' => 'Bild'] + ( $watermark ? $watermark + ['watermark' => 1, 'watermarkFile' => '1/marke.png', 'watermarkX' => 'center', 'watermarkY' => 'middle'] : [] ));
    file_put_contents(T_WORK .'php.log', '');
    $messages = [];

    if( $before ) {
        $settings += ['currentPath' => $before()];
    }

    $path = C_MEDIA_PATH . $source;
    $result = cbPostSaveThumbnail($pdo, $admin, 200, $settings + $default, pathinfo($path), getimagesize($path), 7, $focus, $newPath);

    if( $result ) {
        $file = C_MEDIA_PATH . $result['path'];
        $text = $mask($result['path']) ." | {$result['width']} x {$result['height']} | ". getimagesize($file)['mime'] . ( $result['filesize'] > 0 ? '' : ' | leer' ) ."\n". ( $withMap ? $map($file) : '' );
    }
    $cases[$name] = $mask(tFieldHtml(( $result ? $text : "kein Bild\n" ) .'Dateien: '. $files() ."\n"));
};

/* 1. Skalieren */

foreach( ['quer' => $wide, 'hoch' => $high, 'quadrat' => $square, 'turm' => $tower] as $name => $source ) {
    $case("Skalieren in 40 x 40: $name", $source);
    $case("Skalieren in 40 x 20: $name", $source, ['height' => 20]);
    $case("Skalieren auf Breite 20: $name", $source, ['width' => 20, 'height' => null]);
    $case("Skalieren auf Höhe 20: $name", $source, ['width' => null, 'height' => 20]);
    $case("Skalieren in 100 x 100, kleiner als das Feld: $name", $source, ['width' => 100, 'height' => 100]);
    $case("Skalieren in 100 x 100 mit Vergrößern: $name", $source, ['width' => 100, 'height' => 100, 'upscale' => 1]);
}
$case('Skalieren, sehr schmal: mindestens 1 Pixel', $tower, ['width' => 1, 'height' => 1]);
$case('Feste Maße', $wide, ['keepratio' => null, 'width' => 30, 'height' => 30]);
$case('Feste Maße, größer als das Bild', $wide, ['keepratio' => null, 'width' => 100, 'height' => 20]);
$case('Feste Maße mit Vergrößern', $wide, ['keepratio' => null, 'width' => 100, 'height' => 100, 'upscale' => 1]);
$case('Feste Maße ohne Höhe', $wide, ['keepratio' => null, 'width' => 30, 'height' => null]);
$case('Feste Maße ohne Breite', $wide, ['keepratio' => null, 'width' => null, 'height' => 30]);

/* 2. Beschneiden */

foreach( ['quer' => $wide, 'hoch' => $high, 'quadrat' => $square, 'banner' => $banner, 'turm' => $tower] as $name => $source ) {
    $case("Beschneiden auf 20 x 20: $name", $source, ['mode' => 'crop', 'width' => 20, 'height' => 20]);
    $case("Beschneiden auf 30 x 10: $name", $source, ['mode' => 'crop', 'width' => 30, 'height' => 10]);
    $case("Beschneiden auf 200 x 100, kleiner als das Feld: $name", $source, ['mode' => 'crop', 'width' => 200, 'height' => 100]);
    $case("Beschneiden auf 200 x 100 mit Vergrößern: $name", $source, ['mode' => 'crop', 'width' => 200, 'height' => 100, 'upscale' => 1]);
}
foreach( ['0/0', '20/50', '75/25', '100/100', '33.5/66.6'] as $focus ) {
    $case("Beschneiden mit Fokus $focus: quer", $wide, ['mode' => 'crop', 'width' => 20, 'height' => 20], [], $focus);
    $case("Beschneiden mit Fokus $focus: hoch", $high, ['mode' => 'crop', 'width' => 20, 'height' => 20], [], $focus);
}
$case('Beschneiden ohne Höhe', $wide, ['mode' => 'crop', 'width' => 20, 'height' => null]);
$case('Beschneiden ohne Breite', $wide, ['mode' => 'crop', 'width' => null, 'height' => 20]);
$case('Beschneiden, kleineres Foto im Format 3:2', $image('drei-zwei.png', 90, 60), ['mode' => 'crop', 'width' => 240, 'height' => 154]);
$case('Beschneiden auf einen Streifen', $wide, ['mode' => 'crop', 'width' => 60, 'height' => 1, 'upscale' => 1]);

foreach( ['quer' => $wide, 'hoch' => $high, 'quadrat' => $square, 'turm' => $tower] as $name => $source ) {
    $case("Ausfüllen auf 40 x 40: $name", $source, ['mode' => 'fill']);
    $case("Ausfüllen auf 120 x 60, kleiner als das Feld: $name", $source, ['mode' => 'fill', 'width' => 120, 'height' => 60]);
    $case("Ausfüllen auf 120 x 120 mit Vergrößern: $name", $source, ['mode' => 'fill', 'width' => 120, 'height' => 120, 'upscale' => 1]);
}
$case('Ausfüllen mit Cyan, JPG', $wide, ['mode' => 'fill', 'background' => '#00FFFF', 'filetype' => 'jpg']);
$case('Ausfüllen ohne Hintergrundfarbe', $wide, ['mode' => 'fill', 'background' => null]);
$case('Ausfüllen mit durchsichtigem Bild', $clear, ['mode' => 'fill']);
$case('Ausfüllen ohne Höhe', $wide, ['mode' => 'fill', 'height' => null]);
$case('Ausfüllen mit Wasserzeichen unten rechts', $wide, ['mode' => 'fill'], ['watermarkX' => 'right', 'watermarkY' => 'bottom', 'watermarkPadding' => 2]);
$case('Unbekannte Art', $wide, ['mode' => 'gibtesnicht']);

/* 3. Formate, Qualität und Hintergrund */

foreach( $formats as $from => $source ) {
    foreach( ['gif', 'jpg', 'png', 'webp', '0'] as $to ) {
        $case("Format $from nach ". ( $to ?: 'Original' ), $source, ['filetype' => $to]);
        $case("Format $from nach ". ( $to ?: 'Original' ) .', beschnitten', $source, ['filetype' => $to, 'mode' => 'crop', 'height' => 20], withMap: false);
    }
}
copy(C_MEDIA_PATH . $formats['jpg'], C_MEDIA_PATH .'1/gross.JPEG');
$case('Endung JPEG, Format des Originals', '1/gross.JPEG', ['filetype' => '0']);
copy(C_MEDIA_PATH . $wide, C_MEDIA_PATH .'1/falsch.jpg');
$case('PNG mit der Endung jpg, Format des Originals', '1/falsch.jpg', ['filetype' => '0']);
$case('Durchsichtiges Bild auf Weiß', $clear);
$case('Durchsichtiges Bild auf Cyan', $clear, ['background' => '#00FFFF']);
$case('Durchsichtiges Bild auf Weiß, beschnitten', $clear, ['mode' => 'crop', 'height' => 20]);
$case('Durchsichtiges Bild ohne Hintergrund', $clear, ['background' => null]);
$case('Ohne Qualität', $wide, ['filetype' => 'jpg', 'quality' => null]);

$bitmap = imagecreatetruecolor(20, 20);
imagebmp($bitmap, C_MEDIA_PATH .'1/bitmap.bmp');
$case('Format, das nicht unterstützt wird', '1/bitmap.bmp');
file_put_contents(C_MEDIA_PATH .'1/kaputt.png', substr(file_get_contents(C_MEDIA_PATH . $wide), 0, 60));
$case('Beschädigtes Bild', '1/kaputt.png');

/* 4. Wasserzeichen */

foreach( ['left', 'center', 'right'] as $x ) {
    foreach( ['top', 'middle', 'bottom'] as $y ) {
        $case("Wasserzeichen $x $y", $wide, [], ['watermarkX' => $x, 'watermarkY' => $y]);
        $case("Wasserzeichen $x $y mit Abstand", $wide, [], ['watermarkX' => $x, 'watermarkY' => $y, 'watermarkPadding' => 3]);
    }
}
foreach( [['percent', 50, null], ['percent', 100, 2], ['percent', 25, 4], ['percent', 100, 10], ['percent', 100, 30], ['px', 6, null], ['px', 20, 2], ['px', 100, null], ['px', 6, 10], ['px', 6, 30]] as [$unit, $max, $padding] ) {
    foreach( ['quer' => $wide, 'hoch' => $high] as $name => $source ) {
        $case("Wasserzeichen höchstens $max $unit, Abstand ". (int)$padding .": $name", $source, [], ['watermarkDimensionMax' => $max, 'watermarkDimensionMaxUnit' => $unit, 'watermarkPadding' => $padding]);
    }
}
$case('Wasserzeichen beim Beschneiden', $wide, ['mode' => 'crop', 'height' => 30], ['watermarkX' => 'right', 'watermarkY' => 'top', 'watermarkPadding' => 2]);
foreach( ['gif', 'jpeg'] as $format ) {
    $case("Wasserzeichen als $format", $wide, [], ['watermarkFile' => "1/marke.$format"]);
}
$case('Wasserzeichen: Datei fehlt', $wide, [], ['watermarkFile' => '1/weg.png']);
$case('Wasserzeichen: keine Datei angegeben', $wide, [], ['watermarkFile' => null]);
$case('Wasserzeichen ausgeschaltet', $wide, [], ['watermark' => null]);
$case('Wasserzeichen: Datei ist kein Bild', $wide, [], ['watermarkFile' => '1/text.txt']);
tBroken('fields', function() use ( $pdo, $admin, $default, $wide, &$cases, &$messages, $mask ) {
    file_put_contents(T_WORK .'php.log', '');
    $messages = [];
    $path = C_MEDIA_PATH . $wide;
    $result = cbPostSaveThumbnail($pdo, $admin, 200, $default, pathinfo($path), getimagesize($path), 7, null, null);
    $cases['Datenbankfehler'] = $mask(tFieldHtml(( $result ? "Bild {$result['width']} x {$result['height']}" : 'kein Bild' ) ."\n"));
});

/* 5. Ablage: bisheriges Vorschaubild, Name, neuer Pfad */

$old = function(string $path) use ( $wide ): callable {
    return function() use ( $path, $wide ): string {
        mkdir(dirname(C_MEDIA_PATH . $path), 0777, true);
        copy(C_MEDIA_PATH . $wide, C_MEDIA_PATH . $path);
        return $path;
    };
};
copy(C_MEDIA_PATH . $wide, C_MEDIA_PATH .'1/Größe & Ähnliches_1.png');
$case('Ablage: Name wird bereinigt', '1/Größe & Ähnliches_1.png', withMap: false);
$case('Ablage: vorhandenes Bild wird ersetzt', $wide, before: $old('1/7/200/alt/quer.png'), withMap: false);
$case('Ablage: anderer Dateiname', $wide, before: $old('1/7/200/alt/frueher.png'), withMap: false);
$case('Ablage: anderes Format', $wide, ['filetype' => 'jpg'], before: $old('1/7/200/alt/quer.png'), withMap: false);
$case('Ablage: vorhandenes Bild mit bereinigtem Namen', '1/Größe & Ähnliches_1.png', before: $old('1/7/200/alt/groesse-aehnliches-1.png'), withMap: false);
$case('Ablage: beschädigtes Bild lässt das vorhandene stehen', '1/kaputt.png', before: $old('1/7/200/alt/frueher.png'), withMap: false);
$case('Ablage: vorhandenes Bild fehlt, leerer Ordner', $wide, before: function(): string {
    mkdir(C_MEDIA_PATH .'1/7/200/alt', 0777, true);
    return '1/7/200/alt/quer.png';
}, withMap: false);
$case('Ablage: neuer Pfad', $wide, newPath: 1, withMap: false);
$case('Ablage: neuer Pfad statt vorhandenem Bild', $wide, before: $old('1/7/200/alt/quer.png'), newPath: 1, withMap: false);
$case('Ablage: neuer Pfad, andere Datei im Ordner', $wide, before: function() use ( $old ): string {
    $path = $old('1/7/200/alt/quer.png')();
    file_put_contents(C_MEDIA_PATH .'1/7/200/alt/rest.txt', 'x');
    return $path;
}, newPath: 1, withMap: false);

// Scheitert das Speichern des Beitrags, bleibt das bisherige Bild
$path = $old('1/7/200/alt/quer.png');
foreach( ['gleicher Pfad' => null, 'neuer Pfad' => 1] as $name => $newPath )
{
    tRemove(C_MEDIA_PATH .'1/7');
    $current = $path();
    $hash = md5_file(C_MEDIA_PATH . $current);
    try {
        cbTransaction($pdo, function() use ( $pdo, $admin, $default, $wide, $current, $newPath ): void {
            $file = C_MEDIA_PATH . $wide;
            cbPostSaveThumbnail($pdo, $admin, 200, ['currentPath' => $current] + $default, pathinfo($file), getimagesize($file), 7, null, $newPath);
            throw new RuntimeException('Abbruch');
        });
    } catch( RuntimeException ) {}
    $cases["Ablage: Abbruch beim Speichern, $name"] = 'Dateien: '. $files() .' | '. ( is_file(C_MEDIA_PATH . $current) && md5_file(C_MEDIA_PATH . $current) === $hash ? 'bisheriges Bild unverändert' : 'BISHERIGES BILD VERLOREN' );
}

// Wortlaut, Anzahl und Zeilenumbrüche der Meldungen von libpng hängen vom Server ab
$cases = preg_replace('/(?:PHP: [^\n]*gd-png[^\n]*\n+)+/', "PHP: Meldung von libpng\n", $cases);

// Farben an Kanten rechnet jede GD-Version etwas anders: "?" (keine der Farben) und eine Farbe gelten dort als gleich
tCompareCases($cases, function(string $is, string $should): string {
    $lines = explode("\n", $is);
    $expected = explode("\n", $should);
    foreach( $lines as $y => $line )
    {
        if( !str_starts_with($line, '    ') || strlen($line) !== strlen($expected[$y] ?? '') ) {
            continue;
        }
        for( $x = 4; $x < strlen($line); $x++ )
        {
            $letter = $expected[$y][$x];
            $around = [$expected[$y - 1][$x] ?? $letter, $expected[$y + 1][$x] ?? $letter, $expected[$y][$x - 1], $expected[$y][$x + 1] ?? $letter];
            if( $letter === '?' || ( $line[$x] === '?' && array_diff($around, [$letter, ' ']) ) ) {
                $lines[$y][$x] = $letter;
            }
        }
    }
    return implode("\n", $lines);
});
