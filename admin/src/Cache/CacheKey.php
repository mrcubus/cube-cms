<?php

namespace Cube\Cache;

/* Unter welchem Namen eine Ausgabe im Cache liegt */

final class CacheKey
{
    // Angaben aus der Adresse, die eine eigene Datei ergeben. Weitere stehen in C_CACHE_PARAMS (config.php).
    private const PARAMS = ['client', 'id', 'skip', 'template', 'url'];

    private function __construct(
        public readonly string $path,     # <Mandant>/<Beitrag oder noid>/<3 Zeichen>/<3 Zeichen>
        public readonly string $filename
    ) {}

    // Suchen und Speichern müssen dieselben Angaben übergeben. Rückgabe: null = dieser Aufruf wird nicht gecacht
    public static function create(
        array $param,  # Angaben aus dem Aufruf im Template
        ?int $postId,
        array $get,    # $_GET
        array $server  # $_SERVER
    ): ?self
    {
        $allowed = array_merge(self::PARAMS, defined('C_CACHE_PARAMS') && is_array(C_CACHE_PARAMS) ? C_CACHE_PARAMS : []);
        $get = array_intersect_key($get, array_flip($allowed));

        foreach( $get as $value ) {
            if( !is_scalar($value) || strlen((string)$value) > 200 ) {
                return null;
            }
        }

        if( isset($get['skip']) )
        {
            if( !ctype_digit((string)$get['skip']) ) {
                return null;
            }
            $get['skip'] = (string)(int)$get['skip'];
        }

        $all = array_merge($get, $param, [
            'host'     => $server['HTTP_HOST'] ?? '',
            'protocol' => !empty($server['HTTPS']) && $server['HTTPS'] !== 'off' ? 'https' : 'http',
            '_postId'  => $postId
        ]);

        $clientId = filter_var($all['client'] ?? null, FILTER_VALIDATE_INT);
        if( $clientId === false || $clientId <= 0 ) {
            return null;
        }

        ksort($all);

        $text = '';
        foreach( $all as $name => $value ) {
            $text .= $name .':'. md5(serialize($value)) .'+';
        }
        $hash = md5(serialize($text . C_SALT2));

        // Der Pfad besteht nur aus Zahlen und Teilen der Prüfsumme, nie aus einer Eingabe
        return new self(
            $clientId .'/'. ( $postId > 0 ? $postId : 'noid' ) .'/'. substr($hash, 0, 3) .'/'. substr($hash, 3, 3),
            substr($hash, 6) .'.cache'
        );
    }
}
