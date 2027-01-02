<?php

/* Namen der festen Felder in der Sprache des Benutzers (Field\FieldLabel), auf den Seiten und beim Speichern */

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';
include_once T_ROOT .'admin/src/autoload.php';
include_once T_ROOT .'admin/function/function.cbSortAlphabet.php';

use Cube\Field\FieldLabel;

/* 1. Vorgaben aller Sprachen */

$defaults = [];
foreach( glob(T_ROOT .'admin/lang/*/language.php') as $file ) {
    $defaults[basename(dirname($file))] = ( function() use ( $file ) { $lang = []; include $file; return $lang['field']['defaultLabel']; } )();
}
tCheck('Sprachen gefunden', count($defaults) >= 3, array_keys($defaults));
foreach( $defaults as $target => $labels )
{
    FieldLabel::useLanguage(['field' => ['defaultLabel' => $labels]]);
    foreach( $defaults as $source => $stored ) {
        $wrong = array_filter($stored, fn($label, $name) => FieldLabel::of($name, $label) !== $labels[$name], ARRAY_FILTER_USE_BOTH);
        tCheck("Gespeichert in $source, angezeigt in $target", !$wrong, $wrong);
    }
}

FieldLabel::useLanguage(['field' => ['defaultLabel' => $defaults['en-GB']]]);
foreach( [['title', 'Überschrift'], ['title', 'titel'], ['title', null], ['name', 'Titel'], [null, 'Titel'], ['url', 'Titel']] as [$name, $label] ) {
    tCheck('Bleibt unverändert: '. json_encode([$name, $label], JSON_UNESCAPED_UNICODE), FieldLabel::of($name, $label) === $label, FieldLabel::of($name, $label));
}
$rows = FieldLabel::rows([5 => ['fieldname' => 'onlinedate', 'label' => 'Onlinedatum', 'type' => 'date'], 6 => ['fieldname' => 'a', 'label' => 'Oben'], 7 => ['fieldname' => 'parent', 'label' => 'Unterhalb von']]);
tCheck('Neu sortiert, Schlüssel und Angaben bleiben', array_map(fn($row) => $row['label'], $rows) === [6 => 'Oben', 5 => 'Online date', 7 => 'Under'] && $rows[5]['type'] === 'date', $rows);

/* 2. Seiten des Backends */

$languages = $pdo->query('SELECT `htmlLang`, `id` FROM `cube_languages`')->fetchAll(PDO::FETCH_KEY_PAIR);
$language = fn(string $code) => $pdo->exec("UPDATE `cube_user` SET `language` = {$languages[$code]} WHERE `id` = $userId");
$stored = fn(int $id) => $one("SELECT `label` FROM `cube_fields` WHERE `id` = $id");

// Neuer Container einer deutschen Person
[$titleId, $onlineId, $ownId] = [$field[1]['title'], $field[1]['onlinedate'], $field[1]['text']];
$pdo->exec("UPDATE `cube_fields` SET `label` = 'Titel' WHERE `id` = $titleId");
$pdo->exec("UPDATE `cube_fields` SET `label` = 'Onlinedatum' WHERE `id` = $onlineId");
$pdo->exec("UPDATE `cube_fields` SET `label` = 'Haupttext' WHERE `id` = $ownId");

$pages = [
    'Lesen' => "content/?id=$article",
    'Bearbeiten' => "content/?action=edit&id=$article",
    'Suche' => 'content/?action=search&container=1',
    'Felder' => 'fields/?container=1',
    'Struktur' => 'structure/?container=1',
];
foreach( ['de-DE' => ['Onlinedatum', 'Online date'], 'en-GB' => ['Online date', 'Onlinedatum'], 'fr-FR' => ['Date en ligne', 'Onlinedatum']] as $code => [$shown, $hidden] )
{
    $language($code);
    foreach( $pages as $label => $path ) {
        $response = $request($path);
        $text = html_entity_decode(strip_tags(preg_replace('~<(script|style)\b.*?</\1>~s', '', $response['html'])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        tCheck("$code $label", $response['code'] === 200 && str_contains($text, $shown) && !str_contains($text, $hidden) && str_contains($text, 'Haupttext'), $brief($response));
    }
    $response = $request("fields/?id=$onlineId");
    tCheck("$code Feld ansehen", $response['code'] === 200 && $shows($response, "$shown") && !$shows($response, $hidden), $brief($response));
}

/* 3. Speichern ändert den Namen nur, wenn ihn jemand ändert */

$language('en-GB');
$edit = function(int $id, array $values = []) use ( $request, $form ): array {
    $post = $form($request("fields/?action=edit&id=$id")['html'], 'field');
    $post['field'] = $values + ['width' => '100', 'height' => '1'] + $post['field'];
    return [$post['field'], $request("fields/?action=edit&id=$id", $post + ['submitForm' => 1])];
};
[$values, $response] = $edit($titleId, ['comment' => 'Hinweis']);
tCheck('Maske zeigt den englischen Namen', $values['label'] === 'Title', $values['label']);
tCheck('Gespeichert, Name in der Datenbank unverändert', $response['code'] === 302 && $stored($titleId) === 'Titel' && $one("SELECT `comment` FROM `cube_fields` WHERE `id` = $titleId") === 'Hinweis', [$stored($titleId), $brief($response)]);
[, $response] = $edit($titleId, ['label' => 'Headline']);
tCheck('Eigener Name wird gespeichert', $response['code'] === 302 && $stored($titleId) === 'Headline', $stored($titleId));
$language('de-DE');
tCheck('Eigener Name gilt in jeder Sprache', $shows($request("content/?action=edit&id=$article"), 'Headline'));

tCheck('Keine PHP-Meldungen', !tLog(), tLog());
tDone();
