// Feld-Typ Aktion: Zuordnungen der Antwort zu den Feldern

export default function(element)
{
    const response = element.querySelector('#_actionResponse');
    const list = element.querySelector('._mappings');

    // Schlüssel nur bei mehreren Werten erforderlich, bei einem Wert optional
    function toggleKey()
    {
        for( const label of list.querySelectorAll('._mappingKey .card-label') ) {
            label.classList.toggle('required', response.value === 'multiple');
        }
    }

    // Felder einer Zuordnung je nach Auswahl ein-/ausblenden
    function toggleMapping(mapping)
    {
        const type = mapping.querySelector('._mappingField').selectedOptions[0]?.dataset.type;
        const condition = mapping.querySelector('._mappingCondition').value;
        const position = mapping.querySelector('._mappingPositionSelect').value;

        mapping.querySelector('._mappingValues').classList.toggle('x', condition !== 'equals' && condition !== 'notEquals');
        mapping.querySelector('._mappingPosition').classList.toggle('x', type !== 'text');
        mapping.querySelector('._mappingSeparator').classList.toggle('x', type !== 'text' || position === 'replace');
    }

    element.addEventListener('change', event => {
        if( event.target.matches('._mappingField, ._mappingCondition, ._mappingPositionSelect') ) {
            toggleMapping(event.target.closest('.card-action-mapping'));
        }
    });

    response.addEventListener('change', toggleKey);
    toggleKey();

    element.addEventListener('click', event =>
    {
        if( event.target.closest('._mappingAdd') ) {
            const index = Math.max(-1, ...[...list.children].map(mapping => parseInt(mapping.dataset.index, 10))) + 1;
            list.insertAdjacentHTML('beforeend', element.querySelector('#_mappingTemplate').innerHTML.replaceAll('__i__', index));
            toggleKey();
        }
        else if( event.target.closest('._mappingRemove') ) {
            event.target.closest('.card-action-mapping').remove();
        }
    });
}
