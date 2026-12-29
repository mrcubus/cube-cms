// Arbeitskopie: Auswahl der Änderungen, die beim Einchecken bzw. Zustimmen übernommen werden
// options: { max, total, text, confirm } max = Änderungen ohne die Felder, die andere Prüfer schon abgewählt haben

export default function(info, { max, total, text, confirm: question })
{
    const boxes = [...document.querySelectorAll('input[name="changeTake[]"]')];
    const excluded = () => boxes.filter(box => !box.checked).length;

    function update()
    {
        for( const box of boxes ) {
            document.querySelector(`a[data-change-link][href="#change-${box.value}"]`)?.classList.toggle('excluded', !box.checked);
            box.closest('.card-field-changed')?.classList.toggle('card-field-excluded', !box.checked);
        }

        info.textContent = text.replace('%1$d', max - excluded()).replace('%2$d', total);
    }

    for( const box of boxes ) {
        box.addEventListener('change', update);
    }

    update();

    // Abgewählte Änderungen gehen verloren: vor dem Einchecken bzw. Zustimmen nachfragen. Läuft in der Capture-Phase, also
    // bevor der Klick das Formular abschickt. Ist nichts ausgewählt, meldet der Server den Fehler.
    document.addEventListener('click', event =>
    {
        const count = excluded();

        if( !event.target.closest('a[data-submit="formApprovalCheckin"], button[form="formApprovalCheckin"], #formApprovalDecide button[value="approve"]') || count === 0 || count >= max ) {
            return;
        }

        if( !confirm(question.replace('%d', count)) ) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);
}
