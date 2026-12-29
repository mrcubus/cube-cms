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

// Nur anzeigen, ohne zu merken
export function showTab(link)
{
    for( const other of link.closest('ul').querySelectorAll('a.a') ) {
        other.classList.remove('a');
    }

    link.classList.add('a');

    for( const fieldset of link.closest('.card-tabs').parentElement.querySelectorAll(':scope > .card-body > .card-fieldset') ) {
        fieldset.classList.add('x');
    }

    for( const fieldset of document.querySelectorAll(`._tab-${CSS.escape(link.dataset.tab)}`) ) {
        fieldset.classList.remove('x');
    }
}

document.addEventListener('click', event =>
{
    const link = event.target.closest('.card-tabs a[data-tab]');

    if( link ) {
        showTab(link);
        remember(link.dataset);
    }
});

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
        document.querySelector(`.card-tabs a[data-tab="${CSS.escape(tab)}"]`).click();
    }

    // Nur senkrecht scrollen (scrollIntoView verschiebt schmale Fenster auch seitlich)
    const offset = parseFloat(getComputedStyle(field).scrollMarginTop) || 0;
    window.scrollTo({ top: field.getBoundingClientRect().top + window.scrollY - offset, behavior: 'smooth' });
});
