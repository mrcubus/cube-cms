// Fenster (.modal) öffnen und schließen. Ein Knopf öffnet das Fenster mit der ID aus data-modal.

import { enterDialog, leaveDialog } from 'page/dialog';

function openModal(id)
{
    // Einige Seiten haben nur ein Fenster und verwenden eine abweichende ID
    const modal = document.querySelector(`.modal#${CSS.escape(id)}`);

    for( const element of modal ? [modal] : document.querySelectorAll('.modal') ) {
        element.classList.remove('x');
    }

    const dialog = modal ?? document.querySelector('.modal');

    if( dialog ) {
        enterDialog(dialog);
    }
}

function closeModals()
{
    for( const modal of document.querySelectorAll('.modal') ) {
        modal.classList.add('x');
    }

    leaveDialog();
}

document.addEventListener('click', event =>
{
    const button = event.target.closest('[data-modal]');

    if( button ) {
        event.preventDefault();
        openModal(button.dataset.modal);
    }
    // Knopf im Fenster oder Klick daneben
    else if( event.target.closest('.modal .close, .modal-blur') ) {
        event.preventDefault();
        closeModals();
    }
});

document.addEventListener('keydown', event => {
    if( event.key === 'Escape' ) {
        closeModals();
    }
});
