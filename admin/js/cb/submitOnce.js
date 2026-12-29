// Doppeltes Abschicken eines Formulars verhindern (Seiten mit Einmal-Links)

// Nach dem ersten Abschicken wird der Button gesperrt. Sonst wäre der Link bei einem Doppelklick schon
// verbraucht und es erschiene "Link ungültig", obwohl die Änderung gespeichert wurde.
export default function(form)
{
    const button = form.querySelector('button[type="submit"]');
    let sent = false;

    form.addEventListener('submit', event => {
        // Auch die Enter-Taste kann ein zweites Mal abschicken
        if( sent ) {
            event.preventDefault();
            return;
        }
        sent = true;
        button.disabled = true;
    });

    // Zurück-Taste: Die Seite kann mit gesperrtem Button aus dem Browser-Speicher kommen
    window.addEventListener('pageshow', () => {
        sent = false;
        button.disabled = false;
    });
}
