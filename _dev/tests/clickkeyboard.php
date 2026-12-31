<?php

/* Bedienung nur mit der Tastatur, dazu Rollen und Zustände für Screenreader. Namen, Kontraste und sichtbarer Fokus: clickpages.php */

include __DIR__ .'/click_setup.php';

$role = tInsert($pdo, 'role', ['clientId' => $clientId, 'name' => 'Rolle', 'createdBy' => $ugcId, 'created' => date('Y-m-d H:i:s')]);
$pdo->exec("UPDATE `cube_content_container` SET `visibility` = 'visible', `depth` = 1, `checkout` = NULL");
$pdo->exec('UPDATE `cube_content_container` SET `parentId` = 1, `depth` = 2 WHERE `id` = 2');
$pdo->exec("UPDATE `cube_posts` SET `parentId` = $article, `depth` = 2 WHERE `id` = ". $create(1, 'Kind'));

$open = fn(string $path) => $tab->open("{$url}admin/$path");
$focus = fn(string $selector) => $tab->js('document.querySelector('. json_encode($selector) .').focus()');
$has = fn(string $selector): bool => $tab->js('document.activeElement.matches('. json_encode($selector) .')');
$get = fn(string $selector, string $name) => $tab->js('document.querySelector('. json_encode($selector) .').getAttribute('. json_encode($name) .')');

$enter($email);

/* Tabs */

$open('role/?action=new');
$tabs = fn() => $tab->js('[...document.querySelectorAll(".card-tabs [role=tab]")].map(tab => [tab.getAttribute("aria-selected"), tab.tabIndex, tab.classList.contains("a")].join())');
$panel = fn() => $tab->js('[...document.querySelectorAll(".card-body > [role=tabpanel]")].filter(panel => panel.checkVisibility()).map(panel => panel.getAttribute("aria-labelledby")).join() === document.querySelector(".card-tabs [aria-selected=true]").id');
$count = count($tabs());
$selected = fn(int $index) => array_map(fn($i) => $i === $index ? 'true,0,true' : 'false,-1,false', range(0, $count - 1));
tCheck('Tabs: Leiste, Tabs und Bereiche kennen ihre Rolle', $count > 2 && $get('.card-tabs ul', 'role') === 'tablist' && $tabs() === $selected(0) && $panel(), $tabs());
$focus('.card-tabs [data-tab]');
$tab->key('ArrowRight');
tCheck('Tabs: Pfeil rechts öffnet den nächsten', $tabs() === $selected(1) && $has('[aria-selected=true]') && $panel(), $tabs());
$tab->key('End');
$tab->key('ArrowRight');
tCheck('Tabs: nach dem letzten kommt der erste', $tabs() === $selected(0) && $has('[aria-selected=true]'), $tabs());
$tab->key('ArrowLeft');
tCheck('Tabs: Pfeil links vom ersten zum letzten', $tabs() === $selected($count - 1) && $panel(), $tabs());
$tab->key('Home');
$tab->key('Tab');
tCheck('Tabs: die Tabulatortaste führt in den Inhalt', $has('#_name'), $tab->js('document.activeElement.outerHTML.slice(0, 200)'));
$tab->key('Tab', shift: true);
tCheck('Tabs: und zurück zum offenen Tab', $has('.card-tabs [aria-selected=true]'));

// Beim Einrichten der Struktur stehen weitere Knöpfe in der Leiste
$open('structure/?action=edit&container=1');
tCheck('Struktur: Tabs sind Umschalter', $get('.card-tabs [data-tab]', 'aria-pressed') === 'true' && !$tab->count('.card-tabs [role]'));
$tab->click('.addTab');
tCheck('Struktur: neuer Tab mit Zustand und Name', $tab->js('[...document.querySelectorAll(".card-tabs li:not(.last)")].every(item => item.children[0].ariaPressed !== null && item.children[1].ariaLabel)') && $tab->count('.card-tabs [data-tab]') > 1);

/* Fenster */

$open("role/?id=$role");
$focus('.buttons [data-modal]');
$tab->key('Enter');
$dialog = '.modal:not(.x)';
tCheck('Fenster: Enter öffnet es, der Fokus steht darin', $tab->visible($dialog) && $has("$dialog *"));
tCheck('Fenster: meldet sich als Dialog mit Überschrift', $get($dialog, 'role') === 'dialog' && $get($dialog, 'aria-modal') === 'true'
    && $tab->js("document.getElementById(document.querySelector('$dialog').getAttribute('aria-labelledby')).textContent.trim()") !== '');
$places = [];
foreach( [false, true] as $shift ) {
    for( $i = 0; $i < 8; $i++ ) {
        $tab->key('Tab', shift: $shift);
        // In einer Abfrage: Der Fokus kann dazwischen weiterspringen
        $places[] = $tab->js("document.activeElement.matches('$dialog *') ? 'Fenster' : document.activeElement.localName");
    }
}
// "body" heißt: beim Browser selbst, danach geht es im Fenster weiter
tCheck('Fenster: die Tabulatortaste erreicht nichts dahinter', !array_diff($places, ['Fenster', 'body']) && count(array_keys($places, 'Fenster')) > 8, $places);
$tab->key('Escape');
tCheck('Fenster: Escape schließt, der Fokus steht wieder auf dem Knopf', !$tab->visible('.modal') && $has('.buttons [data-modal]') && !$tab->count('[inert]') && $tab->url() === "{$url}admin/role/?id=$role", $tab->url());
$tab->key(' ');
$focus("$dialog .close");
$tab->key(' ');
tCheck('Fenster: Leertaste öffnet und schließt', !$tab->visible('.modal') && $has('.buttons [data-modal]'));

/* Menüs und Aufklappen */

$open('content/?container=1');
$sort = '.card-overview-search .sort';
tCheck('Menü: anfangs zu', $get($sort, 'aria-expanded') === 'false');
$focus($sort);
$tab->key('Enter');
$tab->key('Tab');
tCheck('Menü: Enter öffnet, Tabulatortaste führt hinein', $get($sort, 'aria-expanded') === 'true' && $has("$sort + ul a"));
$tab->key('Escape');
tCheck('Menü: Escape schließt und führt zum Knopf zurück', $get($sort, 'aria-expanded') === 'false' && $has($sort));
$tab->key('Enter');
$focus('h1 ~ *, .quicklinks a');
tCheck('Menü: schließt, wenn der Fokus woanders steht', $get($sort, 'aria-expanded') === 'false' && !$tab->visible("$sort + ul"));

$toggle = '.card-table .toggle';
$focus($toggle);
$tab->key(' ');
$tab->settle();
$rows = $tab->count('tr[data-item-id]');
tCheck('Baum: Leertaste klappt auf', $get($toggle, 'aria-expanded') === 'true' && $rows > 1 && $has($toggle) && $get($toggle, 'aria-label') !== '');
$tab->key(' ');
$tab->settle();
tCheck('Baum: und wieder zu', $get($toggle, 'aria-expanded') === 'false' && $tab->count('tr[data-item-id]') < $rows);
$focus('.nav-sub .toggle');
$tab->key('Enter');
$tab->settle();
tCheck('Navigation: Enter klappt auf', $get('.nav-sub .toggle', 'aria-expanded') === 'true' && $tab->visible('.nav-sub ul ul a'));
tCheck('Navigation: aktueller Bereich ist gekennzeichnet', $get('.nav-main li.active a', 'aria-current') === 'page' && $get('.quicklinks a.a', 'aria-current') === 'true');

/* Rückfrage beim Verlassen */

$open("content/?container=1&id=$article&action=edit");
$address = $tab->url();
$title = "[name=\"content[$article][{$field[1]['title']}]\"]";
$tab->type($title, 'Geändert', true);
$focus('a[data-leave]');
$tab->key('Enter');
tCheck('Rückfrage: Fokus auf der sicheren Auswahl', $has('#lightboxUnsaved .stay') && $tab->js('document.querySelector("#formSubmit").closest("[inert]") !== null'));
$tab->key('Enter');
tCheck('Rückfrage: weiter bearbeiten führt dorthin zurück, wo man war', !$tab->count('#lightboxUnsaved') && $has('a[data-leave]') && $tab->url() === $address && !$tab->count('[inert]'));

tCheck('Keine JavaScript-Fehler', !$tab->errors(), $tab->errors());
$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', $log));

tDone();
