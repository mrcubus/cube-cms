// Aufklappmenüs: Auswahl des Mandanten im Kopf, Sortierung und Container über den Übersichten

const buttons = 'header .clients > a.btn, .card-overview-search .dropdown .sort';

function closeMenus(except) {
    for( const button of document.querySelectorAll(buttons) ) {
        if( button !== except ) {
            button.nextElementSibling?.classList.add('x');
        }
    }
}

document.addEventListener('click', event =>
{
    const button = event.target.closest(buttons);

    // Ein Klick in die offene Liste lässt sie offen
    if( button ) {
        closeMenus(button);
        button.nextElementSibling.classList.toggle('x');
    }
    else if( !event.target.closest(`:is(${buttons}) + ul`) ) {
        closeMenus();
    }
});

document.addEventListener('keydown', event => {
    if( event.key === 'Escape' ) {
        closeMenus();
    }
});
