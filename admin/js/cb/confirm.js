// Vor dem Abschicken nachfragen. Fehlt im Formular eine Pflichtangabe, meldet das der Browser, ohne Rückfrage.
// options: { text }

export default function(element, { text })
{
    element.addEventListener('click', event => {
        if( !element.form.reportValidity() || !confirm(text) ) {
            event.preventDefault();
        }
    });
}
