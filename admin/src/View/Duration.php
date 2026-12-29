<?php

namespace Cube\View;

/* Eine Dauer in Minuten als Text */

final class Duration
{
    private const YEAR = 525600;

    // Z.B. "1.500 Minuten"
    public static function minutes(
        int $minutes,
        array $lang
    ): string
    {
        return self::unit($minutes, 'minute', 'minutes', $lang);
    }

    // Dieselbe Dauer aufgeteilt, z.B. "1 Tag, 1 Stunde". null = kürzer als eine Stunde
    public static function parts(
        int $minutes,
        array $lang
    ): ?string
    {
        if( $minutes < 60 ) {
            return null;
        }

        if( $minutes === self::YEAR ) {
            return self::unit(1, 'year', 'year', $lang);
        }

        $parts = [
            [intdiv($minutes, 1440), 'day', 'days'],
            [intdiv($minutes % 1440, 60), 'hour', 'hours'],
            [$minutes % 60, 'minute', 'minutes']
        ];

        return implode(', ', array_map(
            fn(array $part) => self::unit($part[0], $part[1], $part[2], $lang),
            array_filter($parts, fn(array $part) => $part[0] > 0)
        ));
    }

    private static function unit(
        int $number,
        string $one,
        string $many,
        array $lang
    ): string
    {
        return number_format($number, 0, $lang['decPoint'], $lang['thousandsSep']) .' '. $lang[$number === 1 ? $one : $many];
    }
}
