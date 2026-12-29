<?php

include_once(__DIR__ .'/function.cbContentContainerTargets.php');
include_once(__DIR__ .'/function.cbPostAuthors.php');

/* Gespeicherte Inhalte eines Beitrags lesen */

// Alle Ausgaben vergleicht _dev/tests/postcontent.php mit postcontent.txt.
//
// Wirft bei einem Datenbankfehler eine PDOException. Unvollständige Inhalte dürfen nie zurückkommen: Maske und API
// würden die fehlenden Felder sonst leer speichern.
//
// Rückgabe: [Feld-ID => ['content' => Inhalt, 'fieldname', 'type', 'mode', 'hash', 'lat', ...]], nur Felder mit einer Zeile
// in der Content-Tabelle. Der Inhalt ist
//   Datum              ['date' => 'JJJJ-MM-TT', 'time' => 'HH:MM:SS']
//   Link und Relation  [Beitrag => ['containerId', 'title', 'subfield']], ohne Verknüpfung fehlt 'content'
//   Absätze            [Beitrag => dessen Felder im selben Aufbau]
//   Ersteller, Änderer siehe cbPostAuthors()
//   alles andere       der gespeicherte Text
function cbContentContainerContent(
    array $lang,        # Sprachdatei
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    int $postId,        # Post-ID
    string $mode        # Nur Felder mit diesem Recht (edit|view)
): array
{
    $clientId = (int)$permission['clientId'];
    $data = [];

    foreach( cbContentContainerContentRows($pdo, $clientId, $postId, $mode) as $row )
    {
        $fieldId = $row['fieldId'];
        unset($row['fieldId']);

        if( in_array($row['type'], ['link', 'relation']) )
        {
            unset($row['content']);
            $targets = cbContentContainerTargets($lang, $pdo, $clientId, $postId, $fieldId, $row['mode'] == 'embed' ? null : $row['subfield']);

            if( $row['mode'] == 'embed' )
            {
                foreach( $targets as $targetId => $target ) {
                    $targets[$targetId] = cbContentContainerContent($lang, $pdo, $permission, $targetId, $mode);
                }
            }

            if( $targets ) {
                $row['content'] = $targets;
            }
        }
        elseif( $row['type'] == 'date' && !empty($row['content']) ) {
            $row['content'] = cbContentContainerContentDate($row['content']);
        }
        elseif( $row['type'] == 'select' && $row['fieldname'] == 'template' && cbContentContainerContentTemplateDeleted($pdo, $row['content']) ) {
            $row['content'] = null;
        }

        $data[$fieldId] = $row;
    }

    return cbContentContainerContentAuthors($lang, $pdo, $clientId, $postId, $data);
}

function cbContentContainerContentRows(
    PDO $pdo,
    int $clientId,
    int $postId,
    string $mode
): array
{
    $right = $mode === 'edit' ? 'edit' : 'view';

    $stmt = $pdo->prepare("SELECT c.`fieldId`, c.`content`, c.`hash`, c.`lat`, c.`lng`, c.`zoom`, c.`focus`, c.`filesize`, c.`width` AS `fileWidth`, c.`height` AS `fileHeight`,
            f.`fieldname`, f.`type`, f.`mode`, f.`containers`, f.`targetField`, f.`subfield`
        FROM `". C_TABLEPREFIX ."content` AS c
        INNER JOIN `". C_TABLEPREFIX ."fields` AS f ON f.`id` = c.`fieldId`
        WHERE c.`clientId` = :clientId AND c.`postId` = :postId AND f.`$right` = 1");
    $stmt->execute([':clientId' => $clientId, ':postId' => $postId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function cbContentContainerContentDate( string $value ): array
{
    $time = strtotime($value);

    return ['date' => date('Y-m-d', $time), 'time' => date('H:i:s', $time)];
}

// Liegt das ausgewählte Template im Papierkorb? Dann gilt es als nicht ausgewählt
function cbContentContainerContentTemplateDeleted( PDO $pdo, ?string $content ): bool
{
    $selected = json_decode((string)$content, true);

    if( !is_array($selected) || !isset($selected[0]) ) {
        return false;
    }

    $stmt = $pdo->prepare('SELECT 1 FROM `'. C_TABLEPREFIX .'template` WHERE `id` = ? AND `deleted` = 1');
    $stmt->execute([$selected[0]]);

    return $stmt->fetchColumn() !== false;
}

// Zeitpunkte, Ersteller und Änderer stehen in der Post-Tabelle, der Wert in der Content-Tabelle gilt nicht
function cbContentContainerContentAuthors(
    array $lang,
    PDO $pdo,
    int $clientId,
    int $postId,
    array $data
): array
{
    if( !array_intersect(array_column($data, 'fieldname'), CB_POST_AUTHOR_FIELDS) ) {
        return $data;
    }

    $authors = cbPostAuthors($lang, $pdo, $clientId, [$postId])[$postId] ?? [];

    foreach( $data as $fieldId => $field )
    {
        $name = $field['fieldname'];
        $value = in_array($name, CB_POST_AUTHOR_FIELDS) ? $authors[$name] ?? null : null;

        if( !is_null($value) ) {
            $data[$fieldId]['content'] = is_array($value) ? $value : cbContentContainerContentDate($value);
        }
    }

    return $data;
}

?>
