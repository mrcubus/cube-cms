<?php

namespace Cube\Website;

/* Vorschau: zeigt einen Beitrag, auch wenn er nicht veröffentlicht ist */

// Den Link erzeugt die Lesen-Ansicht im Backend. Er gilt nur für diesen Beitrag und nur mit der Anmeldung, zu der er gehört.
final class Preview
{
    public static function hash(
        ?int $postId,
        int $clientId,
        string $sessionId,
        string $key  # user.previewKey
    ): string
    {
        return hash_hmac('sha256', $postId .'#'. $clientId .'#'. $sessionId, $key);
    }

    public static function isValid(
        PageRequest $request,
        mixed $hash,    # Angabe aus der Adresse
        array $session  # $_SESSION, leer ohne Anmeldung
    ): bool
    {
        return is_string($hash) && $hash !== ''
            && isset($session['sessionId'], $session['previewKey'])
            && hash_equals(self::hash($request->postId, $request->clientId, $session['sessionId'], $session['previewKey']), $hash);
    }
}
