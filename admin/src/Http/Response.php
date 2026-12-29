<?php

namespace Cube\Http;

use Closure;

/* Antwort auf einen Aufruf: eine Seite, eine Weiterleitung oder eine Datei */

final class Response
{
    private function __construct(
        private readonly string $html,
        private readonly ?string $location,
        private readonly array $headers = [],
        private readonly ?Closure $write = null,  # Gibt den Inhalt einer Datei aus
        private readonly int $status = 200
    ) {}

    public static function html(
        string $html,
        array $headers = []
    ): self
    {
        return new self($html, null, $headers);
    }

    // Seite, die der Browser nicht zwischenspeichern darf
    public static function uncached(
        string $html
    ): self
    {
        return new self($html, null, [
            'Cache-Control: no-store, no-cache, must-revalidate, max-age=0',
            'Expires: Thu, 01 Jan 1970 00:00:00 GMT',
            'Pragma: no-cache'
        ]);
    }

    public static function redirect(
        string $url
    ): self
    {
        return new self('', $url);
    }

    // Daten für das JavaScript
    public static function json(
        array $data,
        int $status = 200
    ): self
    {
        return new self(json_encode($data, JSON_UNESCAPED_UNICODE), null, ['Content-Type: application/json; charset=utf-8'], status: $status);
    }

    // Fehlercode, für Aufrufe aus JavaScript meist ohne Inhalt, z.B. 403 = kein Zugriff
    public static function error(
        int $status,
        string $html = '',
        array $headers = []
    ): self
    {
        return new self($html, null, $headers, status: $status);
    }

    // Datei zum Herunterladen. $write gibt sie erst beim Senden aus, so muss sie nicht als Ganzes in den Speicher passen.
    public static function download(
        string $filename,
        string $type,
        Closure $write,
        ?int $length = null  # Größe in Bytes, damit der Browser einen abgebrochenen Download bemerkt
    ): self
    {
        return new self('', null, [
            'Content-Type: '. $type,
            'Content-Disposition: attachment; filename="'. $filename .'"',
            'Cache-Control: no-store',
            'X-Content-Type-Options: nosniff',
            ...( $length === null ? [] : ['Content-Length: '. $length] )
        ], $write);
    }

    public function send(): void
    {
        // Bisher gepufferte Ausgabe verwerfen, damit die Datei sauber bleibt
        while( $this->write && ob_get_level() > 0 ) {
            ob_end_clean();
        }

        if( $this->status !== 200 ) {
            http_response_code($this->status);
        }

        array_map('header', $this->headers);

        if( $this->location !== null ) {
            header('Location: '. $this->location);
        }

        if( $this->write ) {
            ( $this->write )();
        }

        echo $this->html;
    }
}
