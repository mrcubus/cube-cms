// Regeln eines Containers: Zeilen hinzufügen und löschen
// options: { url } Adresse, die eine neue Zeile liefert

export default function(card, { url })
{
    card.addEventListener('click', event =>
    {
        if( event.target.closest('[data-rule-add]') ) {
            $.get(url).done(html => $(card).find('table').append(html));
        }
        else if( event.target.closest('.rulesDelete') ) {
            event.target.closest('tr').remove();
        }
    });
}
