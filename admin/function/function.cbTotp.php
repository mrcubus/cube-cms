<?php

/* Codes einer Authenticator-App berechnen und prüfen (TOTP nach RFC 6238: SHA-1, 6 Ziffern, 30 Sekunden) */

// Schlüssel im Format der Apps (Base32 nach RFC 4648, ohne Auffüllzeichen)
function cbTotpBase32(
    string $binary  # Schlüssel (Binärdaten)
): string
{
    $result = '';
    $buffer = 0;
    $bits = 0;

    foreach( str_split($binary) as $char )
    {
        $buffer = ( ( $buffer << 8 ) | ord($char) ) & 0xFFFF;
        $bits += 8;
        while( $bits >= 5 ) {
            $bits -= 5;
            $result .= 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'[( $buffer >> $bits ) & 31];
        }
    }

    // Übrige Bits
    if( $bits > 0 ) {
        $result .= 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'[( $buffer << ( 5 - $bits ) ) & 31];
    }

    return $result;
}

// Code für einen Zeitabschnitt (Unix-Zeit / 30)
function cbTotpCode(
    string $secret,     # Schlüssel (Binärdaten)
    int $step,          # Zeitabschnitt
    int $digits = 6     # Anzahl Ziffern
): string
{
    $hash = hash_hmac('sha1', pack('J', $step), $secret, true);
    $offset = ord($hash[19]) & 15;
    $number = unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF;

    return str_pad((string)( $number % ( 10 ** $digits ) ), $digits, '0', STR_PAD_LEFT);
}

// Eingegebenen Code prüfen. Der vorherige und der nächste Zeitabschnitt gelten auch, damit eine leicht
// abweichende Uhr oder langsames Tippen nicht stört.
// Gibt den Zeitabschnitt des Codes zurück (für user_totp.lastStep) oder null, wenn er falsch ist.
function cbTotpMatch(
    string $secret,         # Schlüssel (Binärdaten)
    string $code,           # Eingegebener Code
    ?int $time = null       # Unix-Zeit (null = jetzt)
): ?int
{
    $step = intdiv($time ?? time(), 30);
    $match = null;

    // Immer alle Abschnitte vergleichen (gleiche Antwortzeit)
    foreach( [$step - 1, $step + 1, $step] as $candidate ) {
        if( hash_equals(cbTotpCode($secret, $candidate), $code) ) {
            $match = $candidate;
        }
    }

    return $match;
}

?>