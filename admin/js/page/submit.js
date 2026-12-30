// Knopf schickt ein Formular ab: data-submit = ID des Formulars

document.addEventListener('click', event => {
    const button = event.target.closest('[data-submit]');

    if( button ) {
        event.preventDefault();
        document.getElementById(button.dataset.submit).submit();
    }
});
