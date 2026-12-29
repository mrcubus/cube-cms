// Rechte einer Rolle: Klick auf die Überschrift einer Spalte oder Zeile schaltet alle ihre Häkchen

export default function(table)
{
    table.addEventListener('change', event =>
    {
        const { id, checked } = event.target;
        let boxes = [];

        if( event.target.matches('._column') ) {
            boxes = table.querySelectorAll(`input[data-column="${id}"]`);
        } else if( event.target.matches('._row') ) {
            boxes = event.target.closest('tr').querySelectorAll('input[data-column]');
        }

        for( const box of boxes ) {
            box.checked = checked;
        }
    });
}
