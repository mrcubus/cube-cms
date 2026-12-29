<?php

namespace Cube\Website;

use Cube\Http\Response;
use RuntimeException;

/* Die Seite lässt sich nicht ausgeben. index.php sendet stattdessen die Antwort. */

final class PageError extends RuntimeException
{
    private function __construct(
        public readonly Response $response,
        string $message
    )
    {
        parent::__construct($message);
    }

    public static function notFound(
        string $message
    ): self
    {
        return new self(Response::error(404, $message), $message);
    }

    // Vorübergehende Störung: 503 + Retry-After, damit Suchmaschinen die Meldung nicht als Inhalt übernehmen und die Seite
    // nicht aus dem Index nehmen
    public static function unavailable(): self
    {
        $message = 'An error occurred. Please try again later.';

        return new self(Response::error(503, $message, ['Retry-After: 600', 'Cache-Control: private, no-store']), $message);
    }

    // Neue Version hochgeladen, das Datenbank-Update im Backend steht noch aus
    public static function maintenance(): self
    {
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="robots" content="noindex"><title>Maintenance</title></head>'
            .'<body style="font-family:sans-serif;text-align:center;padding:80px 20px;color:#333">'
            .'<h1 style="font-weight:500">Wartungsarbeiten / Maintenance</h1>'
            .'<p>Diese Website wird gerade aktualisiert. Bitte versuchen Sie es in wenigen Minuten erneut.</p>'
            .'<p>This website is being updated. Please try again in a few minutes.</p>'
            .'</body></html>';

        return new self(Response::error(503, $html, ['Retry-After: 600', 'Content-Type: text/html; charset=utf-8']), 'Maintenance');
    }
}
