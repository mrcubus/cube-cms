// Fokuspunkt eines Bildes setzen, ziehen und entfernen. Gespeichert wird "links/oben" in Prozent.
// options: { remove } Name des Knopfs zum Entfernen

export default function(element, { remove })
{
    const image = element.querySelector('i');
    const area = image.parentElement;
    const input = element.querySelector('input[type="hidden"]');

    // Der Punkt lässt sich im Bild ziehen
    function drag(circle)
    {
        $(circle).draggable({
            containment: area,
            scroll: false,
            stop: () => {
                const box = image.querySelector('img').getBoundingClientRect();
                const point = circle.getBoundingClientRect();
                store(point.x + point.width / 2 - box.x, point.y + point.height / 2 - box.y, box);
            }
        });
    }

    // Abstand vom Rand des Bildes in Pixeln. Der Server nimmt nur 0 bis 100.
    function store(x, y, box)
    {
        const percent = (value, size) => Math.min(100, Math.max(0, Math.round(value * 100 / size)));
        const position = [percent(x, box.width), percent(y, box.height)];
        input.value = position.join('/');
        return position;
    }

    const existing = area.querySelector('.circle');

    if( existing ) {
        drag(existing);
    }

    image.addEventListener('click', event =>
    {
        const box = image.getBoundingClientRect();
        const [left, top] = store(event.clientX - box.x, event.clientY - box.y, box);

        area.querySelector('.circle')?.remove();
        image.insertAdjacentHTML('afterend', `<div class="circle" style="top: ${top}%; left: ${left}%;"><button type="button"></button></div>`);
        area.querySelector('.circle button').setAttribute('aria-label', remove);
        drag(area.querySelector('.circle'));
    });

    element.addEventListener('click', event => {
        if( event.target.closest('.circle button') ) {
            input.value = '';
            area.querySelector('.circle')?.remove();
        }
    });
}
