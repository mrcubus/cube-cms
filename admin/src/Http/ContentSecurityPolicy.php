<?php

namespace Cube\Http;

/* Kopfzeile "Content-Security-Policy": Woher eine Seite des Backends etwas laden und was sie ausführen darf */

// Eingeschleustes JavaScript läuft damit nicht: Der Browser führt nur Dateien des Backends aus, keine <script>-Blöcke, keine
// Attribute wie onclick und keine Adressen mit "javascript:". Gestaltung mit style="..." bleibt erlaubt.
final class ContentSecurityPolicy
{
    private static ?string $nonce = null;

    // Einmaliger Wert je Aufruf. Nur <script>-Blöcke mit nonce="..." laufen (Import-Map und Start in htmlStart.php und htmlEnd.php).
    public static function nonce(): string
    {
        return self::$nonce ??= base64_encode(random_bytes(18));
    }

    public static function value(
        string $backendUrl,  # Adresse des Backends
        string $mediaUrl     # Adresse der hochgeladenen Dateien, kann auf einem anderen Server liegen
    ): string
    {
        // Das Backend kann auch unter einer zweiten Adresse aufgerufen werden (z.B. ohne www), seine Dateien haben immer C_BACKEND_URL
        $own = "'self' ". self::origin($backendUrl);

        // Karten: Leaflet
        $leaflet = 'https://unpkg.com/leaflet@1.9.4/';

        $rules = [
            'default-src'     => $own,
            'script-src'      => "$own 'nonce-". self::nonce() ."' $leaflet",
            'style-src'       => "$own 'unsafe-inline' $leaflet https://fonts.googleapis.com",
            'font-src'        => "$own data: https://fonts.gstatic.com",

            // Kartenbilder und Bilder in Texten können von überall kommen
            'img-src'         => "$own ". self::origin($mediaUrl) .' data: blob: https:',
            'media-src'       => "$own ". self::origin($mediaUrl),

            // Der Code-Editor startet seine Prüfung aus einem Blob
            'worker-src'      => "$own blob:",
            'object-src'      => "'none'",
            'base-uri'        => "'none'",
            'form-action'     => $own,

            // Die Lightbox öffnet Seiten des Backends in einem iframe, fremde Websites dürfen das nicht (Clickjacking)
            'frame-ancestors' => "'self'"
        ];

        return implode('; ', array_map(fn($name, $sources) => "$name $sources", array_keys($rules), $rules));
    }

    // "https://www.example.com:8080/admin/" -> "https://www.example.com:8080"
    private static function origin(
        string $url
    ): string
    {
        return preg_match('~^https?://[a-z0-9.\-\[\]:]+~i', $url, $match) ? $match[0] : '';
    }
}
