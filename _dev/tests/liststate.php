<?php

/* Klasse ListState: Sortierung und Seite von Übersicht, Suchergebnissen und Papierkorb */

include __DIR__ .'/lib.php';
require T_ROOT .'admin/src/autoload.php';
include T_ROOT .'admin/function/function.cbBuildQuery.php';

use Cube\Overview\ListState;

// Alle URL-Parameter gibt es immer, wie in ini.php
$session = [];
$open = function(array $param, string $zone = 'settingsRole', array $fields = ['id', 'name']) use ( &$session ): ListState {
    return new ListState($session, $zone, $param + ['action' => null, 'id' => null, 'items' => null, 'order' => null, 'page' => null, 'sort' => null], $fields);
};
$is = fn(ListState $list) => "$list->view $list->sort $list->order $list->itemsPerPage $list->page";
$check = function(string $label, mixed $is, mixed $expected): void {
    tCheck($label, $is === $expected, [$is, $expected]);
};

/* 1. Standard, merken, zurücksetzen */

$list = $open([]);
$check('Standard der Übersicht', [$is($list), $list->urlSort, $list->urlOrder, $list->redirect, $list->isChanged(), $session], ['overview name asc 25 1', '', '', null, false, []]);
$check('Standard des Papierkorbs', $is($open(['action' => 'trash'])), 'trash changed desc 25 1');
$check('Suchergebnisse', $is($open(['action' => 'searchResult'])), 'searchResult name asc 25 1');
$check('Nur ansehen merkt nichts', $session, []);

$list = $open(['sort' => 'id', 'order' => 'desc', 'items' => '10', 'page' => '3']);
$check('Angaben aus der URL', [$is($list), $list->offset(), $list->urlSort, $list->urlOrder, $list->isChanged()], ['overview id desc 10 3', 20, 'id', 'desc', true]);
$check('Beim nächsten Aufruf gemerkt', $is($open([])), 'overview id desc 10 3');
$check('Andere Ansichten und Bereiche nicht betroffen', [$is($open(['action' => 'trash'])), $is($open(['action' => 'searchResult'])), $is($open([], 'settingsGroup'))], ['trash changed desc 25 1', 'searchResult name asc 25 1', 'overview name asc 25 1']);
$check('Links für Einträge pro Seite behalten den Rest', $open(['action' => 'trash', 'sort' => 'id', 'items' => '10', 'id' => '5'])->itemsQuery(), ['action' => 'trash', 'sort' => 'id']);

$session['settingsRole']['tab'] = 2;
ListState::reset($session, 'settingsRole', 'overview', 'trash');
$check('Zurücksetzen lässt anderes stehen', [$session, $is($open([]))], [['settingsRole' => ['tab' => 2]], 'overview name asc 25 1']);
unset($session['settingsRole']['tab']);
ListState::reset($session, 'settingsRole', 'overview');
$check('Leerer Bereich verschwindet aus der Session', $session, []);

/* 2. Ungültige Angaben */

$list = $open(['sort' => 'comment', 'order' => 'desc', 'items' => '10', 'page' => '2']);
$check('Unerlaubtes Sortierfeld: zur Übersicht, nichts gemerkt', [$list->redirect, $session], ['', []]);
$check('"changed" nur im Papierkorb', [$open(['sort' => 'changed'])->redirect, $open(['action' => 'trash', 'sort' => 'changed'])->redirect], ['', null]);
$session = [];
$check('Unerlaubte Reihenfolge und Anzahl zählen nicht', [$is($open(['order' => 'x', 'items' => '7'])), $session], ['overview name asc 25 1', []]);
$session = ['settingsRole' => ['overview' => ['sort' => 'gibtesnicht', 'order' => 'x', 'items' => 7, 'page' => '-3']]];
$check('Ungültiges in der Session zählt nicht', $is($open([])), 'overview name asc 25 1');
$session = [];
$check('Riesige Seitenzahl läuft nicht über', $open(['page' => '99999999999999999999', 'items' => '100'])->offset() > 0, true);

/* 3. Seiten */

$session = [];
$open(['page' => '4']);
$list = $open(['page' => '1', 'sort' => 'id', 'action' => null]);
$check('Seite 1: umleiten auf die Adresse ohne page', [$list->redirect, $session], ['sort=id', ['settingsRole' => ['overview' => ['sort' => 'id']]]]);
$session = [];
$open(['action' => 'trash', 'page' => '4']);
$check('Seite 1 im Papierkorb, sonst nichts gemerkt', [$open(['action' => 'trash', 'page' => '1'])->redirect, $session], ['action=trash', []]);

$list = $open(['page' => '3', 'items' => '10']);
$check('Seite vorhanden?', array_map($list->pageExists(...), [0, 20, 21, 30, 31]), [false, false, true, true, true]);
$list->forgetPage();
$check('Seite vergessen', [$is($open([])), $session], ['overview name asc 10 1', ['settingsRole' => ['overview' => ['items' => 10]]]]);
$check('Seite 1 gibt es auch ohne Treffer', $open([])->pageExists(0), true);

/* 4. Gruppen: andere Felder, Session von group.php */

$fields = ['id', 'name', 'role', 'status', 'visibility'];
$session = ['settingsGroup' => ['overview' => ['sort' => 'role', 'order' => 'desc', 'items' => '50', 'page' => '2'], 'overviewTree' => ['1']]];
$list = $open([], 'settingsGroup', $fields);
$check('Von group.php gemerkte Angaben gelten', $is($list), 'overview role desc 50 2');
$check('Papierkorb der Gruppen', [$is($open(['action' => 'trash', 'sort' => 'status'], 'settingsGroup', $fields)), $open(['action' => 'trash'], 'settingsGroup', $fields)->sortFields], ['trash status desc 25 1', ['changed', ...$fields]]);
ListState::reset($session, 'settingsGroup', 'overview', 'trash');
$check('Aufgeklappte Ordner bleiben beim Zurücksetzen', $session, ['settingsGroup' => ['overviewTree' => ['1']]]);

tDone();
