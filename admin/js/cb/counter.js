// Zeichenzähler unter einem Textfeld, rot bei zu wenigen oder zu vielen Zeichen
// options: { field, min, max } field = ID des Textfelds

export default function(element, { field: id, min, max })
{
    const field = document.getElementById(id);
    const number = element.querySelector('span');

    function update()
    {
        // Wie mb_strlen() in PHP, ein Emoji ist ein Zeichen
        const length = Array.from(field.value).length;

        number.textContent = length;
        element.classList.toggle('red', length < ( min ?? 0 ) || length > ( max ?? Infinity ));
    }

    field.addEventListener('input', update);
    field.addEventListener('change', update);
}
