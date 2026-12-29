<?php

/* Lesbare Schriftfarbe auf einer Hintergrundfarbe: Weiß oder Dunkelgrau */

function cbContrastColor(
    ?string $background  # HEX-Code mit 3 oder 6 Zeichen
): string
{
    $hex = ltrim((string)$background, '#');
    $digits = strlen($hex) === 3 ? 1 : 2;

    // Anteil von Rot, Grün und Blau (0 bis 1), die Kurzform F00 steht für FF0000
    $share = fn(int $position) => hexdec(str_repeat(substr($hex, $position * $digits, $digits), 3 - $digits)) / 255;

    // Wie hell das Auge die Farbe sieht: Grün wirkt am hellsten, Blau am dunkelsten
    $brightness = 0.2126 * $share(0) ** 2.2 + 0.7152 * $share(1) ** 2.2 + 0.0722 * $share(2) ** 2.2;

    return $brightness < 0.2 ? '#FFF' : '#333';
}
