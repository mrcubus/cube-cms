<?php

/* Sprachen des Installers: Texte im Code und Übersetzungen passen zusammen, Wahl der Sprache */

include __DIR__ .'/lib.php';
include T_ROOT .'install/inc/functions.php';

/* 1. Jeder Text im Code ist übersetzt, und jede Übersetzung wird gebraucht */

$used = [];
$direct = [];  // ciText() mit etwas anderem als einem festen Text
foreach( ['index.php', 'inc/views.php', 'inc/steps.php', 'inc/functions.php'] as $file )
{
    $tokens = array_values(array_filter(PhpToken::tokenize(file_get_contents(T_ROOT ."install/$file")), fn($token) => !$token->isIgnorable()));
    foreach( $tokens as $i => $token ) {
        if( $token->is(T_STRING) && $token->text === 'ciText' && !$tokens[$i - 1]->is(T_FUNCTION) ) {
            if( $tokens[$i + 2]->is(T_CONSTANT_ENCAPSED_STRING) ) {
                $used[] = strtr(substr($tokens[$i + 2]->text, 1, -1), ["\\'" => "'", '\\\\' => '\\']);
            } else {
                $direct[] = "$file:$token->line";
            }
        }
        // Deutscher Text, der nicht durch ciText() geht. Protokoll, config.php und die Meldung für alte PHP-Versionen bleiben deutsch.
        $line = explode("\n", file_get_contents(T_ROOT ."install/$file"))[$token->line - 1];
        if( $token->is([T_CONSTANT_ENCAPSED_STRING, T_INLINE_HTML]) && preg_match('/[äöüßÄÖÜ„]/u', $token->text) && $tokens[$i - 2]->text !== 'ciText' && !preg_match('/error_log|RuntimeException|Konfiguration des CMS|version_compare|CUBE CMS requires/', $line) ) {
            tCheck("$file:$token->line: Text ohne Übersetzung", false, trim($token->text));
        }
    }
}
$used = array_unique($used);
tCheck('ciText() bekommt immer einen festen Text', !$direct, $direct);

foreach( array_diff(array_keys(ciWizardLanguages()), ['de']) as $code )
{
    $texts = require T_ROOT ."install/inc/lang/$code.php";
    tCheck("$code: alles übersetzt", !array_diff($used, array_keys($texts)), array_diff($used, array_keys($texts)));
    tCheck("$code: nichts Überflüssiges", !array_diff(array_keys($texts), $used), array_diff(array_keys($texts), $used));

    // Platzhalter und HTML wie im Original
    $parts = function(string $text): array {
        preg_match_all('/%(?:\d\$)?s|<[^>]+>/', $text, $m);
        sort($m[0]);
        return $m[0];
    };
    $wrong = array_filter($texts, fn($text, $german) => $parts($text) !== $parts($german) || trim($text) === '', ARRAY_FILTER_USE_BOTH);
    tCheck("$code: Platzhalter und HTML", !$wrong, $wrong);
}

/* 2. Wahl der Sprache */

foreach( [
    'Gewählt' => ['en', 'de', 'de', 'en'],
    'Zuletzt benutzt' => [null, 'en', 'de-DE', 'en'],
    'Unbekannte Wahl' => ['xx', 'en', 'de', 'en'],
    'Liste statt Text' => [['en'], null, 'de', 'de'],
    'Pfad statt Sprache' => ['../steps', null, 'de', 'de'],
    'Browser deutsch' => [null, null, 'de-DE,de;q=0.9,en-US;q=0.8,en;q=0.7', 'de'],
    'Browser Österreich' => [null, null, 'de-AT', 'de'],
    'Browser englisch, danach deutsch' => [null, null, 'en-US,en;q=0.9,de;q=0.8', 'en'],
    'Reihenfolge nach Gewichtung' => [null, null, 'en;q=0.3, de;q=0.8', 'de'],
    'Ausgeschlossen' => [null, null, 'de;q=0, fr', 'en'],
    'Browser französisch' => [null, null, 'fr-FR,fr;q=0.9', 'en'],
    'Französisch vor Deutsch' => [null, null, 'fr-CH,fr;q=0.9,de;q=0.7', 'de'],
    'Keine Angabe' => [null, null, '', 'de'],
    'Unsinn' => [null, null, ';;q=,,"', 'en'],
] as $label => [$requested, $saved, $accepted, $expected] ) {
    $is = ciChooseLanguage($requested, $saved, $accepted);
    tCheck("Sprache: $label", $is === $expected, [$is, $expected]);
}

/* 3. Ausgabe */

tCheck('Deutsch ist die Vorgabe', ciText('Weiter') === 'Weiter' && ciText('Mit %s', 'a%s') === 'Mit a%s');
ciLanguage('en');
tCheck('Englisch', ciText('Weiter') === 'Continue' && ciText('Mit %s', 'a%s') === 'With a%s', ciText('Weiter'));
tCheck('Ohne Übersetzung deutsch', ciText('Gibt es nicht') === 'Gibt es nicht');

tDone();
