// Einstellungen einer Relation: Wechselt der Ziel-Container, stehen seine Felder zur Auswahl

import { ajax } from 'page/ajax';

export default function(list)
{
    list.addEventListener('change', () => {
        ajax('relationSubfield', { container: list.value }).done(html => {
            document.querySelector('._subfield select').innerHTML = html;
        });
    });
}
