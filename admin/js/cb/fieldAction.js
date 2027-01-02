// Feld-Typ Aktion: Knopf schickt die Eingaben an den Server und schreibt dessen Antwort in die Felder
// options: { url, text: { run, error, access } } Das Übrige steht am Knopf, data-prefix = Anfang der Namen der Felder

import { claimClient, openClient } from 'page/client';

// Rich-Text-Editor (CKEditor) des Feldes, falls vorhanden
function editor(input) {
    return input.closest('.card-content')?.querySelector('.ck-editor__editable')?.ckeditorInstance ?? null;
}

export default function(element, { url, text })
{
    const button = element.querySelector('._fieldAction');
    const { prefix, field, container, zone, hash } = button.dataset;
    const message = element.querySelector('.card-action-message');
    const form = element.closest('form');

    // Aktuelle Werte aller Felder auf derselben Ebene (Beitrag bzw. Absatz)
    function collect()
    {
        const values = {};

        for( const input of form.elements )
        {
            const match = input.name?.startsWith(prefix) && input.name.slice(prefix.length).match(/^\[(\d+)\](?:\[(date|time|lat|lng)\])?$/);

            if( !match || input.type === 'checkbox' || input.type === 'radio' ) {
                continue;
            }

            if( match[2] ) {
                ( values[match[1]] ??= {} )[match[2]] = input.value;
            } else {
                values[match[1]] = editor(input)?.getData() ?? $(input).val();
            }
        }

        return values;
    }

    // Wert in ein Formularfeld schreiben, als hätte ihn jemand eingegeben (für Zeichenzähler, Vorschau usw.)
    function write(name, value)
    {
        const input = form.querySelector(`[name="${CSS.escape(name)}"]`);

        if( !input ) {
            return;
        }

        const instance = editor(input);

        if( instance ) {
            instance.setData(value);
        } else {
            $(input).val(value);
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    button.addEventListener('click', () =>
    {
        if( button.classList.contains('disabled') ) {
            return;
        }

        button.classList.add('disabled');
        message.classList.remove('error');
        message.textContent = text.run;

        $.ajax({
            url,
            method: 'POST',
            dataType: 'json',
            data: { field, container, zone, hash, ...openClient(), values: JSON.stringify(collect()) }
        }).done(result =>
        {
            claimClient();

            for( const [id, { type, value }] of Object.entries(result.fields ?? {}) )
            {
                const parts = { date: ['date', 'time'], coordinates: ['lat', 'lng'] }[type];

                if( parts ) {
                    parts.forEach(part => write(`${prefix}[${id}][${part}]`, value[part]));
                } else {
                    write(`${prefix}[${id}]`, value);
                }
            }

            message.classList.toggle('error', !result.ok);
            message.textContent = result.message || text.error;
        }).fail(xhr =>
        {
            message.classList.add('error');
            message.textContent = xhr.status === 403 ? text.access : text.error;
        }).always(() => button.classList.remove('disabled'));
    });
}
