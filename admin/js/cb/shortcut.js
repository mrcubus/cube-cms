// Tastenkürzel, siehe cbShortcut() in PHP
// options: { key, url } wechselt die Seite, { key, form } schickt das Formular ab, { save: form } dasselbe mit Strg+S

import { leave } from 'page/leave';

// Buchstaben gelten nicht beim Tippen und nicht, solange ein Dialog offen ist (Escape schließt dann nur den Dialog)
function pressed(event, key)
{
    return typeof event.key === 'string' && event.key.toLowerCase() === key
        && !event.ctrlKey && !event.metaKey && !event.altKey
        && !event.target.closest?.('input, textarea, select, [contenteditable]')
        && !document.querySelector('.modal:not(.x)');
}

// Strg+S (Mac: Cmd+S), auch aus Eingabefeldern und dem Code-Editor heraus
function save(event)
{
    return typeof event.key === 'string' && event.key.toLowerCase() === 's' && ( event.ctrlKey || event.metaKey ) && !event.altKey && !event.shiftKey;
}

export default function(element, { key, url, form, save: saveForm, unsaved })
{
    // Verhindert doppeltes Abschicken bei gehaltener Taste
    let sent = false;
    window.addEventListener('pageshow', () => { sent = false; });

    // Vor allen anderen Behandlungen der Taste: Der Code-Editor soll Strg+S nicht abfangen, und die allgemeine
    // Behandlung von Escape (page/modal.js) schließt Dialoge, deshalb muss hier vorher geprüft werden, ob einer offen ist
    window.addEventListener('keydown', event =>
    {
        if( saveForm ? !save(event) : !pressed(event, key) ) {
            return;
        }

        if( url )
        {
            event.preventDefault();

            // Escape fragt bei ungespeicherten Änderungen vorher nach
            if( key === 'escape' ) {
                leave(url, unsaved, event);
            } else {
                window.location.href = url;
            }

            return;
        }

        const target = document.getElementById(form ?? saveForm);

        if( target ) {
            event.preventDefault();

            if( !sent ) {
                sent = true;
                target.submit();
            }
        }
    }, true);
}
