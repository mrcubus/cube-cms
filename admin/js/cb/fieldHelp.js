// Hilfetext eines Feldes im Fenster #fieldHelpModal anzeigen (Info-Icon, siehe cbHelpLabel() in PHP)

export default function(modal)
{
    let opener = null;

    // Am Dokument, weil Absätze nachgeladen werden
    document.addEventListener('click', event =>
    {
        const button = event.target.closest('._fieldHelp');

        if( !button ) {
            return;
        }

        event.preventDefault();

        const text = button.parentElement.querySelector(':scope > template._fieldHelpContent');

        modal.querySelector('.modal-header h5').textContent = button.dataset.title;
        modal.querySelector('.card-help-text').replaceChildren(...( text ? [text.content.cloneNode(true)] : [] ));
        modal.classList.remove('x');
        opener = button;

        // Hintergrund nicht mehr scrollbar
        document.documentElement.style.overflow = 'hidden';
        modal.querySelector('.close').focus();
    });

    // Nach dem Schließen den Cursor zurück auf das Info-Icon setzen
    new MutationObserver(() => {
        if( opener && modal.classList.contains('x') ) {
            opener.focus();
            opener = null;
        }
    }).observe(modal, { attributeFilter: ['class'] });
}
