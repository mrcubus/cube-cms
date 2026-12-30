// Hilfetext eines Feldes im Fenster #fieldHelpModal anzeigen (Info-Icon, siehe cbHelpLabel() in PHP)

import { enterDialog } from 'page/dialog';

export default function(modal)
{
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
        // Schließen und den Fokus zurücksetzen: page/modal.js
        enterDialog(modal);
    });
}
