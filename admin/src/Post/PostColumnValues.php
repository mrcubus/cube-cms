<?php

namespace Cube\Post;

use Cube\Database\Repository;
use PDO;

/* Inhalte von Feldern in der Übersicht der Beiträge und Medien, siehe PostColumns */

final class PostColumnValues extends Repository
{
    private const MAX_LENGTH = 80;

    public function __construct(
        PDO $pdo,
        string $prefix,
        private readonly int $clientId,
        private readonly array $lang,
        private readonly string $dateFormat,
        private readonly string $timeFormat
    )
    {
        parent::__construct($pdo, $prefix);
    }

    // Ergänzt in jeder Zeile die Spalten, die aus Feldern stammen. Rückgabe: die ergänzten Zeilen
    public function fill(
        array $items,  # [Beitrags-ID => Zeile]
        array $table   # PostColumns::table()
    ): array
    {
        // [Feldname => Spalte]
        $keys = array_flip(array_map(fn(array $column) => $column['field']['fieldname'], array_filter($table, fn(array $column) => isset($column['field']))));

        if( !$items || !$keys ) {
            return $items;
        }

        $items = array_map(fn(array $item) => $item + array_fill_keys($keys, null), $items);
        $in = fn(array $values) => implode(', ', array_fill(0, count($values), '?'));

        $rows = $this->run("SELECT `postId`, `fieldname`, `content` FROM `{$this->prefix}content` WHERE `clientId` = ? AND `postId` IN({$in($items)}) AND `fieldname` IN({$in($keys)})", [
            $this->clientId,
            ...array_keys($items),
            ...array_keys($keys)
        ])->fetchAll(PDO::FETCH_ASSOC);

        foreach( $rows as $row )
        {
            // Die Datenbank unterscheidet bei Namen nicht zwischen Groß- und Kleinschreibung
            $key = $keys[$row['fieldname']] ?? null;

            if( $key !== null ) {
                $items[$row['postId']][$key] = $this->format($table[$key]['field'], trim((string)$row['content']));
            }
        }

        return $items;
    }

    private function format(
        array $field,
        string $content
    ): ?string
    {
        if( $content === '' ) {
            return null;
        }

        return match( $field['type'] ) {
            'checkbox'         => $content === '1' ? '1' : null,
            'date'             => $this->date($field, $content),
            'float', 'integer' => $this->number($field, $content),
            'select'           => $this->labels($field, $content),
            'thumbnail'        => $content,
            'upload'           => basename($content),
            default            => $this->text($field, $content)
        };
    }

    private function date(
        array $field,
        string $content
    ): string
    {
        $time = strtotime($content);

        return $time === false ? $content : date($this->dateFormat .( empty($field['time']) ? '' : ", {$this->timeFormat}" ), $time);
    }

    private function number(
        array $field,
        string $content
    ): string
    {
        // Prozentwerte formatiert cbBuildTable()
        if( !is_numeric($content) || $field['mode'] === 'percent' ) {
            return $content;
        }

        $decimals = $field['type'] === 'float' ? (int)( $field['decimalsView'] ?? 2 ) : 0;

        return trim($field['prefix'] .' '. number_format((float)$content, $decimals, $this->lang['decPoint'], $this->lang['thousandsSep']) .' '. $field['suffix']);
    }

    // Auswahl: Beschriftungen statt der gespeicherten Werte
    private function labels(
        array $field,
        string $content
    ): ?string
    {
        $labels = [];

        // Je Zeile ein Eintrag: Wert=Beschriftung
        foreach( explode("\n", (string)$field['selectItems']) as $line ) {
            [$value, $label] = array_map('trim', explode('=', $line, 2)) + [1 => ''];
            $labels[$value] = $label !== '' ? $label : $value;
        }

        $selected = json_decode($content, true);
        $selected = array_filter(is_array($selected) ? $selected : [$content], fn(mixed $value) => is_scalar($value) && $value !== '');

        return $selected ? implode(', ', array_map(fn(mixed $value) => $labels[$value] ?? (string)$value, $selected)) : null;
    }

    // Anfang des Textes ohne HTML und Zeilenumbrüche
    private function text(
        array $field,
        string $content
    ): ?string
    {
        // Nur Texte aus dem Editor sind HTML. Absätze trennt ein Leerzeichen.
        if( $field['rte'] !== null ) {
            $content = html_entity_decode(strip_tags(preg_replace('/<(br|\/p|\/li|\/h\d|\/t[dh]|\/div)\b[^>]*>/i', '$0 ', $content)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $text = trim((string)preg_replace('/\s+/u', ' ', $content));

        if( mb_strlen($text) > self::MAX_LENGTH ) {
            $text = rtrim(mb_substr($text, 0, self::MAX_LENGTH)) .'…';
        }

        return $text === '' ? null : $text;
    }
}
