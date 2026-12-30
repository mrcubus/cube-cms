// Prüfung der offenen Seite auf Bedienbarkeit, läuft im Browser (siehe clickpages.php). Ergebnis: Liste der Mängel als Text.
// Geprüft wird nur, was das CMS selbst ausgibt, nicht das Innere von CKEditor, ACE, Karten und Vorschau.
(() => {
    const foreign = '.ck, .ck-editor, .ace_editor, .leaflet-container, .card-serp, .card-code-read, template, noscript';
    const found = new Set();
    const isForeign = element => element.closest(foreign) !== null;
    const label = element => {
        const parent = element.closest('[class]:not(' + element.localName + ')') ?? document.body;
        return `${parent.localName}.${[...parent.classList].join('.')} > ${element.localName}${element.className?.baseVal === undefined && element.className ? '.' + element.className.trim().replace(/\s+/g, '.') : ''}`;
    };

    /* Namen: Jedes Bedienelement hat einen, sonst liest der Screenreader nur "Schaltfläche" vor */

    // Text ohne ausgeblendete Teile. In einem geschlossenen Fenster ist alles ausgeblendet, dort zählt der ganze Text.
    function text(node, all)
    {
        if( node.nodeType === Node.TEXT_NODE ) {
            return node.data;
        }

        if( node.nodeType !== Node.ELEMENT_NODE || node.getAttribute('aria-hidden') === 'true' || ( !all && getComputedStyle(node).display === 'none' ) ) {
            return '';
        }

        return node.getAttribute('aria-label') ?? ( node.localName === 'img' ? node.alt : [...node.childNodes].map(child => text(child, all)).join(' ') );
    }

    function name(element)
    {
        const all = !element.checkVisibility();
        const byId = ( element.getAttribute('aria-labelledby') ?? '' ).split(/\s+/).map(id => id && document.getElementById(id)?.textContent).join(' ');
        const labels = [...( element.labels ?? [] )].map(item => item.textContent).join(' ');
        const own = element.matches('a, button') ? text(element, all) : '';

        // Ein Platzhalter reicht nicht: Er verschwindet beim Tippen
        return [byId, element.getAttribute('aria-label'), labels, own, element.title].some(value => value?.trim());
    }

    const controls = [...document.querySelectorAll('a, button, input:not([type="hidden"]), select, textarea, [tabindex]')]
        .filter(element => !isForeign(element) && !element.closest('fieldset.x, form.x, .hidden, [hidden], [aria-hidden="true"], div.x > input[type="text"]:only-child') && element.id !== 'serial');

    for( const element of controls )
    {
        if( element.matches('a:not([href]), a[href^="javascript:"], a[href="#"]') ) {
            found.add(`Link ohne Ziel: ${label(element)}`);
        }

        if( !element.matches('.x') && !name(element) ) {
            found.add(`Ohne Namen: ${label(element)}`);
        }
    }

    // Ein Zustand muss stimmen: true/false und nur an Knöpfen und Links
    for( const element of document.querySelectorAll('[aria-expanded], [aria-selected], [aria-pressed]') ) {
        if( !isForeign(element) && !element.matches('a, button') ) {
            found.add(`Zustand an ${label(element)}`);
        }
    }

    for( const element of document.querySelectorAll('[id]') ) {
        if( !isForeign(element) && !element.closest('svg') && document.querySelectorAll(`#${CSS.escape(element.id)}`).length > 1 ) {
            found.add(`ID doppelt: ${element.id}`);
        }
    }

    /* Kontrast: Text mindestens 4,5 zu 1, großer Text 3 zu 1 (WCAG 2.1, Stufe AA) */

    // Die Farben von Kennzeichnungen, Knöpfen und Hinweisen (css/_config.scss) sind bewusst so gewählt und bleiben:
    // $green, $grey, $red, $lightgrey, $orange, $lightgreen, $lightblue, $aqua, $azure und die Einheit neben einem Feld
    const accepted = ['47,179,68', '108,122,145', '233,27,45', '177,178,181', '245,159,0', '156,209,78', '142,191,236', '56,174,192', '66,153,225', '143,168,205'];

    const canvas = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
    canvas.canvas.width = canvas.canvas.height = 1;

    // Beliebige Farbangabe als [r, g, b, a], a von 0 bis 1
    function rgba(color)
    {
        const parts = color.match(/^rgba?\(([\d.]+), ([\d.]+), ([\d.]+)(?:, ([\d.]+))?\)$/);

        if( parts ) {
            return [Number(parts[1]), Number(parts[2]), Number(parts[3]), Number(parts[4] ?? 1)];
        }

        canvas.clearRect(0, 0, 1, 1);
        canvas.fillStyle = color;
        canvas.fillRect(0, 0, 1, 1);
        const [r, g, b, a] = canvas.getImageData(0, 0, 1, 1).data;

        return [r, g, b, a / 255];
    }

    const blend = (top, bottom) => [0, 1, 2].map(i => top[i] * top[3] + bottom[i] * ( 1 - top[3] )).concat(1);

    function background(element)
    {
        const layers = [];

        for( let node = element; node; node = node.parentElement )
        {
            const layer = rgba(getComputedStyle(node).backgroundColor);
            layers.push(layer);

            if( layer[3] === 1 ) {
                break;
            }
        }

        return layers.reduceRight((below, layer) => blend(layer, below), [255, 255, 255, 1]);
    }

    function luminance(color)
    {
        const [r, g, b] = color.map(value => ( value / 255 <= 0.04045 ? value / 255 / 12.92 : ( ( value / 255 + 0.055 ) / 1.055 ) ** 2.4 ));
        return 0.2126 * r + 0.7152 * g + 0.0722 * b;
    }

    const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    const seen = new Set();

    while( walker.nextNode() )
    {
        const element = walker.currentNode.parentElement;

        if( seen.has(element) || !walker.currentNode.data.trim() || isForeign(element) || element.closest('script, style, option, :disabled, [inert]') || !element.checkVisibility({ opacityProperty: true, visibilityProperty: true }) ) {
            continue;
        }

        seen.add(element);
        const box = element.getBoundingClientRect();

        // Nur für Screenreader da
        if( box.width <= 1 || box.height <= 1 || parseFloat(getComputedStyle(element).textIndent) < -99 ) {
            continue;
        }

        const style = getComputedStyle(element);
        const size = parseFloat(style.fontSize);
        const back = background(element);

        if( [rgba(style.color), back].some(color => accepted.includes(color.slice(0, 3).map(Math.round).join())) ) {
            continue;
        }

        const values = [luminance(blend(rgba(style.color), back)), luminance(back)].sort((a, b) => b - a);
        const ratio = ( values[0] + 0.05 ) / ( values[1] + 0.05 );

        if( ratio < ( size >= 24 || ( size >= 18.66 && style.fontWeight >= 700 ) ? 3 : 4.5 ) ) {
            found.add(`Kontrast ${ratio.toFixed(2)}: ${label(element)} (${style.color} auf ${back.slice(0, 3).map(Math.round).join(',')})`);
        }
    }

    /* Fokus: Wer mit der Tastatur bedient, muss sehen, wo er steht */

    const still = new CSSStyleSheet();
    still.replaceSync('* { transition: none !important; animation: none !important; }');
    document.adoptedStyleSheets = [...document.adoptedStyleSheets, still];

    const look = element => [element, element.firstElementChild, element.nextElementSibling, element.parentElement].filter(Boolean)
        .map(node => ['outlineStyle', 'outlineColor', 'boxShadow', 'backgroundColor', 'borderColor', 'color'].map(key => getComputedStyle(node)[key]).join('|')).join('||');
    const before = document.activeElement;
    const [scrollX, scrollY] = [window.scrollX, window.scrollY];

    for( const element of controls )
    {
        if( !element.checkVisibility() || element.disabled || element.tabIndex < 0 || element.closest('[inert]') ) {
            continue;
        }

        element.blur();
        const plain = look(element);
        element.focus({ focusVisible: true, preventScroll: true });

        if( document.activeElement === element && look(element) === plain ) {
            found.add(`Fokus unsichtbar: ${label(element)}`);
        }
    }

    document.activeElement?.blur();
    before?.focus?.({ preventScroll: true });
    window.scrollTo(scrollX, scrollY);
    document.adoptedStyleSheets = document.adoptedStyleSheets.filter(sheet => sheet !== still);

    return [...found];
})()
