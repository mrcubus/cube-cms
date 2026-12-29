// Auswahlliste oder Schalter blendet Felder ein und aus
// options: { "Selektor der Felder": ["Wert", ...] }, sichtbar nur bei einem dieser Werte. Ein ausgeschalteter Schalter hat den Wert "".

export default function(element, options)
{
    element.addEventListener('change', () =>
    {
        const value = element.type === 'checkbox' && !element.checked ? '' : element.value;

        for( const [selector, values] of Object.entries(options) ) {
            for( const field of document.querySelectorAll(selector) ) {
                field.classList.toggle('x', !values.includes(value));
            }
        }
    });
}
