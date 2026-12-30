// Stufen eines Freigabe-Prozesses hinzufügen, löschen und verschieben
// options: { label } Überschrift einer Stufe mit %d als Nummer

import { reorder } from 'page/reorder';

export default function(element, { label })
{
    const list = element.querySelector('#approvalStepList');
    let counter = list.children.length + 1;

    // Nummern neu vergeben. Die erste Stufe hat kein „Bei Ablehnung zurück an vorherige Stufe“
    function renumber()
    {
        const items = [...list.children].filter(item => item.matches('.approval-step'));

        items.forEach((item, index) => {
            item.querySelector('.approval-step-number').textContent = label.replace('%d', index + 1);
            item.querySelector('.approval-onreject').classList.toggle('x', index === 0);
            item.querySelector('[data-step-remove]').classList.toggle('x', items.length < 2);
        });

        // Eine einzelne Stufe lässt sich nicht verschieben
        list.classList.toggle('sortable', items.length > 1);
        $(list).sortable('option', 'disabled', items.length < 2);
    }

    // Reihenfolge durch Ziehen ändern (wie bei Absätzen)
    $(list).sortable({
        axis: 'y',
        forcePlaceholderSize: true,
        handle: '.card-embed-controls',
        items: '> .approval-step',
        placeholder: 'placeholder',
        revert: 200,
        start: (event, ui) => ui.placeholder.height(ui.item.outerHeight() - 4),
        tolerance: 'pointer',
        update: renumber
    });

    reorder(list, '.approval-step', '.card-embed-controls', renumber);

    element.addEventListener('click', event =>
    {
        if( event.target.closest('[data-step-add]') ) {
            const html = document.getElementById('approvalStepTemplate').innerHTML.replaceAll('__KEY__', `n${counter++}`);
            list.insertAdjacentHTML('beforeend', html.trim());
            renumber();
        }
        else if( event.target.closest('[data-step-remove]') ) {
            event.target.closest('.approval-step').remove();
            renumber();
        }
    });

    element.addEventListener('change', event => {
        if( event.target.matches('[data-step-mode]') ) {
            event.target.closest('.card-content').querySelector('.approval-min').classList.toggle('x', event.target.value !== 'min');
        }
    });

    renumber();
}
