<?php

namespace Cube\Post;

use Cube\Structure\Structure;

/* Spalten in der Übersicht der Beiträge und Medien: Auswahl des Benutzers, sonst Standard des Containers, sonst fester Standard */

// Eine Spalte aus einem Feld heißt "f_<Feld-ID>". So bleibt sie beim Umbenennen erhalten, und ein neues Feld mit
// demselben Namen taucht nicht ungewollt auf.
final class PostColumns
{
    private const PREFIX = 'f_';

    // Link und Relation fehlen: Sie enthalten nur Verweise auf andere Beiträge
    private const TYPES = ['checkbox', 'date', 'float', 'integer', 'select', 'text', 'thumbnail', 'upload'];
    private const SORTABLE_TYPES = ['checkbox', 'date', 'float', 'integer', 'text'];

    private function __construct(
        public readonly array $available,  # Alle Spalten wie available()
        public readonly array $selected,   # Angezeigte Spalten in ihrer Reihenfolge
        public readonly string $source,    # user|container|default
        public readonly bool $hasContainerDefault
    ) {}

    // $own und $default sind die gespeicherten Angaben (JSON), null = keine
    public static function create(
        array $lang,
        bool $isMedia,
        array $fields,          # Lesbare Felder, cbContentContainerFields()['view']
        ?Structure $structure,
        ?string $own,
        ?string $default        # Standard des Containers
    ): self
    {
        $available = self::available($lang, $isMedia, $fields, $structure);
        $default = self::filter(json_decode((string)$default, true), $available);
        $own = self::filter(json_decode((string)$own, true), $available);

        return new self(
            $available,
            $own ?: $default ?: ['id', 'title', 'workflow', ...( $isMedia ? ['filesize', 'width', 'height'] : [] ), 'changed', 'changedBy', 'created', 'createdBy'],
            $own ? 'user' : ( $default ? 'container' : 'default' ),
            (bool)$default
        );
    }

    // Im Auswahl-Dialog immer nur die schmalen Spalten
    public static function dialog(
        array $lang
    ): self
    {
        return new self(self::available($lang, false, [], null), ['id', 'title', 'workflow'], 'default', false);
    }

    // Spalten für cbBuildTable()
    public function table(): array
    {
        return array_replace(array_flip($this->selected), array_intersect_key($this->available, array_flip($this->selected)));
    }

    // Reihenfolge in der Auswahl: zuerst die angezeigten Spalten, dann der Rest
    public function keys(): array
    {
        return [...$this->selected, ...array_values(array_diff(array_keys($this->available), $this->selected))];
    }

    // Alle Spalten zur Auswahl: Angaben, die jeder Beitrag hat, und die lesbaren Felder aus der Struktur
    public static function available(
        array $lang,
        bool $isMedia,
        array $fields,
        ?Structure $structure
    ): array
    {
        $column = fn(string $key, array $data = [], ?string $name = null) => ['name' => $lang['table'][$name ?? $key], 'label' => $lang['sortBy'][$key]] + $data;

        $columns = [
            'id'       => $column('id', ['secondary' => true]),
            'title'    => $column('title', ['class' => 'main-cell', 'link' => true, 'sortable' => true, 'required' => true]),
            'workflow' => $column('workflow', ['sortable' => true], 'status')
        ] + ( $isMedia ? [
            'filesize' => $column('filesize', ['sortable' => true, 'type' => 'filesize']),
            'width'    => $column('width', ['sortable' => true, 'type' => 'dimensions']),
            'height'   => $column('height', ['sortable' => true, 'type' => 'dimensions'])
        ] : [] ) + [
            'online'    => $column('online', ['sortable' => true, 'type' => 'date']),
            'offline'   => $column('offline', ['sortable' => true, 'type' => 'date']),
            'changed'   => $column('changed', ['type' => 'date']),
            'changedBy' => $column('changedBy'),
            'created'   => $column('created', ['type' => 'date']),
            'createdBy' => $column('createdBy')
        ];

        $used = array_map('intval', $structure?->fieldIds() ?? []);
        uasort($fields, fn(array $a, array $b) => strnatcasecmp((string)$a['label'], (string)$b['label']));

        foreach( $fields as $field )
        {
            // Das Vorschaubild der Medien entsteht von selbst und fehlt daher meist in der Struktur
            $isPreview = $isMedia && $field['fieldname'] === 'preview';

            if( $isPreview || ( empty($field['reserved']) && in_array((int)$field['id'], $used, true) ) ) {
                $columns += self::field($field);
            }
        }

        return $columns;
    }

    // Spalte eines Feldes, leer = dieses Feld lässt sich nicht als Spalte zeigen
    private static function field(
        array $field
    ): array
    {
        $name = (string)$field['fieldname'];
        $type = $field['type'];

        // Der Name steht beim Sortieren in der Adresse
        if( !in_array($type, self::TYPES, true) || !preg_match('/^[a-zA-Z0-9_]+$/D', $name) ) {
            return [];
        }

        include_once C_BACKEND_PATH .'function/function.cbPostListSql.php';

        $label = trim((string)$field['label']) !== '' ? $field['label'] : $name;
        $isPercent = in_array($type, ['float', 'integer'], true) && ( $field['mode'] ?? null ) === 'percent';

        $column = [
            'name' => $label,
            'label' => $label,
            'fieldname' => $name,

            // Heißt ein Feld wie eine Spalte der Tabelle posts, würde nach der Spalte sortiert
            'sortable' => in_array($type, self::SORTABLE_TYPES, true) && !in_array($name, CB_CORE_COLUMNS, true),

            // Angaben für PostColumnValues
            'field' => ['id' => (int)$field['id'], 'fieldname' => $name, 'type' => $type] + array_combine(
                $settings = ['decimalsView', 'mode', 'prefix', 'rte', 'selectItems', 'suffix', 'time'],
                array_map(fn(string $setting) => $field[$setting] ?? null, $settings)
            )
        ];

        $kind = match( true ) {
            $isPercent             => 'percent',
            $type === 'checkbox'   => 'boolean',
            $type === 'thumbnail'  => 'image',
            default                => null
        };

        if( $kind !== null ) {
            $column['type'] = $kind;
        }

        // Prozentwert mit Balken: höchstens eine Nachkommastelle
        if( $isPercent ) {
            $column['decimals'] = $type === 'float' ? min((int)( $field['decimalsView'] ?? 1 ), 1) : 0;
        }

        return [self::key((int)$field['id']) => $column];
    }

    public static function key(
        int $fieldId
    ): string
    {
        return self::PREFIX . $fieldId;
    }

    // Gewählte Spalten prüfen: unbekannte und doppelte entfallen, der Titel (Link zum Beitrag) ist immer dabei
    public static function filter(
        mixed $keys,
        array $available
    ): array
    {
        // Ältere Auswahlen enthalten den Feldnamen statt der Feld-ID
        $former = [];

        foreach( $available as $key => $column ) {
            if( isset($column['fieldname']) ) {
                $former[self::PREFIX . $column['fieldname']] = $key;
            }
        }

        $keys = array_filter(is_array($keys) ? $keys : [], 'is_string');
        $keys = array_map(fn(string $key) => isset($available[$key]) ? $key : ( $former[$key] ?? null ), $keys);
        $keys = array_values(array_unique(array_filter($keys)));

        if( $keys && !in_array('title', $keys, true) ) {
            $position = array_search('id', $keys, true);
            array_splice($keys, $position === false ? 0 : $position + 1, 0, ['title']);
        }

        return $keys;
    }
}
