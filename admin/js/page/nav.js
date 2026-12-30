// Menüknopf im Kopf, nur in schmalen Fenstern sichtbar (css/_mobile.scss): zeigt Suche und Navigation anstelle der Seite

const button = document.querySelector('header .menu');
const root = document.documentElement;
let scrolled = 0;

function toggle(open)
{
    if( open ) {
        scrolled = window.scrollY;
    }

    root.classList.toggle('nav-open', open);
    button.setAttribute('aria-expanded', open);

    // Beim Schließen steht die Seite wieder dort, wo sie vorher war
    window.scrollTo(0, open ? 0 : scrolled);
}

if( button )
{
    button.addEventListener('click', () => toggle(!root.classList.contains('nav-open')));

    // Escape schließt nur das Menü. Vor cb/shortcut.js, das damit sonst die Seite verlässt.
    window.addEventListener('keydown', event =>
    {
        if( event.key === 'Escape' && button.checkVisibility() && root.classList.contains('nav-open') ) {
            event.stopImmediatePropagation();
            toggle(false);
            button.focus();
        }
    }, true);
}
