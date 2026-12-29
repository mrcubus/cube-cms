<?php

include_once(__DIR__ .'/function.cbTransaction.php');

/* Posts endgültig löschen (gemeinsamer Kern für Posts und Container) */

// Aufbau:
//   cbPostsDeleteRecords()  Löscht die Datensätze, ohne eigene Transaktion, ohne Dateien.
//                           Liefert die zu löschenden Dateien zurück. Wirft PDOException.
//   cbPostsDeleteFinal()    Transaktion + cbPostsDeleteRecords() + Dateien nach dem Commit.
//   cbMediaDeleteFiles()    Löscht Dateien und danach leere Verzeichnisse in C_MEDIA_PATH.
//
// cbPostDelete() (einzelner Post) und Cube\Container\ContainerRepository (ganze Container) nutzen
// denselben Kern, damit beim Löschen immer dieselben Daten entfernt werden.



// Löscht Posts mit allen abhängigen Datensätzen (ohne Transaktion, ohne Dateien) ------------------
//
// Mitgelöscht werden:
//   - rekursiv alle Absatz-Posts, die über Relation-Felder mit "Aktionen vererben" (inherit = 1)
//     verknüpft sind (auch in anderen Containern)
//   - alle Feldinhalte (content) der Posts
//   - alle Verknüpfungen (relation) von und zu den Posts
//   - Feldeinträge verbleibender Posts in Link-/Relation-Feldern, wenn dadurch keine Verknüpfung
//     mehr übrig ist (wie cbPostSave beim Entfernen aller Verknüpfungen)
//
// Rückgabe: Dateipfade (relativ zu C_MEDIA_PATH) der Upload- und Thumbnail-Felder, die der
// Aufrufer nach dem Commit mit cbMediaDeleteFiles() löschen muss.
function cbPostsDeleteRecords( PDO $pdo, int $clientId, array $postIds ): array
{
    // Nur Posts des Mandanten
    $postIds = cbIntIds($postIds);

    if( empty($postIds) ) {
        return [];
    }

    $postIds = cbIntIds(cbQueryChunked($pdo, $postIds, function( string $chunkIn ) use ( $clientId ) {
        return ["SELECT `id` FROM `". C_TABLEPREFIX ."posts` WHERE `clientId` = ? AND `id` IN (". $chunkIn .")", [$clientId]];
    }));

    if( empty($postIds) ) {
        return [];
    }

    // Vererbte Absätze rekursiv ergänzen ---------------------------------------------------------
    $frontier = $postIds;

    while( !empty($frontier) )
    {
        $found = cbQueryChunked($pdo, $frontier, function( string $chunkIn ) use ( $clientId ) {
            return [
                "SELECT DISTINCT r.`targetId`
                 FROM `". C_TABLEPREFIX ."relation` AS r
                 INNER JOIN `". C_TABLEPREFIX ."fields` AS f ON f.`id` = r.`fieldId` AND f.`clientId` = ? AND f.`type` = 'relation' AND f.`inherit` = 1
                 INNER JOIN `". C_TABLEPREFIX ."posts` AS p ON p.`id` = r.`targetId` AND p.`clientId` = ?
                 WHERE r.`postId` IN (". $chunkIn .")",
                [$clientId, $clientId]
            ];
        });

        $frontier = array_values(array_diff(cbIntIds($found), $postIds));
        $postIds = array_merge($postIds, $frontier);
    }

    // Dateien der Upload- und Thumbnail-Felder merken --------------------------------------------
    $files = cbQueryChunked($pdo, $postIds, function( string $chunkIn ) use ( $clientId ) {
        return [
            "SELECT c.`content`
             FROM `". C_TABLEPREFIX ."content` AS c
             INNER JOIN `". C_TABLEPREFIX ."fields` AS f ON f.`id` = c.`fieldId` AND f.`type` IN ('upload', 'thumbnail')
             WHERE c.`clientId` = ? AND c.`content` IS NOT NULL AND c.`postId` IN (". $chunkIn .")",
            [$clientId]
        ];
    });

    // Verbleibende Posts, die auf zu löschende Posts verweisen (Post-ID + Feld-ID) ---------------
    $affected = [];
    $postIdSet = array_flip($postIds);

    foreach( array_chunk($postIds, 1000) as $chunk )
    {
        $stmt = $pdo->prepare("SELECT DISTINCT `postId`, `fieldId` FROM `". C_TABLEPREFIX ."relation` WHERE `targetId` IN (". cbPlaceholders($chunk) .")");
        $stmt->execute($chunk);

        foreach( $stmt->fetchAll(PDO::FETCH_ASSOC) as $row )
        {
            if( !isset($postIdSet[(int)$row['postId']]) ) {
                $affected[(int)$row['postId'] .'-'. (int)$row['fieldId']] = [(int)$row['postId'], (int)$row['fieldId']];
            }
        }
    }

    // Verknüpfungen von und zu den Posts entfernen (vor den Posts wegen Fremdschlüssel) ---------
    foreach( array_chunk($postIds, 1000) as $chunk )
    {
        $chunkIn = cbPlaceholders($chunk);

        $stmt = $pdo->prepare("DELETE FROM `". C_TABLEPREFIX ."relation` WHERE `postId` IN (". $chunkIn .")");
        $stmt->execute($chunk);

        $stmt = $pdo->prepare("DELETE FROM `". C_TABLEPREFIX ."relation` WHERE `targetId` IN (". $chunkIn .")");
        $stmt->execute($chunk);
    }

    // Leere Link-/Relation-Feldeinträge verbleibender Posts entfernen ----------------------------
    if( !empty($affected) )
    {
        $check = $pdo->prepare("SELECT 1 FROM `". C_TABLEPREFIX ."relation` WHERE `postId` = ? AND `fieldId` = ? LIMIT 1");

        $delete = $pdo->prepare(
            "DELETE c FROM `". C_TABLEPREFIX ."content` AS c
             INNER JOIN `". C_TABLEPREFIX ."fields` AS f ON f.`id` = c.`fieldId` AND f.`type` IN ('link', 'relation')
             WHERE c.`clientId` = ? AND c.`postId` = ? AND c.`fieldId` = ?"
        );

        foreach( $affected as [$affectedPostId, $affectedFieldId] )
        {
            $check->execute([$affectedPostId, $affectedFieldId]);
            $stillLinked = ( $check->fetchColumn() !== false );
            $check->closeCursor();

            if( !$stillLinked ) {
                $delete->execute([$clientId, $affectedPostId, $affectedFieldId]);
            }
        }
    }

    // Feldinhalte und Posts löschen --------------------------------------------------------------
    foreach( array_chunk($postIds, 1000) as $chunk )
    {
        $chunkIn = cbPlaceholders($chunk);

        $stmt = $pdo->prepare("DELETE FROM `". C_TABLEPREFIX ."content` WHERE `clientId` = ? AND `postId` IN (". $chunkIn .")");
        $stmt->execute(array_merge([$clientId], $chunk));

        $stmt = $pdo->prepare("DELETE FROM `". C_TABLEPREFIX ."posts` WHERE `clientId` = ? AND `id` IN (". $chunkIn .")");
        $stmt->execute(array_merge([$clientId], $chunk));
    }

    return $files;
}



// Löscht Posts endgültig inkl. Dateien ------------------------------------------------------------
//
// Läuft bereits cbTransaction() (z. B. innerhalb von cbPostSave), gehört das Löschen dazu: Ein Fehler wird
// weitergereicht, die Dateien werden erst nach dem Commit gelöscht.
//
// Rückgabe: true bei Erfolg, false bei einem Datenbankfehler (dann wurde nichts gelöscht).
function cbPostsDeleteFinal( PDO $pdo, int $clientId, array $postIds ): bool
{
    try {
        cbTransaction($pdo, function() use ( $pdo, $clientId, $postIds ): void {
            foreach( cbPostsDeleteRecords($pdo, $clientId, $postIds) as $file ) {
                cbFileDeleteLater($file);
            }
        });

    } catch (PDOException $e) {
        if( cbTransactionState()['depth'] > 0 ) {
            throw $e;
        }

        error_log('PDO error cbPostsDeleteFinal #01: ' . $e->getMessage());
        return false;
    }

    return true;
}



/* Hilfsfunktionen */

// Normalisiert eine Liste von IDs: nur positive Ganzzahlen, keine Duplikate
function cbIntIds( array $values ): array
{
    return array_values(array_unique(array_filter(
        array_map('intval', $values),
        fn($id) => $id > 0
    )));
}

// Platzhalter für eine IN()-Klausel
function cbPlaceholders( array $values ): string
{
    return implode(',', array_fill(0, count($values), '?'));
}

// Führt eine Abfrage mit IN()-Klausel in Blöcken aus (Schutz vor zu vielen Platzhaltern) und
// liefert die erste Spalte aller Ergebnisse. <build> erhält die Platzhalter eines Blocks und gibt
// [SQL, Parameter vor der IN()-Liste] zurück.
function cbQueryChunked( PDO $pdo, array $ids, callable $build, int $size = 1000 ): array
{
    $result = [];

    foreach( array_chunk($ids, $size) as $chunk )
    {
        [$sql, $params] = $build( cbPlaceholders($chunk) );

        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge($params, $chunk));

        $result = array_merge($result, $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    return $result;
}

// Löscht Dateien (Pfade relativ zu C_MEDIA_PATH) und anschließend leer gewordene Verzeichnisse
// bis hinauf zu C_MEDIA_PATH (exklusiv). Pfade außerhalb von C_MEDIA_PATH werden ignoriert.
function cbMediaDeleteFiles( array $files ): void
{
    $mediaRoot = realpath(C_MEDIA_PATH);

    if( $mediaRoot === false ) {
        return;
    }

    $directories = [];

    foreach( array_unique(array_filter($files, 'is_string')) as $file )
    {
        $path = realpath(C_MEDIA_PATH . $file);

        // Nur Dateien innerhalb des Medien-Verzeichnisses
        if( $path === false || !str_starts_with($path, $mediaRoot . DIRECTORY_SEPARATOR) || !is_file($path) ) {
            continue;
        }

        if( !unlink($path) ) {
            error_log('cbMediaDeleteFiles: Datei konnte nicht gelöscht werden: '. $path);
            continue;
        }

        $directories[dirname($path)] = true;
    }

    foreach( array_keys($directories) as $directory ) {
        cbMediaDeleteEmptyDirectories($directory);
    }
}

// Löscht leere Verzeichnisse nach oben, nie C_MEDIA_PATH selbst
function cbMediaDeleteEmptyDirectories( string $directory ): void
{
    $mediaRoot = realpath(C_MEDIA_PATH);
    $directory = realpath($directory);

    if( $mediaRoot === false || $directory === false ) {
        return;
    }

    while(
        $directory !== $mediaRoot &&
        str_starts_with($directory, $mediaRoot . DIRECTORY_SEPARATOR) &&
        is_dir($directory) &&
        count(scandir($directory)) === 2 &&
        rmdir($directory)
    ) {
        $directory = dirname($directory);
    }
}

?>