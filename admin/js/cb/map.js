// Karte mit Marker (Leaflet). In der Maske setzt ein Klick den Marker neu.
// options: { lat, lng, zoom, inputs } inputs = Anfang der IDs der Felder für Breite, Länge und Zoom, fehlt bei "nur lesen"

export default function(element, { lat, lng, zoom, inputs })
{
    const map = L.map(element).setView([lat, lng], zoom);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 20,
        attribution: '&copy; <a href="http://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);

    let marker = L.marker([lat, lng]).addTo(map);

    if( inputs )
    {
        const input = name => document.getElementById(`${inputs}-${name}`);

        map.on('click', event =>
        {
            map.removeLayer(marker);
            marker = L.marker(event.latlng).addTo(map);

            // Sechs Nachkommastellen sind etwa zehn Zentimeter
            input('lat').value = event.latlng.lat.toFixed(6);
            input('lng').value = event.latlng.lng.toFixed(6);

            map.setView(event.latlng, map.getZoom());
        });

        map.on('zoomend', () => { input('zoom').value = map.getZoom(); });
    }

    // Größe neu berechnen, sobald die Karte sichtbar wird, z.B. nach einem Wechsel des Tabs
    new ResizeObserver(() => map.invalidateSize()).observe(element);
}
