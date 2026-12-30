// Knopf neben einem Passwort-Feld: Eingabe lesbar machen und wieder verbergen
// options: { id } ID des Feldes

export default function(button, { id })
{
    const field = document.getElementById(id);

    button.addEventListener('click', () => {
        const show = field.type === 'password';

        field.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', show);
    });
}