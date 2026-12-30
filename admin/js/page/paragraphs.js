// Absätze der Bearbeiten-Maske: hinzufügen, löschen, auf- und zuklappen (sortieren: cb/embeds.js)

import { ajax } from 'page/ajax';
import { cbStart } from 'cb/start';

function add(button)
{
    const { target: container, path, sortable } = button.dataset;

    ajax('addRelation', { container, path, sort: sortable }).done(html =>
    {
        const content = button.closest('.card-content');
        let list = content.querySelector(`.card-embeds[data-embed="${CSS.escape(path)}"]`);

        // Ohne Absätze gibt es auch keine Liste
        if( !list )
        {
            list = document.createElement('div');
            list.className = 'card-embeds';
            list.dataset.embed = path;

            if( sortable === '1' ) {
                list.dataset.cb = 'embeds';
            }

            content.prepend(list);
        }

        $(list).append(html);
        cbStart(list);
    });
}

function remove(paragraph)
{
    const list = paragraph.closest('.card-embeds');

    paragraph.remove();

    if( !list.querySelector(':scope > .card-embed') ) {
        list.remove();
    }
}

function toggle(link)
{
    // Klasse "close" = der Absatz ist offen, das Symbol schließt ihn
    const closed = !link.classList.toggle('close');
    const { toggle: hash } = link.dataset;

    link.setAttribute('aria-expanded', !closed);
    link.closest('.card-embed').querySelector(':scope > .toggle-class').classList.toggle('x', closed);

    // Neue Absätze haben noch keinen Namen, unter dem sich der Zustand merken lässt
    if( hash ) {
        ajax('embed', { hash, set: closed ? 1 : 0 });
    }
}

document.addEventListener('click', event =>
{
    const button = event.target.closest('.addRelation[data-target]');

    // Dieselbe Leiste gibt es auch bei Freigabestufen und Zuordnungen, die haben eigene Bausteine
    const controls = event.target.closest('.card-embeds[data-embed] > .card-embed > .card-embed-controls');

    if( button ) {
        add(button);
    }
    else if( controls && event.target.closest('.delete') ) {
        remove(controls.closest('.card-embed'));
    }
    else if( controls && event.target.closest('.open-close') ) {
        toggle(event.target.closest('.open-close'));
    }
});
