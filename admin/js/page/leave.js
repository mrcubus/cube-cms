// Ungespeicherte Änderungen: Escape, "Abbrechen" und andere Links verlassen eine Maske erst nach Rückfrage

const form = document.getElementById('formSubmit');
let initialState = null;
let closeDialog = null;

// Aktueller Inhalt des Formulars als Text
function formState()
{
    const state = [...new FormData(form)].map(([name, value]) => [
        name,
        // Leere Upload-Felder liefern bei jedem Auslesen eine neue Uhrzeit
        value instanceof File ? ( value.name && [value.name, value.size, value.lastModified] ) : value
    ]);

    // CKEditor schreibt seinen Inhalt erst beim Absenden ins Formularfeld
    for( const { ckeditorInstance } of form.querySelectorAll('.ck-editor__editable') ) {
        if( ckeditorInstance ) {
            state.push(['ckeditor', ckeditorInstance.getData()]);
        }
    }

    return JSON.stringify(state);
}

// Ausgangszustand erst bei der ersten Eingabe merken: Dann haben Editoren, Karten und Eingabemasken
// ihre Felder bereits vorbelegt und werden nicht als Änderung gewertet
if( form ) {
    for( const type of ['pointerdown', 'mousedown', 'touchstart', 'keydown', 'beforeinput', 'paste', 'dragenter'] ) {
        document.addEventListener(type, () => { initialState ??= formState(); }, { capture: true, passive: true });
    }
}

// Rückfrage anzeigen
function openDialog(url)
{
    const text = JSON.parse(document.body.dataset.formUnsaved);
    const lastFocus = document.activeElement;
    const dialog = document.createElement('div');

    dialog.className = 'modal';
    dialog.id = 'lightboxUnsaved';
    dialog.setAttribute('role', 'alertdialog');
    dialog.setAttribute('aria-modal', 'true');
    dialog.setAttribute('aria-labelledby', 'lightboxUnsavedHeadline');
    dialog.setAttribute('aria-describedby', 'lightboxUnsavedText');
    dialog.innerHTML = `
        <div class="modal-content">
            <div class="modal-header"><div class="row"><div class="col"><h5 id="lightboxUnsavedHeadline"></h5></div><div class="col"><a href="javascript:;" class="close"></a></div></div></div>
            <div class="modal-body"><p id="lightboxUnsavedText"></p></div>
            <div class="modal-footer"><div class="row"><div class="col"><a href="javascript:;" class="btn btn-ghost btn-white stay"></a></div><div class="col"><a href="javascript:;" class="btn btn-red discard"></a></div></div></div>
        </div>
        <div class="modal-blur"></div>`;

    dialog.querySelector('h5').textContent = text.headline;
    dialog.querySelector('p').textContent = text.text;
    dialog.querySelector('.close').textContent = text.close;
    dialog.querySelector('.stay').textContent = text.stay;
    dialog.querySelector('.discard').textContent = text.discard;

    // Escape schließt nur die Rückfrage. Eine gehaltene Taste wird ignoriert, sonst wäre sie sofort wieder zu.
    function onKeydown(event)
    {
        if( event.key !== 'Escape' ) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();

        if( !event.repeat ) {
            closeDialog();
        }
    }

    closeDialog = () =>
    {
        window.removeEventListener('keydown', onKeydown, true);
        dialog.remove();
        document.documentElement.style.overflow = 'auto';
        closeDialog = null;
        lastFocus?.focus?.();
    };

    window.addEventListener('keydown', onKeydown, true);

    dialog.addEventListener('click', event => {
        if( event.target.closest('.discard') ) {
            window.location.href = url;
        } else if( event.target.closest('.close, .stay, .modal-blur') ) {
            closeDialog();
        }
    });

    document.body.append(dialog);
    document.documentElement.style.overflow = 'hidden';

    // Fokus auf der sicheren Auswahl, damit Enter nichts verwirft
    dialog.querySelector('.stay').focus();
}

// Maske verlassen, bei ungespeicherten Änderungen erst nach Rückfrage. unsaved: gilt immer als geändert
export function leave(url, unsaved, event)
{
    if( closeDialog ) {
        return;
    }

    if( form && ( unsaved || ( initialState !== null && formState() !== initialState ) ) )
    {
        // Die allgemeine Behandlung von Escape (modal.js) würde die Rückfrage sofort wieder schließen
        event.stopImmediatePropagation();

        // Gehaltene Taste: Rückfrage nur beim ersten Druck öffnen
        if( !event.repeat ) {
            openDialog(url);
        }

        return;
    }

    window.location.href = url;
}

// Links verhalten sich wie Escape, aber nur in Bearbeiten-Masken (dort gibt es den Knopf "Abbrechen", a[data-leave]).
// Ausgenommen ist alles, was die Maske nicht verlässt: neuer Tab, Download, Sprungmarken, Links im Editor
// und Links, um die sich bereits ein anderes Skript kümmert.
document.addEventListener('click', event =>
{
    const link = event.target.closest('a[href]');
    const cancel = document.querySelector('a[data-leave]');

    if(
        !link || !cancel || event.defaultPrevented ||
        event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ||
        !/^https?:$/.test(link.protocol) || link.hasAttribute('download') ||
        ( link.target && link.target !== '_self' ) ||
        ( link.hash && link.href.split('#')[0] === window.location.href.split('#')[0] ) ||
        link.closest('[contenteditable]')
    ) {
        return;
    }

    event.preventDefault();
    leave(link.href, cancel.dataset.leave === '1', event);
});
