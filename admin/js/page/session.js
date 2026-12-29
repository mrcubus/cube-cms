// Nicht mehr angemeldet: AJAX-Aufrufe liefern Status 401 (siehe SessionGuard), einmal pro Seite melden

let shown = false;

$(document).on('ajaxError', (event, xhr) =>
{
    if( xhr.status === 401 && !shown ) {
        shown = true;
        alert(document.body.dataset.loggedOut);
    }
});
