<?php

namespace Cube\FieldAction;

/* Werte der Feldtypen, die eine Aktion lesen und füllen kann */

// Einheitliche Form: Text, bei Datum ['date', 'time'], bei Koordinaten ['lat', 'lng']. Leer ist jeweils ''.
// Kommazahlen stehen mit Punkt. Neuer Feldtyp: hier überall ergänzen und in FieldRepository::actionFields() aufnehmen.
final class ActionValue
{
    // Eingabe aus dem Formular. Was nicht passt, gilt als leer.
    public static function fromForm(
        string $type,
        mixed $value
    ): string|array
    {
        return self::fromAnswer($type, $value) ?? match( $type ) {
            'date'        => ['date' => '', 'time' => ''],
            'coordinates' => ['lat' => '', 'lng' => ''],
            default       => ''
        };
    }

    // Wert aus der Antwort des Dienstes. Rückgabe: null = passt nicht zum Feldtyp
    public static function fromAnswer(
        string $type,
        mixed $value
    ): string|array|null
    {
        return match( $type ) {
            'text'        => self::string($value),
            'integer'     => self::integer($value),
            'float'       => self::float($value),
            'date'        => self::date($value),
            'coordinates' => self::coordinates($value),
            default       => null
        };
    }

    // Wert für die Anfrage an den Dienst, null = leer
    public static function forService(
        string $type,
        string|array $value
    ): mixed
    {
        if( self::isEmpty($type, $value) ) {
            return null;
        }

        return match( $type ) {
            'integer'     => (int)$value,
            'float'       => (float)$value,
            'date'        => self::text($type, $value),
            'coordinates' => ['lat' => (float)$value['lat'], 'lng' => (float)$value['lng']],
            default       => $value
        };
    }

    // Wert als Text für Bedingungen, '' = leer
    public static function text(
        string $type,
        string|array $value
    ): string
    {
        return match( $type ) {
            'date'        => trim($value['date'] .' '. $value['time']),
            'coordinates' => self::isEmpty($type, $value) ? '' : $value['lat'] .','. $value['lng'],
            default       => trim($value)
        };
    }

    // Steht der Text in der Liste? Zahlen werden als Zahl verglichen, 7,50 ist also gleich 7.5
    public static function isIn(
        string $type,
        string $text,
        array $list
    ): bool
    {
        foreach( $list as $item )
        {
            $number = str_replace(',', '.', $item);
            $isNumber = $text !== '' && in_array($type, ['integer', 'float'], true) && is_numeric($number);

            if( $isNumber ? (float)$text === (float)$number : $text === $item ) {
                return true;
            }
        }

        return false;
    }

    // Datum und Koordinaten gibt es nur ganz oder gar nicht
    private static function isEmpty(
        string $type,
        string|array $value
    ): bool
    {
        return match( $type ) {
            'date'        => $value['date'],
            'coordinates' => $value['lat'],
            default       => $value
        } === '';
    }

    private static function string(
        mixed $value
    ): ?string
    {
        if( is_bool($value) ) {
            return $value ? '1' : '0';
        }

        return is_scalar($value) ? (string)$value : null;
    }

    private static function integer(
        mixed $value
    ): ?string
    {
        // Zu große Zahlen macht "+ 0" zur Kommazahl
        if( is_string($value) && preg_match('/^-?\d+$/', trim($value)) ) {
            $value = trim($value) + 0;
            return is_int($value) ? (string)$value : null;
        }

        // 7.0 ist auch eine Ganzzahl. Ab 2^53 ist eine Kommazahl nicht mehr genau.
        if( is_float($value) && floor($value) === $value && abs($value) < 2 ** 53 ) {
            $value = (int)$value;
        }

        return is_int($value) ? (string)$value : null;
    }

    private static function float(
        mixed $value
    ): ?string
    {
        if( is_string($value) ) {
            $value = str_replace(',', '.', trim($value));
            $value = is_numeric($value) ? (float)$value : null;
        }

        return is_int($value) || ( is_float($value) && is_finite($value) ) ? self::decimal($value) : null;
    }

    // Zahl ohne Exponent: 0.00001 statt 1.0E-5
    private static function decimal(
        int|float $value
    ): string
    {
        $text = (string)$value;

        if( !preg_match('/^-?\d(?:\.(\d+))?E([+-]\d+)$/', $text, $m) ) {
            return $text;
        }

        return number_format($value, max(0, strlen(rtrim($m[1], '0')) - (int)$m[2]), '.', '');
    }

    // Datum mit oder ohne Uhrzeit, als Text oder wie im Formular ['date', 'time']. Eine ungültige Uhrzeit fällt weg.
    private static function date(
        mixed $value
    ): ?array
    {
        if( is_array($value) ) {
            $part = fn(string $key) => is_string($value[$key] ?? null) ? $value[$key] : '';
            $value = $part('date') .' '. $part('time');
        }

        if( !is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/', trim($value), $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ) {
            return null;
        }

        return [
            'date' => "$m[1]-$m[2]-$m[3]",
            'time' => isset($m[4]) && $m[4] < 24 && $m[5] < 60 ? "$m[4]:$m[5]" : ''
        ];
    }

    // Als "Breite,Länge" oder mit den üblichen Namen
    private static function coordinates(
        mixed $value
    ): ?array
    {
        if( is_string($value) && substr_count($value, ',') === 1 ) {
            $value = array_combine(['lat', 'lng'], explode(',', $value));
        }

        if( !is_array($value) ) {
            return null;
        }

        $lat = self::float($value['lat'] ?? $value['latitude'] ?? null);
        $lng = self::float($value['lng'] ?? $value['lon'] ?? $value['longitude'] ?? null);

        return $lat !== null && $lng !== null && abs((float)$lat) <= 90 && abs((float)$lng) <= 180 ? ['lat' => $lat, 'lng' => $lng] : null;
    }
}