<?php

namespace Cube\Website\Field;

use DateTime;
use DateTimeZone;
use Exception;

/* Wert eines Feldes nach den Angaben in cbData() aufbereiten: Text, Datum, Zahlen, Links. Dateien übernimmt FileFormat. */

final class FieldFormat
{
    public function __construct(
        private readonly array $options,
        private readonly string $mediaPath,
        private readonly string $mediaUrl
    ) {}

    public function format(
        FieldValue $value,
        mixed $default      # Rückgabe, wenn es nichts auszugeben gibt
    ): mixed
    {
        $filled = $value->isFilled();

        if( $filled === true && isset($this->options['instead']) ) {
            return $this->options['instead'];
        }
        if( $filled === false && isset($this->options['ifempty']) ) {
            return $this->options['ifempty'];
        }

        $content = $value->content;

        // Dateifelder liefern auch ohne Datei ihre (leeren) Angaben als Array
        if( is_array($content) ? !$content : ( $content == '' || in_array($value->type, ['thumbnail', 'upload'], true) ) ) {
            return $default;
        }

        if( is_array($content) && $value->type === 'coordinates' )
        {
            if( $this->is('lat') ) {
                $content = $content['lat'];
            } elseif( $this->is('lng') ) {
                $content = $content['lng'];
            }
        }

        if( !is_array($content) ) {
            $content = $this->text($content);
        }
        elseif( !empty($content['path']) ) {
            $content = ( new FileFormat($this->options, $this->mediaPath, $this->mediaUrl) )->format($content);
        }

        $content = $this->fits('prefix', $content) ? $this->join($this->options['prefix'], $content) : $content;

        return $this->fits('suffix', $content) ? $this->join($content, $this->options['suffix']) : $content;
    }

    // "prefix" und "suffix" wirken nur, wenn sie zum Inhalt passen: Text zu Text, Array zu Array
    private function fits(
        string $option,
        mixed $content
    ): bool
    {
        return isset($this->options[$option]) && is_array($this->options[$option]) === is_array($content);
    }

    private function join(
        mixed $left,
        mixed $right
    ): mixed
    {
        return is_array($left) ? $left + $right : $left . $right;
    }

    private function text(
        mixed $text
    ): mixed
    {
        if( isset($this->options['format']) ) {
            $text = $this->date($text);
        }

        // HTML entfernen: vor dem Kürzen (sonst zählen Tags mit und können zerschnitten werden) und vor dem Maskieren (danach
        // gäbe es keine Tags mehr)
        if( $this->is('striptags') ) {
            $text = strip_tags((string)$text);
        }

        $maxchar = $this->options['maxchar'] ?? null;
        if( is_numeric($maxchar) ) {
            $text = $this->is('wordbreak') ? cbSubstrFullwords($text, $maxchar) : mb_substr($text, 0, (int)$maxchar, 'UTF-8');
        }

        $maxwords = $this->options['maxwords'] ?? null;
        if( is_numeric($maxwords) )
        {
            $words = explode(' ', $text);
            if( count($words) > $maxwords ) {
                $text = implode(' ', array_slice($words, 0, $maxwords));
            }
        }

        // Ohne Angabe wird immer für HTML maskiert, nur "htmlentities" => false schaltet es ab
        if( !isset($this->options['htmlentities']) ) {
            $text = cbHtml($text);
        } elseif( $this->is('htmlentities') ) {
            $text = htmlentities($text, ENT_COMPAT, 'UTF-8');
        }

        if( $this->is('htmlspecialchars') ) {
            $text = htmlspecialchars($text, ENT_COMPAT, 'UTF-8');
        }

        if( $this->is('autolink') )
        {
            include_once C_BACKEND_PATH .'function/function.cbAutolink.php';

            $text = cbAutolink([
                'text'           => $text,
                'removeScheme'   => $this->is('autolinkRemoveSchema'),
                'removeWww'      => $this->is('autolinkRemoveWWW'),
                'removeQuery'    => $this->is('autolinkRemoveQuery'),
                'removeFragment' => $this->is('autolinkRemoveFragment'),
                'cut'            => $this->is('autolinkCut')
            ]);
        }

        if( is_string($this->options['linebreak'] ?? null) ) {
            $text = str_replace(["\r\n", "\r", "\n"], ["\n", "\n", $this->options['linebreak']], $text);
        }

        return $this->number($text);
    }

    // Zeitstempel oder ein Text, den PHP als Datum erkennt. Alles andere bleibt, wie es ist.
    private function date(
        mixed $text
    ): mixed
    {
        try {
            if( is_numeric($text) ) {
                $date = ( new DateTime('@'. round($text)) )->setTimezone(new DateTimeZone(date_default_timezone_get()));
            } elseif( is_string($text) && trim($text) !== '' ) {
                $date = new DateTime($text);
            } else {
                return $text;
            }

            return $date->format($this->options['format']);
        } catch( Exception ) {
            return $text;
        }
    }

    private function number(
        mixed $text
    ): mixed
    {
        $decimals = $this->options['decimals'] ?? null;
        $decPoint = $this->options['decPoint'] ?? null;
        $thousandsSep = $this->options['thousandsSep'] ?? null;

        if( $decimals === null && $decPoint === null && $thousandsSep === null ) {
            return $text;
        }
        if( !preg_match('/^-?\d*\.\d+$/', $text) && preg_replace('/\D/', '', $text) != $text ) {
            return $text;
        }

        return number_format(
            $text,
            $decimals !== null && preg_replace('/\D/', '', $decimals) != '' ? $decimals : 0,
            $decPoint === null || is_array($decPoint) ? '.' : $decPoint,
            $thousandsSep === null || is_array($thousandsSep) ? '' : $thousandsSep
        );
    }

    private function is(
        string $option
    ): bool
    {
        return ( $this->options[$option] ?? null ) === true;
    }
}
