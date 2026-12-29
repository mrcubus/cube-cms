<?php

/* Inhalt vor dem Speichern validieren: Auswahl, Vorlage und Status */

// Aufruf und Aufbau von $context und Rückgabe: siehe cbValidateField()
function cbValidateFieldSelect(
    array $context,  # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    array $field,    # Einstellungen des Feldes
    mixed $value     # Wert(e)
): array
{
    ['lang' => $lang, 'pdo' => $pdo, 'permission' => $permission, 'param' => $paramArray, 'container' => $container, 'postId' => $postId] = $context;
    $data = [];

    // Wert des Feldes
    $data['content'] = $value ?? null;

    if( !is_null($data['content']) )
    {
        // In JSON (und zwingend als Array) verwandeln
        $data['content'] = ( is_array($value) ? json_encode($value) : json_encode([trim($value)]) );

        // Sonderfall: Template
        if( $field['fieldname'] == 'template' )
        {
            // Auswählbare Templates für den Container auslesen
            $sql = "SELECT `id`, `label` FROM `". C_TABLEPREFIX ."template` WHERE `clientId` = :clientId AND `type` = 'code' AND JSON_CONTAINS(`selectable`, :selectable) AND `deleted` IS NULL";
            // __pre($sql, 'select', '#15 - Auswählbare Templates für den Container auslesen');

            $options = [];

            try {
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':clientId' => $permission['clientId'],
                    ':selectable' => $container['id']
                ]);

                $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach( $result as $row ) {
                    $options[$row['id']] = $row['label'];
                }
                // __pre($options, 'data', '#16 - Auswählbare Templates für den Container');

            } catch (PDOException $e) {
                error_log('PDO error: ' . $e->getMessage());
            }
        }

        // Sonderfall: Workflow (gleiche Regel wie in der Bearbeiten-Maske: Workflow der Rolle, sonst
        // Standard-Workflow des Containers; Übergänge „mit Freigabe“ sind erlaubt)
        elseif( $field['fieldname'] == 'workflow' )
        {
            include_once C_BACKEND_PATH .'function/function.cbWorkflowForContainer.php';
            include_once C_BACKEND_PATH .'function/function.cbWorkflowStatusOptions.php';

            $currentStatus = null;

            if( $paramArray['action'] != 'new' && is_numeric($postId) )
            {
                try {
                    $stmt = $pdo->prepare("SELECT `workflow` FROM `". C_TABLEPREFIX ."posts` WHERE `clientId` = :clientId AND `id` = :postId LIMIT 1");
                    $stmt->execute([':clientId' => $permission['clientId'], ':postId' => $postId]);
                    $currentStatus = $stmt->fetchColumn() ?: null;
                } catch (PDOException $e) {
                    error_log('PDO error cbValidateField workflow: ' . $e->getMessage());
                }
            }

            $options = cbWorkflowStatusOptions(
                $lang,
                cbWorkflowForContainer($pdo, $permission, (int)$container['id']),
                $currentStatus
            );

            // Freigegebene Arbeitskopie übernehmen: Der Status wurde im Freigabe-Prozess bestätigt
            // und gilt unabhängig vom Workflow der Person, die die Freigabe erteilt
            if( isset($paramArray['approvedStatus']) && isset($lang['workflow'][$paramArray['approvedStatus']]) ) {
                $options[$paramArray['approvedStatus']] = $lang['workflow'][$paramArray['approvedStatus']];
            }
        }
        else
        {
            // Array aller auswählbarer Optionen
            $options = [];
            foreach( explode("\n", $field['selectItems']) as $line )
            {
                list($key, $value) = explode("=", $line);
                $options[trim($key)] = trim($value);
            }

            unset($line);
        }

        if( $field['mode'] == 'select' && !is_null($field['emptyOption']) ) {
            $options = ['' => $lang['content']['emptyOption']] + $options;
        }
        // __pre($options, 'update', '#21 - Array aller auswählbarer Optionen');

        // Wert zurücksetzen, um ihn neu zu schreiben mit Werten, die wirklich auswählbar sind
        $value = null;

        // Sonderfall: LEER-Option gesetzt und leerer Wert übergeben
        if( $field['mode'] == 'select' && !is_null($field['emptyOption']) && empty(json_decode($data['content'])[0]) ) {
            $data['content'] = null;
        }

        // LEER-Option nicht verfügbar oder Wert vorhanden
        else
        {
            // Übergebene Werte durchlaufen
            foreach( json_decode($data['content']) as $selectItem )
            {
                // Werte entfernen, die es nicht zur Auswahl gibt
                if( array_key_exists( $selectItem, $options ) && $selectItem != '' ) {
                    $value[] = $selectItem;
                } else {
                    $data['error'] = true;
                    $data['errorCode'] = 58;
                    $data['errorMsg'] = sprintf( $lang['content']['error'][5], $field['label'] );
                }
            }
            unset($selectItem);

            // Erneut in JSON-Array verwandeln
            $data['content'] = ( is_array($value) ? json_encode($value) : json_encode([$value]) );
        }

        unset($options);
    }
    // __pre($data['content'], 'dark', '#22 - In JSON-Array umgewandelte Werte');

    // Feld darf nicht leer sein
    if( $field['notEmpty'] == 1 && is_null($data['content']) )
    {
        $data['error'] = true;
        $data['errorCode'] = 33;
        $data['errorMsg'] = sprintf( $lang['content']['error'][7], $field['label'] );
    }

    // Wert vorhanden
    else
    {
        // Auswahlfeld/Radio darf nur max. einen Eintrag haben
        if( $field['mode'] != 'checkbox' && !is_null($data['content']) && count(json_decode($data['content'])) > 1 )
        {
            $data['error'] = true;
            $data['errorCode'] = 34;
            $data['errorMsg'] = ( $field['itemsMax'] == 1 ) ? sprintf( $lang['content']['error'][19], $field['label'] ) : sprintf( $lang['content']['error'][20], $field['label'], $field['itemsMax'] );
        }

        // Mindestanzahl ausgewählter Elemente nicht erreicht
        elseif( !is_null($field['itemsMin']) && ( is_null($data['content']) || ( !is_null($data['content']) && count(json_decode($data['content'])) < $field['itemsMin'] ) ) )
        {
            $data['error'] = true;
            $data['errorCode'] = 35;
            $data['errorMsg'] = ( $field['itemsMin'] == 1 ) ? sprintf( $lang['content']['error'][17], $field['label'] ) : sprintf( $lang['content']['error'][18], $field['label'], $field['itemsMin'] );
        }

        // Maximalanzahl ausgewählter Elemente überschritten
        elseif( !is_null($field['itemsMax']) && !is_null($data['content']) && count(json_decode($data['content'])) > $field['itemsMax'] )
        {
            $data['error'] = true;
            $data['errorCode'] = 36;
            $data['errorMsg'] = ( $field['itemsMax'] == 1 ) ? sprintf( $lang['content']['error'][19], $field['label'] ) : sprintf( $lang['content']['error'][20], $field['label'], $field['itemsMax'] );
        }
    }

    return $data;
}

?>
