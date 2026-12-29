<?php

namespace Cube\FieldAction;

use CurlHandle;

/* Aufruf des fremden Dienstes */

final class ServiceCall
{
    private const MAX_SIZE = 1024 * 1024;  # Größte Antwort in Bytes

    // Rückgabe: Inhalt der Antwort
    public static function send(
        array $config,  # Einstellungen des Felds
        array $payload  # [Feldname => Wert]
    ): string
    {
        $isPost = $config['method'] === 'POST';
        $body = '';

        $curl = curl_init($isPost ? $config['url'] : self::addQuery($config['url'], $payload));
        curl_setopt_array($curl, [
            // Nur diese beiden, sonst ließen sich z.B. Dateien des Servers lesen. Weiterleitungen folgt der Aufruf nicht.
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => (int)$config['timeout'],
            CURLOPT_CONNECTTIMEOUT => min((int)$config['timeout'], 10),
            CURLOPT_HTTPHEADER     => self::headers($config['headers'], $isPost),
            CURLOPT_USERAGENT      => 'Cube CMS',
            CURLOPT_WRITEFUNCTION  => function(CurlHandle $curl, string $chunk) use ( &$body ): int {
                $body .= $chunk;
                // Eine andere Länge als die von $chunk bricht ab
                return strlen($body) > self::MAX_SIZE ? 0 : strlen($chunk);
            }
        ]);

        if( $isPost ) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode((object)$payload, JSON_UNESCAPED_UNICODE));
        }

        $success = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);

        if( $success && $status >= 200 && $status < 300 ) {
            return $body;
        }

        error_log('Aktion: Request an '. $config['url'] ." fehlgeschlagen (HTTP $status, $error)");

        if( strlen($body) > self::MAX_SIZE ) {
            throw new ServiceException('errorResponse');
        }

        throw new ServiceException('errorRequest', $success ? "HTTP $status" : $error);
    }

    // Eigene Header ersetzen die Vorgaben gleichen Namens, sonst kämen beide beim Dienst an
    private static function headers(
        array $headers,  # Einstellung des Felds: ["Name: Wert", ...]
        bool $isPost
    ): array
    {
        $default = ['accept' => 'Accept: application/json'] + ( $isPost ? ['content-type' => 'Content-Type: application/json'] : [] );

        foreach( $headers as $header ) {
            unset($default[strtolower(trim(explode(':', $header, 2)[0]))]);
        }

        return [...array_values($default), ...$headers];
    }

    // Werte an die Adresse hängen, vor einen Anker. Leere fallen weg.
    private static function addQuery(
        string $url,
        array $payload
    ): string
    {
        $query = http_build_query($payload);

        if( $query === '' ) {
            return $url;
        }

        [$address, $anchor] = explode('#', $url, 2) + [1 => null];

        return $address . ( str_contains($address, '?') ? '&' : '?' ) . $query . ( $anchor === null ? '' : "#$anchor" );
    }
}