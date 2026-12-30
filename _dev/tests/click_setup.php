<?php

/* Kopie des CMS mit allen Dateien für den Browser (gemeinsam für die Tests click….php) */

// Stellt zusätzlich zu site_setup.php bereit: $tab (Browser), $enter($email) meldet ihn an

include __DIR__ .'/lib.php';
include __DIR__ .'/browser.php';

if( !TBrowser::find() ) {
    tSkip('Chrome oder Edge fehlt, siehe LIESMICH.md');
}

// Unter Windows findet OpenSSL seine Einstellungen nur über diese Angabe
if( DIRECTORY_SEPARATOR === '\\' ) {
    putenv('OPENSSL_CONF='. dirname(PHP_BINARY) .'\\extras\\ssl\\openssl.cnf');
}
include __DIR__ .'/site_setup.php';
foreach( ['css', 'img', 'js'] as $directory ) {
    tCopy(T_ROOT .'admin/'. $directory, $site .'admin/'. $directory);
}

// Kartenbilder kommen von einem fremden Server, der gesperrt ist. Statt Leaflet (liegt daneben als original.js) läuft ein Ersatz, er merkt sich je Karte, was mit ihr geschieht:
// maps[ID des Elements] = { view: [Mitte, Zoom], markers: [Orte], fire(Ereignis, Daten) }
$replaced = rename($site .'admin/js/leaflet/leaflet.js', $site .'admin/js/leaflet/original.js');
file_put_contents($site .'admin/js/leaflet/leaflet.js', 'const maps = {}; const L = {
    map(place) {
        const element = typeof place === "string" ? document.getElementById(place) : place;
        if( !element ) throw new Error("Karte ohne Element: "+ place);
        if( element.dataset.started ) throw new Error("Karte zweimal gestartet: "+ element.id);
        element.dataset.started = 1;
        const handlers = {};
        const map = maps[element.id] = {
            markers: [], view: null,
            setView(center, zoom) { map.view = [center, zoom]; return map; },
            getZoom: () => map.view[1],
            on(name, handler) { handlers[name] = handler; return map; },
            removeLayer(layer) { map.markers = map.markers.filter(other => other !== layer.place); return map; },
            invalidateSize() { return map; },
            fire(name, data) { handlers[name](data); }
        };
        return map;
    },
    tileLayer: () => ({ addTo: () => ({}) }),
    marker: place => ({ place, addTo(map) { map.markers.push(place); return this; } })
};');
tCheck('Karten ersetzt', $replaced);

// Fenster ohne eigenes Symbol fragen danach, das hat nichts mit der Seite zu tun
copy(T_ROOT .'admin/img/favicon.png', $site .'favicon.ico');

$tab = new TBrowser;
$enter = function(string $email) use ( $tab, $url, $password ): void
{
    $tab->forget();
    $tab->open("{$url}admin/");
    $tab->type('input[name=email]', $email);
    $tab->type('input[type=password]', $password);
    $tab->follow(fn() => $tab->click('button[type=submit]'));
    tCheck("Anmeldung im Browser: $email", str_ends_with($tab->url(), '/admin/dashboard/') && !$tab->errors(), [$tab->url(), $tab->errors()]);
};