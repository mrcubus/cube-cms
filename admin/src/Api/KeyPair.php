<?php

namespace Cube\Api;

use RuntimeException;

/* Schlüsselpaar eines API-Zugangs */

// Der Public Key wird gespeichert und prüft die Tokens. Den Private Key bekommt nur der Benutzer, einmalig (siehe PendingKey).
final class KeyPair
{
    private function __construct(
        public readonly string $kid,         # Key ID (UUID)
        public readonly string $publicKey,
        public readonly string $privateKey
    ) {}

    // RSA mit 2048 Bit, passend zu RS256 in admin/api/v2/auth.php. RuntimeException, wenn OpenSSL nicht mitspielt.
    public static function generate(
        string $config  # Pfad der openssl.cnf (C_SSL_PATH), unter Windows nötig, sonst leer
    ): self
    {
        $options = ['digest_alg' => 'sha256', 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]
            + ( $config === '' ? [] : ['config' => $config] );

        $key = openssl_pkey_new($options);
        $privateKey = '';

        if( !$key || !openssl_pkey_export($key, $privateKey, null, $options) ) {
            throw new RuntimeException((string)openssl_error_string());
        }

        return new self(self::uuid(), openssl_pkey_get_details($key)['key'], $privateKey);
    }

    // Zufällige UUID der Version 4
    private static function uuid(): string
    {
        $bytes = random_bytes(16);

        // Kennzeichen der Version (4) und der Variante (RFC 4122)
        $bytes[6] = chr(ord($bytes[6]) & 0x0f | 0x40);
        $bytes[8] = chr(ord($bytes[8]) & 0x3f | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
