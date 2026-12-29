// Formular mit Dateien. Zu große Formulare verwirft der Server ganz, samt aller Texte. Deshalb hier vor dem Absenden prüfen,
// solange die Eingaben noch da sind. Die Grenzen (0 = unbegrenzt) und Meldungen stehen im <form>, siehe Http\UploadLimit.

// Je Formular: wie viele Vorschauen noch entstehen und was danach zu tun ist
const states = new WeakMap();

function stateOf(form)
{
    if( !states.has(form) ) {
        states.set(form, { pending: 0, submitLater: null });
    }

    return states.get(form);
}

// Meldung, wenn die Dateien zu groß sind, sonst null. Mit input nur diese Datei und die Summe.
function findError(form, input)
{
    const limitFile = Number(form.dataset.uploadFile);
    const limitTotal = Number(form.dataset.uploadTotal);
    const text = JSON.parse(form.dataset.uploadText);
    const encoder = new TextEncoder();
    let total = 0;

    for( const field of input ? [input] : form.querySelectorAll('input[type="file"]') ) {
        for( const file of field.files ) {
            if( limitFile && file.size > limitFile ) {
                return text.file.replace('{name}', () => file.name);
            }
        }
    }

    // Jedes Feld braucht zusätzlich Trennzeile und Kopf: großzügig 300 Byte
    for( const [name, value] of new FormData(form) ) {
        total += 300 + encoder.encode(name).length + ( value instanceof File ? value.size + encoder.encode(value.name).length : encoder.encode(value).length );
    }

    return limitTotal && total > limitTotal ? text.total : null;
}

// Gleich nach der Auswahl unter dem Feld melden, ohne Datei verschwindet die Meldung
function check(input)
{
    const place = input.closest('.dropzone, .uploadfile');
    const error = input.files.length ? findError(input.form, input) : null;

    if( place.nextElementSibling?.matches('.upload-error') ) {
        place.nextElementSibling.remove();
    }

    document.getElementById('uploadError')?.remove();

    if( error )
    {
        const message = document.createElement('p');
        message.className = 'upload-error';
        message.setAttribute('role', 'alert');
        message.textContent = error;
        place.after(message);
    }
}

// Darf das Formular jetzt abgeschickt werden? Wenn nicht, steht die Meldung oben auf der Seite.
function isAllowed(form)
{
    const error = findError(form);

    document.getElementById('uploadError')?.remove();

    if( !error ) {
        return true;
    }

    const list = document.createElement('ul');
    list.className = 'page-error';
    list.id = 'uploadError';
    list.setAttribute('role', 'alert');
    list.innerHTML = '<li><span></span></li>';
    list.querySelector('span').textContent = error;
    form.closest('.page-body').before(list);
    window.scrollTo(0, 0);

    // Strg+S sperrt sich nach dem ersten Abschicken, bis die Seite wieder angezeigt wird (cb/shortcut.js)
    window.dispatchEvent(new Event('pageshow'));

    return false;
}

// Absenden verzögern, bis promise fertig ist (Vorschau einer PDF)
export function waitFor(form, promise)
{
    const state = stateOf(form);
    state.pending++;

    promise.finally(() =>
    {
        state.pending--;

        if( state.pending === 0 ) {
            state.submitLater?.();
            state.submitLater = null;
        }
    });
}

export default function(form)
{
    const state = stateOf(form);

    form.addEventListener('change', event => {
        if( event.target.matches('input[type="file"]') ) {
            check(event.target);
        }
    });

    // Abgeschickt wird mit form.submit() (Link "Speichern", Strg+S) ...
    form.submit = () =>
    {
        if( !isAllowed(form) ) {
            return;
        }

        if( state.pending > 0 ) {
            state.submitLater = () => form.submit();
            return;
        }

        HTMLFormElement.prototype.submit.call(form);
    };

    // ... oder mit einem Knopf, sein Wert gehört dann zum Formular
    form.addEventListener('submit', event =>
    {
        if( !isAllowed(form) ) {
            event.preventDefault();
        }
        else if( state.pending > 0 ) {
            event.preventDefault();
            state.submitLater = () => form.requestSubmit(event.submitter);
        }
    });
}
