// Kleine Aufrufe von ajax/ajax.php, z.B. um in der Session zu merken, was aufgeklappt ist

const url = new URL('../../ajax/ajax.php', import.meta.url).href;

// Rückgabe: Anfrage von jQuery, .done() bekommt das HTML der Antwort
export function ajax(action, data) {
    return $.get(url, { action, ...data });
}
