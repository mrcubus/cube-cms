// Mehrere Mandanten: Jede Seite gehört zu dem, in dem sie geöffnet wurde, auch wenn ein anderer Tab inzwischen gewechselt hat

const own = JSON.parse(document.body.dataset.client ?? 'null');

// Zuletzt geöffneter Mandant, für alle Tabs dieser Installation
const key = `cubeClient ${new URL('../../', import.meta.url).pathname}`;

// Der Server speichert damit im richtigen Mandanten, siehe SessionGuard
export function openClient() {
    return own ? { openClient: own.id } : {};
}

// Das Ereignis kommt bei jedem Absenden, auch bei form.submit()
document.addEventListener('formdata', event => {
    if( own && event.target.method === 'post' ) {
        event.formData.set('openClient', own.id);
    }
});

// Hinweis über dem Inhalt, solange ein anderer Mandant geöffnet ist
function update()
{
    const other = JSON.parse(localStorage.getItem(key) ?? 'null');
    const page = document.querySelector('.body > .page');

    document.getElementById('otherClient')?.remove();

    if( !page || !other || other.id === own.id ) {
        return;
    }

    const list = document.createElement('ul');
    list.className = 'page-error page-info';
    list.id = 'otherClient';
    list.setAttribute('role', 'status');
    list.innerHTML = '<li><span></span></li>';
    list.querySelector('span').textContent = own.text.replaceAll(/\{(client|current)\}/g, (match, name) => name === 'client' ? other.name : own.name);

    const body = page.querySelector(':scope > .page-body');
    body ? body.before(list) : page.prepend(list);
}

// Diese Seite ist gerade die aktuelle: nach dem Laden und nach einem Aufruf mit openClient()
export function claimClient()
{
    if( own ) {
        localStorage.setItem(key, JSON.stringify({ id: own.id, name: own.name }));
        update();
    }
}

if( own )
{
    claimClient();

    window.addEventListener('storage', event => {
        if( event.key === key ) {
            update();
        }
    });

    // Mit "Zurück" aus dem Zwischenspeicher des Browsers geholt: dort steht noch der alte Stand
    window.addEventListener('pageshow', event => {
        if( event.persisted ) {
            update();
        }
    });
}
