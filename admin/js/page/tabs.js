// Tabs einer Karte wechseln. Der gewählte Tab steht danach in der Session.

import { ajax } from 'page/ajax';

// Was der Server zum Merken braucht: bei Beiträgen je Beitrag, bei der Struktur je Container, sonst je Bereich
function remember({ area, tab, container, post })
{
    if( ['content', 'media'].includes(area) ) {
        ajax('tab', { area, tab, container, post });
    }
    else if( area === 'structure' ) {
        ajax('tab', { area, tab, id: new URLSearchParams(location.search).get('container') });
    }
    else {
        ajax('tab', { area, tab });
    }
}

const tabsOf = list => [...list.querySelectorAll('button[data-tab]')];

// Den offenen Tab auch für Screenreader kennzeichnen. Zwischen Tabs wechselt man mit den Pfeiltasten, die Tabulatortaste
// führt nur zum offenen. Beim Einrichten der Struktur stehen weitere Knöpfe in der Leiste, dort sind es gewöhnliche Umschalter.
export function markTabs(list)
{
    const hasButtons = list.querySelector('.last') !== null;

    for( const tab of tabsOf(list) )
    {
        const isOpen = tab.classList.contains('a');

        if( hasButtons ) {
            tab.setAttribute('aria-pressed', isOpen);
            continue;
        }

        tab.id ||= `cbTab${tab.dataset.tab}`;
        tab.setAttribute('role', 'tab');
        tab.setAttribute('aria-selected', isOpen);
        tab.tabIndex = isOpen ? 0 : -1;
        tab.parentElement.setAttribute('role', 'presentation');
        list.setAttribute('role', 'tablist');

        for( const panel of document.querySelectorAll(`.card-fieldset._tab-${CSS.escape(tab.dataset.tab)}`) ) {
            panel.setAttribute('role', 'tabpanel');
            panel.setAttribute('aria-labelledby', tab.id);
        }
    }
}

// Nur anzeigen, ohne zu merken
export function showTab(link)
{
    const list = link.closest('ul');

    for( const other of tabsOf(list) ) {
        other.classList.toggle('a', other === link);
    }

    markTabs(list);

    for( const fieldset of link.closest('.card-tabs').parentElement.querySelectorAll(':scope > .card-body > .card-fieldset') ) {
        fieldset.classList.add('x');
    }

    for( const fieldset of document.querySelectorAll(`._tab-${CSS.escape(link.dataset.tab)}`) ) {
        fieldset.classList.remove('x');
    }
}

document.addEventListener('click', event =>
{
    const link = event.target.closest('.card-tabs button[data-tab]');

    if( link ) {
        showTab(link);
        remember(link.dataset);
    }
});

document.addEventListener('keydown', event =>
{
    const tab = event.target.closest?.('.card-tabs [role="tab"]');

    if( !tab || event.ctrlKey || event.altKey || event.metaKey || event.shiftKey ) {
        return;
    }

    const tabs = tabsOf(tab.closest('ul'));
    const index = tabs.indexOf(tab);
    const next = {
        ArrowLeft: tabs.at(index - 1),
        ArrowRight: tabs[( index + 1 ) % tabs.length],
        Home: tabs[0],
        End: tabs.at(-1)
    }[event.key];

    if( next ) {
        event.preventDefault();
        next.click();
        next.focus();
    }
});

for( const list of document.querySelectorAll('.card-tabs ul') ) {
    markTabs(list);
}

// Zusammenfassung der Arbeitskopie: zum geänderten Feld springen und dafür den Tab wechseln
document.addEventListener('click', event =>
{
    const link = event.target.closest('a[data-change-link]');
    const field = link && document.getElementById(link.hash.slice(1));

    if( !field ) {
        return;
    }

    event.preventDefault();

    const tab = field.closest('.card-fieldset.x')?.className.match(/_tab-(\S+)/)[1];

    if( tab ) {
        document.querySelector(`.card-tabs button[data-tab="${CSS.escape(tab)}"]`).click();
    }

    // Nur senkrecht scrollen (scrollIntoView verschiebt schmale Fenster auch seitlich)
    const offset = parseFloat(getComputedStyle(field).scrollMarginTop) || 0;
    window.scrollTo({ top: field.getBoundingClientRect().top + window.scrollY - offset, behavior: 'smooth' });
});
