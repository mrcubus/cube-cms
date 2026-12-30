<?php

namespace Cube\Client;

use Cube\Database\Repository;
use PDO;

/* Adresse der Website eines Mandanten aus Protokoll, Domain und Port */

// Für cbClientUrl() in Templates und die Suchmaschinen-Vorschau im Backend. Was sich speichern lässt, prüft ClientForm mit
// denselben Regeln. Ältere Angaben können trotzdem ungültig sein, dann gilt die Adresse der Installation (C_FRONTEND_URL).
final class ClientUrl extends Repository
{
    private const PORTS = ['http' => 80, 'https' => 443];

    // Adresse mit / am Ende, z.B. https://www.beispiel.de/
    public function find(
        int $clientId,
        string $default  # C_FRONTEND_URL, gilt ohne Domain
    ): string
    {
        $row = $this->run("SELECT `protocol`, `domain`, `port` FROM `{$this->prefix}client` WHERE `id` = :id LIMIT 1", [':id' => $clientId])->fetch(PDO::FETCH_ASSOC);

        return $row ? self::build((string)$row['protocol'], (string)$row['domain'], (string)$row['port'], $default) : $default;
    }

    public static function build(
        string $protocol,
        string $domain,
        string $port,
        string $default
    ): string
    {
        $host = self::host($domain);

        if( $host === null || ( $protocol !== '' && !self::isProtocol($protocol) ) || ( $port !== '' && !self::isPort($port) ) ) {
            return $default;
        }

        $base = parse_url($default) ?: [];
        $baseScheme = strtolower($base['scheme'] ?? 'https');
        $basePort = $base['port'] ?? self::PORTS[$baseScheme] ?? null;
        $scheme = $protocol === '' ? $baseScheme : $protocol;
        $sameHost = $host === strtolower($base['host'] ?? '');

        // Fehlt der Port, gilt bei derselben Domain der aus $default, sonst der übliche
        $number = $port !== '' ? (int)$port : ( $sameHost && $scheme === $baseScheme ? $basePort : self::PORTS[$scheme] );

        // Dieselbe Website wie in $default: Nur dort steht, ob sie in einem Unterordner liegt
        if( $sameHost && $scheme === $baseScheme && $number === $basePort ) {
            return $default;
        }

        return "{$scheme}://{$host}". ( $number === self::PORTS[$scheme] ? '' : ":{$number}" ) .'/';
    }

    public static function isProtocol(
        string $protocol
    ): bool
    {
        return isset(self::PORTS[$protocol]);
    }

    public static function isPort(
        string $port
    ): bool
    {
        return preg_match('/^[1-9]\d{0,4}$/D', $port) && (int)$port <= 65535;
    }

    // Domain oder IPv4-Adresse, wie sie in einer Adresse steht: müller.de wird zu xn--mller-kva.de.
    // Rückgabe: null = ungültig, z.B. mit Protokoll, Port oder Pfad
    public static function host(
        string $domain
    ): ?string
    {
        // Ohne die PHP-Erweiterung intl sind Umlaute nicht möglich
        if( preg_match('/[^\x00-\x7F]/', $domain) ) {
            $domain = function_exists('idn_to_ascii') ? (string)idn_to_ascii($domain, IDNA_NONTRANSITIONAL_TO_ASCII, INTL_IDNA_VARIANT_UTS46) : '';
        }

        $label = '[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?';
        $domain = strtolower($domain);

        return strlen($domain) <= 253 && preg_match("/^{$label}(?:\\.{$label})*$/D", $domain) ? $domain : null;
    }
}
