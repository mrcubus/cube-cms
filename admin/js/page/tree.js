// Einträge mit Untereinträgen auf- und zuklappen: Zeilen der Übersichten und Punkte der Navigation links

import { ajax } from 'page/ajax';

// Zeilen unter einem Eintrag entfernen, auch deren Untereinträge
function removeRows(parentId)
{
    for( const row of document.querySelectorAll(`tr[data-parent-id="${CSS.escape(parentId)}"]`) ) {
        removeRows(row.dataset.itemId);
        row.remove();
    }
}

function toggleRow(button)
{
    const row = button.closest('tr');
    const { area, itemId: id, containerId: container, lightbox } = row.dataset;

    function setState(open) {
        button.dataset.currentState = open ? 'open' : 'closed';
        button.classList.toggle('close', open);
        button.classList.toggle('open', !open);
        button.setAttribute('aria-expanded', open);
    }

    if( button.dataset.currentState === 'open' ) {
        removeRows(id);
        setState(false);
        ajax('toggleItem', { area, id, set: 'close' });
        return;
    }

    ajax('toggleItem', { area, id, set: 'open', container, group: button.dataset.level, lightbox }).done(html => {
        $(row).after(html);
        setState(true);
    }).fail(xhr => {
        // 401 = nicht mehr angemeldet, siehe session.js
        if( xhr.status !== 401 ) {
            alert('Error on loading hierarchical posts');
        }
    });
}

function toggleNavigation(link)
{
    const { item: id, area, state } = link.dataset;
    const open = state !== 'open';

    ajax('subnav', { area, id, set: open ? 'open' : 'close' }).done(() => {
        link.dataset.state = open ? 'open' : 'close';
        link.classList.toggle('open', open);
        link.setAttribute('aria-expanded', open);
        document.querySelector(`.nav-sub ul[data-parent="${CSS.escape(id)}"]`).classList.toggle('x', !open);
    });
}

document.addEventListener('click', event =>
{
    const row = event.target.closest('.card-table .flexbox .toggle');
    const link = event.target.closest('.nav-sub .toggle');

    if( row ) {
        event.preventDefault();
        toggleRow(row);
    }
    else if( link ) {
        event.preventDefault();
        toggleNavigation(link);
    }
});
