// Absätze durch Ziehen oder mit den Pfeiltasten sortieren

import { reorder } from 'page/reorder';

export default function(element)
{
    $(element).sortable({
        axis: 'y',
        forcePlaceholderSize: true,
        handle: '.card-embed-controls',
        items: '> .card-embed',
        placeholder: 'placeholder',
        revert: 200,
        start: (event, ui) => ui.placeholder.height(ui.item.outerHeight() - 4),
        tolerance: 'pointer'
    });

    reorder(element, '.card-embed', '.card-embed-controls');

    // Verhindert, dass beim Ziehen Text markiert wird
    element.addEventListener('selectstart', event => {
        const target = event.target.nodeType === Node.TEXT_NODE ? event.target.parentElement : event.target;

        if( target.closest('.card-embed-controls') ) {
            event.preventDefault();
        }
    });
}
