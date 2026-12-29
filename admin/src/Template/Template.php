<?php

namespace Cube\Template;

/* Ein gespeichertes Template, eine Abfrage oder ein früherer Stand davon */

// Beide stehen in derselben Tabelle: Templates (type "code") haben Code, Cache-Dauer und die Container, in denen es sie
// gibt. Abfragen (type "query") haben Container, aus denen sie lesen, und eine Sortierung.
final class Template
{
    // Was eine Version festhält und beim Wiederherstellen zurückkommt, der Code eines Templates kommt dazu
    private const COLUMNS = [
        'code'  => ['filename', 'label', 'comment', 'cachetime', 'available', 'selectable', 'default'],
        'query' => ['filename', 'label', 'comment', 'containers', 'sort', 'order']
    ];

    // Listen von IDs
    private const LISTS = ['available', 'selectable', 'default', 'containers'];

    private function __construct(
        public readonly int $id,
        public readonly int $folderId,
        public readonly bool $isQuery,
        public readonly string $random,     # Teil des Dateinamens, siehe TemplateFiles
        public readonly string $filename,   # Unter diesem Namen ruft das Frontend es auf
        public readonly string $label,
        public readonly ?string $comment,
        public readonly int $version,
        public readonly bool $deleted,
        public readonly ?int $createdBy,    # user_group_client.id

        // Template: Beitragsarten und Medienordner (IDs), in denen es verfügbar, auswählbar und Standard ist
        public readonly array $available,
        public readonly array $selectable,
        public readonly array $default,
        public readonly ?int $cachetime,    # Minuten, null = Vorgabe des Ordners

        // Abfrage: Beitragsarten und Medienordner (IDs), aus denen sie liest
        public readonly array $containers,
        public readonly string $sort,
        public readonly string $order,

        // Früherer Stand: ID der Version und ihr Code, sonst null
        public readonly ?int $versionId,
        public readonly ?string $code,
        private readonly array $row
    ) {}

    // $row ist ein Datensatz der Tabelle `template` oder `template_version` (SELECT *)
    public static function fromRow(
        array $row
    ): self
    {
        $isVersion = array_key_exists('templateId', $row);

        return new self(
            (int)$row[$isVersion ? 'templateId' : 'id'],
            (int)$row['containerId'],
            $row['type'] === 'query',
            (string)$row['random'],
            (string)$row['filename'],
            (string)$row['label'],
            $row['comment'],
            (int)$row['version'],
            $row['deleted'] == 1,
            $row['createdBy'] === null ? null : (int)$row['createdBy'],
            self::ids($row['available']),
            self::ids($row['selectable']),
            self::ids($row['default']),
            (int)$row['cachetime'] ?: null,
            self::ids($row['containers']),
            $row['sort'] ?? 'title',
            $row['order'] ?? 'asc',
            $isVersion ? (int)$row['id'] : null,
            $isVersion ? (string)$row['code'] : null,
            $row
        );
    }

    // Spalten mit dem Inhalt: [Spalte => Wert]
    public function columns(): array
    {
        return array_intersect_key($this->row, array_flip(self::COLUMNS[$this->isQuery ? 'query' : 'code']));
    }

    // Weichen neue Werte ([Spalte => Wert]) von den gespeicherten ab? Bei Listen zählt die Reihenfolge nicht.
    public function differsFrom(
        array $columns
    ): bool
    {
        foreach( $columns as $column => $value )
        {
            $old = $this->row[$column] ?? null;

            if( in_array($column, self::LISTS, true) ? self::ids($old) !== self::ids($value) : (string)$old !== (string)$value ) {
                return true;
            }
        }

        return false;
    }

    private static function ids(
        ?string $json
    ): array
    {
        $ids = json_decode($json ?? '', true);
        $ids = is_array($ids) ? array_map('intval', $ids) : [];
        sort($ids);

        return $ids;
    }
}
