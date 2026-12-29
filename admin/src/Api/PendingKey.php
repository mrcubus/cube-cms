<?php

namespace Cube\Api;

/* Private Key eines neuen Zugangs, bis der Benutzer ihn abgeholt hat */

// Er steht nur in der Session und verfällt nach C_API_PRIVATE_KEY_TTL Sekunden. Der Download
// (KeyDownloadController) löscht ihn, danach gibt es ihn nirgends mehr.
final class PendingKey
{
    private const KEY = 'pendingPrivateKey';

    public static function remember(
        int $apiId,
        string $privateKey
    ): void
    {
        $_SESSION[self::KEY] = ['pem' => $privateKey, 'apiId' => $apiId, 'created' => time()];
    }

    // Private Key dieses Zugangs, null = keiner (mehr)
    public static function of(
        int $apiId
    ): ?string
    {
        $pending = self::current();

        return $pending && $pending['apiId'] === $apiId ? $pending['pem'] : null;
    }

    // Abholen, geht nur einmal. Rückgabe: ['pem' => ..., 'apiId' => ...], null = nichts da
    public static function take(): ?array
    {
        $pending = self::current();
        unset($_SESSION[self::KEY]);

        return $pending;
    }

    private static function current(): ?array
    {
        $pending = $_SESSION[self::KEY] ?? null;

        if( $pending === null || time() - $pending['created'] > C_API_PRIVATE_KEY_TTL ) {
            unset($_SESSION[self::KEY]);
            return null;
        }

        return $pending;
    }
}
