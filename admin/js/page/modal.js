// Fenster (.modal) öffnen und schließen. Ein Link öffnet das Fenster mit der ID aus data-modal.

// Der Hintergrund ist nicht scrollbar, solange ein Fenster offen ist
function openModal(id)
{
    // Einige Seiten haben nur ein Fenster und verwenden eine abweichende ID
    const modal = document.querySelector(`.modal#${CSS.escape(id)}`);

    for( const element of modal ? [modal] : document.querySelectorAll('.modal') ) {
        element.classList.remove('x');
    }

    document.documentElement.style.overflow = 'hidden';
    ( modal ?? document ).querySelector('.modal .focus')?.focus();
}

function closeModals()
{
    for( const modal of document.querySelectorAll('.modal') ) {
        modal.classList.add('x');
    }

    document.documentElement.style.overflow = 'auto';
}

document.addEventListener('click', event =>
{
    const link = event.target.closest('a[data-modal]');

    if( link ) {
        event.preventDefault();
        openModal(link.dataset.modal);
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
