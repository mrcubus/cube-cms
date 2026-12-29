// Eine andere Seite des Backends in einem Fenster über der Seite öffnen (Featherlight)

export function openFrame(url, width, height) {
    $.featherlight({ iframe: url, iframeWidth: width, iframeHeight: height, openSpeed: 0, closeSpeed: 0, background: null });
}

document.addEventListener('click', event =>
{
    const link = event.target.closest('a.openLightbox, a.rebuildThumbnail');

    if( !link ) {
        return;
    }

    event.preventDefault();

    // Beiträge verknüpfen braucht viel Platz, Vorschaubilder neu erzeugen wenig
    if( link.matches('.openLightbox') ) {
        openFrame(link.href, Math.round(window.innerWidth * 0.8), Math.round(window.innerHeight * 0.8));
    } else {
        openFrame(link.href, 800, 600);
    }
});
