<?php

/* cbTokenizer(): Code einfärben und eingebettete Templates verlinken, mit tokenizer.txt verglichen */

// Nach einer gewollten Änderung: C:\xampp\php\php.exe _dev\tests\tokenizer.php neu
// schreibt tokenizer.txt neu. Danach mit "git diff" prüfen, ob sich nur das Gewollte geändert hat.

include __DIR__ .'/contentsetup.php';
include_once C_BACKEND_PATH .'function/function.cbTokenizer.php';

/* Daten: Ordner 1 sichtbar, 2 ausgeblendet, 3 sichtbar, aber für den Benutzer gesperrt */

foreach( [1 => 'visible', 2 => 'hidden', 3 => 'visible'] as $id => $visibility ) {
    tInsert($pdo, 'template_container', $ids + ['id' => $id, 'name' => "Ordner $id", 'visibility' => $visibility]);
}
foreach( [
    [100, 'kopf', 'code', 1, []], [101, 'liste', 'query', 1, []], [102, 'beides', 'code', 1, []], [103, 'beides', 'query', 1, []],
    [104, 'versteckt', 'code', 2, []], [105, 'gesperrt', 'code', 3, []], [106, 'weg', 'code', 1, ['deleted' => 1]],
    [107, 'fremd', 'code', 1, ['clientId' => 2]], [108, 'mit-strich.x', 'code', 1, []], [109, 'ohneordner', 'code', null, []],
] as [$id, $filename, $type, $containerId, $values] ) {
    tInsert($pdo, 'template', $values + $ids + ['id' => $id, 'filename' => $filename, 'type' => $type, 'containerId' => $containerId, 'label' => $filename, 'random' => 'r']);
}

$editor = ['template' => ['view' => [1, 2]]] + $user;

/* Hilfen */

$cases = [];
$case = function(string $name, string $code, ?array $permission = null) use ( &$cases, &$messages, $pdo, $admin ): void
{
    $messages = [];
    file_put_contents(T_WORK .'php.log', '');
    $result = cbTokenizer($pdo, $permission ?? $admin, $code);
    $html = $result['code'];

    foreach( ['span', 'a'] as $tag )
    {
        $open = preg_match_all("/<$tag [^>]*>/", $html);
        $closed = substr_count($html, "</$tag>");
        if( $open !== $closed ) {
            $messages[] = "<$tag>: $open geöffnet, $closed geschlossen";
        }
    }

    // Ohne Tags muss wieder der Code dastehen
    $text = str_replace(["\u{a0}", "\t"], [' ', '  '], html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8'));
    if( $text !== str_replace("\t", '  ', $code) ) {
        $messages[] = 'Text weicht vom Code ab';
    }

    $cases[$name] = tFieldHtml($html ."\nEingebettet: ". ( implode(', ', $result['linkedTemplates']) ?: 'keine' ) ."\n");
};
$php = fn(string $name, string $code, ?array $permission = null) => $case($name, "<?php\n$code", $permission);

/* 1. Text und Leerzeichen */

$case('Leer', '');
$case('Nur HTML', "<p class=\"a\">Müller & Söhne</p>\n  <b>eingerückt</b>\n");
$case('Leerzeichen und Tabs', "a b  c   d    e\n f\n  g\n   h\n\ti\n\t\tj  \n\n\n");
$case('Windows-Zeilenenden', "a\r\n  b\r\n");
$case('HTML und PHP', "<h1><?= \$titel ?></h1>\n<?php if( \$a ): ?>\n<b>x</b>\n<?php endif; ?>\n");
$case('Platzhalter ohne PHP', "'template' => 'kopf'");
$case('Code mit Fehlern', "<?php if( { 'offen");
$case('Kein UTF-8', "<?php // Gr\xFC\xDFe\n\$a = 'M\xFCller';");

/* 2. Farben */

$php('Schlüsselwörter: Steuerung', 'if( $a ) {} elseif( $b ) {} else {} for(;;) { break; } foreach( $a as $b ) { continue; } while( 1 ) {} do {} while( 0 ); switch( $a ) { case 1: default: } goto x; try {} catch( E $e ) {} finally {} throw $e; match( $a ) { default => 1 }; yield 1; yield from $a;');
$php('Schlüsselwörter: Kurzform', 'if( 1 ): endif; for(;;): endfor; foreach( $a as $b ): endforeach; while( 1 ): endwhile; switch( $a ): endswitch; declare(ticks=1): enddeclare;');
$php('Schlüsselwörter: Klassen', 'namespace A; use B as C; abstract class D extends E implements F { use T; const X = 1; public static $a; protected $b; private readonly int $c; var $d; final function f(): callable { return new static; } } interface G {} trait H {} enum I {}');
$php('Schlüsselwörter: Funktionen', 'function a( ...$b ) { global $c; static $d; return fn($e) => clone $e; } isset($a); empty($a); unset($a); list($a) = array(1); exit; eval(1); print 1; echo 1; include 1; include_once 1; require 1; require_once 1;');
$php('Operatoren', '$a and $b or $c xor $d && $e || $f ?? $g; $a ??= 1; $a .= 1; $a++; $a--; $a += 1; $a -= 1; $a *= 1; $a /= 1; $a %= 1; $a **= 2 ** 2; $a |= 1; $a &= 1; $a ^= 1; $a <<= 1 << 1; $a >>= 1 >> 1;');
$php('Vergleiche', '$a == $b; $a === $b; $a != $b; $a !== $b; $a <= $b; $a >= $b; $a <=> $b; $a < $b; $a > $b; $a instanceof B; $a & $b; !$a;');
$php('Zugriffe', '$a->b; $a?->b; A::b; A\B::c; \A\B; namespace\C; $a[\'b\']; [1, 2]; &$a;');
$php('Umwandlungen', '(array)$a; (object)$a; (string)$a; (float)$a; (int)$a; (bool)$a;');
$php('Zahlen und Namen', '12 1.5 0x1F true NULL C_KONSTANTE strlen(1); __DIR__ . __FILE__ . __LINE__ . __CLASS__ . __TRAIT__ . __FUNCTION__ . __METHOD__ . __NAMESPACE__;');
$php('Texte', "'a <b> \"x\"'; \"b \$c {\$d} \${e} \$f[0] \$g[h] ü\"; <<<EOT\n  Text \$a\nEOT;\n`ls`;");
$php('Kommentare', "// eins\n# zwei\n/* drei\n  vier */\n/** fünf */\n#[Attribut]\n");
$case('Ende des Codes', "<?php __halt_compiler(); rest <b>");

/* 3. Eingebettete Templates */

$php('Schreibweisen', "'template' => 'kopf'; 'template'=> 'kopf'; 'template' =>'kopf'; 'template'=>'kopf'; \"template\" => \"kopf\"; 'template'\n  =>\n  'kopf';");
$php('Abfragen', "'query' => 'liste'; \"query\" => \"liste\"; 'query' => 'kopf'; 'template' => 'liste'; 'query' => 'beides'; 'template' => 'beides';");
$php('Keine Treffer', "\"nothingFound\" => \"kopf\"; 'nothingFound' => 'kopf'; 'nothingFound' => 'gibtesnicht';");
$php('Anderer Schlüssel', "'templates' => 'kopf'; 'Template' => 'kopf'; template => 'kopf';");
$php('Kein Text als Name', "'template' => \$name; 'template' => \"kopf\$a\"; 'template' => 'ko' . 'pf'; 'template', 'kopf'; ['template']; 'template' => ['kopf'];");
$php('Kommentar dazwischen', "'template' => /* x */ 'kopf';");
$php('Nicht verlinkt', "'template' => 'versteckt'; 'template' => 'weg'; 'template' => 'fremd'; 'template' => 'ohneordner'; 'template' => 'gibtesnicht'; 'template' => '';");
$php('Sonderzeichen im Namen', "'template' => 'mit-strich.x'; 'template' => 'KOPF'; 'template' => 'kopf\\' OR 1=1'; 'template' => 'a\"b';");
$php('Mehrere, gemischt', "echo cbTemplate(['template' => 'kopf', 'query' => 'liste']);\ncbTemplate(['template' => 'kopf']);");
$php('Verkettet', "'template' => 'template' => 'kopf';");
foreach( ["'template'", "'template' ", "'template' =>", "'template' => ", "'template'=>"] as $end ) {
    $php("Ende nach $end", $end);
}

/* 4. Rechte und Datenbank */

$code = "'template' => 'kopf'; 'template' => 'gesperrt';";
$php('Administrator', $code);
$php('Benutzer', $code, $editor);
$php('Benutzer ohne Ordner', $code, ['template' => ['view' => null]] + $editor);
$php('Benutzer mit leerer Liste', $code, ['template' => ['view' => []]] + $editor);
$php('Anderer Mandant', "'template' => 'kopf'; 'template' => 'fremd';", ['clientId' => 2] + $admin);
tBroken('template', fn() => $php('Datenbankfehler', $code));

tCompareCases($cases);
