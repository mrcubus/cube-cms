// Startet die Bausteine einer Seite.
//
// Ein Element sagt mit data-cb="name", welcher Baustein dazugehört, das ist die Datei cb/name.js mit
//     export default function(element, options) { ... }
// options kommen als JSON aus data-cb-options. So steht in den PHP-Dateien kein JavaScript, nur Daten.
// Geladen wird nur, was auf der Seite vorkommt. Die Namen mit Versionsnummer stehen in der Import-Map (View/ImportMap.php).

const started = new WeakSet();

// Alles in root starten, was noch nicht läuft. Nach dem Einfügen von nachgeladenem HTML erneut aufrufen.
export async function cbStart(root = document)
{
    const elements = [...root.querySelectorAll('[data-cb]')];

    if( root instanceof Element && root.matches('[data-cb]') ) {
        elements.unshift(root);
    }

    await Promise.all(elements.filter(element => !started.has(element)).map(async element =>
    {
        started.add(element);
        const module = await import(`cb/${element.dataset.cb}`);
        module.default(element, JSON.parse(element.dataset.cbOptions ?? '{}'));
    }));
}

cbStart();
