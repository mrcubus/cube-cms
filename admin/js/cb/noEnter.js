// Die Eingabetaste schickt das Formular aus diesem Feld nicht ab

export default function(element)
{
    element.addEventListener('keydown', event => {
        if( event.key === 'Enter' ) {
            event.preventDefault();
        }
    });
}
