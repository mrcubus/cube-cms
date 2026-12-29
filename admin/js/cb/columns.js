// Spalten einer Übersicht auswählen und sortieren (die Reihenfolge der Kästchen ist die Reihenfolge der Spalten)

export default function(form)
{
    const list = form.querySelector('#overviewColumnsList');

    // Darstellung wie in der Struktur: Platzhalter gelb mit orangem gestricheltem Rahmen, gezogenes Element mit blauem Rahmen
    new Sortable(list, {
        animation: 150,
        handle: '.handle',
        ghostClass: 'sortable-helper',
        chosenClass: 'dragging'
    });

    // Pflichtspalten lassen sich nicht abwählen
    for( const box of list.querySelectorAll('input[data-required]') ) {
        box.addEventListener('click', event => event.preventDefault());
    }

    // Speichern: eigene Auswahl, Standard des Containers bzw. der Gruppe, Zurücksetzen
    for( const button of form.querySelectorAll('[data-columns-scope]') ) {
        button.addEventListener('click', event => {
            event.preventDefault();
            form.elements['scope'].value = button.dataset.columnsScope;
            form.submit();
        });
    }
}
