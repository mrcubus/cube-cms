// Selbst gestaltetes Upload-Feld (.uploadfile): Name der gewählten Datei anzeigen und wieder entfernen

export default function(element)
{
    const input = element.querySelector('input[type="file"]');
    const name = element.querySelector('.fake-field span');
    const remove = element.querySelector('.fake-field a');

    function update() {
        name.textContent = input.files[0]?.name ?? '';
        remove.classList.toggle('x', !input.files.length);
    }

    input.addEventListener('change', update);

    // Der Link steht in einem <label>, das sonst die Auswahl der Datei öffnen würde
    remove.addEventListener('click', event => {
        event.preventDefault();
        input.value = '';
        update();
    });
}
