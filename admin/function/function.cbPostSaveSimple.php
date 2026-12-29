<?php

include_once(__DIR__ .'/function.cbCleanString.php');

/* Einfache Felder für cbPostSave() */

// Felder, deren Inhalt in eine einzige Zeile der Content-Tabelle passt. Hier wird nur ermittelt, was zu speichern ist,
// geschrieben wird nichts. Verknüpfungen, Absätze, Uploads und Index stehen in cbPostSave().
//
//   cbPostSaveSimple()             Einstieg, wählt nach dem Feldtyp
//   cbPostSaveSimpleText()         Text, Passwort, Ganzzahl, Fließkomma
//   cbPostSaveSimpleCheckbox()     Checkbox
//   cbPostSaveSimpleDate()         Datum
//   cbPostSaveSimpleSelect()       Auswahl
//   cbPostSaveSimpleCoordinates()  Koordinaten
//
// $post:  ['clientId' => ..., 'containerId' => ..., 'postId' => ...]
// $field: Einstellungen des Feldes
// $value: übergebener Inhalt, null = nicht übergeben
// $old:   bisherige Zeile der Content-Tabelle, null = gibt es im Beitrag noch nicht
//
// Rückgabe:
//   'values'  Spalten der Content-Tabelle mit ihren Werten, null = unverändert
//   'post'    Spalten der Post-Tabelle, in denen der Wert zusätzlich steht, z. B. ['title' => 'Text']

const CB_SIMPLE_FIELDS = ['checkbox', 'coordinates', 'date', 'float', 'integer', 'password', 'select', 'text'];

function cbPostSaveSimple( PDO $pdo, array $post, array $field, mixed $value, ?array $old ): array
{
    return match( $field['type'] ) {
        'float', 'integer', 'password', 'text' => cbPostSaveSimpleText($pdo, $post, $field, $value, $old),
        'checkbox'    => cbPostSaveSimpleCheckbox($value, $old),
        'date'        => cbPostSaveSimpleDate($field, $value, $old),
        'select'      => cbPostSaveSimpleSelect($field, $value, $old),
        'coordinates' => cbPostSaveSimpleCoordinates($value, $old),
    };
}



function cbPostSaveSimpleText( PDO $pdo, array $post, array $field, mixed $value, ?array $old ): array
{
    $data = null;

    if( !is_null($value) && $value != '' )
    {
        $data = $value;

        if( $field['type'] == 'float' ) {
            $data = filter_var(preg_replace( '/^-(\D)/', '-0$1', str_replace(',', '.', $value) ), FILTER_VALIDATE_FLOAT);
        }
    }

    $changed = is_null($old);

    // Feld existiert bereits
    if( !is_null($old) )
    {
        // Zahlen nach ihrem Wert vergleichen, Texte Zeichen für Zeichen („01234“ ist nicht „1234“).
        // Ein leeres Feld ist nicht 0.
        $oldContent = (string)$old['content'];
        $isNumber = in_array($field['type'], ['float', 'integer']) && $oldContent !== '' && (string)$data !== '';

        $changed = $isNumber ? $oldContent != $data : $oldContent !== (string)$data;

        // URL muss innerhalb eines Mandanten unique sein, sonst eine zufällige nehmen
        if( $changed && $field['fieldname'] == 'url' && cbPostSaveUrlExists($pdo, $post, $data) ) {
            $data = cbCleanString(sha1(rand(1,2000) . microtime()));
        }
    }

    return [
        'values' => $changed ? ['content' => $data] : null,
        'post' => in_array($field['fieldname'], ['title', 'url']) ? [$field['fieldname'] => $data] : []
    ];
}

// Gibt es die URL bereits bei einem anderen Beitrag des Mandanten?
function cbPostSaveUrlExists( PDO $pdo, array $post, mixed $url ): bool
{
    try {
        $sql = "SELECT `id` FROM `". C_TABLEPREFIX ."posts` WHERE `clientId` = :clientId AND `url` = :url AND `id` != :postId LIMIT 1";
        // __pre($sql, 'select', '#07 - Gibt es die URL bereits innerhalb des Mandanten?');

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':clientId' => $post['clientId'],
            ':url' => $url,
            ':postId' => $post['postId']
        ]);

        return $stmt->fetchColumn() !== false;

    } catch (PDOException $e) {
        throw new cbSaveException('PDO error cbPostSave #04: ' . $e->getMessage(), 0, $e);
    }
}



function cbPostSaveSimpleCheckbox( mixed $value, ?array $old ): array
{
    $changed = is_null($old) || $old['content'] != $value;

    return [
        'values' => $changed ? ['content' => ( $value == 1 ) ? 1 : null] : null,
        'post' => []
    ];
}



// $value: ['date' => ..., 'time' => ...]
function cbPostSaveSimpleDate( array $field, mixed $value, ?array $old ): array
{
    $data = trim( ( $value['date'] ?? '' ) .' '. ( $value['time'] ?? '' ) ) ?: null;
    $changed = is_null($old) || $old['content'] != $data;

    // Online- und Offlinedatum stehen auch in der Post-Tabelle
    $column = ['onlinedate' => 'online', 'offlinedate' => 'offline'][$field['fieldname']] ?? null;

    return [
        'values' => $changed ? ['content' => $data] : null,
        'post' => ( $column && !is_null($value) ) ? [$column => $data] : []
    ];
}



// $value: JSON mit den gewählten Einträgen, z. B. ["draft"]
function cbPostSaveSimpleSelect( array $field, mixed $value, ?array $old ): array
{
    $data = ( is_null($value) || $value == '' ) ? null : trim($value);
    $changed = is_null($old) || $old['content'] != $value;

    // Status und Template stehen auch in der Post-Tabelle, der Status nur, wenn einer gewählt ist
    $columns = [];

    if( in_array($field['fieldname'], ['workflow', 'template']) )
    {
        $selected = is_null($value) ? null : ( json_decode($value)[0] ?? null );

        if( $field['fieldname'] == 'template' ) {
            $columns['templateId'] = $selected;
        } elseif( !is_null($selected) ) {
            $columns['workflow'] = $selected;
        }
    }

    return [
        'values' => $changed ? ['content' => $data] : null,
        'post' => $columns
    ];
}



// $value: ['lat' => ..., 'lng' => ..., 'zoom' => ...]
function cbPostSaveSimpleCoordinates( mixed $value, ?array $old ): array
{
    $values = [];
    $changed = is_null($old);

    foreach( ['lat', 'lng', 'zoom'] as $column )
    {
        $new = $value[$column] ?? null;
        $values[$column] = ( !is_null($new) && $new != '' ) ? $new : null;

        // Nicht übergebene Werte gelten nicht als Änderung
        if( !is_null($old) && !is_null($new) && $old[$column] != $new ) {
            $changed = true;
        }
    }

    return [
        'values' => $changed ? $values : null,
        'post' => []
    ];
}

?>
