<?php

/* Kein JavaScript in PHP-Dateien: Es gehört nach admin/js/cb oder admin/js/page. Dazu die Kopfzeile, die anderes im Browser sperrt. */

require __DIR__ .'/lib.php';
require T_ROOT .'admin/src/Http/ContentSecurityPolicy.php';

use Cube\Http\ContentSecurityPolicy;

// PHP-Kommentare entfernen, Zeilen bleiben gleich
$code = fn(string $source) => implode('', array_map(
    fn($token) => is_array($token) ? ( in_array($token[0], [T_COMMENT, T_DOC_COMMENT]) ? str_repeat("\n", substr_count($token[1], "\n")) : $token[1] ) : $token,
    token_get_all($source)
));

// Verstöße einer Datei als "Zeile: Text"
$find = function(string $source, bool $isPhp) use ( $code ): array
{
    // Erlaubt sind Dateien (src) und Blöcke mit einmaligem Wert (nonce)
    $rules = ['~javascript:~i', '~(?<![\w$>:-])on[a-z]{3,}\s*=\s*\\\\?["\'](?!\s*\.)~i'];
    $rules = array_merge($rules, $isPhp ? ['~<script\b(?![^\n]*\b(src|nonce)=)~i'] : ['~\beval\(|\bnew Function\b|\bdocument\.write\(~']);
    $result = [];

    foreach( explode("\n", str_replace("\r\n", "\n", $isPhp ? $code($source) : $source)) as $number => $line ) {
        foreach( $rules as $rule ) {
            if( preg_match($rule, $line) ) {
                $result[] = ( $number + 1 ) .': '. trim($line);
            }
        }
    }

    return $result;
};

/* 1. Die Suche selbst findet, was sie finden soll */

foreach( ['<script>alert(1)</script>', '<script type="module">import "x";</script>', '<a href="javascript:go(1)">', '<a href="javascript:void(0)">', '<a href="javascript:;">', '<p onclick="go()">', "<?php echo '<select onchange=\"go()\">';", "<?php echo \"<img onerror=\\\"go()\\\">\";"] as $bad ) {
    tCheck("Erkannt: $bad", count($find($bad, true)) === 1, $find($bad, true));
}
foreach( ['<script src="a.js"></script>', "<?php // früher: <script>\n", '<a data-action="on">', '<?php $only = "a"; $online = \'b\';'] as $good ) {
    tCheck("Erlaubt: ". trim($good), $find($good, true) === [], $find($good, true));
}

/* 2. Alle Dateien */

$check = function(string $label, array $directories, string $type, int $minimum) use ( $find ): void
{
    $found = [];
    $count = 0;

    foreach( $directories as $directory ) {
        foreach( new RecursiveIteratorIterator(new RecursiveDirectoryIterator(T_ROOT . $directory, FilesystemIterator::SKIP_DOTS)) as $file )
        {
            $path = str_replace('\\', '/', substr($file->getPathname(), strlen(T_ROOT)));

            if( $file->getExtension() !== $type || str_starts_with($path, 'admin/include/phpmailer/') ) {
                continue;
            }

            $count++;
            foreach( $find(file_get_contents($file->getPathname()), $type === 'php') as $line ) {
                $found[] = "$path:$line";
            }
        }
    }

    tCheck("$label: kein JavaScript in PHP und keines aus Text", $found === [] && $count >= $minimum, [$count, $found]);
};

$check('PHP-Dateien', ['admin', 'install'], 'php', 500);
$check('Eigenes JavaScript', ['admin/js/cb', 'admin/js/page'], 'js', 45);

/* 3. Kopfzeile Content-Security-Policy */

$policy = ContentSecurityPolicy::value('https://www.example.test:8080/admin/', 'http://media.example.test/files/');
$rules = [];
foreach( explode('; ', $policy) as $rule ) {
    [$name, $sources] = explode(' ', $rule, 2);
    $rules[$name] = explode(' ', $sources);
}

$nonce = ContentSecurityPolicy::nonce();
tCheck('Einmaliger Wert: bleibt innerhalb eines Aufrufs gleich, 144 Bit', $nonce === ContentSecurityPolicy::nonce() && strlen(base64_decode($nonce, true)) === 18, $nonce);
tCheck('Skripte: nur eigene Dateien und Blöcke mit einmaligem Wert', $rules['script-src'] === ["'self'", 'https://www.example.test:8080', "'nonce-$nonce'"], $rules['script-src']);
tCheck('Gestaltung und Schriften: nur eigene Dateien', !preg_grep('~//~', array_diff([...$rules['style-src'], ...$rules['font-src']], ['https://www.example.test:8080'])), [$rules['style-src'], $rules['font-src']]);
tCheck('Bilder: auch vom Server der Medien', in_array('http://media.example.test', $rules['img-src'], true), $rules['img-src']);
tCheck('Fremde Frames, Plugins, <base> und Formulare zu anderen Servern gesperrt', [$rules['frame-ancestors'], $rules['object-src'], $rules['base-uri'], $rules['form-action']] === [["'self'"], ["'none'"], ["'none'"], ["'self'", 'https://www.example.test:8080']], $rules);
tCheck('Adresse aus der Konfiguration kann keine Regel anfügen', !str_contains(ContentSecurityPolicy::value("https://a.test; script-src *", ''), '*'));

tDone();
