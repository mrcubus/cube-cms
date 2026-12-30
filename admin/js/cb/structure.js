// Struktur eines Containers: Tabs, Reihen, Blöcke und Felder anordnen
// options: { newTab, tabName, headline, aria } Texte für neue Tabs und Reihen, aria = Namen der Knöpfe
//
// Aufbau: Tab (li) → .card-fieldset → Reihe .card-inside → .flex → .block → .field. Rechts steht die Liste der übrigen Felder.

import { markTabs } from 'page/tabs';

export default function(page, { newTab, tabName, headline, aria }) 
{
    const tabs = page.querySelector('.card-tabs ul');
    const list = page.querySelector('.structure-fields');
    const all = (selector, root = page) => [...root.querySelectorAll(selector)];
    const tabLinks = () => all('button[data-tab]', tabs);
    const fieldsetOf = tab => page.querySelector(`.card-fieldset[data-group="${CSS.escape(tab)}"]`);

    /* Speichern: Nach jeder Änderung steht die ganze Struktur als JSON im Formular */

    function update()
    {
        // Eine Reihe hat immer mindestens einen Block. Der letzte lässt sich nur leeren.
        for( const flex of all('.flex') )
        {
            if( !flex.querySelector('.block') ) {
                flex.append(createBlock());
            }

            const isEmpty = flex.querySelectorAll('.block').length === 1 && !flex.querySelector('.field');
            all('.deleteBlock', flex).forEach(link => link.classList.toggle('x', isEmpty));
        }

        // Der letzte Tab lässt sich nicht löschen
        const links = tabLinks();

        for( const link of links ) {
            link.classList.toggle('more', links.length > 1);
            link.nextElementSibling.classList.toggle('x', links.length < 2);
        }

        const rows = tab => all('.card-inside', fieldsetOf(tab)).map(row => ({
            headline: row.querySelector('.headline').value,
            blocks: all('.block', row).map(block => all('.field', block).map(field => Number(field.dataset.id)))
        }));

        page.querySelector('#serial').value = JSON.stringify({
            tabs: Object.fromEntries(links.map(link => [link.dataset.tab, link.textContent])),
            fieldsets: Object.fromEntries(links.map(link => [link.dataset.tab, { rows: rows(link.dataset.tab) }]))
        });
    }

    // Felder zurück in die Liste rechts, dort nach Namen sortiert
    function releaseFields(fields)
    {
        list.append(...fields);
        list.append(...[...list.children].sort((a, b) => a.textContent.trim().localeCompare(b.textContent.trim(), undefined, { sensitivity: 'base' })));
    }

    /* Ziehen */

    // Zeigt beim Ziehen, wohin etwas passt. css = Klasse des gezogenen Elements, targets = mögliche Ziele
    function sortable(element, css, targets, options)
    {
        new Sortable(element, {
            ...options,
            onStart: event => {
                event.item.classList.add(css);
                all(targets).forEach(target => target.classList.add('sortable-helper'));
            },
            onEnd: event => {
                event.item.classList.remove(css);
                all(targets).forEach(target => target.classList.remove('sortable-helper'));
                update();
            }
        });
    }

    const sortableBlock = block => sortable(block, 'drag-field', '.block', {
        group: 'fields',
        draggable: '.field',
        ghostClass: 'sortable-ghost',
        filter: '.removeField, .deleteBlock',

        // Klicks auf die Links sollen trotzdem ankommen
        preventOnFilter: false
    });

    const sortableFlex = flex => sortable(flex, 'dragging', '.flex', { group: 'blocks', draggable: '.block' });

    const sortableFieldset = fieldset => sortable(fieldset, 'dragging', '.card-fieldset', {
        group: 'rows',
        draggable: '.card-inside',
        filter: '.block, .deleteRow, .addBlock, input',
        preventOnFilter: false
    });

    /* Neue Teile */

    // HTML ohne Text von außen, der kommt danach mit textContent und value hinein
    function create(html)
    {
        const template = document.createElement('template');
        template.innerHTML = html.trim();

        return template.content.firstElementChild;
    }

    function createBlock()
    {
        const block = create('<div class="block"><button type="button" class="deleteBlock"></button></div>');
        block.firstElementChild.setAttribute('aria-label', aria.blockDelete);
        sortableBlock(block);

        return block;
    }

    // Beschriftung und Eingabefeld verbinden
    function connect(element, id, text)
    {
        element.querySelector('label').htmlFor = id;
        element.querySelector('label').textContent = text;
        element.querySelector('input').id = id;
    }

    // Nur Buchstaben und Ziffern, wie cbRandomString() in PHP
    const randomId = () => Array.from(crypto.getRandomValues(new Uint8Array(10)), byte => ( byte % 36 ).toString(36)).join('');

    function addRow(tab)
    {
        const row = create(`<div class="card-inside">
            <div class="card-inside-body">
                <div class="card-field card-field-inline">
                    <div class="card-label"><label></label></div>
                    <div class="card-content"><input class="form-input headline" type="text"></div>
                </div>
                <div class="flex"></div>
            </div>
            <button type="button" class="addBlock"></button>
            <button type="button" class="deleteRow"></button>
        </div>`);

        row.querySelector('.addBlock').setAttribute('aria-label', aria.blockAdd);
        row.querySelector('.deleteRow').setAttribute('aria-label', aria.rowDelete);
        connect(row, `_${randomId()}`, headline);
        sortableFlex(row.querySelector('.flex'));
        fieldsetOf(tab).append(row);
    }

    function addTab()
    {
        // Beginnt mit einem Buchstaben: Eine Zahl würde JSON.stringify vor alle anderen Tabs stellen
        const id = `t${randomId()}`;

        const item = create('<li><button type="button" data-area="structure"><span></span></button><button type="button" class="deleteTab"></button></li>');
        item.firstElementChild.dataset.tab = id;
        item.querySelector('span').textContent = newTab;
        item.querySelector('.deleteTab').setAttribute('aria-label', aria.tabDelete);
        tabs.querySelector('.last').before(item);
        markTabs(tabs);

        const fieldset = create(`<div class="card-fieldset _tab-${id} x" data-group="${id}">
            <div class="card-field card-field-inline _tabNames" data-tab="${id}">
                <div class="card-label"><label></label></div>
                <div class="card-content"><input class="form-input tabText" data-tab="${id}" type="text"></div>
            </div>
        </div>`);

        connect(fieldset, `_tabName${id}`, tabName);
        fieldset.querySelector('input').value = newTab;
        page.querySelector('.card-body').append(fieldset);
        sortableFieldset(fieldset);
        addRow(id);
    }

    function deleteTab(item)
    {
        const link = item.querySelector('button[data-tab]');
        const fieldset = fieldsetOf(link.dataset.tab);

        releaseFields(all('.field', fieldset));
        fieldset.remove();
        item.remove();

        if( link.classList.contains('a') ) {
            showTab(tabLinks()[0]);
        }
    }

    // Ohne den Tab in der Session zu merken, das macht der Klick (page/tabs.js)
    function showTab(link)
    {
        tabLinks().forEach(other => other.classList.toggle('a', other === link));
        markTabs(tabs);
        all('.card-fieldset').forEach(fieldset => fieldset.classList.toggle('x', fieldset.dataset.group !== link.dataset.tab));
    }

    /* Bedienung */

    const actions = {
        '.addTab': addTab,
        '.deleteTab': link => deleteTab(link.closest('li')),
        '.addRow': () => addRow(tabs.querySelector('button.a').dataset.tab),
        '.deleteRow': link => {
            const row = link.closest('.card-inside');
            releaseFields(all('.field', row));
            row.remove();
        },
        '.addBlock': link => link.closest('.card-inside').querySelector('.flex').append(createBlock()),
        '.deleteBlock': link => {
            const block = link.closest('.block');
            releaseFields(all('.field', block));

            if( block.parentElement.querySelectorAll('.block').length > 1 ) {
                block.remove();
            }
        },
        '.removeField': link => releaseFields([link.closest('.field')])
    };

    page.addEventListener('click', event =>
    {
        for( const [selector, action] of Object.entries(actions) )
        {
            const link = event.target.closest(selector);

            if( link ) {
                action(link);
                update();
            }
        }
    });

    page.addEventListener('input', event =>
    {
        const { tab } = event.target.dataset;

        if( event.target.matches('.tabText') ) {
            tabs.querySelector(`button[data-tab="${CSS.escape(tab)}"] span`).textContent = event.target.value || 'Tab';
        }

        update();
    });

    // Wer ein Feld über einen Tab zieht, öffnet ihn
    tabs.addEventListener('dragover', event =>
    {
        const link = event.target.closest('button[data-tab]');

        if( link ) {
            event.preventDefault();
            showTab(link);
        }
    });

    new Sortable(tabs, { draggable: 'li:not(.last)', onEnd: update });
    sortable(list, 'drag-field', '.block', { group: 'fields', draggable: '.field', sort: false });
    all('.card-fieldset').forEach(sortableFieldset);
    all('.flex').forEach(sortableFlex);
    all('.block').forEach(sortableBlock);
    update();
}
