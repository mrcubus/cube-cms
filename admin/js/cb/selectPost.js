// Dialog zum Verknüpfen: ausgewählten Beitrag in die Maske übernehmen, die den Dialog geöffnet hat
// options: { replace } nur ein Eintrag erlaubt, der bisherige wird ersetzt

export default function(element, { replace })
{
    element.addEventListener('click', event =>
    {
        const link = event.target.closest('.selectPost');

        if( !link ) {
            return;
        }

        event.preventDefault();

        const id = link.dataset.attr;
        const title = ( link.closest('tr')?.querySelector('.selectPost') ?? link.querySelector('.name') ).textContent;

        // Eingabefeld (IDs mit Komma getrennt) und Liste der Titel
        const parentId = element.querySelector('.card-gallery, .card-table').dataset.parent;
        const field = parent.document.getElementById(parentId);
        const list = parent.document.querySelector(`._lookup${parentId}`);
        let ids = field.value ? field.value.split(',') : [];

        if( replace ) {
            ids = [];
            list.replaceChildren();
        }

        if( !ids.includes(id) )
        {
            ids.push(id);
            field.value = ids.join(',');

            // Der Titel ist reiner Text und darf in der Maske nicht als HTML gelesen werden
            const item = parent.document.createElement('li');
            item.dataset.article = id;
            item.innerHTML = '<div><span class="name"><span></span></span><span class="remove"><button type="button"></button></span></div>';
            item.querySelector('.name span').textContent = title;
            item.querySelector('.remove button').setAttribute('aria-label', `${list.dataset.remove}: ${title}`);
            list.append(item);
        }

        parent.$.featherlight.close();
    });
}
