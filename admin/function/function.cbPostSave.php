<?php

include_once(__DIR__ .'/function.cbTransaction.php');
include_once(__DIR__ .'/function.cbPostSaveField.php');
include_once(__DIR__ .'/function.cbPostSaveFieldIds.php');
include_once(__DIR__ .'/function.cbPostSaveEmbed.php');
include_once(__DIR__ .'/function.cbPostSaveFinish.php');
include_once(__DIR__ .'/function.cbPostSavePost.php');
include_once(__DIR__ .'/function.cbPostSaveRelation.php');
include_once(__DIR__ .'/function.cbPostSaveSimple.php');
include_once(__DIR__ .'/function.cbPostSaveThumbnail.php');
include_once(__DIR__ .'/function.cbUploadFilename.php');
include_once(__DIR__ .'/function.cbCleanString.php');

/* Post speichern */

// Ein Post wird mit allen Absätzen, Verknüpfungen und Dateien ganz oder gar nicht gespeichert. Was danach in den
// Tabellen steht, vergleicht _dev/tests/postsave.php mit postsave.txt.
//
//   cbPostSave()        Einstieg, öffnet die Transaktion
//   cbPostSaveRun()     Ablauf für einen Beitrag oder Absatz
//   cbPostSaveFields()  Geht die Felder durch und sammelt, was zu schreiben ist
//
// Die einzelnen Schritte stehen in eigenen Dateien:
//   cbPostSaveFieldIds                       Welche Felder werden gespeichert?
//   cbPostSaveSimple, …Relation, …Embed      Werte je Feldtyp
//   Cube\Post\PostFile                       Dateien und Vorschaubilder
//   cbPostSavePost                           Zeile der Post-Tabelle, Verschachtelung, Cache
//   cbPostSaveField                          Zeilen der Content- und Relation-Tabelle
//   cbPostSaveFinish                         Vererbung, leere Felder, Index
//
// Soll noch etwas dazugehören (z. B. eine Freigabe-Anfrage), ruft der Aufrufer beides innerhalb von
// cbTransaction() auf. Scheitert cbPostSave dort, wird auch die äußere Transaktion zurückgenommen.
//
// Rückgabe: ID des Posts, false bei einem Fehler (nichts gespeichert, Ursache im Fehlerprotokoll) oder
// null, wenn es keine speicherbaren Felder gibt.
function cbPostSave(
    PDO $pdo,            # DB-Verbindung
    array $permission,   # Zugriffsrechte
    array $lang,         # Sprachdatei
    array $param,        # URL-Parameter
    array $content,      # Geprüfte Inhalte: [Post-ID => [Feld-ID => ['content' => ...]]], siehe cbValidatePost()
    mixed $filesArray,   # FILES-Array
    array $structure,    # Struktur des Containers
    array $allFields,    # Alle Felder des Containers
    array $container,    # Einstellungen des Containers
    string $zone         # Zone des Containers
): int|string|false|null
{
    try {
        return cbTransaction($pdo, fn() => cbPostSaveRun($pdo, $permission, $lang, $param, $content, $filesArray, $structure, $allFields, $container, $zone));

    } catch (cbSaveException $e) {
        error_log($e->getMessage());
    } catch (Throwable $e) {
        error_log('cbPostSave: '. get_class($e) .': '. $e->getMessage() .' in '. $e->getFile() .':'. $e->getLine());
    }

    return false;
}



// Eigentliches Speichern, nur innerhalb von cbTransaction() aufrufen. Wirft bei jedem Fehler.
function cbPostSaveRun(
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    array $lang,        # Sprachdatei
    array $param,       # URL-Parameter
    array $content,     # Geprüfte Inhalte
    mixed $filesArray,  # FILES-Array
    array $structure,   # Struktur des Containers
    array $allFields,   # Alle Felder des Containers
    array $container,   # Einstellungen des Containers
    string $zone        # Zone des Containers
): int|string|null
{
    // Neue Beiträge stehen unter einer vorläufigen ID in $content („new-…“)
    $isNew = $param['action'] == 'new';
    $input = $content[$isNew ? key($content) : $param['id']] ?? [];

    $fields = $allFields['edit'] + $allFields['all'];
    $fieldIds = cbPostSaveFieldIds($pdo, $permission, $container, $structure, $allFields, $input);

    // Es ist möglich, das Formular ohne Felder abzuschicken, z. B. wenn alle nur lesbar sind
    if( empty($fieldIds) ) {
        return null;
    }

    if( $isNew ) {
        $postId = cbPostSavePostInsert($pdo, $permission, $container);
        $existing = [];
    }
    else {
        $postId = $param['id'];
        cbPostSavePostTouch($pdo, $permission, $postId);
        $existing = cbPostSaveFieldExisting($pdo, $permission, $container, $postId);
        cbPostSavePostCache($pdo, $permission, $container, $postId, $input);
    }

    // Gehört zu jeder Zeile der Content-Tabelle
    $post = [
        'clientId' => $permission['clientId'],
        'containerId' => $container['id'],
        'postId' => $postId
    ];

    // Erst sammeln, dann schreiben
    $rows = ['insert' => [], 'update' => [], 'delete' => [], 'relations' => []];
    $result = cbPostSaveFields($pdo, $permission, $lang, $post, $fields, $fieldIds, $input, $filesArray, $existing, $isNew, $zone, $rows);
    $columns = $result['columns'];

    // Ohne Adresse im Formular bekommt ein neuer Beitrag eine zufällige
    if( $isNew && !array_key_exists('url', $columns) )
    {
        $columns['url'] = bin2hex(random_bytes(20));
        $urlIds = array_keys(array_column($allFields['all'], 'fieldname', 'id'), 'url');

        if( $urlIds ) {
            $rows['insert'][] = cbPostSaveFieldInsert($post, end($urlIds), 'url', 'text', ['content' => $columns['url']]);
        }
    }

    cbPostSavePostColumns($pdo, $post, $columns);
    cbPostSaveFieldWrite($pdo, $post, $rows);

    // Status und Onlinedatum an die Absätze vererben
    cbPostSaveInherit($pdo, (int)$permission['clientId'], $result['inherit'] ? [$postId => $result['inherit']] : []);

    // Felder, die nicht in der Struktur enthalten sind, leer anlegen
    cbPostSaveEmptyFields($pdo, $post, $allFields['all'], $fieldIds);

    // Index-Felder füllen (als Letztes, dafür müssen alle Inhalte gespeichert sein)
    cbPostSaveIndex($pdo, $post, $result['index'], $fields, $existing);

    return $postId;
}



// Sammelt in $rows, was in die Content- und die Relation-Tabelle gehört (siehe cbPostSaveFieldWrite). Absätze und
// Verknüpfungen vorhandener Beiträge werden dabei schon gespeichert.
//
// Rückgabe: [
//   'columns' => Werte, die zusätzlich in der Post-Tabelle stehen: [Spalte => Wert],
//   'inherit' => IDs der Absätze, die Status und Onlinedatum erben,
//   'index'   => [ID des Index-Feldes => IDs der Felder, deren Inhalt es enthält]
// ]
function cbPostSaveFields(
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    array $lang,        # Sprachdatei
    array $post,        # Mandant, Container und Beitrag
    array $fields,      # Felder des Containers
    array $fieldIds,    # Zu speichernde Felder
    array $input,       # Geprüfte Inhalte: [Feld-ID => ['content' => ...]]
    mixed $filesArray,  # FILES-Array
    array $existing,    # Bisherige Zeilen des Beitrags
    bool $isNew,        # Wird der Beitrag gerade angelegt?
    string $zone,       # Zone des Containers
    array &$rows        # Zu schreibende Zeilen
): array
{
    $columns = [];
    $inherit = [];
    $index = [];

    foreach( $fieldIds as $fieldId )
    {
        $field = $fields[$fieldId];
        $value = $input[$fieldId]['content'] ?? null;
        $old = $existing[$fieldId] ?? null;

        // Text, Zahl, Datum, Checkbox, Auswahl, Passwort, Koordinaten
        if( in_array($field['type'], CB_SIMPLE_FIELDS) )
        {
            $simple = cbPostSaveSimple($pdo, $post, $field, $value, $old);
            $columns = array_merge($columns, $simple['post']);

            if( !is_null($simple['values']) ) {
                cbPostSaveField($rows['insert'], $rows['update'], !is_null($old), $post, $fieldId, $field['fieldname'], $field['type'], $simple['values']);
            }
        }

        // Ohne zu indizierende Felder (z. B. weil sie alle gelöscht wurden) bleibt der Index leer
        elseif( $field['type'] == 'index' ) {
            $index[$fieldId] = json_decode((string)$field['index'], true) ?: [];
        }

        // Absätze
        elseif( $field['type'] == 'relation' && $field['mode'] == 'embed' )
        {
            $embedIds = cbPostSaveEmbed($pdo, $permission, $lang, $post, $fieldId, $field, $value ?: null, $filesArray, $isNew, $rows['delete']);

            if( $field['inherit'] == 1 ) {
                $inherit = array_merge($inherit, $embedIds);
            }

            // Die Verknüpfungen stehen in der Relation-Tabelle, die Zeile der Content-Tabelle bleibt leer. Wurden alle
            // bisherigen Absätze durch neue ersetzt, hat cbPostDelete() sie mit dem letzten alten Absatz gelöscht.
            if( is_null($old) || ( $embedIds && !cbPostSaveEmbedHasRow($pdo, $post, $fieldId) ) ) {
                $rows['insert'][] = cbPostSaveFieldInsert($post, $fieldId, $field['fieldname'], 'relation');
            }
        }

        elseif( in_array($field['type'], ['link', 'relation']) )
        {
            cbPostSaveRelation($pdo, $post, $fieldId, $field, $value ?: null, !is_null($old), $rows['insert'], $rows['delete'], $rows['relations']);

            // Der übergeordnete Beitrag steht auch in der Post-Tabelle
            if( $field['fieldname'] == 'parent' ) {
                $columns['parentId'] = $value ? key($value) : null;
            }
        }

        elseif( $field['type'] == 'upload' )
        {
            $file = new Cube\Post\PostFile($post, ['id' => $fieldId] + $field, $existing, new Cube\Post\PostThumbnails($pdo, C_TABLEPREFIX));

            try {
                $size = $file->save($input[$fieldId] ?? []);
            } catch (PDOException $e) {
                throw new cbSaveException('PDO error cbPostSave #10: ' . $e->getMessage(), 0, $e);
            }

            array_push($rows['insert'], ...$file->rows['insert']);
            array_push($rows['update'], ...$file->rows['update']);

            // Medien-Container: Größe und Abmessungen stehen auch in der Post-Tabelle. Sie gehören immer zum Feld
            // „file“, nicht zu weiteren Upload-Feldern
            if( !is_null($size) && $zone == 'media' && $field['fieldname'] == 'file' ) {
                $columns = array_merge($columns, $size);
            }
        }
    }

    return [
        'columns' => $columns,
        'inherit' => $inherit,
        'index'   => $index
    ];
}

?>
