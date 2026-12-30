// Reihenfolge einer Liste mit den Pfeiltasten ändern, zusätzlich zum Ziehen mit der Maus

const text = JSON.parse(document.body.dataset.reorder ?? '{}');

// Screenreader lesen vor, was hier hineingeschrieben wird. Im Fenster muss es im Fenster stehen, der Rest der Seite ist gesperrt.
function announce(list, message)
{
    const place = list.closest('.modal') ?? document.body;
    let status = place.querySelector(':scope > .reorder-status');

    if( !status ) {
        status = document.createElement('div');
        status.className = 'reorder-status';
        status.setAttribute('role', 'status');
        place.append(status);
    }

    status.textContent = message;
}

// item: Einträge der Liste, handle: Teil des Eintrags, an dem man ihn zieht, update: nach jeder Änderung
export function reorder(list, item, handle, update = () => {})
{
    const items = () => [...list.children].filter(element => element.matches(item));

    function prepare()
    {
        for( const element of items() )
        {
            const target = element.querySelector(handle);

            if( target && !target.hasAttribute('tabindex') ) {
                target.tabIndex = 0;
                target.setAttribute('role', 'group');
                target.setAttribute('aria-label', `${text.move}: ${element.querySelector('.name, label')?.textContent.trim() ?? ''}`.replace(/: $/, ''));
            }
        }
    }

    list.addEventListener('keydown', event =>
    {
        const up = event.key === 'ArrowUp';

        if( ( !up && event.key !== 'ArrowDown' ) || event.ctrlKey || event.altKey || event.metaKey || event.shiftKey || !event.target.matches(handle) ) {
            return;
        }

        // Absätze können selbst Listen enthalten, die kümmern sich um ihre Einträge
        const all = items();
        const index = all.findIndex(element => element.querySelector(handle) === event.target);

        if( index < 0 ) {
            return;
        }

        event.preventDefault();
        const other = all[index + ( up ? -1 : 1 )];

        if( !other ) {
            return;
        }

        // Der Nachbar wechselt die Seite, nicht der Eintrag selbst: So behält er den Fokus
        all[index][up ? 'after' : 'before'](other);
        event.target.scrollIntoView({ block: 'nearest' });
        update();
        announce(list, text.moved.replace('%1$d', index + ( up ? 0 : 2 )).replace('%2$d', all.length));
    });

    // Einträge können später dazukommen
    new MutationObserver(prepare).observe(list, { childList: true });
    prepare();
}
