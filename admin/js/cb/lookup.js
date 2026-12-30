// Liste verknüpfter Beiträge: entfernen und auf Wunsch sortieren. Das Feld davor enthält die IDs, mit Komma getrennt.
// options: { sortable }

import { reorder } from 'page/reorder';

export default function(list, { sortable })
{
    const field = list.previousElementSibling;

    function update() {
        field.value = [...list.querySelectorAll('li:not(.placeholder)')].map(item => item.dataset.article).join(',');
    }

    // Einträge kommen auch später dazu (selectPost.js), deshalb an der Liste
    list.addEventListener('click', event => {
        if( event.target.closest('.remove') ) {
            event.target.closest('li').remove();
            update();
        }
    });

    if( sortable ) {
        $(list).sortable({
            cursor: 'ns-resize',
            distance: 0,
            forcePlaceholderSize: true,
            items: 'li',
            handle: '.name',
            placeholder: 'placeholder',
            revert: 250,
            start: (event, ui) => ui.item.addClass('sortable-drag'),
            stop: (event, ui) => ui.item.removeClass('sortable-drag'),
            tolerance: 'pointer',
            update
        });

        reorder(list, 'li', '.name', update);
    }
}
