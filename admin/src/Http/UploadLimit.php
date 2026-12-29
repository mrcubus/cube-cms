<?php

namespace Cube\Http;

/* Wie groß Dateien und Formulare sein dürfen (php.ini) */

// Zu große Formulare verwirft PHP ganz, samt aller Texte. Masken mit Dateien prüfen deshalb schon vor dem Absenden im
// Browser (js/cb/uploadForm.js), dafür brauchen sie im <form> die Angaben aus attributes().
final class UploadLimit
{
    // Größte Datei in Bytes, 0 = unbegrenzt
    public static function file(): int
    {
        $limits = array_filter([self::bytes('upload_max_filesize'), self::total()]);

        return $limits ? min($limits) : 0;
    }

    // Größtes Formular mit allen Dateien in Bytes, 0 = unbegrenzt
    public static function total(): int
    {
        return self::bytes('post_max_size');
    }

    // Größe als Text in der größten Einheit, die ohne Rest passt, z.B. "40 MB"
    public static function text(
        int $bytes,
        array $lang
    ): string
    {
        [$size, $unit] = match( true ) {
            $bytes % ( 1024 * 1024 ) === 0 => [1024 * 1024, 'mb'],
            $bytes % 1024 === 0            => [1024, 'kb'],
            default                        => [1, 'byte']
        };

        return number_format($bytes / $size, 0, $lang['decPoint'], $lang['thousandsSep']) .' '. $lang[$unit];
    }

    // Attribute für <form>
    public static function attributes(
        array $lang
    ): string
    {
        $text = [
            'file'  => sprintf($lang['upload']['file'], self::text(self::file(), $lang)),
            'total' => $lang['upload']['total'] .' '. sprintf($lang['upload']['limit'], self::text(self::total(), $lang))
        ];

        return cbPart('uploadForm') .' data-upload-file="'. self::file() .'" data-upload-total="'. self::total() .'" data-upload-text="'. cbHtml(json_encode($text, JSON_UNESCAPED_UNICODE)) .'"';
    }

    // Meldung, wenn das Formular nicht vollständig ankam (siehe Request::isIncomplete())
    public static function lost(
        array $lang
    ): string
    {
        return $lang['upload']['lost'] . ( self::total() ? ' '. sprintf($lang['upload']['limit'], self::text(self::total(), $lang)) : '' );
    }

    // Einstellung wie "40M" in Bytes
    private static function bytes(
        string $setting
    ): int
    {
        $value = trim((string)ini_get($setting));

        return max(0, (int)$value) * match( strtolower(substr($value, -1)) ) {
            'g' => 1024 ** 3,
            'm' => 1024 ** 2,
            'k' => 1024,
            default => 1
        };
    }
}