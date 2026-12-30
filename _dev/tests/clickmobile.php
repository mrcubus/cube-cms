<?php

/* Backend in Handybreite: Kopfzeile, Menüknopf und Navigation. In breiten Fenstern bleibt alles wie bisher. */

include __DIR__ .'/click_setup.php';

$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'visible', `depth` = 1, `checkout` = NULL");
for( $i = 0; $i < 30; $i++ ) {
    $create(3, "Seite $i");
}

$open = fn(string $path) => $tab->open("{$url}admin/$path");
$expanded = fn() => $tab->js('document.querySelector("header .menu").getAttribute("aria-expanded")');
$focus = fn() => $tab->js('document.activeElement.className');
// Ragt das Element seitlich aus dem Fenster?
$fits = fn(string $selector) => $tab->js('(element => { const box = element.getBoundingClientRect(); return box.left >= 0 && box.right <= 391; })(document.querySelector('. json_encode($selector) .'))');

$enter('admin@example.test');

/* Breites Fenster */

$open('content/?container=3');
tCheck('Breit: kein Menüknopf, Navigation und Suche sichtbar', !$tab->visible('header .menu') && $tab->visible('.nav-main') && $tab->visible('.nav-sub') && $tab->visible('#globalSearch'));

/* Handy */

$tab->size(390, 844, true);
$open('content/?container=3');
tCheck('Handy: Seite rechnet mit der Breite des Geräts', $tab->js('document.documentElement.clientWidth') === 390, $tab->js('document.documentElement.clientWidth'));
tCheck('Handy: nur Kopfzeile und Seite', $tab->visible('header .menu') && $tab->visible('.page') && !$tab->visible('.nav-main') && !$tab->visible('.nav-sub') && !$tab->visible('#globalSearch'));
tCheck('Handy: Kopfzeile passt ins Fenster', $fits('header') && $fits('header .menu') && $fits('header .icons') && $tab->js('document.querySelector("header").offsetHeight') === 60, $tab->js('document.querySelector("header").offsetHeight'));
tCheck('Menüknopf hat einen Namen', $tab->js('document.querySelector("header .menu").getAttribute("aria-label")') !== '' && $expanded() === 'false');

$tab->js('window.scrollTo(0, 150)');
$scrolled = $tab->js('window.scrollY');
$tab->click('header .menu');
tCheck('Menü offen: Navigation und Suche statt der Seite', $expanded() === 'true' && $tab->visible('.nav-main .title') && $tab->visible('.nav-sub') && $tab->visible('#globalSearch') && !$tab->visible('.page'));
tCheck('Menü offen: beginnt oben und passt ins Fenster', $tab->js('window.scrollY') === 0 && $tab->js('document.documentElement.scrollWidth') === 390, $tab->js('document.documentElement.scrollWidth'));
// Auch mit langem Mandantennamen und auf dem Tablet zwei Zeilen: Danach richtet sich der Abstand der Navigation
$tab->js('document.querySelector("header .clients .btn").firstChild.textContent = "Ein Mandant mit einem ziemlich langen Namen"');
foreach( [390, 820] as $width ) {
    $tab->size($width, 844, true);
    tCheck("Menü offen: Navigation schließt an die Kopfzeile an ($width)", $tab->js('document.querySelector(".nav-main").getBoundingClientRect().top === document.querySelector("header").getBoundingClientRect().bottom') && $tab->js('document.documentElement.scrollWidth') === $width);
}
$tab->size(390, 844, true);
$tab->click('header .menu');
tCheck('Menü zu: Seite steht wie vorher', $expanded() === 'false' && $tab->visible('.page') && $scrolled > 0 && $tab->js('window.scrollY') === $scrolled, [$scrolled, $tab->js('window.scrollY')]);

$tab->click('header .menu');
$tab->key('Escape');
tCheck('Escape schließt das Menü und bleibt auf der Seite', $expanded() === 'false' && $focus() === 'menu' && $tab->url() === "{$url}admin/content/?container=3", $tab->url());

$tab->click('header .menu');
$tab->follow(fn() => $tab->click('.nav-main a[href$="/media/"]'));
tCheck('Menüpunkt öffnet seine Seite mit geschlossenem Menü', $tab->url() === "{$url}admin/media/" && $expanded() === 'false' && $tab->visible('.page'), $tab->url());

$tab->click('header .menu');
$tab->type('#globalSearch', 'Artikel');
$tab->follow(fn() => $tab->key('Enter'));
tCheck('Suche aus dem Menü', str_contains($tab->url(), '/admin/search/') && $tab->status === 200, $tab->url());

// Escape verlässt sonst die Maske
$open("content/?container=1&id=$article&action=edit");
$address = $tab->url();
$title = "[name=\"content[$article][{$field[1]['title']}]\"]";
$tab->type($title, 'Geändert', true);
$tab->click('header .menu');
$tab->key('Escape');
$tab->settle();
tCheck('Bearbeiten: Menü und Escape lassen die Eingabe stehen', $tab->url() === $address && $tab->js("document.querySelector(`$title`).value") === 'Geändert' && !$tab->count('#lightboxUnsaved'));
tCheck('Keine JavaScript-Fehler', !$tab->errors(), $tab->errors());

// Fenster wird bei offenem Menü breit, z.B. beim Drehen eines Tablets
$tab->click('header .menu');
$tab->size(1300, 900);
tCheck('Breiter gezogen: Seite und Navigation wie gewohnt', $tab->visible('.page') && $tab->visible('.nav-main') && !$tab->visible('header .menu'));

/* Ohne Anmeldung */

$tab->size(390, 844, true);
$tab->forget();
$open('');
tCheck('Anmeldung passt ins Fenster', $tab->js('document.documentElement.scrollWidth') === 390 && $fits('button[type=submit]'), $tab->js('document.documentElement.scrollWidth'));

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', $log));

tDone();
