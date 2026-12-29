// Vorschau eines Treffers in der Suchmaschine: zeigt, was in den Feldern für Titel und Beschreibung steht
// options: { title, text } IDs der beiden Felder

function follow(id, target, length)
{
    const field = document.getElementById(id);

    function update() {
        target.textContent = field.value.length > length ? `${field.value.slice(0, length)} ...` : field.value;
    }

    // Ein Feld kann im Container fehlen oder nicht bearbeitbar sein. "change" löst die Aktion aus (fieldAction.js).
    field?.addEventListener('input', update);
    field?.addEventListener('change', update);
}

export default function(element, { title, text })
{
    follow(title, element.querySelector('.card-serp-title'), 65);
    follow(text, element.querySelector('.card-serp-text'), 145);
}
