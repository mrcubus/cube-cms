// Was für jedes Fenster über der Seite gilt: Es meldet sich als Dialog mit seiner Überschrift, die Tabulatortaste
// bleibt darin, und nach dem Schließen steht der Fokus wieder dort, wo er vorher war.

let current = null;

// Alles neben dem Fenster ist gesperrt, solange es offen ist
function lockPage(dialog)
{
    const locked = [];

    for( let element = dialog; element !== document.body; element = element.parentElement ) {
        for( const other of element.parentElement.children ) {
            if( other !== element && !other.inert ) {
                other.inert = true;
                locked.push(other);
            }
        }
    }

    return locked;
}

// focus: Element, auf dem man landet, sonst das erste passende im Fenster
export function enterDialog(dialog, focus)
{
    leaveDialog();

    const headline = dialog.querySelector('.modal-header h5');
    const opener = document.activeElement;

    if( headline && !dialog.hasAttribute('aria-labelledby') ) {
        headline.id ||= `${dialog.id}Headline`;
        dialog.setAttribute('aria-labelledby', headline.id);
    }

    if( !dialog.hasAttribute('role') ) {
        dialog.setAttribute('role', 'dialog');
    }

    dialog.setAttribute('aria-modal', 'true');
    current = { opener, locked: lockPage(dialog) };

    // Der Hintergrund ist nicht scrollbar
    document.documentElement.style.overflow = 'hidden';
    ( focus ?? dialog.querySelector('.focus') ?? dialog.querySelector('.close') )?.focus();
}

export function leaveDialog()
{
    if( !current ) {
        return;
    }

    const { opener, locked } = current;
    current = null;

    for( const element of locked ) {
        element.inert = false;
    }

    document.documentElement.style.overflow = 'auto';
    opener?.focus?.();
}