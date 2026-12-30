// Eine andere Seite des Backends in einem Fenster über der Seite öffnen (Featherlight)

export function openFrame(url, width, height) {
    $.featherlight({ iframe: url, iframeWidth: width, iframeHeight: height, openSpeed: 0, closeSpeed: 0, background: null });
}

document.addEventListener('click', event =>
{
    const link = event.target.closest('.openLightbox, .rebuildThumbnail');

    if( !link ) {
        return;
    }

    event.preventDefault();

    // Beiträge verknüpfen braucht viel Platz, auf dem Handy fast das ganze Fenster. Vorschaubilder neu erzeugen braucht wenig.
    if( link.matches('.openLightbox') ) {
        const share = window.innerWidth > 900 ? 0.8 : 0.95;
        openFrame(link.href, Math.round(window.innerWidth * share), Math.round(window.innerHeight * share));
    } else {
        openFrame(link.href, Math.min(800, Math.round(window.innerWidth * 0.95)), 600);
    }
});
