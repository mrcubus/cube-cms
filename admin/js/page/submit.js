// Link schickt ein Formular ab: data-submit = ID des Formulars

document.addEventListener('click', event => {
    const link = event.target.closest('a[data-submit]');

    if( link ) {
        event.preventDefault();
        document.getElementById(link.dataset.submit).submit();
    }
});
