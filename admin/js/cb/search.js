// Suchmaske: Blöcke (UND) mit Zeilen (ODER) hinzufügen und löschen, Vergleiche passend zum gewählten Feld
// options: { area, container, lookup } lookup = ID des Link-Feldes, wenn es mehrere Ziel-Container hat

const url = new URL('../../ajax/', import.meta.url).href;

// Vergleiche, die es für einen Feldtyp gibt. Alle übrigen Typen kennen alles außer Ja und Nein.
function isPossible(type, operator)
{
    const isBoolean = ['booleanTrue', 'booleanFalse'].includes(operator);

    return {
        boolean: isBoolean,
        datetime: !isBoolean && !['regex', 'in'].includes(operator),
        select: ['equal', 'empty'].includes(operator)
    }[type] ?? !isBoolean;
}

export default function(form, { area, container = null, lookup = null })
{
    const body = form.querySelector('.card-body');
    const load = (file, data) => $.get(url + file, { area, container, ...data });
    const lineOf = row => ({ set: row.closest('.card-search').dataset.set, line: row.dataset.line });

    // Eingabe für den Wert neu laden und den bisherigen Text übernehmen
    function loadValue(row, field)
    {
        const value = row.querySelector('.card-search-value');
        const text = value.querySelector('input')?.value;

        value.replaceChildren();

        load('searchField.php', { lookup, field, ...lineOf(row) }).done(html => {
            $(value).append(html);

            if( text !== undefined ) {
                $(value).find('input').val(text);
            }

            toggleValue(row);
        });
    }

    function changeField(row, list)
    {
        const { type } = list.selectedOptions[0].dataset;
        const operator = row.querySelector('.card-search-operator select');
        const before = operator.value;

        for( const option of operator.options ) {
            option.classList.toggle('x', !isPossible(type, option.value));
        }

        if( type === 'boolean' ) {
            operator.value = 'booleanTrue';
            row.querySelector('.card-search-value').replaceChildren();
            return;
        }

        operator.value = ['datetime', 'select'].includes(type) && isPossible(type, before) ? before : 'equal';
        loadValue(row, list.value);
    }

    // Beim Vergleich "leer" gibt es keinen Wert
    function toggleValue(row)
    {
        const isEmpty = row.querySelector('.card-search-operator select').value === 'empty';

        for( const input of row.querySelectorAll('.card-search-value :is(input, select)') ) {
            input.classList.toggle('x', isEmpty);
        }
    }

    function remove(row)
    {
        const set = row.closest('.card-search');

        if( set.querySelectorAll('.card-search-row').length > 1 ) {
            row.remove();
        }
        else if( body.querySelectorAll('.card-search').length > 1 ) {
            // Mit dem Block verschwindet auch ein "und" davor oder danach
            const and = [set.previousElementSibling, set.nextElementSibling].find(element => element?.matches('.card-search-and'));
            and?.remove();
            set.remove();
        }
        // Die letzte Zeile bleibt stehen, nur leer
        else {
            row.querySelector('.card-search-condition select').value = 'include';
            row.querySelector('.card-search-field select').selectedIndex = 0;
            row.querySelector('.card-search-value').replaceChildren();
            changeField(row, row.querySelector('.card-search-field select'));
        }
    }

    form.addEventListener('change', event =>
    {
        const row = event.target.closest('.card-search-row');

        if( event.target.closest('.card-search-field') ) {
            changeField(row, event.target);
        } else if( event.target.closest('.card-search-operator') ) {
            toggleValue(row);
        }
    });

    form.addEventListener('click', event =>
    {
        const row = event.target.closest('.card-search-row');

        if( event.target.closest('[data-search-and]') ) {
            load('searchAnd.php', { field: lookup }).done(html => $(body).append(html));
        }
        else if( event.target.closest('[data-search-or]') ) {
            load('searchOr.php', { field: lookup, set: lineOf(row).set }).done(html => $(row).after(html));
        }
        else if( event.target.closest('[data-search-delete]') ) {
            remove(row);
        }
    });
}
