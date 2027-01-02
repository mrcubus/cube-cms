<?php

namespace Cube\Field;

/* Namen der festen Felder in der Sprache des Benutzers */

// Ein neuer Container speichert sie in der Sprache der Person, die ihn anlegt (Container\ContainerService). Wer das CMS in einer
// anderen Sprache benutzt, sähe sonst fremde Namen. Übersetzt wird beim Lesen, in der Datenbank bleibt alles, wie es ist.
// Selbst vergebene Namen gelten unverändert für alle. Erkannt wird ein Name am Feldnamen und am Text: Ein eigenes Feld „file“ mit dem
// Namen „Bild“ wird also auch übersetzt.
final class FieldLabel
{
    // Vorgaben aller Sprachen: $lang['field']['defaultLabel'] in de-DE, en-GB und fr-FR, auch frühere Fassungen.
    // Neue Sprache oder geänderter Name: hier ergänzen, _dev/tests/fieldlabels.php meldet, was fehlt.
    private const DEFAULTS = [
        'cachedrop'   => ['Cache leeren', 'Clear cache', 'Vider le cache'],
        'changed'     => ['Änderungsdatum', 'Date modified', 'Date de modification'],
        'changedBy'   => ['Geändert von', 'Modified by', 'Modifié par'],
        'created'     => ['Erstellungsdatum', 'Date created', 'Date de création'],
        'createdBy'   => ['Erstellt von', 'Created by', 'Créé par'],
        'file'        => ['Bild', 'Image'],
        'offlinedate' => ['Offlinedatum', 'Offline date', 'Date hors ligne'],
        'onlinedate'  => ['Onlinedatum', 'Online date', 'Date en ligne'],
        'parent'      => ['Unterhalb von', 'Under', 'Sous'],
        'preview'     => ['Vorschaubild', 'Preview image', 'Image d’aperçu'],
        'template'    => ['Template', 'Modèle'],
        'title'       => ['Titel', 'Title', 'Titre'],
        'url'         => ['URL'],
        'workflow'    => ['Workflow']
    ];

    // [Feldname => Name] in der Sprache des Benutzers. Leer, solange niemand angemeldet ist: Dann bleiben die gespeicherten Namen.
    private static array $labels = [];

    // Aufgerufen, sobald die Sprache des Benutzers feststeht (cbStatus.php, api/v2/auth.php)
    public static function useLanguage(
        array $lang
    ): void
    {
        self::$labels = $lang['field']['defaultLabel'] ?? [];
    }

    public static function of(
        ?string $fieldname,
        ?string $label
    ): ?string
    {
        return in_array($label, self::DEFAULTS[$fieldname] ?? [], true) ? self::$labels[$fieldname] ?? $label : $label;
    }

    // Zeilen mit `fieldname` und `label`, die nach `label` sortiert sind: [Schlüssel => Zeile]. Ändert sich ein Name, wird neu sortiert.
    public static function rows(
        array $rows
    ): array
    {
        $labels = array_map(fn(array $row) => self::of($row['fieldname'], $row['label']), $rows);

        if( $labels === array_map(fn(array $row) => $row['label'], $rows) ) {
            return $rows;
        }

        $sorted = [];

        foreach( cbSortAlphabet($labels) as $key => $label ) {
            $sorted[$key] = ['label' => $label] + $rows[$key];
        }

        return $sorted;
    }
}
