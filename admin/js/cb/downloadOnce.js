// Link, der genau einmal einen Download startet
// options: { url, text } text steht danach statt des Links

export default function(element, { url, text })
{
    element.addEventListener('click', event =>
    {
        event.preventDefault();
        element.style.opacity = '0.5';
        element.style.pointerEvents = 'none';
        element.textContent = text;
        window.location.href = url;
    }, { once: true });
}
