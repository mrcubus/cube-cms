// Icon eines Containers aussuchen: Fenster #lightboxIcons, übernommen wird in #_icon und den Knopf #_iconPicker

// Suchbegriff vereinheitlichen (Groß-/Kleinschreibung, Umlaute, Akzente)
function normalize(value)
{
    return String(value).toLowerCase().replace(/ä/g, 'ae').replace(/ö/g, 'oe').replace(/ü/g, 'ue').replace(/ß/g, 'ss')
        .normalize('NFD').replace(/[\u0300-\u036f]/g, '');
}

export default function(element)
{
    const search = element.querySelector('#iconPickerSearch');
    const items = [...element.querySelectorAll('[data-icon]')];
    const button = document.getElementById('_iconPicker');

    // Nicht passende Icons ausblenden
    function filter()
    {
        const query = normalize(search.value.trim());

        for( const item of items ) {
            item.classList.toggle('x', !normalize(item.dataset.search).includes(query));
        }

        element.querySelector('#iconPickerEmpty').classList.toggle('x', items.some(item => !item.classList.contains('x')));
    }

    search.addEventListener('input', filter);

    // Enter in der Suche übernimmt das erste sichtbare Icon
    search.addEventListener('keydown', event => {
        if( event.key === 'Enter' ) {
            event.preventDefault();
            items.find(item => !item.classList.contains('x'))?.click();
        }
    });

    // Beim Öffnen die Suche zurücksetzen
    button.addEventListener('click', () => {
        search.value = '';
        filter();
    });

    for( const item of items )
    {
        item.addEventListener('click', event => {
            event.preventDefault();

            const icon = item.dataset.icon === '0' ? null : item.querySelector('svg');

            document.getElementById('_icon').value = item.dataset.icon;
            button.querySelector('.icon-picker-preview').replaceChildren(...( icon ? [icon.cloneNode(true)] : [] ));
            button.querySelector('.icon-picker-name').textContent = item.querySelector(':scope > span:last-of-type').textContent;

            items.forEach(other => other.classList.toggle('a', other === item));

            element.querySelector('.close').click();
            button.focus();
        });
    }
}
