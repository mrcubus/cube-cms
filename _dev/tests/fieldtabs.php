<?php

/* Klasse FieldTabs: welche Reiter ein Feld hat, welcher offen ist und ob es ihre Vorlagen gibt. Dazu cbContrastColor() */

// Das HTML der Reiter hält fieldpages.php fest.
include __DIR__ .'/lib.php';
require T_ROOT .'admin/src/autoload.php';
include T_ROOT .'admin/function/function.cbLanguageLoad.php';
include T_ROOT .'admin/function/function.cbContrastColor.php';

define('C_BACKEND_PATH', T_ROOT .'admin/');

use Cube\Field\FieldTabs;
use Cube\Field\Type\FieldType;

$is = function(string $label, mixed $is, mixed $expected): void {
    tCheck($label, $is === $expected, [$is, $expected]);
};
$all = fn(string $type, ?string $system = null, bool $isView = false) => implode(' ', ( new FieldTabs($type, $system, $isView, null) )->all());

/* 1. Reiter je Feldtyp */

$is('Text', $all('text'), 'general display counter validation');
$is('Aktion', $all('action'), 'general request response');
$is('Überschrift nur Allgemein', $all('headline'), 'general');
$is('Ansicht mit Info', $all('headline', null, true), 'general info');
$is('Systemfeld ohne Einstellungen', $all('link', 'parent') .', '. $all('select', 'template') .', '. $all('select', 'workflow'), implode(', ', array_fill(0, 3, 'general validation')));
$is('Systemfeld mit allen Reitern', $all('text', 'title'), $all('text'));
foreach( ['changed' => 'date', 'changedBy' => 'text', 'created' => 'date', 'createdBy' => 'text'] as $name => $type ) {
    $is("$name nur Allgemein", $all($type, $name) .', '. $all($type, $name, true), 'general, general info');
}

/* 2. Offener Reiter */

$open = fn(string $type, mixed $remembered, bool $isView = false, ?string $system = null) => ( new FieldTabs($type, $system, $isView, $remembered) )->active;
$is('Noch keiner gemerkt', $open('text', null), 1);
$is('Gemerkt als Text aus der Adresse', $open('text', '4'), 4);
$is('Gibt es bei diesem Feld nicht', $open('date', '3'), 1);
$is('Info gibt es nur in der Ansicht', [$open('text', '5'), $open('text', '5', true)], [1, 5]);
$is('Einstellungen fehlen beim Systemfeld', $open('select', '3', true, 'template'), 1);
$is('Unsinn', [$open('text', 'quatsch'), $open('text', '03'), $open('text', '')], [1, 1, 1]);

/* 3. Zu jedem Reiter gibt es Namen und Vorlagen, und jede Vorlage gehört zu einem Reiter */

$lang = cbLanguageLoad('de-DE');
foreach( ['fieldEdit' => false, 'fieldView' => true] as $folder => $isView )
{
    $used = ['uploadValidation'];  // Teil von validation.php
    $names = [];
    foreach( FieldType::TYPES as $type ) {
        $tabs = new FieldTabs($type, null, $isView, null);
        foreach( $tabs->all() as $tab ) {
            $names[] = $tab;
            array_push($used, ...$tabs->parts($tab));
        }
        tCheck("$folder $type: Allgemein zuerst", array_key_first($tabs->all()) === 1);
    }
    $files = array_map(fn($file) => basename($file, '.php'), glob(T_ROOT ."admin/tpl/$folder/*.php"));
    $used = array_values(array_unique($used));
    tCheck("$folder: jede Vorlage gibt es", !array_diff($used, $files), array_diff($used, $files));
    tCheck("$folder: jede Datei wird benutzt", !array_diff($files, $used), array_diff($files, $used));
    tCheck("$folder: jeder Reiter hat einen Namen", !array_diff($names, array_keys($lang['tab'])), array_diff($names, array_keys($lang['tab'])));
}

/* 4. Schriftfarbe auf einer Hintergrundfarbe */

$is('Schriftfarbe', array_map('cbContrastColor', ['#000000', '#FFFFFF', '#fff', '000', '#AABBCC', '#FF0000', '#0000FF', '#CC0000', null]), ['#FFF', '#333', '#333', '#FFF', '#333', '#333', '#FFF', '#FFF', '#FFF']);

/* 5. Offener Reiter der übrigen Seiten */

$open = fn(mixed $remembered, array $tabs) => ( new Cube\View\OpenTab($remembered, $tabs) )->number;
$is('Reiter: gemerkt, unbekannt, ungültig, erster ist nicht 1', [$open('2', [1, 2]), $open(null, [1, 2]), $open(3, [1, 2]), $open([2], [1, 2]), $open('x', [5, 2])], [2, 1, 1, 1, 5]);
$tab = new Cube\View\OpenTab(2, [1, 2]);
$is('Reiter: Kennzeichnung', [$tab->button(1), $tab->button(2), $tab->panel(1), $tab->panel(2)], ['', ' class="a"', ' x', '']);

tDone();
