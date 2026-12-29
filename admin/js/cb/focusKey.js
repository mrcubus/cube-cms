// Eine Taste setzt den Cursor in dieses Feld (nicht, wenn gerade in ein Feld getippt wird)
// options: { key }

export default function(element, { key })
{
    document.addEventListener('keydown', event =>
    {
        if( event.key !== key || event.ctrlKey || event.metaKey || event.altKey ) {
            return;
        }

        const target = event.target;

        if( target?.isContentEditable || /^(input|textarea|select)$/i.test(target?.tagName) || target?.closest?.('.ace_editor') ) {
            return;
        }

        event.preventDefault();
        element.focus();
        element.select();
    });
}
