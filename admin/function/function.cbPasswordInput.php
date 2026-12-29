<?php

/* Eingabe eines Passwort-Feldes auswerten */

// Das Formular zeigt ein gespeichertes Passwort nicht an. Es schickt deshalb getrennt, was eingegeben und ob das
// Löschen angekreuzt wurde: ['new' => ..., 'delete' => 1]. Beides leer heißt: unverändert lassen.
// API, Versionen und zurückgesetzte Felder einer Arbeitskopie schicken den Wert selbst (Text, leer = kein Passwort).
//
// Rückgabe: [
//   'content' => Passwort, das danach gelten soll (null = keines),
//   'keep'    => bleibt das gespeicherte Passwort?,
//   'form'    => ['stored' => ist eines gespeichert?, 'new' => Wert im Eingabefeld, 'delete' => Häkchen gesetzt?]
// ]
function cbPasswordInput( PDO $pdo, int $clientId, string|int $postId, int $fieldId, mixed $value ): array
{
    $stored = '';

    // Neue Beiträge und Absätze haben keine Zahl als ID
    if( is_numeric($postId) )
    {
        // Ohne den gespeicherten Wert würde das Passwort gelöscht. Ein Fehler bricht deshalb den Vorgang ab
        $stmt = $pdo->prepare("SELECT `content` FROM `". C_TABLEPREFIX ."content` WHERE `postId` = :postId AND `fieldId` = :fieldId AND `clientId` = :clientId ORDER BY `id` LIMIT 1");
        $stmt->execute([
            ':postId' => (int)$postId,
            ':fieldId' => $fieldId,
            ':clientId' => $clientId
        ]);
        $stored = (string)$stmt->fetchColumn();
    }

    if( is_array($value) )
    {
        $new = is_scalar($value['new'] ?? null) ? (string)$value['new'] : '';

        if( !empty($value['delete']) ) {
            $content = '';
        } else {
            $content = ( $new !== '' ) ? $new : $stored;
        }
    }
    else {
        $content = is_scalar($value) ? (string)$value : '';
    }

    return [
        'content' => ( $content === '' ) ? null : $content,
        'keep' => ( $content !== '' && $content === $stored ),
        'form' => [
            'stored' => ( $stored !== '' ),
            'new' => ( $content !== $stored ) ? $content : '',
            'delete' => ( $stored !== '' && $content === '' )
        ]
    ];
}

?>