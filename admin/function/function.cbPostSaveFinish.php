<?php

/* Schlussteil von cbPostSave() */

// Läuft innerhalb der Transaktion von cbPostSave(), nachdem alle Felder des Beitrags gespeichert sind. Jeder Fehler wird
// als cbSaveException geworfen, dann wird nichts gespeichert.
//
//   cbPostSaveInherit()      Status und Onlinedatum an die Absätze vererben
//   cbPostSaveEmptyFields()  Felder außerhalb der Struktur leer anlegen
//   cbPostSaveIndex()        Index-Felder füllen
//
// $post: ['clientId' => ..., 'containerId' => ..., 'postId' => ...]

// $inherit: [ID des Beitrags => IDs seiner Absätze]
function cbPostSaveInherit( PDO $pdo, int $clientId, array $inherit ): void
{
    if( empty($inherit) ) {
        return;
    }

    try {
        $placeholders = implode(", ", array_fill(0, count($inherit), "?"));

        $sql = "SELECT `id`, `online`, `workflow` FROM `". C_TABLEPREFIX ."posts` WHERE `clientId` = ? AND `id` IN(". $placeholders .")";
        // __pre($sql, 'select', '#76 - Workflow und Onlinedatum des Elternelements ausgelesen');

        $inheritValues = [];

        // Parameter
        $params = array_merge([$clientId], array_keys($inherit));

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Zu vererbende Werte des Elternelements
        foreach( $result as $row )
        {
            $inheritValues[$row['id']] = [
                'workflow' => $row['workflow'],
                'onlinedate' => $row['online']
            ];
        }
        // __pre($inheritValues, 'data', '#77 - Zu vererbende Werte des Elternelements');

        foreach( $inherit as $parentPost => $childPosts )
        {
            foreach( $childPosts as $key => $childPost )
            {
                // SQL-Statement zum Aktualisieren der Post-Tabelle
                $sql = "UPDATE `". C_TABLEPREFIX ."posts` SET `workflow` = :workflow, `online` = :online WHERE `id` = :postId AND `clientId` = :clientId";
                // __pre($sql, 'update', '#78 - Post-Einträge der von der Vererbung betroffenen Absätze aktualisieren');

                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':workflow' => $inheritValues[$parentPost]['workflow'],
                    ':online' => $inheritValues[$parentPost]['onlinedate'],
                    ':postId' => $childPost,
                    ':clientId' => $clientId
                ]);

                // SQL-Statement zum Aktualisieren der Content-Einträge
                $sql = "UPDATE `". C_TABLEPREFIX ."content` SET `content` = :content WHERE `clientId` = :clientId AND `postId` = :postId AND `fieldname` = :fieldname";
                // __pre($sql, 'update', '#79 - Inhalt der Felder `onlinedate` und `workflow` aktualisieren');

                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':content' => json_encode([$inheritValues[$parentPost]['workflow']]),
                    ':clientId' => $clientId,
                    ':postId' => $childPost,
                    ':fieldname' => 'workflow'
                ]);

                $stmt->execute([
                    ':content' => $inheritValues[$parentPost]['onlinedate'],
                    ':clientId' => $clientId,
                    ':postId' => $childPost,
                    ':fieldname' => 'onlinedate'
                ]);
            }
        }

    } catch (PDOException $e) {
        throw new cbSaveException('PDO error cbPostSave #20: ' . $e->getMessage(), 0, $e);
    }
}



// Für die Suche muss es jedes Feld geben. Wird ein Feld später in die Struktur aufgenommen, wären Beiträge ohne diesen
// Eintrag sonst nicht auffindbar.
//
// $allFields: alle Felder des Containers, $usedFields: IDs der gerade gespeicherten Felder
function cbPostSaveEmptyFields( PDO $pdo, array $post, array $allFields, array $usedFields ): void
{
    $unusedFields = [];

    foreach( $allFields as $field )
    {
        if( !in_array( $field['id'], $usedFields ) ) {
            $unusedFields[$field['id']] = $field;
        }
    }

    if( empty($unusedFields) ) {
        return;
    }

    // Vorhandene Felder des Posts
    try {
        $sql = "SELECT `fieldId` FROM `". C_TABLEPREFIX ."content` WHERE `containerId` = :containerId AND `clientId` = :clientId AND `postId` = :postId AND `fieldId` IS NOT NULL";
        // __pre($sql, 'select', '#80 - Vorhandene Felder des Posts');

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':containerId' => $post['containerId'],
            ':clientId' => $post['clientId'],
            ':postId' => $post['postId']
        ]);

        $missing = array_diff_key( $unusedFields, array_flip($stmt->fetchAll(PDO::FETCH_COLUMN)) );

    } catch (PDOException $e) {
        throw new cbSaveException('PDO error cbPostSave #21: ' . $e->getMessage(), 0, $e);
    }

    if( empty($missing) ) {
        return;
    }

    try {
        $sql = "INSERT INTO `". C_TABLEPREFIX ."content` (`clientId`, `containerId`, `postId`, `fieldId`, `fieldname`, `type`) VALUES (?, ?, ?, ?, ?, ?)";
        // __pre($sql, 'insert', '#81 - Alle nicht in der Struktur enthaltenen Felder als NULL in der Datenbank speichern');

        $stmt = $pdo->prepare($sql);

        foreach( $missing as $fieldId => $field ) {
            $stmt->execute([$post['clientId'], $post['containerId'], $post['postId'], $fieldId, $field['fieldname'], $field['type']]);
        }

    } catch (PDOException $e) {
        throw new cbSaveException('PDO error cbPostSave #22: ' . $e->getMessage(), 0, $e);
    }
}



// $indexArray:     [ID des Index-Feldes => IDs der Felder, deren Inhalt es enthält]
// $fields:         bearbeitbare Felder des Containers
// $existingFields: Felder des Posts vor dem Speichern
function cbPostSaveIndex( PDO $pdo, array $post, array $indexArray, array $fields, array $existingFields ): void
{
    if( empty($indexArray) ) {
        return;
    }

    try {
        // Inhalt der zu indizierenden Felder auslesen
        foreach( $indexArray as $indexField => $indexFields )
        {
            $indexString = [];

            if( !empty($indexFields) )
            {
                $placeholders = implode(", ", array_fill(0, count($indexFields), "?"));

                // SQL-Statement
                $sql = "SELECT `content`, `lat`, `lng` FROM `". C_TABLEPREFIX ."content` WHERE `clientId` = ? AND `containerId` = ? AND `postId` = ? AND `fieldId` IN (". $placeholders .") ORDER BY `fieldId` ASC";
                // __pre($sql, 'select', '#82 - Inhalt der zu indizierenden Felder auslesen');

                // Parameter
                $params = array_merge(
                    [$post['clientId'], $post['containerId'], $post['postId']],
                    array_values($indexFields)
                );

                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);

                // Inhalte sammeln (leere Felder auslassen)
                foreach( $stmt->fetchAll(PDO::FETCH_ASSOC) as $row )
                {
                    foreach( ['content', 'lat', 'lng'] as $column ) {
                        if( !is_null($row[$column]) && $row[$column] !== '' ) {
                            $indexString[] = $row[$column];
                        }
                    }
                }
            }

            $indexString = empty($indexString) ? null : implode(' ', $indexString);

            if( !isset($existingFields[$indexField]) )
            {
                $sql = "INSERT `". C_TABLEPREFIX ."content` (`clientId`, `containerId`, `postId`, `fieldId`, `fieldname`, `type`, `content`) VALUES (:clientId, :containerId, :postId, :fieldId, :fieldname, 'index', :content)";
                // __pre($sql, 'insert', '#83 - Neu erstellten Post aktualisieren');

                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':clientId' => $post['clientId'],
                    ':containerId' => $post['containerId'],
                    ':postId' => $post['postId'],
                    ':fieldId' => $indexField,
                    ':fieldname' => $fields[$indexField]['fieldname'],
                    ':content' => $indexString
                ]);
            }

            elseif( $existingFields[$indexField]['content'] !== $indexString )
            {
                $sql = "UPDATE `". C_TABLEPREFIX ."content` SET `content` = :content WHERE `clientId` = :clientId AND `containerId` = :containerId AND `postId` = :postId AND `fieldId` = :fieldId";
                // __pre($sql, 'update', '#84 - Neu erstellten Post aktualisieren');

                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':content' => $indexString,
                    ':clientId' => $post['clientId'],
                    ':containerId' => $post['containerId'],
                    ':postId' => $post['postId'],
                    ':fieldId' => $indexField
                ]);
            }
        }

    } catch (PDOException $e) {
        throw new cbSaveException('PDO error cbPostSave #23: ' . $e->getMessage(), 0, $e);
    }
}

?>
