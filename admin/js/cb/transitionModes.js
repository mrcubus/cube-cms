// Workflow: Der Freigabe-Prozess lässt sich nur bei „Mit Freigabe“ auswählen

export default function(element)
{
    element.addEventListener('change', event => {
        if( event.target.matches('[data-transition-mode]') ) {
            event.target.parentElement.querySelector('.workflow-process').classList.toggle('x', event.target.value !== 'approval');
        }
    });
}
