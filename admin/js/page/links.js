// Links ohne Ziel (href="javascript:;") bedient ein Skript. Der Browser soll das Ziel gar nicht erst aufrufen,
// die Content-Security-Policy erlaubt es nicht und würde jeden Klick in der Konsole melden.

window.addEventListener('click', event => {
    if( event.target.closest?.('a[href="javascript:;"]') ) {
        event.preventDefault();
    }
});
