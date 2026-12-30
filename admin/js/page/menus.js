// Aufklappmenüs: Auswahl des Mandanten im Kopf, Sortierung und Container über den Übersichten

const buttons = 'header .clients > button, .card-overview-search .dropdown .sort';

function toggleMenu(button, open)
{
    button.nextElementSibling?.classList.toggle('x', !open);
    button.setAttribute('aria-expanded', open);
}

const isOpen = button => button.getAttribute('aria-expanded') === 'true';

function closeMenus(except) {
    for( const button of document.querySelectorAll(buttons) ) {
        if( button !== except ) {
            toggleMenu(button, false);
        }
    }
}

document.addEventListener('click', event =>
{
    const button = event.target.closest(buttons);

    // Ein Klick in die offene Liste lässt sie offen
    if( button ) {
        closeMenus(button);
        toggleMenu(button, !isOpen(button));
    }
    else if( !event.target.closest(`:is(${buttons}) + ul`) ) {
        closeMenus();
    }
});

document.addEventListener('keydown', event => {
    if( event.key === 'Escape' )
    {
        // Wer in der Liste steht, landet wieder auf dem Knopf und nicht am Anfang der Seite
        const button = [...document.querySelectorAll(buttons)].find(isOpen);

        if( button?.nextElementSibling.contains(document.activeElement) ) {
            button.focus();
        }

        closeMenus();
    }
});

// Mit der Tabulatortaste aus der Liste heraus: sie verdeckt sonst, was danach kommt
document.addEventListener('focusin', event => {
    if( !event.target.closest(`:is(${buttons}), :is(${buttons}) + ul`) ) {
        closeMenus();
    }
});

// Anfangs sind alle zu, Screenreader sollen es wissen
closeMenus();