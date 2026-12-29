// "Alle auswählen": Das Kästchen kreuzt alle anderen in derselben Liste an oder ab

export default function(element)
{
    const list = element.closest('.card-content-checkbox');

    element.addEventListener('change', () => {
        for( const box of list.querySelectorAll('input[type="checkbox"]') ) {
            box.checked = element.checked;
        }
    });
}
