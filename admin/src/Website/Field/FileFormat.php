<?php

namespace Cube\Website\Field;

/* Bild oder andere Datei nach den Angaben in cbData() aufbereiten */

final class FileFormat
{
    private const UNITS = ['B', 'KB', 'MB', 'GB', 'TB'];

    public function __construct(
        private readonly array $options,
        private readonly string $mediaPath,
        private readonly string $mediaUrl
    ) {}

    // Es gilt die erste zutreffende Angabe. Ohne Angabe: ein Bild als <img>, sonst die Adresse der Datei.
    public function format(
        array $file  # ['filesize', 'height', 'path', 'width']
    ): mixed
    {
        $path = $file['path'];
        $dot = strrpos($path, '.');
        $slash = strrpos($path, '/') + 1;
        $extension = substr($path, $dot + 1);
        $filename = substr($path, $slash, $dot - $slash);

        return match( true ) {
            $this->is('extension') => $extension,
            ( $this->options['filename'] ?? null ) == true => $filename,
            $this->is('fullpath') => $this->mediaUrl . $path,
            $this->is('height') => $file['height'],
            $this->is('relpath') => $path,
            $this->is('width') => $file['width'],
            $this->is('mimetype') => $this->mimetype($path),
            $this->is('filesize') => $this->filesize($file['filesize']),
            $this->is('filearray') => [
                'extension' => $extension,
                'filename'  => $filename,
                'filesize'  => $file['filesize'],
                'fullpath'  => $this->mediaUrl . $path,
                'height'    => $file['height'],
                'mimetype'  => $this->mimetype($path),
                'relpath'   => $path,
                'width'     => $file['width']
            ],
            !empty($file['height']) && !empty($file['width']) => $this->image($path),
            default => $this->mediaUrl . $path
        };
    }

    private function image(
        string $path
    ): string
    {
        $html = '<img src="'. $this->mediaUrl . $path .'" alt="'. $this->attribute('altAttr') .'"';

        foreach( ['title' => 'titleAttr', 'rel' => 'relAttr'] as $name => $option )
        {
            if( isset($this->options[$option]) ) {
                $html .= ' '. $name .'="'. $this->attribute($option) .'"';
            }
        }

        return $html .'>';
    }

    private function attribute(
        string $option
    ): string
    {
        return str_replace('"', "'", $this->options[$option] ?? '');
    }

    private function filesize(
        mixed $filesize
    ): string
    {
        $bytes = max($filesize, 0);
        $unit = '';

        if( $this->is('unit') )
        {
            $pow = (int)min(floor(( $bytes ? log($bytes) : 0 ) / log(1024)), count(self::UNITS) - 1);
            $bytes /= pow(1024, $pow);
            $unit = ' '. self::UNITS[$pow];
        }

        $decimals = is_numeric($this->options['decimals'] ?? null) ? $this->options['decimals'] : 0;
        $decPoint = $this->options['decPoint'] ?? '';

        return number_format($bytes, $decimals, $decimals > 0 && $decPoint == '' ? '.' : $decPoint, $this->options['thousandsSep'] ?? '') . $unit;
    }

    // Die Datei wird dafür geöffnet, deshalb nur aufrufen, wenn der Dateityp wirklich gebraucht wird
    private function mimetype(
        string $path
    ): string|false
    {
        // Ohne die Extension fileinfo gibt es nur die Dateiendung
        if( !extension_loaded('fileinfo') ) {
            return substr($path, strrpos($path, '.') + 1);
        }

        return finfo_file(finfo_open(FILEINFO_MIME_TYPE), $this->mediaPath . $path);
    }

    private function is(
        string $option
    ): bool
    {
        return ( $this->options[$option] ?? null ) === true;
    }
}
